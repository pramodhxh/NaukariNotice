<?php
declare(strict_types=1);

require_once __DIR__ . '/chess-engine.php';
require_once __DIR__ . '/rooms.php';
require_once __DIR__ . '/game-presence.php';

const CHESS_GAME_OPPONENT_ONLINE_SECONDS = 30;
const CHESS_GAME_DISCONNECT_GRACE_SECONDS = 60;
const CHESS_GAME_RATING_K = 24;

function chessGameplayEnsureSchema(mysqli $database): void
{
    static $ready = [];
    $key = spl_object_id($database);
    if (isset($ready[$key])) {
        return;
    }

    // Schema changes are migration-only. Executing DDL inside a gameplay
    // transaction causes an implicit commit in MySQL/MariaDB and would break
    // the row locks that protect moves, clocks, ratings and coin settlement.
    try {
        $statement = $database->prepare('SELECT game_id FROM chess_game_runtime LIMIT 0');
        $statement->execute();
        $statement->close();
    } catch (mysqli_sql_exception $error) {
        throw new RuntimeException(
            'Online gameplay migration 007_complete_online_gameplay.sql has not been applied.',
            0,
            $error
        );
    }

    $ready[$key] = true;
}

function chessGameplayValidatePublicId(mixed $value): string
{
    $publicId = strtolower(trim((string) $value));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $publicId)) {
        chessApiError('invalid_game_id', 'The online game identifier is invalid.', 422);
    }
    return $publicId;
}

function chessGameplayEnsureRuntime(mysqli $database, int $gameId, ?string $clockStartedAt): void
{
    chessGameplayEnsureSchema($database);
    $statement = $database->prepare(
        'INSERT INTO chess_game_runtime '
        . '(game_id, clock_started_at, white_last_seen_at, black_last_seen_at) '
        . 'VALUES (?, ?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3)) '
        . 'ON DUPLICATE KEY UPDATE game_id = VALUES(game_id)'
    );
    $statement->bind_param('is', $gameId, $clockStartedAt);
    $statement->execute();
    $statement->close();
}

function chessGameplayBootstrapRuntime(mysqli $database, string $publicId): void
{
    chessGameplayEnsureSchema($database);
    $statement = $database->prepare(
        'SELECT g.id, g.status, '
        . 'EXISTS(SELECT 1 FROM chess_moves m WHERE m.game_id = g.id LIMIT 1) AS has_moves, '
        . '(SELECT MAX(m2.created_at) FROM chess_moves m2 WHERE m2.game_id = g.id) AS last_move_at '
        . 'FROM chess_games g WHERE g.public_id = ? LIMIT 1'
    );
    $statement->bind_param('s', $publicId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
    if ($row === null) {
        return;
    }

    $clockStartedAt = (int) ($row['has_moves'] ?? 0) > 0
        ? trim((string) ($row['last_move_at'] ?? ''))
        : '';
    chessGameplayEnsureRuntime(
        $database,
        (int) $row['id'],
        $clockStartedAt !== '' ? $clockStartedAt : null
    );

    // A match created by room handoff is active immediately, but the first
    // clock must stay frozen until White commits the first legal move. This
    // also repairs rows created by migration 007 before the timer fix.
    if ((string) ($row['status'] ?? '') === 'active' && (int) ($row['has_moves'] ?? 0) === 0) {
        $clear = $database->prepare(
            'UPDATE chess_game_runtime SET clock_started_at = NULL '
            . 'WHERE game_id = ? AND clock_started_at IS NOT NULL'
        );
        $gameId = (int) $row['id'];
        $clear->bind_param('i', $gameId);
        $clear->execute();
        $clear->close();
    }
}

function chessGameplayLoadGame(mysqli $database, string $publicId, int $userId, bool $forUpdate = false, bool $allowSpectator = false): ?array
{
    chessGameplayBootstrapRuntime($database, $publicId);
    $sql = 'SELECT g.*, '
        . 'r.move_time_seconds, r.allow_chat, r.allow_spectators, '
        . 'rt.clock_started_at, rt.state_version, rt.white_last_seen_at, rt.black_last_seen_at, '
        . 'rt.draw_offer_by, rt.draw_offer_at, '
        . 'TIMESTAMPDIFF(MICROSECOND, rt.clock_started_at, UTC_TIMESTAMP(3)) DIV 1000 AS active_elapsed_ms, '
        . 'TIMESTAMPDIFF(SECOND, rt.white_last_seen_at, UTC_TIMESTAMP(3)) AS white_presence_age, '
        . 'TIMESTAMPDIFF(SECOND, rt.black_last_seen_at, UTC_TIMESTAMP(3)) AS black_presence_age, '
        . 'TIMESTAMPDIFF(SECOND, w.last_seen_at, UTC_TIMESTAMP(3)) AS white_user_presence_age, '
        . 'TIMESTAMPDIFF(SECOND, b.last_seen_at, UTC_TIMESTAMP(3)) AS black_user_presence_age, '
        . 'UTC_TIMESTAMP(3) AS server_now, '
        . 'w.public_id AS white_public_id, w.display_name AS white_name, w.rating AS white_rating, '
        . 'w.avatar_url AS white_avatar, w.player_title AS white_title, '
        . 'b.public_id AS black_public_id, b.display_name AS black_name, b.rating AS black_rating, '
        . 'b.avatar_url AS black_avatar, b.player_title AS black_title, '
        . 'COALESCE(wa.balance, 0) AS white_balance, COALESCE(ba.balance, 0) AS black_balance '
        . 'FROM chess_games g '
        . 'LEFT JOIN chess_rooms r ON r.id = g.room_id '
        . 'INNER JOIN chess_game_runtime rt ON rt.game_id = g.id '
        . 'INNER JOIN chess_users w ON w.id = g.white_user_id '
        . 'INNER JOIN chess_users b ON b.id = g.black_user_id '
        . 'LEFT JOIN chess_coin_accounts wa ON wa.user_id = g.white_user_id '
        . 'LEFT JOIN chess_coin_accounts ba ON ba.user_id = g.black_user_id '
        . 'WHERE g.public_id = ? LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }
    $statement = $database->prepare($sql);
    $statement->bind_param('s', $publicId);
    $statement->execute();
    $game = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
    if ($game !== null
        && !$allowSpectator
        && $userId !== (int) $game['white_user_id']
        && $userId !== (int) $game['black_user_id']) {
        chessApiError('game_forbidden', 'You are not a player in this online match.', 403);
    }
    if ($game !== null
        && $allowSpectator
        && !chessGamePresenceIsPlayer($game, $userId)
        && !chessGamePresenceCanSpectate($game)) {
        chessApiError('spectators_not_allowed', 'Spectators are not allowed at this table.', 403);
    }
    return $game;
}

function chessGameplayViewerColor(array $game, int $userId): string
{
    return $userId === (int) $game['white_user_id'] ? 'white' : 'black';
}

function chessGameplayTouchPresence(mysqli $database, array $game, int $userId): void
{
    $gameId = (int) $game['id'];
    $column = $userId === (int) $game['white_user_id'] ? 'white_last_seen_at' : 'black_last_seen_at';
    $database->query(
        'UPDATE chess_game_runtime SET ' . $column . ' = UTC_TIMESTAMP(3) '
        . 'WHERE game_id = ' . $gameId . ' AND (' . $column . ' IS NULL '
        . 'OR ' . $column . ' < UTC_TIMESTAMP(3) - INTERVAL 3 SECOND)'
    );
    // Match synchronization writes only game-specific presence. Lobby/social
    // presence is maintained by lobby endpoints and must never keep a disconnected
    // match participant artificially online.
    chessGamePresenceTouch($database, $gameId, $userId, 'player');
}

/** @return array{white:int,black:int,elapsed:int,moveRemaining:?int} */
function chessGameplayClocks(array $game): array
{
    $white = max(0, (int) $game['white_time_ms']);
    $black = max(0, (int) $game['black_time_ms']);
    $elapsed = max(0, (int) ($game['active_elapsed_ms'] ?? 0));
    $moveRemaining = null;
    if ((string) $game['status'] === 'active') {
        if ((string) $game['turn'] === 'white') {
            $white = max(0, $white - $elapsed);
        } else {
            $black = max(0, $black - $elapsed);
        }
        $moveLimit = max(0, (int) ($game['move_time_seconds'] ?? 0)) * 1000;
        if ($moveLimit > 0) {
            $moveRemaining = max(0, $moveLimit - $elapsed);
        }
    }
    return ['white' => $white, 'black' => $black, 'elapsed' => $elapsed, 'moveRemaining' => $moveRemaining];
}

function chessGameplayMoveCount(mysqli $database, int $gameId): int
{
    $statement = $database->prepare('SELECT COUNT(*) AS total FROM chess_moves WHERE game_id = ?');
    $statement->bind_param('i', $gameId);
    $statement->execute();
    $count = (int) ($statement->get_result()->fetch_assoc()['total'] ?? 0);
    $statement->close();
    return $count;
}

function chessGameplayMoves(mysqli $database, int $gameId): array
{
    $statement = $database->prepare(
        'SELECT ply_number, from_square, to_square, promotion, san, fen_after, '
        . 'white_time_ms, black_time_ms, created_at '
        . 'FROM chess_moves WHERE game_id = ? ORDER BY ply_number ASC LIMIT 600'
    );
    $statement->bind_param('i', $gameId);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    return array_map(static fn(array $row): array => [
        'ply' => (int) $row['ply_number'],
        'from' => (string) $row['from_square'],
        'to' => (string) $row['to_square'],
        'promotion' => $row['promotion'] === null ? null : (string) $row['promotion'],
        'san' => (string) $row['san'],
        'fen' => (string) $row['fen_after'],
        'whiteTimeMs' => $row['white_time_ms'] === null ? null : (int) $row['white_time_ms'],
        'blackTimeMs' => $row['black_time_ms'] === null ? null : (int) $row['black_time_ms'],
        'createdAt' => (string) $row['created_at'],
    ], $rows);
}

function chessGameplayCapturedPieces(mysqli $database, array $game): array
{
    $captured = ['white' => [], 'black' => []];
    $statement = $database->prepare(
        'SELECT from_square, to_square, promotion, fen_after '
        . 'FROM chess_moves WHERE game_id = ? ORDER BY ply_number ASC LIMIT 600'
    );
    $gameId = (int) $game['id'];
    $statement->bind_param('i', $gameId);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();

    try {
        $position = chessEngineParseFen((string) ($game['initial_fen'] ?? 'start'));
    } catch (Throwable) {
        return $captured;
    }

    foreach ($rows as $row) {
        $from = (string) ($row['from_square'] ?? '');
        $to = (string) ($row['to_square'] ?? '');
        $promotion = ($row['promotion'] ?? null) === null
            ? null
            : (string) $row['promotion'];
        $fromIndex = null;
        $toIndex = null;
        try {
            $fromIndex = chessEngineSquareIndex($from);
            $toIndex = chessEngineSquareIndex($to);
        } catch (Throwable) {
            $fromIndex = null;
            $toIndex = null;
        }

        $movingPiece = $fromIndex === null ? null : ($position['board'][$fromIndex] ?? null);
        $move = null;
        try {
            $move = chessEngineFindLegalMove($position, $from, $to, $promotion);
        } catch (Throwable) {
            $move = null;
        }

        $capturedPiece = $move !== null && ($move['captured'] ?? null) !== null
            ? (string) $move['captured']
            : null;
        if ($move !== null) {
            $next = chessEngineApplyUnchecked($position, $move);
        } else {
            // Keep old valid history readable if an earlier engine version
            // produced a move that the current legal generator no longer accepts.
            try {
                $next = chessEngineParseFen((string) ($row['fen_after'] ?? ''));
            } catch (Throwable) {
                continue;
            }
            if ($capturedPiece === null && $toIndex !== null) {
                $targetPiece = $position['board'][$toIndex] ?? null;
                if ($targetPiece !== null
                    && chessEnginePieceColor($targetPiece) !== chessEnginePieceColor($movingPiece)) {
                    $capturedPiece = $targetPiece;
                } elseif ($movingPiece !== null
                    && strtolower((string) $movingPiece) === 'p'
                    && $fromIndex !== null
                    && ($fromIndex % 8) !== ($toIndex % 8)
                    && $targetPiece === null) {
                    $capturedPiece = chessEnginePieceColor($movingPiece) === 'w' ? 'p' : 'P';
                }
            }
        }

        if ($capturedPiece !== null && $movingPiece !== null) {
            $capturingColor = chessEnginePieceColor((string) $movingPiece) === 'w' ? 'white' : 'black';
            $captured[$capturingColor][] = $capturedPiece;
        }
        $position = $next;
    }

    return $captured;
}

function chessGameplayResultToken(string $result): string
{
    return match ($result) {
        'white_win' => '1-0',
        'black_win' => '0-1',
        'draw' => '1/2-1/2',
        default => '*',
    };
}

function chessGameplayBuildPgn(mysqli $database, array $game, string $result): string
{
    $moves = chessGameplayMoves($database, (int) $game['id']);
    $token = chessGameplayResultToken($result);
    $moveText = [];
    foreach ($moves as $move) {
        $ply = (int) $move['ply'];
        if ($ply % 2 === 1) {
            $moveText[] = (string) intdiv($ply + 1, 2) . '. ' . $move['san'];
        } else {
            $last = array_key_last($moveText);
            if ($last === null) {
                $moveText[] = (string) intdiv($ply, 2) . '... ' . $move['san'];
            } else {
                $moveText[$last] .= ' ' . $move['san'];
            }
        }
    }
    $date = gmdate('Y.m.d');
    $headers = [
        '[Event "NN Chess Arena Quick Play"]',
        '[Site "naukarinotice.in/chess"]',
        '[Date "' . $date . '"]',
        '[White "' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $game['white_name']) . '"]',
        '[Black "' . str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $game['black_name']) . '"]',
        '[Result "' . $token . '"]',
        '[TimeControl "' . ((int) $game['base_minutes'] * 60) . '+' . (int) $game['increment_seconds'] . '"]',
    ];
    $body = trim(implode(' ', $moveText) . ' ' . $token);
    return implode("\n", $headers) . "\n\n" . $body;
}

function chessGameplayUpdateLeaderboard(
    mysqli $database,
    int $userId,
    int $rating,
    int $win,
    int $draw,
    int $loss
): void {
    $points = $win * 3 + $draw;
    $period = 'all_time';
    $statement = $database->prepare(
        'INSERT INTO chess_leaderboard (user_id, period_key, rating, wins, draws, losses, points) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE rating = VALUES(rating), wins = wins + VALUES(wins), '
        . 'draws = draws + VALUES(draws), losses = losses + VALUES(losses), points = points + VALUES(points)'
    );
    $statement->bind_param('isiiiii', $userId, $period, $rating, $win, $draw, $loss, $points);
    $statement->execute();
    $statement->close();
}

function chessGameplayApplyRatingsAndStats(mysqli $database, array $game, string $result): void
{
    if (!in_array($result, ['white_win','black_win','draw'], true)) {
        return;
    }
    $whiteId = (int) $game['white_user_id'];
    $blackId = (int) $game['black_user_id'];
    $low = min($whiteId, $blackId);
    $high = max($whiteId, $blackId);
    $statement = $database->prepare(
        'SELECT id, rating FROM chess_users WHERE id IN (?, ?) ORDER BY id FOR UPDATE'
    );
    $statement->bind_param('ii', $low, $high);
    $statement->execute();
    $ratings = [];
    $resultSet = $statement->get_result();
    while ($row = $resultSet->fetch_assoc()) {
        $ratings[(int) $row['id']] = (int) $row['rating'];
    }
    $statement->close();
    $whiteRating = $ratings[$whiteId] ?? 1200;
    $blackRating = $ratings[$blackId] ?? 1200;
    $whiteExpected = 1.0 / (1.0 + pow(10.0, ($blackRating - $whiteRating) / 400.0));
    $whiteScore = $result === 'white_win' ? 1.0 : ($result === 'draw' ? 0.5 : 0.0);
    $blackScore = 1.0 - $whiteScore;
    $whiteNew = max(100, (int) round($whiteRating + CHESS_GAME_RATING_K * ($whiteScore - $whiteExpected)));
    $blackNew = max(100, (int) round($blackRating + CHESS_GAME_RATING_K * ($blackScore - (1.0 - $whiteExpected))));

    $whiteWin = $result === 'white_win' ? 1 : 0;
    $blackWin = $result === 'black_win' ? 1 : 0;
    $draw = $result === 'draw' ? 1 : 0;
    $whiteLoss = $result === 'black_win' ? 1 : 0;
    $blackLoss = $result === 'white_win' ? 1 : 0;
    foreach ([
        [$whiteId, $whiteNew, $whiteWin, $draw, $whiteLoss],
        [$blackId, $blackNew, $blackWin, $draw, $blackLoss],
    ] as [$id, $rating, $win, $drawCount, $loss]) {
        $update = $database->prepare(
            'UPDATE chess_users SET rating = ?, games_played = games_played + 1, '
            . 'games_won = games_won + ?, games_drawn = games_drawn + ?, games_lost = games_lost + ? '
            . 'WHERE id = ?'
        );
        $update->bind_param('iiiii', $rating, $win, $drawCount, $loss, $id);
        $update->execute();
        $update->close();
        chessGameplayUpdateLeaderboard($database, $id, $rating, $win, $drawCount, $loss);
    }
}

function chessGameplayCreditWallet(
    mysqli $database,
    int $userId,
    int $gameId,
    int $amount,
    string $type,
    string $reference,
    string $notes
): void {
    if ($amount <= 0) {
        return;
    }
    $statement = $database->prepare('SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE');
    $statement->bind_param('i', $userId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
    if ($row === null) {
        $create = $database->prepare('INSERT INTO chess_coin_accounts (user_id, balance) VALUES (?, 0)');
        $create->bind_param('i', $userId);
        $create->execute();
        $create->close();
        $balance = 0;
    } else {
        $balance = (int) $row['balance'];
    }
    $newBalance = $balance + $amount;
    $wallet = $database->prepare(
        'UPDATE chess_coin_accounts SET balance = ?, lifetime_earned = lifetime_earned + ? WHERE user_id = ?'
    );
    $earned = $type === 'game_win' ? $amount : 0;
    $wallet->bind_param('iii', $newBalance, $earned, $userId);
    $wallet->execute();
    $wallet->close();

    $transaction = $database->prepare(
        'INSERT INTO chess_coin_transactions '
        . '(user_id, game_id, transaction_type, amount, balance_after, reference_key, notes) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $transaction->bind_param('iisiiss', $userId, $gameId, $type, $amount, $newBalance, $reference, $notes);
    $transaction->execute();
    $transaction->close();
}

function chessGameplaySettleEscrow(
    mysqli $database,
    array $game,
    string $result,
    bool $refund,
    ?int $winnerUserId
): void {
    $gameId = (int) $game['id'];
    $statement = $database->prepare(
        'SELECT stake_per_player, total_held, status FROM chess_game_coin_escrows '
        . 'WHERE game_id = ? LIMIT 1 FOR UPDATE'
    );
    $statement->bind_param('i', $gameId);
    $statement->execute();
    $escrow = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
    if ($escrow === null || (string) $escrow['status'] !== 'held') {
        return;
    }
    $stake = (int) $escrow['stake_per_player'];
    $total = (int) $escrow['total_held'];
    if ($refund || $result === 'draw') {
        foreach ([(int) $game['white_user_id'], (int) $game['black_user_id']] as $playerId) {
            chessGameplayCreditWallet(
                $database,
                $playerId,
                $gameId,
                $stake,
                'game_refund',
                'game-settlement:' . $gameId . ':' . $playerId,
                $result === 'draw' ? 'Draw stake returned' : 'Cancelled online match stake returned'
            );
        }
        $update = $database->prepare(
            "UPDATE chess_game_coin_escrows SET status = 'refunded', settled_at = UTC_TIMESTAMP() "
            . "WHERE game_id = ? AND status = 'held'"
        );
        $update->bind_param('i', $gameId);
        $update->execute();
        $update->close();
        return;
    }
    if ($winnerUserId !== null && $total > 0) {
        chessGameplayCreditWallet(
            $database,
            $winnerUserId,
            $gameId,
            $total,
            'game_win',
            'game-settlement:' . $gameId . ':winner',
            'Online chess match pot awarded'
        );
    }
    $update = $database->prepare(
        "UPDATE chess_game_coin_escrows SET status = 'settled', winner_user_id = ?, settled_at = UTC_TIMESTAMP() "
        . "WHERE game_id = ? AND status = 'held'"
    );
    $update->bind_param('ii', $winnerUserId, $gameId);
    $update->execute();
    $update->close();
}

function chessGameplayFinish(
    mysqli $database,
    array $game,
    string $status,
    string $result,
    string $termination,
    int $whiteTimeMs,
    int $blackTimeMs,
    bool $refund = false,
    ?int $winnerUserId = null
): void {
    if ((string) $game['status'] !== 'active') {
        return;
    }
    $pgn = chessGameplayBuildPgn($database, $game, $result);
    $gameId = (int) $game['id'];
    $update = $database->prepare(
        'UPDATE chess_games SET status = ?, result = ?, termination = ?, '
        . 'white_time_ms = ?, black_time_ms = ?, pgn = ?, ended_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() '
        . "WHERE id = ? AND status = 'active'"
    );
    $whiteTimeMs = max(0, $whiteTimeMs);
    $blackTimeMs = max(0, $blackTimeMs);
    $update->bind_param('sssiisi', $status, $result, $termination, $whiteTimeMs, $blackTimeMs, $pgn, $gameId);
    $update->execute();
    $changed = $update->affected_rows;
    $update->close();
    if ($changed < 1) {
        return;
    }

    $runtime = $database->prepare(
        'UPDATE chess_game_runtime SET clock_started_at = NULL, draw_offer_by = NULL, draw_offer_at = NULL, '
        . 'state_version = state_version + 1 WHERE game_id = ?'
    );
    $runtime->bind_param('i', $gameId);
    $runtime->execute();
    $runtime->close();
    if ((int) ($game['room_id'] ?? 0) > 0) {
        $roomId = (int) $game['room_id'];
        $room = $database->prepare(
            "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
            . 'updated_at = UTC_TIMESTAMP() WHERE id = ?'
        );
        $room->bind_param('i', $roomId);
        $room->execute();
        $room->close();
    }
    chessGameplaySettleEscrow($database, $game, $result, $refund, $winnerUserId);
    if (!$refund && $result !== 'none') {
        chessGameplayApplyRatingsAndStats($database, $game, $result);
    }
}

function chessGameplayFinalizeTimeout(mysqli $database, array $game): bool
{
    if ((string) $game['status'] !== 'active') {
        return false;
    }
    $clocks = chessGameplayClocks($game);
    $turn = (string) $game['turn'];
    $totalExpired = $turn === 'white' ? $clocks['white'] <= 0 : $clocks['black'] <= 0;
    $moveExpired = $clocks['moveRemaining'] !== null && $clocks['moveRemaining'] <= 0;
    if (!$totalExpired && !$moveExpired) {
        return false;
    }
    $position = chessEngineParseFen((string) $game['current_fen']);
    if (chessEngineInsufficientMaterial($position)) {
        chessGameplayFinish(
            $database,
            $game,
            'completed',
            'draw',
            'timeout_insufficient_material',
            $clocks['white'],
            $clocks['black']
        );
        return true;
    }
    $winnerId = $turn === 'white' ? (int) $game['black_user_id'] : (int) $game['white_user_id'];
    $result = $turn === 'white' ? 'black_win' : 'white_win';
    chessGameplayFinish(
        $database,
        $game,
        'completed',
        $result,
        $moveExpired && !$totalExpired ? 'move_timeout' : 'timeout',
        $clocks['white'],
        $clocks['black'],
        false,
        $winnerId
    );
    return true;
}

function chessGameplayRepetitionCount(mysqli $database, array $game, string $newFen): int
{
    $target = chessEnginePositionKey($newFen);
    $count = chessEnginePositionKey((string) $game['initial_fen']) === $target ? 1 : 0;
    $statement = $database->prepare('SELECT fen_after FROM chess_moves WHERE game_id = ? ORDER BY ply_number');
    $gameId = (int) $game['id'];
    $statement->bind_param('i', $gameId);
    $statement->execute();
    $result = $statement->get_result();
    while ($row = $result->fetch_assoc()) {
        if (chessEnginePositionKey((string) $row['fen_after']) === $target) {
            $count++;
        }
    }
    $statement->close();
    return $count;
}

function chessGameplayLegalMoves(array $game, int $userId): array
{
    if ((string) $game['status'] !== 'active') {
        return [];
    }
    $viewerColor = chessGameplayViewerColor($game, $userId);
    if ($viewerColor !== (string) $game['turn']) {
        return [];
    }
    $position = chessEngineParseFen((string) $game['current_fen']);
    return array_map(
        static fn(array $move): array => chessEngineSerializeMove($move),
        chessEngineLegalMoves($position)
    );
}

/**
 * Read-only move exploration for live-match players and spectators.
 *
 * Each side is evaluated as if it were to move from the displayed position.
 * En-passant belongs only to the real side to move, and hypothetical previews
 * must never expose an invalid king-capture target.
 *
 * @return array{white:list<array<string,mixed>>,black:list<array<string,mixed>>}
 */
function chessGameplayPreviewMoves(array $game): array
{
    $preview = ['white' => [], 'black' => []];
    if ((string) $game['status'] !== 'active') {
        return $preview;
    }

    $position = chessEngineParseFen((string) $game['current_fen']);
    $realTurn = (string) $position['turn'];
    foreach (['white' => 'w', 'black' => 'b'] as $color => $engineColor) {
        $previewPosition = $position;
        $previewPosition['turn'] = $engineColor;
        if ($engineColor !== $realTurn) {
            $previewPosition['enPassant'] = null;
        }
        $moves = array_filter(
            chessEngineLegalMoves($previewPosition),
            static fn(array $move): bool => strtolower((string) ($move['captured'] ?? '')) !== 'k'
        );
        $preview[$color] = array_map(
            static fn(array $move): array => chessEngineSerializeMove($move),
            array_values($moves)
        );
    }

    return $preview;
}

function chessGameplayOutcome(array $game, int $userId): string
{
    if ((string) $game['status'] === 'active') {
        return 'active';
    }
    if ((string) $game['result'] === 'draw') {
        return 'draw';
    }
    if ((string) $game['result'] === 'none') {
        return 'cancelled';
    }
    $viewerIsWhite = $userId === (int) $game['white_user_id'];
    $viewerWon = ($viewerIsWhite && (string) $game['result'] === 'white_win')
        || (!$viewerIsWhite && (string) $game['result'] === 'black_win');
    return $viewerWon ? 'win' : 'loss';
}

function chessGameplaySerialize(mysqli $database, array $game, int $userId, ?string $viewerRole = null): array
{
    $moves = chessGameplayMoves($database, (int) $game['id']);
    $clocks = chessGameplayClocks($game);
    $isSpectator = $viewerRole === 'spectator';
    $viewerColor = $isSpectator ? null : chessGameplayViewerColor($game, $userId);
    $viewerIsWhite = $viewerColor === 'white';
    // Disconnect decisions are based only on the game runtime heartbeat. A player
    // browsing the lobby in another tab must not appear connected to this match.
    $runtimePresence = $isSpectator
        ? 0
        : ($viewerIsWhite ? ($game['black_presence_age'] ?? null) : ($game['white_presence_age'] ?? null));
    if ($runtimePresence !== null && is_numeric($runtimePresence)) {
        $opponentPresence = max(0, (int) $runtimePresence);
    } else {
        $started = strtotime((string) ($game['started_at'] ?? '') . ' UTC');
        $opponentPresence = $started === false ? 0 : max(0, time() - $started);
    }
    $statusDetails = ['over' => false, 'type' => 'active', 'winner' => null, 'inCheck' => false, 'legalCount' => 0];
    try {
        $statusDetails = chessEngineStatus(chessEngineParseFen((string) $game['current_fen']));
    } catch (Throwable) {
    }
    $previewMoves = chessGameplayPreviewMoves($game);
    $legalMoves = !$isSpectator
        && (string) $game['status'] === 'active'
        && $viewerColor === (string) $game['turn']
        ? $previewMoves[$viewerColor]
        : [];
    $drawOfferBy = (int) ($game['draw_offer_by'] ?? 0);
    $drawOffer = null;
    if (!$isSpectator && $drawOfferBy > 0 && (string) $game['status'] === 'active') {
        $drawOffer = [
            'status' => $drawOfferBy === $userId ? 'offered' : 'received',
            'offeredBy' => $drawOfferBy === (int) $game['white_user_id'] ? 'white' : 'black',
            'offeredAt' => (string) ($game['draw_offer_at'] ?? ''),
        ];
    }
    $lastMove = $moves === [] ? null : $moves[array_key_last($moves)];
    $walletBalance = $isSpectator
        ? 0
        : ($viewerIsWhite ? (int) $game['white_balance'] : (int) $game['black_balance']);
    $outcome = $isSpectator ? 'spectating' : chessGameplayOutcome($game, $userId);
    $stake = (int) $game['coin_stake'];
    $coinMessage = $isSpectator ? '' : match ($outcome) {
        'win' => number_format($stake * 2) . ' coins awarded from the match pot.',
        'draw' => number_format($stake) . ' coins returned to each player.',
        'cancelled' => number_format($stake) . ' coins returned.',
        'loss' => 'Your match stake went to the winner.',
        default => number_format($stake) . ' coins are secured in escrow.',
    };

    return [
        'gameId' => (string) $game['public_id'],
        'status' => (string) $game['status'],
        'result' => (string) $game['result'],
        'termination' => (string) ($game['termination'] ?? ''),
        'outcome' => $outcome,
        'viewerRole' => $isSpectator ? 'spectator' : 'player',
        'canMove' => !$isSpectator
            && (string) $game['status'] === 'active'
            && $viewerColor === (string) $game['turn'],
        'coinMessage' => $coinMessage,
        'walletBalance' => $walletBalance,
        'viewerColor' => $viewerColor,
        'turn' => (string) $game['turn'],
        'fen' => chessEngineNormalizeFen((string) $game['current_fen']),
        'pgn' => (string) ($game['pgn'] ?? ''),
        'version' => (int) ($game['state_version'] ?? 1),
        'serverTime' => (string) ($game['server_now'] ?? gmdate('Y-m-d H:i:s.v')),
        'baseMinutes' => (int) $game['base_minutes'],
        'incrementSeconds' => (int) $game['increment_seconds'],
        'moveTimeSeconds' => max(0, (int) ($game['move_time_seconds'] ?? 0)),
        'coinStake' => $stake,
        'whiteTimeMs' => $clocks['white'],
        'blackTimeMs' => $clocks['black'],
        'moveTimeRemainingMs' => $clocks['moveRemaining'],
        'clockRunning' => (string) $game['status'] === 'active'
            && ($game['clock_started_at'] ?? null) !== null,
        'positionStatus' => (string) $statusDetails['type'],
        'inCheck' => (bool) $statusDetails['inCheck'],
        'players' => [
            'white' => [
                'id' => (string) $game['white_public_id'],
                'displayName' => (string) $game['white_name'],
                'rating' => (int) $game['white_rating'],
                'avatarUrl' => (string) ($game['white_avatar'] ?? ''),
                'title' => (string) ($game['white_title'] ?? 'Rookie'),
            ],
            'black' => [
                'id' => (string) $game['black_public_id'],
                'displayName' => (string) $game['black_name'],
                'rating' => (int) $game['black_rating'],
                'avatarUrl' => (string) ($game['black_avatar'] ?? ''),
                'title' => (string) ($game['black_title'] ?? 'Rookie'),
            ],
        ],
        'moves' => $moves,
        'lastMove' => $lastMove,
        'capturedPieces' => chessGameplayCapturedPieces($database, $game),
        'legalMoves' => $legalMoves,
        'previewMoves' => $previewMoves,
        'drawOffer' => $drawOffer,
        'presence' => chessGamePresenceList($database, (int) $game['id']),
        'chatEnabled' => chessGamePresenceSchemaReady($database)
            && ((int) ($game['allow_chat'] ?? 1) === 1),
        'chat' => chessGamePresenceSchemaReady($database)
            ? chessGameChatList($database, (int) $game['id'])
            : [],
        'opponentOnline' => $isSpectator
            ? true
            : $opponentPresence <= CHESS_GAME_OPPONENT_ONLINE_SECONDS,
        'opponentPresenceAgeSeconds' => $opponentPresence,
        'disconnectGraceSeconds' => CHESS_GAME_DISCONNECT_GRACE_SECONDS,
        'disconnectSecondsRemaining' => max(0, CHESS_GAME_DISCONNECT_GRACE_SECONDS - $opponentPresence),
        'canClaimDisconnect' => (string) $game['status'] === 'active'
            && $opponentPresence >= CHESS_GAME_DISCONNECT_GRACE_SECONDS,
        'csrfToken' => chessApiCsrfToken(),
    ];
}

function chessGameplayReadSpectatorState(mysqli $database, string $publicId, int $userId): array
{
    $game = chessGameplayLoadGame($database, $publicId, $userId, false, true);
    if ($game === null) {
        chessApiError('game_not_found', 'This online match does not exist.', 404);
    }
    chessGamePresenceTouch($database, (int) $game['id'], $userId, 'spectator');
    $game = chessGameplayLoadGame($database, $publicId, $userId, false, true) ?? $game;
    $clocks = chessGameplayClocks($game);
    $timeoutDue = (string) $game['status'] === 'active'
        && (($game['turn'] === 'white' ? $clocks['white'] : $clocks['black']) <= 0
            || ($clocks['moveRemaining'] !== null && $clocks['moveRemaining'] <= 0));

    if ($timeoutDue) {
        $database->begin_transaction();
        try {
            $lockedGame = chessGameplayLoadGame($database, $publicId, $userId, true, true);
            if ($lockedGame !== null) {
                chessGameplayFinalizeTimeout($database, $lockedGame);
            }
            $database->commit();
        } catch (Throwable $error) {
            try {
                $database->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }
        $game = chessGameplayLoadGame($database, $publicId, $userId, false, true) ?? $game;
    }

    return chessGameplaySerialize($database, $game, $userId, 'spectator');
}

function chessGameplayReadState(mysqli $database, string $publicId, int $userId): array
{
    // Normal syncs are read-mostly and must not lock the game row. Two phones
    // polling with SELECT ... FOR UPDATE caused move requests to queue behind
    // presence refreshes, which made legal highlights and moves feel stuck.
    $game = chessGameplayLoadGame($database, $publicId, $userId, false);
    if ($game === null) {
        chessApiError('game_not_found', 'This online match does not exist.', 404);
    }
    chessGameplayTouchPresence($database, $game, $userId);
    $game = chessGameplayLoadGame($database, $publicId, $userId, false) ?? $game;
    $clocks = chessGameplayClocks($game);
    $timeoutDue = (string) $game['status'] === 'active'
        && (($game['turn'] === 'white' ? $clocks['white'] : $clocks['black']) <= 0
            || ($clocks['moveRemaining'] !== null && $clocks['moveRemaining'] <= 0));

    if (!$timeoutDue) {
        return chessGameplaySerialize($database, $game, $userId);
    }

    // Only the rare timeout settlement path needs an exclusive row lock.
    $database->begin_transaction();
    try {
        $lockedGame = chessGameplayLoadGame($database, $publicId, $userId, true);
        if ($lockedGame === null) {
            chessApiError('game_not_found', 'This online match does not exist.', 404);
        }
        chessGameplayTouchPresence($database, $lockedGame, $userId);
        chessGameplayFinalizeTimeout($database, $lockedGame);
        $database->commit();
    } catch (Throwable $error) {
        try {
            $database->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }

    $game = chessGameplayLoadGame($database, $publicId, $userId, false);
    if ($game === null) {
        throw new RuntimeException('Completed match could not be reloaded.');
    }
    return chessGameplaySerialize($database, $game, $userId);
}

function chessGameplaySubmitMove(
    mysqli $database,
    string $publicId,
    int $userId,
    string $from,
    string $to,
    ?string $promotion,
    int $expectedVersion
): array {
    $database->begin_transaction();
    try {
        $game = chessGameplayLoadGame($database, $publicId, $userId, true);
        if ($game === null) {
            chessApiError('game_not_found', 'This online match does not exist.', 404);
        }
        chessGameplayTouchPresence($database, $game, $userId);
        if ((string) $game['status'] !== 'active') {
            chessApiError('game_finished', 'This online match has already finished.', 409);
        }
        if ($expectedVersion > 0 && $expectedVersion !== (int) $game['state_version']) {
            chessApiError('stale_game_state', 'The board changed. Refreshing the latest position.', 409, [
                'currentVersion' => (int) $game['state_version'],
            ]);
        }
        if (chessGameplayFinalizeTimeout($database, $game)) {
            $database->commit();
            return chessGameplayReadState($database, $publicId, $userId);
        }
        $viewerColor = chessGameplayViewerColor($game, $userId);
        if ($viewerColor !== (string) $game['turn']) {
            chessApiError('not_your_turn', 'Wait for your opponent to move.', 409);
        }

        $position = chessEngineParseFen((string) $game['current_fen']);
        $expectedEngineTurn = $viewerColor === 'white' ? 'w' : 'b';
        if ($position['turn'] !== $expectedEngineTurn) {
            throw new RuntimeException('Stored game turn and FEN are inconsistent.');
        }
        $move = chessEngineFindLegalMove($position, $from, $to, $promotion);
        if ($move === null) {
            chessApiError('illegal_move', 'That move is not legal in the current position.', 422);
        }
        $next = chessEngineApplyUnchecked($position, $move);
        $san = chessEngineMoveSan($position, $move, $next);
        $newFen = chessEngineFen($next);
        $clocks = chessGameplayClocks($game);
        $increment = max(0, (int) $game['increment_seconds']) * 1000;
        if ($viewerColor === 'white') {
            $clocks['white'] += $increment;
        } else {
            $clocks['black'] += $increment;
        }
        $ply = chessGameplayMoveCount($database, (int) $game['id']) + 1;
        $promotionValue = $move['promotion'] ?? null;
        $insert = $database->prepare(
            'INSERT INTO chess_moves '
            . '(game_id, ply_number, player_id, from_square, to_square, promotion, san, fen_after, '
            . 'white_time_ms, black_time_ms) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $gameId = (int) $game['id'];
        $insert->bind_param(
            'iiisssssii',
            $gameId,
            $ply,
            $userId,
            $from,
            $to,
            $promotionValue,
            $san,
            $newFen,
            $clocks['white'],
            $clocks['black']
        );
        $insert->execute();
        $insert->close();

        $nextTurn = $viewerColor === 'white' ? 'black' : 'white';
        $provisionalPgn = chessGameplayBuildPgn($database, $game, 'none');
        $update = $database->prepare(
            'UPDATE chess_games SET current_fen = ?, turn = ?, white_time_ms = ?, black_time_ms = ?, '
            . 'pgn = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND status = \'active\''
        );
        $update->bind_param(
            'ssiisi',
            $newFen,
            $nextTurn,
            $clocks['white'],
            $clocks['black'],
            $provisionalPgn,
            $gameId
        );
        $update->execute();
        $update->close();
        $runtime = $database->prepare(
            'UPDATE chess_game_runtime SET clock_started_at = UTC_TIMESTAMP(3), state_version = state_version + 1, '
            . 'draw_offer_by = NULL, draw_offer_at = NULL WHERE game_id = ?'
        );
        $runtime->bind_param('i', $gameId);
        $runtime->execute();
        $runtime->close();

        $game['current_fen'] = $newFen;
        $game['turn'] = $nextTurn;
        $game['white_time_ms'] = $clocks['white'];
        $game['black_time_ms'] = $clocks['black'];
        $engineStatus = chessEngineStatus($next);
        $termination = '';
        $result = 'none';
        $winnerId = null;
        if ($engineStatus['over']) {
            $termination = (string) $engineStatus['type'];
            if ($engineStatus['winner'] === 'w') {
                $result = 'white_win';
                $winnerId = (int) $game['white_user_id'];
            } elseif ($engineStatus['winner'] === 'b') {
                $result = 'black_win';
                $winnerId = (int) $game['black_user_id'];
            } else {
                $result = 'draw';
            }
        } elseif (chessGameplayRepetitionCount($database, $game, $newFen) >= 3) {
            $termination = 'threefold_repetition';
            $result = 'draw';
        }
        if ($result !== 'none') {
            chessGameplayFinish(
                $database,
                $game,
                'completed',
                $result,
                $termination,
                $clocks['white'],
                $clocks['black'],
                false,
                $winnerId
            );
        }
        $database->commit();
        return chessGameplayReadState($database, $publicId, $userId);
    } catch (Throwable $error) {
        try {
            $database->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }
}

function chessGameplayAction(
    mysqli $database,
    string $publicId,
    int $userId,
    string $action,
    int $expectedVersion
): array {
    $database->begin_transaction();
    try {
        $game = chessGameplayLoadGame($database, $publicId, $userId, true);
        if ($game === null) {
            chessApiError('game_not_found', 'This online match does not exist.', 404);
        }
        chessGameplayTouchPresence($database, $game, $userId);
        if ((string) $game['status'] !== 'active') {
            $database->commit();
            return chessGameplayReadState($database, $publicId, $userId);
        }
        if ($expectedVersion > 0 && $expectedVersion !== (int) $game['state_version']) {
            chessApiError('stale_game_state', 'The match state changed. Refreshing it now.', 409);
        }
        if (chessGameplayFinalizeTimeout($database, $game)) {
            $database->commit();
            return chessGameplayReadState($database, $publicId, $userId);
        }
        $clocks = chessGameplayClocks($game);
        $gameId = (int) $game['id'];
        $opponentId = $userId === (int) $game['white_user_id']
            ? (int) $game['black_user_id']
            : (int) $game['white_user_id'];

        if ($action === 'forfeit') {
            $result = $userId === (int) $game['white_user_id'] ? 'black_win' : 'white_win';
            chessGameplayFinish(
                $database,
                $game,
                'completed',
                $result,
                'forfeit',
                $clocks['white'],
                $clocks['black'],
                false,
                $opponentId
            );
        } elseif ($action === 'resign') {
            $result = $userId === (int) $game['white_user_id'] ? 'black_win' : 'white_win';
            chessGameplayFinish(
                $database,
                $game,
                'completed',
                $result,
                'resignation',
                $clocks['white'],
                $clocks['black'],
                false,
                $opponentId
            );
        } elseif ($action === 'offer_draw') {
            if ((int) ($game['draw_offer_by'] ?? 0) === $opponentId) {
                chessGameplayFinish(
                    $database,
                    $game,
                    'completed',
                    'draw',
                    'draw_agreement',
                    $clocks['white'],
                    $clocks['black']
                );
            } else {
                $statement = $database->prepare(
                    'UPDATE chess_game_runtime SET draw_offer_by = ?, draw_offer_at = UTC_TIMESTAMP(3), '
                    . 'state_version = state_version + 1 WHERE game_id = ?'
                );
                $statement->bind_param('ii', $userId, $gameId);
                $statement->execute();
                $statement->close();
            }
        } elseif ($action === 'accept_draw') {
            if ((int) ($game['draw_offer_by'] ?? 0) !== $opponentId) {
                chessApiError('draw_offer_missing', 'There is no opponent draw offer to accept.', 409);
            }
            chessGameplayFinish(
                $database,
                $game,
                'completed',
                'draw',
                'draw_agreement',
                $clocks['white'],
                $clocks['black']
            );
        } elseif ($action === 'decline_draw') {
            if ((int) ($game['draw_offer_by'] ?? 0) !== $opponentId) {
                chessApiError('draw_offer_missing', 'There is no opponent draw offer to decline.', 409);
            }
            $statement = $database->prepare(
                'UPDATE chess_game_runtime SET draw_offer_by = NULL, draw_offer_at = NULL, '
                . 'state_version = state_version + 1 WHERE game_id = ?'
            );
            $statement->bind_param('i', $gameId);
            $statement->execute();
            $statement->close();
        } elseif ($action === 'cancel_draw') {
            if ((int) ($game['draw_offer_by'] ?? 0) !== $userId) {
                chessApiError('draw_offer_missing', 'You do not have an active draw offer.', 409);
            }
            $statement = $database->prepare(
                'UPDATE chess_game_runtime SET draw_offer_by = NULL, draw_offer_at = NULL, '
                . 'state_version = state_version + 1 WHERE game_id = ?'
            );
            $statement->bind_param('i', $gameId);
            $statement->execute();
            $statement->close();
        } elseif ($action === 'claim_disconnect') {
            $viewerIsWhite = $userId === (int) $game['white_user_id'];
            $age = $viewerIsWhite ? $game['black_presence_age'] : $game['white_presence_age'];
            if ($age === null) {
                $started = strtotime((string) ($game['started_at'] ?? '') . ' UTC');
                $age = $started === false ? 0 : max(0, time() - $started);
            }
            if ((int) $age < CHESS_GAME_DISCONNECT_GRACE_SECONDS) {
                chessApiError('disconnect_grace_active', 'Your opponent still has time to reconnect.', 409, [
                    'secondsRemaining' => CHESS_GAME_DISCONNECT_GRACE_SECONDS - (int) $age,
                ]);
            }
            $moves = chessGameplayMoveCount($database, $gameId);
            if ($moves === 0) {
                chessGameplayFinish(
                    $database,
                    $game,
                    'abandoned',
                    'none',
                    'disconnect_before_first_move',
                    $clocks['white'],
                    $clocks['black'],
                    true,
                    null
                );
            } else {
                $result = $viewerIsWhite ? 'white_win' : 'black_win';
                chessGameplayFinish(
                    $database,
                    $game,
                    'completed',
                    $result,
                    'disconnect',
                    $clocks['white'],
                    $clocks['black'],
                    false,
                    $userId
                );
            }
        } else {
            chessApiError('invalid_game_action', 'Choose a valid online game action.', 422);
        }
        $database->commit();
        return chessGameplayReadState($database, $publicId, $userId);
    } catch (Throwable $error) {
        try {
            $database->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }
}

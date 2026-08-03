<?php
declare(strict_types=1);

const CHESS_UNTOUCHED_HANDOFF_STALE_SECONDS = 300;

function chessRoomRequirePermanentAccount(?array $player): void
{
    if ($player === null || (int) ($_SESSION['chess_user_id'] ?? 0) < 1) {
        chessApiError('authentication_required', 'Please open a chess player session first.', 401);
    }

    if (($player['accountType'] ?? 'guest') === 'guest') {
        chessApiError(
            'permanent_account_required',
            'Connect Google or Facebook before creating or joining an online table.',
            403
        );
    }
}

function chessRoomNormalizeName(mixed $value): string
{
    $name = is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : '';
    $length = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
    if ($length < 3 || $length > 60 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
        chessApiError('invalid_room_name', 'Table name must contain 3–60 visible characters.', 422);
    }

    return $name;
}

function chessRoomVisibility(mixed $value): string
{
    $visibility = strtolower(trim((string) $value));
    if ($visibility === '') {
        return 'public';
    }
    if (!in_array($visibility, ['public', 'private'], true)) {
        chessApiError('invalid_visibility', 'Choose a public or private table.', 422);
    }

    return $visibility;
}

function chessRoomInteger(mixed $value, int $minimum, int $maximum, string $code, string $message): int
{
    if (is_int($value)) {
        $number = $value;
    } elseif (is_string($value) && preg_match('/\A\d+\z/', trim($value))) {
        $number = (int) trim($value);
    } elseif (is_float($value) && floor($value) === $value) {
        $number = (int) $value;
    } else {
        chessApiError($code, $message, 422);
    }

    if ($number < $minimum || $number > $maximum) {
        chessApiError($code, $message, 422);
    }

    return $number;
}

function chessRoomBoolean(mixed $value, bool $default = true): bool
{
    if ($value === null) {
        return $default;
    }
    if (is_bool($value)) {
        return $value;
    }
    if ($value === 1 || $value === '1' || $value === 'true') {
        return true;
    }
    if ($value === 0 || $value === '0' || $value === 'false') {
        return false;
    }

    chessApiError('invalid_boolean', 'A table setting contains an invalid true/false value.', 422);
}

function chessRoomAccessCode(mixed $value, bool $required): string
{
    $code = is_string($value) ? trim($value) : '';
    if (!$required && $code === '') {
        return '';
    }

    $length = strlen($code);
    if ($length < 4 || $length > 32 || preg_match('/[\x00-\x20\x7F]/', $code)) {
        chessApiError(
            'invalid_access_code',
            'Private table code must contain 4–32 characters without spaces.',
            422
        );
    }

    return $code;
}

function chessRoomValidatePublicId(mixed $value): string
{
    $publicId = strtolower(trim((string) $value));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $publicId)) {
        chessApiError('invalid_room_id', 'The table identifier is invalid.', 422);
    }

    return $publicId;
}

function chessRoomSerialize(array $row): array
{
    return [
        'id' => (string) $row['public_id'],
        'name' => (string) $row['room_name'],
        'visibility' => (string) $row['visibility'],
        'requiresAccessCode' => (string) $row['visibility'] === 'private',
        'entryCoins' => (int) $row['entry_coins'],
        'baseMinutes' => (int) $row['base_minutes'],
        'incrementSeconds' => (int) $row['increment_seconds'],
        'allowSpectators' => (bool) $row['allow_spectators'],
        'status' => (string) $row['status'],
        'createdAt' => (string) $row['created_at'],
        'creator' => [
            'id' => (string) $row['creator_public_id'],
            'displayName' => (string) $row['creator_display_name'],
            'rating' => (int) $row['creator_rating'],
            'avatarUrl' => (string) ($row['creator_avatar_url'] ?? ''),
        ],
    ];
}

function chessRoomFind(mysqli $database, string $publicId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT r.*, u.public_id AS creator_public_id, u.display_name AS creator_display_name, '
        . 'u.rating AS creator_rating, u.avatar_url AS creator_avatar_url, '
        . 'u.account_type AS creator_account_type, u.status AS creator_status '
        . 'FROM chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by '
        . 'WHERE r.public_id = ? LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $database->prepare($sql);
    $statement->bind_param('s', $publicId);
    $statement->execute();
    $room = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();

    return $room;
}

/**
 * Release countdown-created games that never received a legal move.
 *
 * This function is intentionally called from inside the caller's transaction.
 * A player starting another table is treated as abandoning an untouched handoff
 * match. Any held stake is returned to both players exactly once.
 */
function chessRoomUserHasOpenGame(mysqli $database, int $userId): bool
{
    $statement = $database->prepare(
        'SELECT g.id, g.public_id, g.room_id, g.white_user_id, g.black_user_id, '
        . 'g.status, g.current_fen, g.started_at, '
        . 'EXISTS(SELECT 1 FROM chess_moves m WHERE m.game_id = g.id LIMIT 1) AS has_moves '
        . "FROM chess_games g WHERE g.status IN ('waiting','active') "
        . 'AND (g.white_user_id = ? OR g.black_user_id = ?) ORDER BY g.id FOR UPDATE'
    );
    $statement->bind_param('ii', $userId, $userId);
    $statement->execute();
    $result = $statement->get_result();
    $games = [];
    while ($row = $result->fetch_assoc()) {
        $games[] = $row;
    }
    $statement->close();

    $hasOpenGame = false;
    foreach ($games as $game) {
        $startedAt = strtotime((string) ($game['started_at'] ?? '') . ' UTC');
        $ageSeconds = $startedAt === false ? 0 : max(0, time() - $startedAt);
        $isStaleUntouchedHandoff = (string) $game['status'] === 'active'
            && (string) $game['current_fen'] === 'start'
            && (int) $game['has_moves'] === 0
            && $ageSeconds >= CHESS_UNTOUCHED_HANDOFF_STALE_SECONDS;
        if (!$isStaleUntouchedHandoff) {
            // A newly created zero-move game is now a real playable match. Keep it
            // open and let Quick Play return the player to its live board. Only
            // legacy/abandoned handoffs older than the grace period are refunded.
            $hasOpenGame = true;
            continue;
        }

        $gameId = (int) $game['id'];
        $gamePublicId = (string) $game['public_id'];
        $roomId = (int) ($game['room_id'] ?? 0);
        $whiteUserId = (int) $game['white_user_id'];
        $blackUserId = (int) $game['black_user_id'];

        $escrow = $database->prepare(
            'SELECT stake_per_player, status FROM chess_game_coin_escrows WHERE game_id = ? LIMIT 1 FOR UPDATE'
        );
        $escrow->bind_param('i', $gameId);
        $escrow->execute();
        $escrowRow = $escrow->get_result()->fetch_assoc() ?: null;
        $escrow->close();

        if ($escrowRow !== null && (string) $escrowRow['status'] === 'held') {
            $stake = (int) $escrowRow['stake_per_player'];
            if ($stake > 0) {
                $balances = chessRoomBalancesForUpdate($database, $whiteUserId, $blackUserId);
                foreach ([$whiteUserId, $blackUserId] as $playerId) {
                    $newBalance = (int) ($balances[$playerId] ?? 0) + $stake;
                    $wallet = $database->prepare(
                        'UPDATE chess_coin_accounts SET balance = ? WHERE user_id = ?'
                    );
                    $wallet->bind_param('ii', $newBalance, $playerId);
                    $wallet->execute();
                    $wallet->close();

                    $reference = 'friend-refund:' . $gamePublicId . ':' . $playerId;
                    $note = 'Unplayed Play With Friend match refunded';
                    $refund = $database->prepare(
                        "INSERT INTO chess_coin_transactions "
                        . '(user_id, game_id, transaction_type, amount, balance_after, reference_key, notes) '
                        . "VALUES (?, ?, 'game_refund', ?, ?, ?, ?)"
                    );
                    $refund->bind_param(
                        'iiiiss',
                        $playerId,
                        $gameId,
                        $stake,
                        $newBalance,
                        $reference,
                        $note
                    );
                    $refund->execute();
                    $refund->close();
                }
            }

            $releaseEscrow = $database->prepare(
                "UPDATE chess_game_coin_escrows SET status = 'refunded', settled_at = UTC_TIMESTAMP() "
                . "WHERE game_id = ? AND status = 'held'"
            );
            $releaseEscrow->bind_param('i', $gameId);
            $releaseEscrow->execute();
            $releaseEscrow->close();
        }

        $abandon = $database->prepare(
            "UPDATE chess_games SET status = 'abandoned', result = 'none', "
            . "termination = 'unplayed_cancelled', ended_at = UTC_TIMESTAMP() "
            . "WHERE id = ? AND status = 'active'"
        );
        $abandon->bind_param('i', $gameId);
        $abandon->execute();
        $abandon->close();

        if ($roomId > 0) {
            $closeRoom = $database->prepare(
                "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
                . 'updated_at = UTC_TIMESTAMP() WHERE id = ?'
            );
            $closeRoom->bind_param('i', $roomId);
            $closeRoom->execute();
            $closeRoom->close();
        }
    }

    return $hasOpenGame;
}

function chessRoomBalancesForUpdate(mysqli $database, int $firstUserId, int $secondUserId): array
{
    $low = min($firstUserId, $secondUserId);
    $high = max($firstUserId, $secondUserId);
    $statement = $database->prepare(
        'SELECT user_id, balance FROM chess_coin_accounts WHERE user_id IN (?, ?) ORDER BY user_id FOR UPDATE'
    );
    $statement->bind_param('ii', $low, $high);
    $statement->execute();
    $result = $statement->get_result();
    $balances = [$firstUserId => 0, $secondUserId => 0];
    while ($row = $result->fetch_assoc()) {
        $balances[(int) $row['user_id']] = (int) $row['balance'];
    }
    $statement->close();

    return $balances;
}

function chessRoomRateLimit(string $action, int $seconds): void
{
    $key = 'chess_room_action_' . preg_replace('/[^a-z0-9_]/', '', strtolower($action));
    $last = (int) ($_SESSION[$key] ?? 0);
    if ($last > 0 && (time() - $last) < $seconds) {
        chessApiError('rate_limited', 'Please wait a moment before trying again.', 429);
    }
    $_SESSION[$key] = time();
}

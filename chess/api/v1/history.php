<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    chessApiRequireMethod('GET');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($player === null || $userId < 1 || ($player['accountType'] ?? 'guest') === 'guest') {
        chessApiError('permanent_account_required', 'Connect Facebook or Google to view match history.', 403);
    }

    $dateFrom = trim((string) ($_GET['from'] ?? ''));
    $dateTo = trim((string) ($_GET['to'] ?? ''));
    $resultFilter = strtolower(trim((string) ($_GET['result'] ?? 'all')));
    $opponent = trim((string) ($_GET['opponent'] ?? ''));
    $page = max(1, min(10000, (int) ($_GET['page'] ?? 1)));
    $limit = 15;

    foreach (['from' => $dateFrom, 'to' => $dateTo] as $field => $date) {
        $parsedDate = $date === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date !== '' && (
            $parsedDate === false
            || $parsedDate->format('Y-m-d') !== $date
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        )) {
            chessApiError('invalid_date', 'Please provide a valid history ' . $field . ' date.', 422);
        }
    }
    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        chessApiError('invalid_date_range', 'The start date cannot be after the end date.', 422);
    }
    if (!in_array($resultFilter, ['all', 'win', 'draw', 'loss'], true)) {
        chessApiError('invalid_result_filter', 'Please select a valid match result.', 422);
    }
    if ((function_exists('mb_strlen') ? mb_strlen($opponent) : strlen($opponent)) > 80) {
        chessApiError('invalid_opponent', 'Opponent search is too long.', 422);
    }

    $outcomeSql = "CASE WHEN g.result = 'draw' THEN 'draw' "
        . "WHEN (g.white_user_id = ? AND g.result = 'white_win') OR (g.black_user_id = ? AND g.result = 'black_win') THEN 'win' "
        . "ELSE 'loss' END";
    $where = [
        '(g.white_user_id = ? OR g.black_user_id = ?)',
        "g.status IN ('completed', 'abandoned')",
        "g.result <> 'none'",
    ];
    $params = [$userId, $userId, $userId, $userId, $userId];
    if ($dateFrom !== '') {
        $where[] = 'DATE(COALESCE(g.ended_at, g.updated_at)) >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where[] = 'DATE(COALESCE(g.ended_at, g.updated_at)) <= ?';
        $params[] = $dateTo;
    }
    if ($opponent !== '') {
        $where[] = 'o.display_name LIKE CONCAT(\'%\', ?, \'%\')';
        $params[] = $opponent;
    }

    $sql = 'SELECT g.public_id, o.display_name AS opponent_name, o.avatar_url AS opponent_avatar_url, '
        . 'g.result, g.termination, g.coin_stake, g.base_minutes, g.increment_seconds, g.pgn, '
        . 'COALESCE(g.ended_at, g.updated_at) AS played_at, '
        . 'TIMESTAMPDIFF(SECOND, g.started_at, COALESCE(g.ended_at, g.updated_at)) AS duration_seconds, '
        . '(SELECT COUNT(*) FROM chess_moves m WHERE m.game_id = g.id) AS move_count, '
        . $outcomeSql . ' AS outcome '
        . 'FROM chess_games g '
        . 'INNER JOIN chess_users o ON o.id = IF(g.white_user_id = ?, g.black_user_id, g.white_user_id) '
        . 'WHERE ' . implode(' AND ', $where);
    if ($resultFilter !== 'all') {
        $sql .= ' HAVING outcome = ?';
        $params[] = $resultFilter;
    }
    $offset = ($page - 1) * $limit;
    $sql .= ' ORDER BY COALESCE(g.ended_at, g.updated_at) DESC LIMIT ' . ($limit + 1) . ' OFFSET ' . $offset;

    $statement = $chessDb->prepare($sql);
    $statement->execute($params);
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();

    $hasMore = count($rows) > $limit;
    if ($hasMore) {
        array_pop($rows);
    }
    $matches = array_map(static function (array $row): array {
        return [
            'id' => (string) $row['public_id'],
            'opponentName' => (string) $row['opponent_name'],
            'opponentAvatarUrl' => (string) ($row['opponent_avatar_url'] ?? ''),
            'outcome' => (string) $row['outcome'],
            'result' => (string) $row['result'],
            'termination' => (string) ($row['termination'] ?? ''),
            'coinStake' => (int) $row['coin_stake'],
            'baseMinutes' => (int) $row['base_minutes'],
            'incrementSeconds' => (int) $row['increment_seconds'],
            'playedAt' => (string) $row['played_at'],
            'durationSeconds' => max(0, (int) ($row['duration_seconds'] ?? 0)),
            'moveCount' => (int) $row['move_count'],
            'pgn' => (string) ($row['pgn'] ?? ''),
        ];
    }, $rows);

    chessApiSuccess(['matches' => $matches, 'page' => $page, 'hasMore' => $hasMore]);
} catch (Throwable $error) {
    error_log('[NN Chess History][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'Match history is temporarily unavailable.', 503);
}

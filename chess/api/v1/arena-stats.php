<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';

    chessApiRequireMethod('GET');

    $onlineResult = $chessDb->query(
        "SELECT COUNT(*) AS total FROM chess_users "
        . "WHERE status = 'active' AND last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 120 SECOND)"
    );
    $online = (int) ($onlineResult->fetch_assoc()['total'] ?? 0);

    $playingResult = $chessDb->query(
        "SELECT COUNT(DISTINCT player_id) AS total FROM ("
        . "SELECT white_user_id AS player_id FROM chess_games WHERE status = 'active' "
        . "UNION ALL "
        . "SELECT black_user_id AS player_id FROM chess_games WHERE status = 'active'"
        . ") active_players WHERE player_id IS NOT NULL"
    );
    $playing = (int) ($playingResult->fetch_assoc()['total'] ?? 0);

    $waitingResult = $chessDb->query(
        "SELECT COUNT(DISTINCT created_by) AS total FROM chess_rooms WHERE status = 'waiting'"
    );
    $waiting = (int) ($waitingResult->fetch_assoc()['total'] ?? 0);

    $tablesResult = $chessDb->query(
        "SELECT COUNT(*) AS total FROM chess_games WHERE status = 'active'"
    );
    $tables = (int) ($tablesResult->fetch_assoc()['total'] ?? 0);

    $players = [];
    $playersResult = $chessDb->query(
        "SELECT u.public_id, u.display_name, u.rating, u.avatar_url, u.account_type, "
        . "EXISTS(SELECT 1 FROM chess_games g WHERE g.status = 'active' "
        . "AND (g.white_user_id = u.id OR g.black_user_id = u.id)) AS is_playing, "
        . "EXISTS(SELECT 1 FROM chess_rooms r WHERE r.status = 'waiting' AND r.created_by = u.id) AS is_waiting "
        . "FROM chess_users u "
        . "WHERE u.status = 'active' AND u.last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 120 SECOND) "
        . "ORDER BY u.last_seen_at DESC, u.id DESC LIMIT 100"
    );
    while ($row = $playersResult->fetch_assoc()) {
        $state = (int) $row['is_playing'] === 1 ? 'playing' : ((int) $row['is_waiting'] === 1 ? 'waiting' : 'online');
        $players[] = [
            'id' => (string) $row['public_id'],
            'name' => (string) $row['display_name'],
            'rating' => (int) $row['rating'],
            'avatar' => (string) ($row['avatar_url'] ?? ''),
            'type' => (string) ($row['account_type'] ?? ''),
            'state' => $state,
        ];
    }

    chessApiSuccess([
        'online' => $online,
        'playing' => $playing,
        'waiting' => $waiting,
        'tables' => $tables,
        'players' => $players,
        'serverTime' => gmdate(DATE_ATOM),
    ]);
} catch (Throwable $error) {
    error_log('[NN Chess Arena Stats][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('arena_stats_unavailable', 'Live arena stats are temporarily unavailable.', 503);
}

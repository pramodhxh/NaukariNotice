<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';

    chessApiRequireMethod('GET');

    $online = 0;
    $playing = 0;
    $waiting = 0;
    $tables = 0;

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

    chessApiSuccess([
        'online' => $online,
        'playing' => $playing,
        'waiting' => $waiting,
        'tables' => $tables,
        'serverTime' => gmdate(DATE_ATOM),
    ]);
} catch (Throwable $error) {
    error_log('[NN Chess Arena Stats][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('arena_stats_unavailable', 'Live arena stats are temporarily unavailable.', 503);
}

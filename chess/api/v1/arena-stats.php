<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';

    chessApiRequireMethod('GET');

    // Keep landing-page live counts aligned with the existing abandoned-handoff rule:
    // a zero-move game older than 5 minutes is not a genuine live table.
    $liveGameCondition = "g.status = 'active' AND ("
        . "g.started_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 300 SECOND) "
        . "OR EXISTS(SELECT 1 FROM chess_moves lm WHERE lm.game_id = g.id LIMIT 1))";

    $onlineResult = $chessDb->query(
        "SELECT COUNT(*) AS total FROM chess_users "
        . "WHERE status = 'active' AND last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 120 SECOND)"
    );
    $online = (int) ($onlineResult->fetch_assoc()['total'] ?? 0);

    $playingResult = $chessDb->query(
        "SELECT COUNT(DISTINCT player_id) AS total FROM ("
        . "SELECT g.white_user_id AS player_id FROM chess_games g WHERE " . $liveGameCondition . " "
        . "UNION ALL "
        . "SELECT g.black_user_id AS player_id FROM chess_games g WHERE " . $liveGameCondition
        . ") active_players WHERE player_id IS NOT NULL"
    );
    $playing = (int) ($playingResult->fetch_assoc()['total'] ?? 0);

    $waitingResult = $chessDb->query(
        "SELECT COUNT(DISTINCT created_by) AS total FROM chess_rooms WHERE status = 'waiting'"
    );
    $waiting = (int) ($waitingResult->fetch_assoc()['total'] ?? 0);

    $tablesResult = $chessDb->query(
        "SELECT COUNT(*) AS total FROM chess_games g WHERE " . $liveGameCondition
    );
    $tables = (int) ($tablesResult->fetch_assoc()['total'] ?? 0);

    $players = [];
    $playersResult = $chessDb->query(
        "SELECT u.public_id, u.display_name, u.rating, u.avatar_url, u.account_type, "
        . "EXISTS(SELECT 1 FROM chess_games g WHERE " . $liveGameCondition . " "
        . "AND (g.white_user_id = u.id OR g.black_user_id = u.id)) AS is_playing, "
        . "EXISTS(SELECT 1 FROM chess_rooms r WHERE r.status = 'waiting' AND r.created_by = u.id) AS is_waiting, "
        . "(SELECT r.public_id FROM chess_rooms r WHERE r.status = 'waiting' AND r.created_by = u.id ORDER BY r.id DESC LIMIT 1) AS waiting_room_id "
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
            'waitingRoomId' => (string) ($row['waiting_room_id'] ?? ''),
        ];
    }

    $liveTables = [];
    $gamesResult = $chessDb->query(
        "SELECT g.public_id, wu.display_name AS white_name, wu.rating AS white_rating, "
        . "bu.display_name AS black_name, bu.rating AS black_rating "
        . "FROM chess_games g "
        . "INNER JOIN chess_users wu ON wu.id = g.white_user_id "
        . "INNER JOIN chess_users bu ON bu.id = g.black_user_id "
        . "WHERE " . $liveGameCondition . " ORDER BY g.started_at DESC, g.id DESC LIMIT 50"
    );
    while ($row = $gamesResult->fetch_assoc()) {
        $liveTables[] = [
            'id' => (string) $row['public_id'],
            'white' => [
                'name' => (string) $row['white_name'],
                'rating' => (int) $row['white_rating'],
            ],
            'black' => [
                'name' => (string) $row['black_name'],
                'rating' => (int) $row['black_rating'],
            ],
        ];
    }

    chessApiSuccess([
        'online' => $online,
        'playing' => $playing,
        'waiting' => $waiting,
        'tables' => $tables,
        'players' => $players,
        'liveTables' => $liveTables,
        'serverTime' => gmdate(DATE_ATOM),
    ]);
} catch (Throwable $error) {
    error_log('[NN Chess Arena Stats][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('arena_stats_unavailable', 'Live arena stats are temporarily unavailable.', 503);
}

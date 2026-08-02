<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';
    require_once dirname(__DIR__, 2) . '/includes/rooms.php';
    require_once dirname(__DIR__, 2) . '/includes/friend-tables.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);

    // Waiting tables use updated_at as an owner heartbeat. The friend lobby
    // refreshes every four seconds, so a table that has not been refreshed for
    // 90 seconds belongs to a closed tab, expired session or disconnected app.
    $staleAfterSeconds = 90;
    $staleCondition = "r.status = 'waiting' AND r.updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL "
        . $staleAfterSeconds . ' SECOND)';

    $lastCleanupAt = (int) ($_SESSION['chess_friend_cleanup_at'] ?? 0);
    if ($method === 'POST' || time() - $lastCleanupAt >= 15) {
        $chessDb->query(
            "UPDATE chess_room_join_requests j INNER JOIN chess_rooms r ON r.id = j.room_id "
            . "SET j.status = 'cancelled', j.resolved_at = COALESCE(j.resolved_at, UTC_TIMESTAMP(3)) "
            . "WHERE j.status = 'countdown' AND " . $staleCondition
        );
        $chessDb->query(
            "UPDATE chess_table_invites i INNER JOIN chess_rooms r ON r.id = i.room_id "
            . "SET i.status = 'cancelled', i.responded_at = COALESCE(i.responded_at, UTC_TIMESTAMP()) "
            . "WHERE i.status IN ('pending','opened') AND " . $staleCondition
        );
        $chessDb->query(
            "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
            . "updated_at = UTC_TIMESTAMP() WHERE status = 'waiting' "
            . "AND updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL " . $staleAfterSeconds . ' SECOND)'
        );
        $_SESSION['chess_friend_cleanup_at'] = time();
    }

    if ($method === 'GET') {
        if ($userId > 0) {
            $heartbeat = $chessDb->prepare(
                "UPDATE chess_rooms SET updated_at = UTC_TIMESTAMP() "
                . "WHERE created_by = ? AND status = 'waiting'"
            );
            $heartbeat->bind_param('i', $userId);
            $heartbeat->execute();
            $heartbeat->close();

            $lastSeen = $chessDb->prepare('UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() WHERE id = ?');
            $lastSeen->bind_param('i', $userId);
            $lastSeen->execute();
            $lastSeen->close();
        }

        $lobbies = chessFriendLobbies();
        $lobbySummary = [];
        foreach ($lobbies as $key => $lobby) {
            $lobbySummary[$key] = [
                'key' => $key,
                'name' => $lobby['name'],
                'icon' => $lobby['icon'],
                'openTables' => 0,
                'waitingPlayers' => 0,
            ];
        }

        $summary = $chessDb->query(
            "SELECT lobby_key, COUNT(*) AS open_tables, COUNT(DISTINCT created_by) AS waiting_players "
            . "FROM chess_rooms WHERE status = 'waiting' GROUP BY lobby_key"
        );
        while ($row = $summary->fetch_assoc()) {
            $key = (string) $row['lobby_key'];
            if (isset($lobbySummary[$key])) {
                $lobbySummary[$key]['openTables'] = (int) $row['open_tables'];
                $lobbySummary[$key]['waitingPlayers'] = (int) $row['waiting_players'];
            }
        }

        $rooms = [];
        $requestedLobby = trim((string) ($_GET['lobby'] ?? ''));
        if ($requestedLobby !== '') {
            $lobbyKey = chessFriendLobbyKey($requestedLobby);
            $limit = chessRoomInteger(
                $_GET['limit'] ?? 50,
                1,
                100,
                'invalid_limit',
                'Limit must be between 1 and 100.'
            );
            $statement = $chessDb->prepare(
                "SELECT r.*, u.public_id AS owner_public_id, u.display_name AS owner_display_name, "
                . 'u.rating AS owner_rating, u.avatar_url AS owner_avatar_url '
                . 'FROM chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by '
                . "WHERE r.lobby_key = ? AND r.status = 'waiting' AND u.status = 'active' "
                . 'ORDER BY (r.created_by = ?) DESC, r.created_at DESC LIMIT ?'
            );
            $statement->bind_param('sii', $lobbyKey, $userId, $limit);
            $statement->execute();
            $result = $statement->get_result();
            while ($row = $result->fetch_assoc()) {
                $rooms[] = chessFriendTableSerialize($row, $userId);
            }
            $statement->close();
        }

        chessApiSuccess([
            'lobbies' => array_values($lobbySummary),
            'rooms' => $rooms,
            'serverTime' => gmdate(DATE_ATOM),
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    chessRoomRequirePermanentAccount($player);
    chessRoomRateLimit('friend_create', 2);
    if ($userId < 1) {
        chessApiError('authentication_required', 'Please sign in before creating a table.', 401);
    }

    $payload = chessApiJsonBody();
    $visibility = chessFriendTableVisibility($payload['visibility'] ?? 'public');
    $lobbyKey = chessFriendLobbyKey($payload['lobby'] ?? 'awadh');
    $entryCoins = chessRoomInteger(
        $payload['entryCoins'] ?? 250,
        0,
        1000000000,
        'invalid_entry_coins',
        'Bet must be between 0 and 1,000,000,000 coins.'
    );
    $baseMinutes = chessRoomInteger(
        $payload['baseMinutes'] ?? 10,
        1,
        60,
        'invalid_base_minutes',
        'Duration must be between 1 and 60 minutes.'
    );
    $moveTimeSeconds = chessRoomInteger(
        $payload['moveTimeSeconds'] ?? 90,
        0,
        120,
        'invalid_move_time',
        'Move time must be Off or between 30 and 120 seconds.'
    );
    if ($moveTimeSeconds !== 0 && !in_array($moveTimeSeconds, [30, 60, 90, 120], true)) {
        chessApiError('invalid_move_time', 'Choose Off, 30, 60, 90 or 120 seconds.', 422);
    }
    $incrementSeconds = chessRoomInteger(
        $payload['incrementSeconds'] ?? 0,
        0,
        10,
        'invalid_increment',
        'Progressive time must be between 0 and 10 seconds.'
    );
    if (!in_array($incrementSeconds, [0, 1, 2, 3, 5, 10], true)) {
        chessApiError('invalid_increment', 'Choose 0, 1, 2, 3, 5 or 10 seconds.', 422);
    }
    $allowVisitors = chessRoomBoolean($payload['allowVisitors'] ?? true, true);
    $allowChat = chessRoomBoolean($payload['allowChat'] ?? true, true);

    $chessDb->begin_transaction();
    try {
        if (chessRoomUserHasOpenGame($chessDb, $userId)) {
            chessApiError('active_game_exists', 'Finish your current online game first.', 409);
        }

        $existing = $chessDb->prepare(
            "SELECT id, public_id, lobby_key FROM chess_rooms WHERE created_by = ? AND status = 'waiting' "
            . 'ORDER BY id DESC LIMIT 1 FOR UPDATE'
        );
        $existing->bind_param('i', $userId);
        $existing->execute();
        $existingRoom = $existing->get_result()->fetch_assoc() ?: null;
        $existing->close();
        $existingRoomId = (int) ($existingRoom['id'] ?? 0);

        if ($existingRoomId > 0) {
            $joining = $chessDb->prepare(
                "SELECT 1 FROM chess_room_join_requests "
                . "WHERE room_id = ? AND status = 'countdown' LIMIT 1 FOR UPDATE"
            );
            $joining->bind_param('i', $existingRoomId);
            $joining->execute();
            $joinInProgress = $joining->get_result()->fetch_row() !== null;
            $joining->close();
            if ($joinInProgress) {
                chessApiError(
                    'join_in_progress',
                    'An opponent is joining this table. Finish or reject the countdown before changing it.',
                    409
                );
            }
        }

        $capacity = $chessDb->prepare(
            "SELECT COUNT(*) AS total FROM chess_rooms "
            . "WHERE lobby_key = ? AND status = 'waiting' AND id <> ? FOR UPDATE"
        );
        $capacity->bind_param('si', $lobbyKey, $existingRoomId);
        $capacity->execute();
        $capacityCount = (int) ($capacity->get_result()->fetch_assoc()['total'] ?? 0);
        $capacity->close();
        if ($capacityCount >= 50) {
            chessApiError('lobby_full', 'This lobby is currently full. Please choose another lobby.', 409);
        }

        $wallet = $chessDb->prepare('SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE');
        $wallet->bind_param('i', $userId);
        $wallet->execute();
        $balance = (int) ($wallet->get_result()->fetch_assoc()['balance'] ?? 0);
        $wallet->close();
        if ($balance < $entryCoins) {
            chessApiError(
                'insufficient_coins',
                'Your coin balance is lower than this table bet.',
                409,
                ['balance' => $balance, 'required' => $entryCoins]
            );
        }

        $displayName = trim((string) ($player['displayName'] ?? 'Player'));
        $roomName = substr($displayName, 0, 48) . "'s Table";
        $tableCode = $visibility === 'private' ? chessFriendTableCode($chessDb) : null;
        $codeHash = $tableCode === null ? null : password_hash($tableCode, PASSWORD_DEFAULT);
        $visitors = $allowVisitors ? 1 : 0;
        $chat = $allowChat ? 1 : 0;
        $created = $existingRoomId < 1;

        if ($created) {
            $publicId = chessUuidV4();
            $insert = $chessDb->prepare(
                'INSERT INTO chess_rooms '
                . '(public_id, created_by, room_name, lobby_key, visibility, access_code_hash, table_code, '
                . 'entry_coins, base_minutes, increment_seconds, move_time_seconds, allow_spectators, allow_chat) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->bind_param(
                'sisssssiiiiii',
                $publicId,
                $userId,
                $roomName,
                $lobbyKey,
                $visibility,
                $codeHash,
                $tableCode,
                $entryCoins,
                $baseMinutes,
                $incrementSeconds,
                $moveTimeSeconds,
                $visitors,
                $chat
            );
            $insert->execute();
            $insert->close();
        } else {
            $publicId = (string) $existingRoom['public_id'];
            $update = $chessDb->prepare(
                'UPDATE chess_rooms SET room_name = ?, lobby_key = ?, visibility = ?, access_code_hash = ?, '
                . 'table_code = ?, entry_coins = ?, base_minutes = ?, increment_seconds = ?, '
                . 'move_time_seconds = ?, allow_spectators = ?, allow_chat = ?, updated_at = CURRENT_TIMESTAMP '
                . "WHERE id = ? AND status = 'waiting'"
            );
            $update->bind_param(
                'sssssiiiiiii',
                $roomName,
                $lobbyKey,
                $visibility,
                $codeHash,
                $tableCode,
                $entryCoins,
                $baseMinutes,
                $incrementSeconds,
                $moveTimeSeconds,
                $visitors,
                $chat,
                $existingRoomId
            );
            $update->execute();
            $update->close();

            $cancelInvites = $chessDb->prepare(
                "UPDATE chess_table_invites SET status = 'cancelled', "
                . 'responded_at = COALESCE(responded_at, UTC_TIMESTAMP()) '
                . "WHERE room_id = ? AND status IN ('pending','opened')"
            );
            $cancelInvites->bind_param('i', $existingRoomId);
            $cancelInvites->execute();
            $cancelInvites->close();
        }

        $room = chessFriendTableFind($chessDb, $publicId);
        $chessDb->commit();
    } catch (Throwable $error) {
        try {
            $chessDb->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }

    if ($room === null) {
        throw new RuntimeException('The created friend table could not be loaded.');
    }

    chessApiSuccess([
        'room' => chessFriendTableSerialize($room, $userId),
        'created' => $created,
        'csrfToken' => chessApiCsrfToken(),
    ], $created ? 201 : 200);
} catch (Throwable $error) {
    error_log('[NN Chess Friend Tables][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The Play With Friend table service is temporarily unavailable.', 503);
}

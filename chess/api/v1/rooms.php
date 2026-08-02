<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';
    require_once dirname(__DIR__, 2) . '/includes/rooms.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);

    if ($method === 'GET') {
        $limit = chessRoomInteger($_GET['limit'] ?? 20, 1, 50, 'invalid_limit', 'Limit must be between 1 and 50.');
        $rooms = [];

        if ($userId > 0) {
            $statement = $chessDb->prepare(
                "SELECT r.*, u.public_id AS creator_public_id, u.display_name AS creator_display_name, "
                . 'u.rating AS creator_rating, u.avatar_url AS creator_avatar_url '
                . 'FROM chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by '
                . "WHERE r.status = 'waiting' AND u.status = 'active' "
                . "AND (r.visibility = 'public' OR r.created_by = ?) "
                . 'ORDER BY (r.created_by = ?) DESC, r.created_at DESC LIMIT ?'
            );
            $statement->bind_param('iii', $userId, $userId, $limit);
        } else {
            $statement = $chessDb->prepare(
                "SELECT r.*, u.public_id AS creator_public_id, u.display_name AS creator_display_name, "
                . 'u.rating AS creator_rating, u.avatar_url AS creator_avatar_url '
                . 'FROM chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by '
                . "WHERE r.status = 'waiting' AND r.visibility = 'public' AND u.status = 'active' "
                . 'ORDER BY r.created_at DESC LIMIT ?'
            );
            $statement->bind_param('i', $limit);
        }

        $statement->execute();
        $result = $statement->get_result();
        while ($row = $result->fetch_assoc()) {
            $room = chessRoomSerialize($row);
            $room['isMine'] = $userId > 0 && (int) $row['created_by'] === $userId;
            $rooms[] = $room;
        }
        $statement->close();

        chessApiSuccess([
            'rooms' => $rooms,
            'csrfToken' => chessApiCsrfToken(),
            'serverTime' => gmdate(DATE_ATOM),
        ]);
    }

    chessApiRequireCsrf();
    chessRoomRequirePermanentAccount($player);
    chessRoomRateLimit('create', 2);

    $payload = chessApiJsonBody();
    $roomName = chessRoomNormalizeName($payload['name'] ?? '');
    $visibility = chessRoomVisibility($payload['visibility'] ?? 'public');
    $entryCoins = chessRoomInteger(
        $payload['entryCoins'] ?? 0,
        0,
        1000000,
        'invalid_entry_coins',
        'Entry coins must be between 0 and 1,000,000.'
    );
    $baseMinutes = chessRoomInteger(
        $payload['baseMinutes'] ?? 10,
        1,
        180,
        'invalid_base_minutes',
        'Game time must be between 1 and 180 minutes.'
    );
    $incrementSeconds = chessRoomInteger(
        $payload['incrementSeconds'] ?? 0,
        0,
        60,
        'invalid_increment',
        'Increment must be between 0 and 60 seconds.'
    );
    $allowSpectators = chessRoomBoolean($payload['allowSpectators'] ?? true);
    $accessCode = chessRoomAccessCode($payload['accessCode'] ?? '', $visibility === 'private');
    $accessCodeHash = $accessCode === '' ? null : password_hash($accessCode, PASSWORD_DEFAULT);

    if ($userId < 1) {
        chessApiError('authentication_required', 'Please sign in before creating a table.', 401);
    }

    $room = null;
    $chessDb->begin_transaction();
    try {
        $userLock = $chessDb->prepare('SELECT id FROM chess_users WHERE id = ? AND status = \'active\' FOR UPDATE');
        $userLock->bind_param('i', $userId);
        $userLock->execute();
        $userAvailable = $userLock->get_result()->fetch_row() !== null;
        $userLock->close();
        if (!$userAvailable) {
            $chessDb->rollback();
            chessApiError('player_unavailable', 'Your chess player account is not available.', 409);
        }

        if (chessRoomUserHasOpenGame($chessDb, $userId)) {
            $chessDb->rollback();
            chessApiError('active_game_exists', 'Finish or leave your current online game first.', 409);
        }

        $existing = $chessDb->prepare(
            "SELECT public_id FROM chess_rooms WHERE created_by = ? AND status = 'waiting' "
            . 'ORDER BY id DESC LIMIT 1 FOR UPDATE'
        );
        $existing->bind_param('i', $userId);
        $existing->execute();
        $existingRoom = $existing->get_result()->fetch_assoc();
        $existing->close();
        if ($existingRoom) {
            $chessDb->rollback();
            chessApiError(
                'waiting_room_exists',
                'You already have an open table. Close it before creating another.',
                409,
                ['roomId' => (string) $existingRoom['public_id']]
            );
        }

        $balanceStatement = $chessDb->prepare(
            'SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE'
        );
        $balanceStatement->bind_param('i', $userId);
        $balanceStatement->execute();
        $balanceRow = $balanceStatement->get_result()->fetch_assoc();
        $balanceStatement->close();
        $balance = (int) ($balanceRow['balance'] ?? 0);
        if ($balance < $entryCoins) {
            $chessDb->rollback();
            chessApiError(
                'insufficient_coins',
                'Your coin balance is lower than this table entry amount.',
                409,
                ['balance' => $balance, 'required' => $entryCoins]
            );
        }

        $publicId = chessUuidV4();
        $spectators = $allowSpectators ? 1 : 0;
        $insert = $chessDb->prepare(
            'INSERT INTO chess_rooms '
            . '(public_id, created_by, room_name, visibility, access_code_hash, entry_coins, '
            . 'base_minutes, increment_seconds, allow_spectators) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->bind_param(
            'sisssiiii',
            $publicId,
            $userId,
            $roomName,
            $visibility,
            $accessCodeHash,
            $entryCoins,
            $baseMinutes,
            $incrementSeconds,
            $spectators
        );
        $insert->execute();
        $insert->close();

        $room = chessRoomFind($chessDb, $publicId);
        $chessDb->commit();
    } catch (Throwable $error) {
        try {
            $chessDb->rollback();
        } catch (Throwable) {
            // Preserve the original database exception.
        }
        throw $error;
    }

    if ($room === null) {
        throw new RuntimeException('The created chess room could not be loaded.');
    }

    $responseRoom = chessRoomSerialize($room);
    $responseRoom['isMine'] = true;
    chessApiSuccess([
        'room' => $responseRoom,
        'csrfToken' => chessApiCsrfToken(),
    ], 201);
} catch (Throwable $error) {
    error_log('[NN Chess Rooms][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The online table service is temporarily unavailable.', 503);
}

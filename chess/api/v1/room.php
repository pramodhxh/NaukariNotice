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
        $publicId = chessRoomValidatePublicId($_GET['id'] ?? '');
        $room = chessRoomFind($chessDb, $publicId);
        if ($room === null) {
            chessApiError('room_not_found', 'This online table does not exist.', 404);
        }
        if ((string) $room['visibility'] === 'private' && (int) $room['created_by'] !== $userId) {
            chessApiError('private_room', 'An invitation and table code are required for this private table.', 403);
        }

        $responseRoom = chessRoomSerialize($room);
        $responseRoom['isMine'] = $userId > 0 && (int) $room['created_by'] === $userId;
        chessApiSuccess([
            'room' => $responseRoom,
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    chessRoomRequirePermanentAccount($player);
    chessRoomRateLimit('room', 1);

    $payload = chessApiJsonBody();
    $publicId = chessRoomValidatePublicId($payload['roomId'] ?? '');
    $action = strtolower(trim((string) ($payload['action'] ?? 'join')));
    if (!in_array($action, ['join', 'close'], true)) {
        chessApiError('invalid_room_action', 'Choose a valid online table action.', 422);
    }

    if ($userId < 1) {
        chessApiError('authentication_required', 'Please sign in before using an online table.', 401);
    }

    $accessCode = '';
    if ($action === 'join' && isset($payload['accessCode'])) {
        $accessCode = trim((string) $payload['accessCode']);
    }

    $chessDb->begin_transaction();
    try {
        $room = chessRoomFind($chessDb, $publicId, true);
        if ($room === null) {
            $chessDb->rollback();
            chessApiError('room_not_found', 'This online table does not exist.', 404);
        }

        if ($action === 'close') {
            if ((int) $room['created_by'] !== $userId) {
                $chessDb->rollback();
                chessApiError('room_owner_required', 'Only the table creator can close it.', 403);
            }
            if ((string) $room['status'] !== 'waiting') {
                $chessDb->rollback();
                chessApiError('room_not_waiting', 'This table can no longer be closed from the lobby.', 409);
            }

            $statement = $chessDb->prepare(
                "UPDATE chess_rooms SET status = 'closed', updated_at = UTC_TIMESTAMP() WHERE id = ?"
            );
            $roomId = (int) $room['id'];
            $statement->bind_param('i', $roomId);
            $statement->execute();
            $statement->close();
            $chessDb->commit();

            chessApiSuccess([
                'roomId' => $publicId,
                'status' => 'closed',
                'csrfToken' => chessApiCsrfToken(),
            ]);
        }

        $creatorId = (int) $room['created_by'];
        if ($creatorId === $userId) {
            $chessDb->rollback();
            chessApiError('cannot_join_own_room', 'Wait for another player to join your table.', 409);
        }
        if ((string) $room['status'] !== 'waiting') {
            $chessDb->rollback();
            chessApiError('room_unavailable', 'This table is no longer waiting for a player.', 409);
        }
        if ((string) $room['creator_status'] !== 'active' || (string) $room['creator_account_type'] === 'guest') {
            $chessDb->rollback();
            chessApiError('creator_unavailable', 'The table creator is no longer available.', 409);
        }

        if ((string) $room['visibility'] === 'private') {
            $accessCode = chessRoomAccessCode($accessCode, true);
            $accessCodeHash = (string) ($room['access_code_hash'] ?? '');
            if ($accessCodeHash === '' || !password_verify($accessCode, $accessCodeHash)) {
                $chessDb->rollback();
                chessApiError('invalid_access_code', 'The private table code is incorrect.', 403);
            }
        }

        $lowUserId = min($creatorId, $userId);
        $highUserId = max($creatorId, $userId);
        $usersStatement = $chessDb->prepare(
            'SELECT id, status, account_type FROM chess_users WHERE id IN (?, ?) ORDER BY id FOR UPDATE'
        );
        $usersStatement->bind_param('ii', $lowUserId, $highUserId);
        $usersStatement->execute();
        $usersResult = $usersStatement->get_result();
        $lockedUsers = [];
        while ($lockedUser = $usersResult->fetch_assoc()) {
            $lockedUsers[(int) $lockedUser['id']] = $lockedUser;
        }
        $usersStatement->close();
        if (count($lockedUsers) !== 2
            || ($lockedUsers[$creatorId]['status'] ?? '') !== 'active'
            || ($lockedUsers[$userId]['status'] ?? '') !== 'active'
            || ($lockedUsers[$creatorId]['account_type'] ?? 'guest') === 'guest'
            || ($lockedUsers[$userId]['account_type'] ?? 'guest') === 'guest') {
            $chessDb->rollback();
            chessApiError('player_unavailable', 'Both players need active permanent accounts.', 409);
        }

        $balances = chessRoomBalancesForUpdate($chessDb, $creatorId, $userId);
        $entryCoins = (int) $room['entry_coins'];
        if (($balances[$creatorId] ?? 0) < $entryCoins) {
            $chessDb->rollback();
            chessApiError('creator_insufficient_coins', 'The table creator no longer has enough coins.', 409);
        }
        if (($balances[$userId] ?? 0) < $entryCoins) {
            $chessDb->rollback();
            chessApiError(
                'insufficient_coins',
                'Your coin balance is lower than this table entry amount.',
                409,
                ['balance' => (int) ($balances[$userId] ?? 0), 'required' => $entryCoins]
            );
        }

        if (chessRoomUserHasOpenGame($chessDb, $creatorId) || chessRoomUserHasOpenGame($chessDb, $userId)) {
            $chessDb->rollback();
            chessApiError('active_game_exists', 'One of the players is already in an online game.', 409);
        }

        $hostIsWhite = random_int(0, 1) === 1;
        $whiteUserId = $hostIsWhite ? $creatorId : $userId;
        $blackUserId = $hostIsWhite ? $userId : $creatorId;
        $gamePublicId = chessUuidV4();
        $roomId = (int) $room['id'];
        $baseMinutes = (int) $room['base_minutes'];
        $incrementSeconds = (int) $room['increment_seconds'];
        $clockMs = $baseMinutes * 60 * 1000;

        $gameStatement = $chessDb->prepare(
            "INSERT INTO chess_games "
            . '(public_id, room_id, white_user_id, black_user_id, initial_fen, current_fen, turn, status, '
            . 'base_minutes, increment_seconds, white_time_ms, black_time_ms, coin_stake, started_at) '
            . "VALUES (?, ?, ?, ?, 'start', 'start', 'white', 'active', ?, ?, ?, ?, ?, UTC_TIMESTAMP())"
        );
        $gameStatement->bind_param(
            'siiiiiiii',
            $gamePublicId,
            $roomId,
            $whiteUserId,
            $blackUserId,
            $baseMinutes,
            $incrementSeconds,
            $clockMs,
            $clockMs,
            $entryCoins
        );
        $gameStatement->execute();
        $gameStatement->close();

        $roomStatement = $chessDb->prepare(
            "UPDATE chess_rooms SET status = 'playing', updated_at = UTC_TIMESTAMP() WHERE id = ?"
        );
        $roomStatement->bind_param('i', $roomId);
        $roomStatement->execute();
        $roomStatement->close();

        $closeOwnWaitingRoom = $chessDb->prepare(
            "UPDATE chess_rooms SET status = 'closed', updated_at = UTC_TIMESTAMP() "
            . "WHERE created_by = ? AND status = 'waiting'"
        );
        $closeOwnWaitingRoom->bind_param('i', $userId);
        $closeOwnWaitingRoom->execute();
        $closeOwnWaitingRoom->close();

        $chessDb->commit();
    } catch (Throwable $error) {
        try {
            $chessDb->rollback();
        } catch (Throwable) {
            // Preserve the original database exception.
        }
        throw $error;
    }

    $whitePlayer = $hostIsWhite
        ? [
            'id' => (string) $room['creator_public_id'],
            'displayName' => (string) $room['creator_display_name'],
            'rating' => (int) $room['creator_rating'],
            'avatarUrl' => (string) ($room['creator_avatar_url'] ?? ''),
        ]
        : [
            'id' => (string) $player['id'],
            'displayName' => (string) $player['displayName'],
            'rating' => (int) $player['rating'],
            'avatarUrl' => (string) ($player['avatarUrl'] ?? ''),
        ];
    $blackPlayer = $hostIsWhite
        ? [
            'id' => (string) $player['id'],
            'displayName' => (string) $player['displayName'],
            'rating' => (int) $player['rating'],
            'avatarUrl' => (string) ($player['avatarUrl'] ?? ''),
        ]
        : [
            'id' => (string) $room['creator_public_id'],
            'displayName' => (string) $room['creator_display_name'],
            'rating' => (int) $room['creator_rating'],
            'avatarUrl' => (string) ($room['creator_avatar_url'] ?? ''),
        ];

    chessApiSuccess([
        'game' => [
            'id' => $gamePublicId,
            'roomId' => $publicId,
            'status' => 'active',
            'white' => $whitePlayer,
            'black' => $blackPlayer,
            'baseMinutes' => $baseMinutes,
            'incrementSeconds' => $incrementSeconds,
            'coinStake' => $entryCoins,
            'coinsReserved' => false,
        ],
        'csrfToken' => chessApiCsrfToken(),
    ], 201);
} catch (Throwable $error) {
    error_log('[NN Chess Room][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The online table action is temporarily unavailable.', 503);
}

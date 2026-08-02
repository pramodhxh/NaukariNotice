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

    if ($userId < 1 || $player === null) {
        chessApiError('authentication_required', 'Please sign in to use friend tables.', 401);
    }

    if ($method === 'GET') {
        $requestId = strtolower(trim((string) ($_GET['requestId'] ?? '')));
        $roomId = strtolower(trim((string) ($_GET['roomId'] ?? '')));
        $request = null;
        $room = null;

        if ($requestId !== '') {
            $requestId = chessRoomValidatePublicId($requestId);
            $request = chessFriendRequestWithRoom($chessDb, $requestId);
            if ($request === null) {
                chessApiError('join_request_not_found', 'The match countdown no longer exists.', 404);
            }
            if ($userId !== (int) $request['owner_id'] && $userId !== (int) $request['joiner_id']) {
                chessApiError('join_request_forbidden', 'You are not part of this match countdown.', 403);
            }
            if ((string) $request['status'] === 'countdown') {
                $request = chessFriendFinalizeCountdown($chessDb, $requestId);
            }
            $room = chessFriendTableFind($chessDb, (string) $request['room_public_id']);
        } elseif ($roomId !== '') {
            $roomId = chessRoomValidatePublicId($roomId);
            $room = chessFriendTableFind($chessDb, $roomId);
            if ($room === null) {
                chessApiError('room_not_found', 'This table no longer exists.', 404);
            }
            $active = chessFriendActiveJoinForRoom($chessDb, (int) $room['id']);
            if ($active !== null
                && ($userId === (int) $active['owner_id'] || $userId === (int) $active['joiner_id'])) {
                $request = chessFriendRequestWithRoom($chessDb, (string) $active['public_id']);
                if ($request !== null && (string) $request['status'] === 'countdown') {
                    $request = chessFriendFinalizeCountdown($chessDb, (string) $request['public_id']);
                }
            }
        } else {
            chessApiError('missing_identifier', 'A room or countdown identifier is required.', 422);
        }

        chessApiSuccess([
            'room' => $room === null ? null : chessFriendTableSerialize($room, $userId),
            'joinRequest' => $request === null ? null : chessFriendJoinSerialize($request, $userId),
            'serverTime' => gmdate(DATE_ATOM),
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    chessRoomRequirePermanentAccount($player);
    chessRoomRateLimit('friend_table_action', 1);
    $payload = chessApiJsonBody();
    $action = strtolower(trim((string) ($payload['action'] ?? 'join')));

    if ($action === 'join') {
        $roomPublicId = strtolower(trim((string) ($payload['roomId'] ?? '')));
        $tableCode = trim((string) ($payload['tableCode'] ?? ''));
        if ($roomPublicId === '' && $tableCode === '') {
            chessApiError('missing_table', 'Choose a public table or enter a private table code.', 422);
        }

        $chessDb->begin_transaction();
        try {
            if ($roomPublicId !== '') {
                $roomPublicId = chessRoomValidatePublicId($roomPublicId);
                $room = chessFriendTableFind($chessDb, $roomPublicId, true);
            } else {
                $room = chessFriendTableFindByCode($chessDb, $tableCode, true);
                $roomPublicId = (string) ($room['public_id'] ?? '');
            }
            if ($room === null) {
                chessApiError('room_not_found', 'No waiting private table matches that code.', 404);
            }

            $roomOwnerId = (int) $room['created_by'];
            if ($roomOwnerId === $userId) {
                chessApiError('cannot_join_own_table', 'You cannot join your own table.', 409);
            }
            if ((string) $room['status'] !== 'waiting') {
                chessApiError('table_unavailable', 'This table is no longer waiting for an opponent.', 409);
            }
            if ((string) $room['owner_status'] !== 'active' || (string) $room['owner_account_type'] === 'guest') {
                chessApiError('owner_unavailable', 'The table owner is no longer available.', 409);
            }

            if ((string) $room['visibility'] === 'private') {
                if (!preg_match('/\A\d{6}\z/', $tableCode)) {
                    chessApiError('table_code_required', 'Enter the 6-digit code for this private table.', 422);
                }
                $codeHash = (string) ($room['access_code_hash'] ?? '');
                if ($codeHash === '' || !password_verify($tableCode, $codeHash)) {
                    chessApiError('invalid_table_code', 'The private table code is incorrect.', 403);
                }
            }

            $expire = $chessDb->prepare(
                "UPDATE chess_room_join_requests SET status = 'expired', resolved_at = UTC_TIMESTAMP(3) "
                . "WHERE room_id = ? AND status = 'countdown' AND countdown_ends_at < DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 3 SECOND)"
            );
            $internalRoomId = (int) $room['id'];
            $expire->bind_param('i', $internalRoomId);
            $expire->execute();
            $expire->close();

            $pending = $chessDb->prepare(
                "SELECT public_id FROM chess_room_join_requests WHERE room_id = ? AND status = 'countdown' "
                . 'ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $pending->bind_param('i', $internalRoomId);
            $pending->execute();
            $pendingRow = $pending->get_result()->fetch_assoc();
            $pending->close();
            if ($pendingRow) {
                chessApiError(
                    'table_join_in_progress',
                    'This table is currently processing another player.',
                    409
                );
            }

            if (chessRoomUserHasOpenGame($chessDb, $roomOwnerId) || chessRoomUserHasOpenGame($chessDb, $userId)) {
                chessApiError('active_game_exists', 'One of the players is already in an online game.', 409);
            }

            $balances = chessRoomBalancesForUpdate($chessDb, $roomOwnerId, $userId);
            $stake = (int) $room['entry_coins'];
            if (($balances[$roomOwnerId] ?? 0) < $stake) {
                chessApiError('owner_insufficient_coins', 'The table owner no longer has enough coins.', 409);
            }
            if (($balances[$userId] ?? 0) < $stake) {
                chessApiError(
                    'insufficient_coins',
                    'Your coin balance is lower than this table bet.',
                    409,
                    ['balance' => (int) ($balances[$userId] ?? 0), 'required' => $stake]
                );
            }

            $requestPublicId = chessUuidV4();
            $insert = $chessDb->prepare(
                'INSERT INTO chess_room_join_requests '
                . '(public_id, room_id, owner_id, joiner_id, countdown_started_at, countdown_ends_at) '
                . 'VALUES (?, ?, ?, ?, UTC_TIMESTAMP(3), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 5 SECOND))'
            );
            $insert->bind_param('siii', $requestPublicId, $internalRoomId, $roomOwnerId, $userId);
            $insert->execute();
            $insert->close();

            $request = chessFriendRequestWithRoom($chessDb, $requestPublicId);
            $chessDb->commit();
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }

        if ($request === null) {
            throw new RuntimeException('The join countdown could not be loaded.');
        }

        chessApiSuccess([
            'room' => chessFriendTableSerialize($room, $userId),
            'joinRequest' => chessFriendJoinSerialize($request, $userId),
            'serverTime' => gmdate(DATE_ATOM),
            'csrfToken' => chessApiCsrfToken(),
        ], 201);
    }

    if (in_array($action, ['back', 'reject', 'cancel'], true)) {
        $requestId = chessRoomValidatePublicId($payload['requestId'] ?? '');
        $chessDb->begin_transaction();
        try {
            $request = chessFriendRequestWithRoom($chessDb, $requestId, true);
            if ($request === null) {
                chessApiError('join_request_not_found', 'The match countdown no longer exists.', 404);
            }
            $isOwner = $userId === (int) $request['owner_id'];
            $isJoiner = $userId === (int) $request['joiner_id'];
            if (!$isOwner && !$isJoiner) {
                chessApiError('join_request_forbidden', 'You are not part of this match countdown.', 403);
            }
            if ((string) $request['status'] === 'countdown') {
                $status = $isOwner ? 'rejected' : 'cancelled';
                $update = $chessDb->prepare(
                    'UPDATE chess_room_join_requests SET status = ?, resolved_at = UTC_TIMESTAMP(3) WHERE id = ?'
                );
                $requestInternalId = (int) $request['id'];
                $update->bind_param('si', $status, $requestInternalId);
                $update->execute();
                $update->close();
            }
            $chessDb->commit();
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }

        $updated = chessFriendRequestWithRoom($chessDb, $requestId);
        chessApiSuccess([
            'joinRequest' => $updated === null ? null : chessFriendJoinSerialize($updated, $userId),
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    if ($action === 'close') {
        $roomPublicId = chessRoomValidatePublicId($payload['roomId'] ?? '');
        $chessDb->begin_transaction();
        try {
            $room = chessFriendTableFind($chessDb, $roomPublicId, true);
            if ($room === null) {
                chessApiError('room_not_found', 'This table no longer exists.', 404);
            }
            if ((int) $room['created_by'] !== $userId) {
                chessApiError('table_owner_required', 'Only the table owner can close it.', 403);
            }
            if ((string) $room['status'] !== 'waiting') {
                chessApiError('table_not_waiting', 'This table can no longer be closed from the lobby.', 409);
            }

            $internalRoomId = (int) $room['id'];
            $cancel = $chessDb->prepare(
                "UPDATE chess_room_join_requests SET status = 'rejected', resolved_at = UTC_TIMESTAMP(3) "
                . "WHERE room_id = ? AND status = 'countdown'"
            );
            $cancel->bind_param('i', $internalRoomId);
            $cancel->execute();
            $cancel->close();

            $close = $chessDb->prepare(
                "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
                . 'updated_at = UTC_TIMESTAMP() WHERE id = ?'
            );
            $close->bind_param('i', $internalRoomId);
            $close->execute();
            $close->close();
            $chessDb->commit();
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }

        chessApiSuccess([
            'roomId' => $roomPublicId,
            'status' => 'closed',
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiError('invalid_action', 'Choose a valid friend table action.', 422);
} catch (Throwable $error) {
    error_log('[NN Chess Friend Table][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The friend table action is temporarily unavailable.', 503);
}

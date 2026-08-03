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

    chessApiRequireMethod('POST');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($userId < 1 || $player === null) {
        chessApiError('authentication_required', 'Please sign in before updating player presence.', 401);
    }

    chessApiRequireCsrf();
    $payload = chessApiJsonBody();
    $action = strtolower(trim((string) ($payload['action'] ?? 'away')));
    if ($action !== 'away') {
        chessApiError('invalid_presence_action', 'Choose a valid presence action.', 422);
    }

    $chessDb->begin_transaction();
    try {
        $requests = $chessDb->prepare(
            "SELECT id, room_id, owner_id, joiner_id FROM chess_room_join_requests "
            . "WHERE status = 'countdown' AND (owner_id = ? OR joiner_id = ?) "
            . 'ORDER BY id FOR UPDATE'
        );
        $requests->bind_param('ii', $userId, $userId);
        $requests->execute();
        $result = $requests->get_result();
        $activeRequests = [];
        while ($row = $result->fetch_assoc()) {
            $activeRequests[] = $row;
        }
        $requests->close();

        foreach ($activeRequests as $request) {
            $requestId = (int) $request['id'];
            $roomId = (int) $request['room_id'];
            $isOwner = (int) $request['owner_id'] === $userId;
            $status = $isOwner ? 'failed' : 'cancelled';

            $cancel = $chessDb->prepare(
                'UPDATE chess_room_join_requests SET status = ?, resolved_at = UTC_TIMESTAMP(3) '
                . "WHERE id = ? AND status = 'countdown'"
            );
            $cancel->bind_param('si', $status, $requestId);
            $cancel->execute();
            $cancel->close();

            if ($isOwner) {
                $closeRequestRoom = $chessDb->prepare(
                    "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
                    . "updated_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'waiting'"
                );
                $closeRequestRoom->bind_param('i', $roomId);
                $closeRequestRoom->execute();
                $closeRequestRoom->close();
            }
        }

        $ownedRooms = $chessDb->prepare(
            "SELECT id FROM chess_rooms WHERE created_by = ? AND status = 'waiting' ORDER BY id FOR UPDATE"
        );
        $ownedRooms->bind_param('i', $userId);
        $ownedRooms->execute();
        $ownedResult = $ownedRooms->get_result();
        $roomIds = [];
        while ($row = $ownedResult->fetch_assoc()) {
            $roomIds[] = (int) $row['id'];
        }
        $ownedRooms->close();

        foreach ($roomIds as $roomId) {
            $cancelRequests = $chessDb->prepare(
                "UPDATE chess_room_join_requests SET status = 'failed', resolved_at = UTC_TIMESTAMP(3) "
                . "WHERE room_id = ? AND status = 'countdown'"
            );
            $cancelRequests->bind_param('i', $roomId);
            $cancelRequests->execute();
            $cancelRequests->close();

            $cancelInvites = $chessDb->prepare(
                "UPDATE chess_table_invites SET status = 'cancelled', "
                . 'responded_at = COALESCE(responded_at, UTC_TIMESTAMP()) '
                . "WHERE room_id = ? AND status IN ('pending','opened')"
            );
            $cancelInvites->bind_param('i', $roomId);
            $cancelInvites->execute();
            $cancelInvites->close();
        }

        $closeRooms = $chessDb->prepare(
            "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
            . "updated_at = UTC_TIMESTAMP() WHERE created_by = ? AND status = 'waiting'"
        );
        $closeRooms->bind_param('i', $userId);
        $closeRooms->execute();
        $closedRooms = $closeRooms->affected_rows;
        $closeRooms->close();

        $chessDb->commit();
    } catch (Throwable $error) {
        try {
            $chessDb->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }

    chessApiSuccess([
        'status' => 'away',
        'closedRooms' => $closedRooms,
        'cancelledCountdowns' => count($activeRequests),
        'serverTime' => gmdate(DATE_ATOM),
        'csrfToken' => chessApiCsrfToken(),
    ]);
} catch (Throwable $error) {
    error_log('[NN Chess Presence][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('presence_unavailable', 'Player presence could not be updated.', 503);
}

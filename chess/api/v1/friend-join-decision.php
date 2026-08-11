<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';


const CHESS_FRIEND_DECISION_PENDING_SECONDS = 90;
const CHESS_FRIEND_DECISION_TRANSPORT_SECONDS = 45;
const CHESS_FRIEND_DECISION_UI_SECONDS = 5;

function chessFriendDecisionWindowSeconds(array $request): int
{
    $started = strtotime((string) ($request['countdown_started_at'] ?? '') . ' UTC');
    $ends = strtotime((string) ($request['countdown_ends_at'] ?? '') . ' UTC');
    if ($started === false || $ends === false) {
        return 0;
    }
    return max(0, $ends - $started);
}

function chessFriendDecisionIsPending(array $request): bool
{
    return (string) ($request['status'] ?? '') === 'countdown'
        && chessFriendDecisionWindowSeconds($request) >= CHESS_FRIEND_DECISION_PENDING_SECONDS;
}

function chessFriendDecisionArm(mysqli $database, array $request): array
{
    if (!chessFriendDecisionIsPending($request)) {
        return $request;
    }

    $statement = $database->prepare(
        'UPDATE chess_room_join_requests '
        . 'SET countdown_started_at = UTC_TIMESTAMP(3), '
        . 'countdown_ends_at = DATE_ADD(UTC_TIMESTAMP(3), INTERVAL '
        . CHESS_FRIEND_DECISION_TRANSPORT_SECONDS . ' SECOND) '
        . "WHERE id = ? AND status = 'countdown'"
    );
    $requestId = (int) $request['id'];
    $statement->bind_param('i', $requestId);
    $statement->execute();
    $statement->close();

    return chessFriendRequestWithRoom($database, (string) $request['public_id']) ?? $request;
}

function chessFriendDecisionSerialize(?array $request, int $viewerId): ?array
{
    if ($request === null) {
        return null;
    }

    $data = chessFriendJoinSerialize($request, $viewerId);
    $data['awaitingOwner'] = chessFriendDecisionIsPending($request);
    $data['decisionSeconds'] = CHESS_FRIEND_DECISION_UI_SECONDS;
    return $data;
}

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
    if ($userId < 1 || $player === null) chessApiError('authentication_required', 'Please open NN Chess first.', 401);

    if ($method === 'GET') {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $requestIdValue = trim((string) ($_GET['requestId'] ?? ''));
        $roomIdValue = trim((string) ($_GET['roomId'] ?? ''));
        $request = null;

        if ($requestIdValue !== '') {
            $requestId = chessRoomValidatePublicId($requestIdValue);
            $request = chessFriendRequestWithRoom($chessDb, $requestId);
            if ($request === null) {
                chessApiError('join_request_not_found', 'Join request expired.', 404);
            }
            if ($userId !== (int) $request['owner_id'] && $userId !== (int) $request['joiner_id']) {
                chessApiError('join_request_forbidden', 'You are not part of this match countdown.', 403);
            }
        } elseif ($roomIdValue !== '') {
            $roomId = chessRoomValidatePublicId($roomIdValue);
            $room = chessFriendTableFind($chessDb, $roomId);
            if ($room === null) chessApiError('room_not_found', 'Table not found.', 404);
            $request = chessFriendActiveJoinForRoom($chessDb, (int) $room['id']);
            if ($request !== null) {
                $request = chessFriendRequestWithRoom($chessDb, (string) $request['public_id']);
            }
        } else {
            chessApiError('missing_identifier', 'A table or countdown identifier is required.', 422);
        }

        if ($request !== null && $userId === (int) $request['owner_id']) {
            $request = chessFriendDecisionArm($chessDb, $request);
        }

        if ($request !== null) {
            $ends = strtotime((string) $request['countdown_ends_at'] . ' UTC');
            if ((string) $request['status'] === 'countdown'
                && !chessFriendDecisionIsPending($request)
                && $ends !== false
                && time() >= $ends) {
                $stmt = $chessDb->prepare("UPDATE chess_room_join_requests SET status='expired', resolved_at=UTC_TIMESTAMP(3) WHERE id=? AND status='countdown'");
                $id = (int) $request['id'];
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                $request = chessFriendRequestWithRoom($chessDb, (string) $request['public_id']);
            }
        }

        chessApiSuccess([
            'joinRequest' => chessFriendDecisionSerialize($request, $userId),
            'serverTime' => gmdate(DATE_ATOM),
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $payload = chessApiJsonBody();
    $requestId = chessRoomValidatePublicId($payload['requestId'] ?? '');
    $action = strtolower(trim((string) ($payload['action'] ?? '')));
    $request = chessFriendRequestWithRoom($chessDb, $requestId);
    if ($request === null) chessApiError('join_request_not_found', 'Join request expired.', 404);
    if ($userId !== (int) $request['owner_id']) chessApiError('table_owner_required', 'Only the table creator can decide.', 403);
    if ((string) $request['status'] !== 'countdown') chessApiError('request_resolved', 'This request is already resolved.', 409);

    $request = chessFriendDecisionArm($chessDb, $request);
    $ends = strtotime((string) $request['countdown_ends_at'] . ' UTC');
    if ($ends !== false && time() >= $ends) {
        $stmt = $chessDb->prepare("UPDATE chess_room_join_requests SET status='expired', resolved_at=UTC_TIMESTAMP(3) WHERE id=? AND status='countdown'");
        $id = (int) $request['id']; $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
        chessApiError('request_expired', 'Join request expired.', 409);
    }

    if ($action === 'reject') {
        $stmt = $chessDb->prepare("UPDATE chess_room_join_requests SET status='rejected', resolved_at=UTC_TIMESTAMP(3) WHERE id=? AND status='countdown'");
        $id = (int) $request['id']; $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
        chessApiSuccess(['status' => 'rejected', 'csrfToken' => chessApiCsrfToken()]);
    }
    if ($action !== 'accept') chessApiError('invalid_action', 'Choose Play or Reject.', 422);

    $stmt = $chessDb->prepare('UPDATE chess_room_join_requests SET countdown_ends_at=UTC_TIMESTAMP(3) WHERE id=? AND status=\'countdown\'');
    $id = (int) $request['id']; $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
    $started = chessFriendFinalizeCountdown($chessDb, $requestId);
    chessApiSuccess(['joinRequest' => chessFriendDecisionSerialize($started, $userId), 'csrfToken' => chessApiCsrfToken()]);
} catch (Throwable $error) {
    error_log('[NN Chess Friend Join Decision][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'Join decision is temporarily unavailable.', 503);
}

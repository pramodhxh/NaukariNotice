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
    if ($userId < 1 || $player === null || ($player['accountType'] ?? 'guest') === 'guest') {
        chessApiError('permanent_account_required', 'Connect Google or Facebook to use friend invitations.', 403);
    }

    if ($method === 'GET') {
        $chessDb->query(
            "UPDATE chess_table_invites SET status = 'expired', responded_at = UTC_TIMESTAMP() "
            . "WHERE status = 'pending' AND expires_at <= UTC_TIMESTAMP()"
        );

        $friends = [];
        $statement = $chessDb->prepare(
            'SELECT u.public_id, u.display_name, u.rating, u.avatar_url, u.last_seen_at, '
            . "CASE WHEN u.last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 MINUTE) THEN 1 ELSE 0 END AS is_online "
            . 'FROM chess_friendships f '
            . 'INNER JOIN chess_users u ON u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END '
            . "WHERE f.status = 'accepted' AND (f.requester_id = ? OR f.addressee_id = ?) "
            . "AND u.status = 'active' ORDER BY is_online DESC, u.display_name ASC LIMIT 200"
        );
        $statement->bind_param('iii', $userId, $userId, $userId);
        $statement->execute();
        $result = $statement->get_result();
        while ($row = $result->fetch_assoc()) {
            $friends[] = [
                'id' => (string) $row['public_id'],
                'displayName' => (string) $row['display_name'],
                'rating' => (int) $row['rating'],
                'avatarUrl' => (string) ($row['avatar_url'] ?? ''),
                'isOnline' => (bool) $row['is_online'],
                'lastSeenAt' => (string) ($row['last_seen_at'] ?? ''),
            ];
        }
        $statement->close();

        $invites = [];
        $inbox = $chessDb->prepare(
            "SELECT i.public_id AS invite_public_id, i.created_at AS invite_created_at, i.expires_at, "
            . 'r.*, s.public_id AS owner_public_id, s.display_name AS owner_display_name, '
            . 's.rating AS owner_rating, s.avatar_url AS owner_avatar_url '
            . 'FROM chess_table_invites i '
            . 'INNER JOIN chess_rooms r ON r.id = i.room_id '
            . 'INNER JOIN chess_users s ON s.id = i.sender_id '
            . "WHERE i.recipient_id = ? AND i.status = 'pending' AND i.expires_at > UTC_TIMESTAMP() "
            . "AND r.status = 'waiting' ORDER BY i.created_at DESC LIMIT 30"
        );
        $inbox->bind_param('i', $userId);
        $inbox->execute();
        $inboxResult = $inbox->get_result();
        while ($row = $inboxResult->fetch_assoc()) {
            $room = chessFriendTableSerialize($row, $userId);
            if ((string) $row['visibility'] === 'private') {
                $room['tableCode'] = (string) ($row['table_code'] ?? '');
            }
            $invites[] = [
                'id' => (string) $row['invite_public_id'],
                'createdAt' => (string) $row['invite_created_at'],
                'expiresAt' => (string) $row['expires_at'],
                'room' => $room,
            ];
        }
        $inbox->close();

        chessApiSuccess([
            'friends' => $friends,
            'invites' => $invites,
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    $payload = chessApiJsonBody();
    $roomPublicId = chessRoomValidatePublicId($payload['roomId'] ?? '');
    $recipientPublicId = chessRoomValidatePublicId($payload['friendId'] ?? '');

    $chessDb->begin_transaction();
    try {
        $room = chessFriendTableFind($chessDb, $roomPublicId, true);
        if ($room === null) {
            chessApiError('room_not_found', 'This table no longer exists.', 404);
        }
        if ((int) $room['created_by'] !== $userId) {
            chessApiError('table_owner_required', 'Only the table owner can invite a friend.', 403);
        }
        if ((string) $room['status'] !== 'waiting') {
            chessApiError('table_not_waiting', 'This table is no longer waiting for a player.', 409);
        }

        $recipientStatement = $chessDb->prepare(
            "SELECT id, status, account_type FROM chess_users WHERE public_id = ? LIMIT 1 FOR UPDATE"
        );
        $recipientStatement->bind_param('s', $recipientPublicId);
        $recipientStatement->execute();
        $recipient = $recipientStatement->get_result()->fetch_assoc();
        $recipientStatement->close();
        if (!$recipient || (string) $recipient['status'] !== 'active' || (string) $recipient['account_type'] === 'guest') {
            chessApiError('friend_unavailable', 'This friend is not available for an invitation.', 409);
        }
        $recipientId = (int) $recipient['id'];
        if ($recipientId === $userId) {
            chessApiError('cannot_invite_self', 'You cannot invite yourself.', 422);
        }

        $friendship = $chessDb->prepare(
            "SELECT 1 FROM chess_friendships WHERE status = 'accepted' "
            . 'AND ((requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)) LIMIT 1'
        );
        $friendship->bind_param('iiii', $userId, $recipientId, $recipientId, $userId);
        $friendship->execute();
        $isFriend = $friendship->get_result()->fetch_row() !== null;
        $friendship->close();
        if (!$isFriend) {
            chessApiError('friendship_required', 'You can send a direct table invite only to an in-game friend.', 403);
        }

        $internalRoomId = (int) $room['id'];
        $cancelOld = $chessDb->prepare(
            "UPDATE chess_table_invites SET status = 'cancelled', responded_at = UTC_TIMESTAMP() "
            . "WHERE room_id = ? AND recipient_id = ? AND status = 'pending'"
        );
        $cancelOld->bind_param('ii', $internalRoomId, $recipientId);
        $cancelOld->execute();
        $cancelOld->close();

        $invitePublicId = chessUuidV4();
        $insert = $chessDb->prepare(
            'INSERT INTO chess_table_invites '
            . '(public_id, room_id, sender_id, recipient_id, expires_at) '
            . 'VALUES (?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE))'
        );
        $insert->bind_param('siii', $invitePublicId, $internalRoomId, $userId, $recipientId);
        $insert->execute();
        $insert->close();
        $chessDb->commit();
    } catch (Throwable $error) {
        try {
            $chessDb->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }

    chessApiSuccess([
        'invite' => [
            'id' => $invitePublicId,
            'roomId' => $roomPublicId,
            'friendId' => $recipientPublicId,
            'status' => 'pending',
        ],
        'csrfToken' => chessApiCsrfToken(),
    ], 201);
} catch (Throwable $error) {
    error_log('[NN Chess Friend Invites][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The friend invitation service is temporarily unavailable.', 503);
}

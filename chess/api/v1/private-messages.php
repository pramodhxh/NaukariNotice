<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

function nnPrivateMessagesEnsureSchema(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS chess_private_messages (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,sender_id BIGINT UNSIGNED NOT NULL,recipient_id BIGINT UNSIGNED NOT NULL,message VARCHAR(500) NOT NULL,created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),read_at DATETIME(3) NULL,deleted_by_sender_at DATETIME(3) NULL,deleted_by_recipient_at DATETIME(3) NULL,PRIMARY KEY(id),KEY idx_chess_pm_recipient_created(recipient_id,created_at,id),KEY idx_chess_pm_conversation_a(sender_id,recipient_id,created_at,id),KEY idx_chess_pm_conversation_b(recipient_id,sender_id,created_at,id),CONSTRAINT fk_chess_pm_sender FOREIGN KEY(sender_id) REFERENCES chess_users(id) ON DELETE CASCADE,CONSTRAINT fk_chess_pm_recipient FOREIGN KEY(recipient_id) REFERENCES chess_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function nnPrivateMessagesPublicId(mixed $value): string
{
    $id = strtolower(trim((string)$value));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id)) {
        chessApiError('invalid_player_id', 'The player identifier is invalid.', 422);
    }
    return $id;
}

function nnPrivateMessagesTarget(mysqli $db, string $publicId): array
{
    $stmt = $db->prepare("SELECT id,public_id,display_name,avatar_url FROM chess_users WHERE public_id=? AND status='active' LIMIT 1");
    $stmt->bind_param('s', $publicId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) chessApiError('player_not_found', 'This player is unavailable.', 404);
    return $row;
}

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $viewer = chessResolvePlayer($chessDb, $config);
    $viewerId = (int)($_SESSION['chess_user_id'] ?? 0);
    if ($viewer === null || $viewerId < 1 || ($viewer['accountType'] ?? 'guest') === 'guest') {
        chessApiError('permanent_account_required', 'Connect Google or Facebook to use private messages.', 403);
    }

    nnPrivateMessagesEnsureSchema($chessDb);

    if ($method === 'GET') {
        $conversationPlayer = trim((string)($_GET['player'] ?? ''));
        if ($conversationPlayer !== '') {
            $target = nnPrivateMessagesTarget($chessDb, nnPrivateMessagesPublicId($conversationPlayer));
            $targetId = (int)$target['id'];
            if ($targetId === $viewerId) chessApiError('invalid_target', 'Choose another player.', 422);

            $stmt = $chessDb->prepare(
                "SELECT id,sender_id,recipient_id,message,created_at,read_at FROM chess_private_messages "
                . "WHERE ((sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?)) "
                . "AND ((sender_id=? AND deleted_by_sender_at IS NULL) OR (recipient_id=? AND deleted_by_recipient_at IS NULL)) "
                . "ORDER BY id DESC LIMIT 50"
            );
            $stmt->bind_param('iiiiii', $viewerId,$targetId,$targetId,$viewerId,$viewerId,$viewerId);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            $rows = array_reverse($rows);

            $messages = [];
            $incomingUnreadIds = [];
            foreach ($rows as $row) {
                $incoming = (int)$row['recipient_id'] === $viewerId;
                if ($incoming && empty($row['read_at'])) $incomingUnreadIds[] = (int)$row['id'];
                $messages[] = [
                    'id'=>(int)$row['id'],
                    'direction'=>$incoming ? 'incoming' : 'outgoing',
                    'message'=>(string)$row['message'],
                    'createdAt'=>(string)$row['created_at'],
                    'read'=>$incoming ? !empty($row['read_at']) : true,
                ];
            }
            if ($incomingUnreadIds) {
                $ids = implode(',', array_map('intval', $incomingUnreadIds));
                $chessDb->query("UPDATE chess_private_messages SET read_at=COALESCE(read_at,UTC_TIMESTAMP(3)) WHERE recipient_id=" . $viewerId . " AND id IN (" . $ids . ")");
            }

            chessApiSuccess([
                'player'=>[
                    'id'=>(string)$target['public_id'],
                    'displayName'=>(string)$target['display_name'],
                    'avatarUrl'=>(string)($target['avatar_url'] ?? ''),
                ],
                'messages'=>$messages,
                'csrfToken'=>chessApiCsrfToken(),
            ]);
        }

        // Inbox mode: one row per player/conversation, using the latest visible
        // message as the preview. Older messages from that same player are shown
        // only after the conversation is opened.
        $before = max(0, (int)($_GET['before'] ?? 0));
        $limit = 12;
        $sql = "SELECT c.latest_id AS id,c.unread_count,pm.sender_id,pm.recipient_id,pm.message,pm.created_at,pm.read_at,"
            . "u.public_id AS other_public_id,u.display_name AS other_name,u.avatar_url AS other_avatar "
            . "FROM ("
            . "SELECT IF(sender_id=?,recipient_id,sender_id) AS other_id,MAX(id) AS latest_id,"
            . "SUM(CASE WHEN recipient_id=? AND read_at IS NULL THEN 1 ELSE 0 END) AS unread_count "
            . "FROM chess_private_messages "
            . "WHERE (sender_id=? OR recipient_id=?) "
            . "AND ((sender_id=? AND deleted_by_sender_at IS NULL) OR (recipient_id=? AND deleted_by_recipient_at IS NULL)) "
            . "GROUP BY other_id"
            . ") c "
            . "INNER JOIN chess_private_messages pm ON pm.id=c.latest_id "
            . "INNER JOIN chess_users u ON u.id=c.other_id AND u.status='active' ";
        if ($before > 0) $sql .= "WHERE c.latest_id<? ";
        $sql .= "ORDER BY c.latest_id DESC LIMIT " . ($limit + 1);

        $stmt = $chessDb->prepare($sql);
        if ($before > 0) {
            $stmt->bind_param('iiiiiii', $viewerId,$viewerId,$viewerId,$viewerId,$viewerId,$viewerId,$before);
        } else {
            $stmt->bind_param('iiiiii', $viewerId,$viewerId,$viewerId,$viewerId,$viewerId,$viewerId);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $hasMore = count($rows) > $limit;
        if ($hasMore) array_pop($rows);
        $messages = [];
        foreach ($rows as $row) {
            $incoming = (int)$row['recipient_id'] === $viewerId;
            $unreadCount = max(0, (int)($row['unread_count'] ?? 0));
            $messages[] = [
                'id'=>(int)$row['id'],
                'direction'=>$incoming ? 'incoming' : 'outgoing',
                'message'=>(string)$row['message'],
                'createdAt'=>(string)$row['created_at'],
                'read'=>$unreadCount === 0,
                'unreadCount'=>$unreadCount,
                'player'=>[
                    'id'=>(string)$row['other_public_id'],
                    'displayName'=>(string)$row['other_name'],
                    'avatarUrl'=>(string)($row['other_avatar'] ?? ''),
                ],
            ];
        }

        chessApiSuccess([
            'messages'=>$messages,
            'hasMore'=>$hasMore,
            'nextBefore'=>$messages ? (int)end($messages)['id'] : null,
            'csrfToken'=>chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    $body = chessApiJsonBody();
    $action = strtolower(trim((string)($body['action'] ?? '')));

    if ($action === 'send') {
        $target = nnPrivateMessagesTarget($chessDb, nnPrivateMessagesPublicId($body['playerId'] ?? ''));
        $targetId = (int)$target['id'];
        if ($targetId === $viewerId) chessApiError('invalid_target', 'You cannot message yourself.', 422);
        $message = trim((string)($body['message'] ?? ''));
        $length = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
        if ($length < 1 || $length > 500) chessApiError('invalid_message', 'Private message must contain 1–500 characters.', 422);
        $rate = $chessDb->prepare('SELECT COUNT(*) AS c FROM chess_private_messages WHERE sender_id=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(3),INTERVAL 10 SECOND)');
        $rate->bind_param('i', $viewerId);
        $rate->execute();
        $count = (int)($rate->get_result()->fetch_assoc()['c'] ?? 0);
        $rate->close();
        if ($count >= 5) chessApiError('message_rate_limited', 'You are sending messages too quickly.', 429);
        $stmt = $chessDb->prepare('INSERT INTO chess_private_messages(sender_id,recipient_id,message,created_at) VALUES(?,?,?,UTC_TIMESTAMP(3))');
        $stmt->bind_param('iis', $viewerId,$targetId,$message);
        $stmt->execute();
        $messageId = (int)$stmt->insert_id;
        $stmt->close();
        chessApiSuccess(['id'=>$messageId,'message'=>'Private message sent.','csrfToken'=>chessApiCsrfToken()]);
    }

    if ($action !== 'delete') {
        chessApiError('invalid_action', 'Choose a valid private-message action.', 422);
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($body['ids'] ?? [])), fn($id) => $id > 0)));
    if (!$ids) chessApiError('no_messages_selected', 'Select at least one message.', 422);
    if (count($ids) > 50) chessApiError('too_many_messages', 'Delete up to 50 messages at a time.', 422);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = 'i' . str_repeat('i', count($ids));
    $senderSql = "UPDATE chess_private_messages SET deleted_by_sender_at=UTC_TIMESTAMP(3) WHERE sender_id=? AND id IN ($placeholders)";
    $recipientSql = "UPDATE chess_private_messages SET deleted_by_recipient_at=UTC_TIMESTAMP(3) WHERE recipient_id=? AND id IN ($placeholders)";
    foreach ([$senderSql, $recipientSql] as $sql) {
        $stmt = $chessDb->prepare($sql);
        $params = array_merge([$viewerId], $ids);
        $refs = [];
        foreach ($params as $key => $value) $refs[$key] = &$params[$key];
        $stmt->bind_param($types, ...$refs);
        $stmt->execute();
        $stmt->close();
    }

    chessApiSuccess(['deleted'=>count($ids)]);
} catch (Throwable $error) {
    error_log('[NN Chess Private Messages][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('private_messages_unavailable', 'Private messages are temporarily unavailable.', 503);
}

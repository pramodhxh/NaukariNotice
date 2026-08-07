<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

function nnPrivateMessagesEnsureSchema(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS chess_private_messages (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,sender_id BIGINT UNSIGNED NOT NULL,recipient_id BIGINT UNSIGNED NOT NULL,message VARCHAR(500) NOT NULL,created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),read_at DATETIME(3) NULL,deleted_by_sender_at DATETIME(3) NULL,deleted_by_recipient_at DATETIME(3) NULL,PRIMARY KEY(id),KEY idx_chess_pm_recipient_created(recipient_id,created_at,id),KEY idx_chess_pm_conversation_a(sender_id,recipient_id,created_at,id),KEY idx_chess_pm_conversation_b(recipient_id,sender_id,created_at,id),CONSTRAINT fk_chess_pm_sender FOREIGN KEY(sender_id) REFERENCES chess_users(id) ON DELETE CASCADE,CONSTRAINT fk_chess_pm_recipient FOREIGN KEY(recipient_id) REFERENCES chess_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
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
        $before = max(0, (int)($_GET['before'] ?? 0));
        $limit = 12;
        $sql = "SELECT pm.id,pm.sender_id,pm.recipient_id,pm.message,pm.created_at,pm.read_at,"
            . "u.public_id AS other_public_id,u.display_name AS other_name,u.avatar_url AS other_avatar "
            . "FROM chess_private_messages pm "
            . "INNER JOIN chess_users u ON u.id=IF(pm.sender_id=?,pm.recipient_id,pm.sender_id) "
            . "WHERE (pm.sender_id=? OR pm.recipient_id=?) "
            . "AND ((pm.sender_id=? AND pm.deleted_by_sender_at IS NULL) OR (pm.recipient_id=? AND pm.deleted_by_recipient_at IS NULL)) ";
        if ($before > 0) $sql .= "AND pm.id<? ";
        $sql .= "ORDER BY pm.id DESC LIMIT " . ($limit + 1);

        $stmt = $chessDb->prepare($sql);
        if ($before > 0) $stmt->bind_param('iiiiii', $viewerId,$viewerId,$viewerId,$viewerId,$viewerId,$before);
        else $stmt->bind_param('iiiii', $viewerId,$viewerId,$viewerId,$viewerId,$viewerId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $hasMore = count($rows) > $limit;
        if ($hasMore) array_pop($rows);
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
                'player'=>[
                    'id'=>(string)$row['other_public_id'],
                    'displayName'=>(string)$row['other_name'],
                    'avatarUrl'=>(string)($row['other_avatar'] ?? ''),
                ],
            ];
        }

        if ($incomingUnreadIds) {
            $ids = implode(',', array_map('intval', $incomingUnreadIds));
            $chessDb->query("UPDATE chess_private_messages SET read_at=COALESCE(read_at,UTC_TIMESTAMP(3)) WHERE recipient_id=" . $viewerId . " AND id IN (" . $ids . ")");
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
    if (strtolower(trim((string)($body['action'] ?? ''))) !== 'delete') {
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

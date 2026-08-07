<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    chessApiRequireMethod('GET');
    $viewer = chessResolvePlayer($chessDb, $config);
    $viewerId = (int)($_SESSION['chess_user_id'] ?? 0);

    if ($viewer === null || $viewerId < 1 || ($viewer['accountType'] ?? 'guest') === 'guest') {
        chessApiSuccess(['unreadCount' => 0]);
    }

    $exists = $chessDb->query("SHOW TABLES LIKE 'chess_private_messages'");
    if (!$exists || $exists->num_rows < 1) {
        chessApiSuccess(['unreadCount' => 0]);
    }

    $stmt = $chessDb->prepare(
        'SELECT COUNT(*) AS unread_count FROM chess_private_messages '
        . 'WHERE recipient_id=? AND read_at IS NULL AND deleted_by_recipient_at IS NULL'
    );
    $stmt->bind_param('i', $viewerId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    chessApiSuccess(['unreadCount' => max(0, (int)($row['unread_count'] ?? 0))]);
} catch (Throwable $error) {
    error_log('[NN Chess PM Unread][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiSuccess(['unreadCount' => 0]);
}

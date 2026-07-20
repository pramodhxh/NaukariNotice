<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

if (!ensureMediaFilesTable($conn)) {
    redirectWithMessage('manage-media.php', 'The media library database is unavailable.', 'danger');
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM media_files WHERE id = ?');

if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $media = $stmt->get_result()->fetch_assoc();

    if ($media) {
        $fullPath = dirname(__DIR__, 2) . '/' . ltrim((string) $media['file_path'], '/');
        $delete = $conn->prepare('DELETE FROM media_files WHERE id = ?');

        if ($delete) {
            $delete->bind_param('i', $id);
            if ($delete->execute()) {
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                logAdminActivity($conn, 'delete_media', 'media', $id, (string) $media['original_name']);
            }
        }
    }
}

header('Location: manage-media.php');
exit;

<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$managerUrl = rtrim(SITE_URL, '/') . '/admin/media/manage-media.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $managerUrl, true, 303);
    exit;
}

verifyCsrf();

if (!ensureMediaFilesTable($conn)) {
    redirectWithMessage($managerUrl, 'The media library database is unavailable.', 'danger');
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    redirectWithMessage($managerUrl, 'Invalid media file.', 'danger');
}

$stmt = $conn->prepare('SELECT * FROM media_files WHERE id = ?');

if (!$stmt) {
    redirectWithMessage($managerUrl, 'Could not read the media record.', 'danger');
}

$stmt->bind_param('i', $id);
$stmt->execute();
$media = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$media) {
    redirectWithMessage($managerUrl, 'Media file not found.', 'warning');
}

$delete = $conn->prepare('DELETE FROM media_files WHERE id = ?');

if (!$delete) {
    redirectWithMessage($managerUrl, 'Could not prepare media deletion.', 'danger');
}

$delete->bind_param('i', $id);

if (!$delete->execute()) {
    redirectWithMessage($managerUrl, 'Could not delete the media record.', 'danger');
}

$delete->close();
$fullPath = dirname(__DIR__, 2) . '/' . ltrim((string) $media['file_path'], '/');

if (is_file($fullPath)) {
    @unlink($fullPath);
}

logAdminActivity($conn, 'delete_media', 'media', $id, (string) $media['original_name']);
redirectWithMessage($managerUrl, 'Media file deleted successfully.');

<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$managerUrl = rtrim(SITE_URL, '/') . '/admin/media/manage-media.php';

function mediaManagerRedirect(string $url, string $message = '', string $type = 'success'): void
{
    if ($message !== '') {
        $separator = str_contains($url, '?') ? '&' : '?';
        $url .= $separator . http_build_query([
            'message' => $message,
            'type' => $type,
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    header('Location: ' . $url, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mediaManagerRedirect($managerUrl);
}

verifyCsrf();

if (!ensureMediaFilesTable($conn)) {
    mediaManagerRedirect($managerUrl, 'The media library database is unavailable.', 'danger');
}

if (empty($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) {
    mediaManagerRedirect($managerUrl, 'Upload failed.', 'danger');
}

$tmp = $_FILES['media']['tmp_name'];
$original = basename((string) $_FILES['media']['name']);
$size = (int) $_FILES['media']['size'];

if ($size <= 0 || $size > 10 * 1024 * 1024) {
    mediaManagerRedirect($managerUrl, 'Maximum file size is 10 MB.', 'danger');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
$allowed = [
    'application/pdf' => ['pdf', 'pdf'],
    'image/jpeg' => ['image', 'jpg'],
    'image/png' => ['image', 'png'],
    'image/webp' => ['image', 'webp'],
];

if (!isset($allowed[$mime])) {
    mediaManagerRedirect($managerUrl, 'Unsupported file type.', 'danger');
}

[$type, $extension] = $allowed[$mime];
$subdirectory = $type === 'pdf' ? 'uploads/pdf' : 'uploads/images';
$directory = dirname(__DIR__, 2) . '/' . $subdirectory;

if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    mediaManagerRedirect($managerUrl, 'Could not create the upload directory.', 'danger');
}

$name = date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $extension;
$path = $directory . '/' . $name;

if (!move_uploaded_file($tmp, $path)) {
    mediaManagerRedirect($managerUrl, 'Could not save uploaded file.', 'danger');
}

$relativePath = $subdirectory . '/' . $name;
$altText = trim((string) ($_POST['alt_text'] ?? ''));
$adminId = adminId();
$stmt = $conn->prepare(
    'INSERT INTO media_files
        (file_name, original_name, file_path, file_type, mime_type, file_size, alt_text, uploaded_by)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

if (!$stmt) {
    @unlink($path);
    mediaManagerRedirect($managerUrl, 'Could not prepare the media record.', 'danger');
}

$stmt->bind_param('sssssisi', $name, $original, $relativePath, $type, $mime, $size, $altText, $adminId);

if (!$stmt->execute()) {
    @unlink($path);
    mediaManagerRedirect($managerUrl, 'Could not save the media record.', 'danger');
}

$id = $conn->insert_id;
logAdminActivity($conn, 'upload_media', 'media', $id, $original);
mediaManagerRedirect($managerUrl, 'File uploaded successfully.');

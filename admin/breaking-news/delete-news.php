<?php
include '../../includes/auth.php';
include '../../includes/db.php';

/* Validate ID */
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: manage-news.php?invalid_id=1');
    exit;
}

/* Delete breaking news */
$stmt = $conn->prepare(
    'DELETE FROM breaking_news WHERE id = ?'
);

if (!$stmt) {
    die('Delete prepare failed: ' . $conn->error);
}

$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    $stmt->close();

    header('Location: manage-news.php?deleted=1');
    exit;
}

$error = $stmt->error;
$stmt->close();

die('Delete failed: ' . $error);
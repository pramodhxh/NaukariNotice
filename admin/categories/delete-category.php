<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Category ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: manage-categories.php");
    exit();
} else {
    die("Failed to delete category.");
}
?>
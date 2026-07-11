<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Answer Key ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM answer_keys WHERE id=?");
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: manage-answer-keys.php");
exit();
?>
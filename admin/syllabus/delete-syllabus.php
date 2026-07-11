<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Syllabus ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM syllabus WHERE id=?");
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: manage-syllabus.php");
exit();
?>
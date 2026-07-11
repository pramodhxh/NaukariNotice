<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Admission ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM admissions WHERE id=?");
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: manage-admissions.php");
exit();
?>
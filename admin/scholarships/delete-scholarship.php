<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Scholarship ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM scholarships WHERE id=?");
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: manage-scholarships.php");
exit();
?>
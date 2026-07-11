<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Scheme ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM schemes WHERE id=?");
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: manage-schemes.php");
exit();
?>
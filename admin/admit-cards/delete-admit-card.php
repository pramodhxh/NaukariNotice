<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Admit Card ID");
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("DELETE FROM admit_cards WHERE id=?");
$stmt->bind_param("i", $id);

$stmt->execute();

header("Location: manage-admit-cards.php");
exit();
?>
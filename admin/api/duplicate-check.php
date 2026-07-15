<?php
session_start(); header('Content-Type: application/json'); require_once '../../../includes/db.php';
$title=trim($_GET['title']??''); $exclude=(int)($_GET['exclude']??0); if(strlen($title)<4){echo json_encode([]);exit;}
$q='%'.$title.'%';$s=$conn->prepare("SELECT id,title,publication_status,updated_at FROM jobs WHERE id<>? AND title LIKE ? AND deleted_at IS NULL ORDER BY updated_at DESC LIMIT 5");$s->bind_param('is',$exclude,$q);$s->execute();echo json_encode($s->get_result()->fetch_all(MYSQLI_ASSOC));

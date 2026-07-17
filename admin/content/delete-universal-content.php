<?php
include '../../includes/auth.php';
include '../../includes/db.php';
$id=(int)($_GET['id']??0);
if($id<=0){header('Location: manage-content.php?delete=invalid');exit;}
$stmt=$conn->prepare("SELECT id,content_type,legacy_id FROM manual_contents WHERE id=? LIMIT 1");
$stmt->bind_param('i',$id);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$row){header('Location: manage-content.php?delete=not-found');exit;}
if(in_array($row['content_type'],['admit_card','result'],true)){header('Location: manage-content.php?delete=use-module-handler');exit;}
try{$conn->begin_transaction();$q=$conn->prepare('DELETE FROM manual_content_links WHERE content_id=?');$q->bind_param('i',$id);if(!$q->execute())throw new RuntimeException($q->error);$q->close();$q=$conn->prepare('DELETE FROM manual_contents WHERE id=?');$q->bind_param('i',$id);if(!$q->execute())throw new RuntimeException($q->error);$q->close();$conn->commit();header('Location: manage-content.php?delete=success');exit;}catch(Throwable $e){$conn->rollback();error_log($e->getMessage());header('Location: manage-content.php?delete=error');exit;}

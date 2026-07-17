<?php
include '../../includes/auth.php';
include '../../includes/db.php';
$id=(int)($_GET['id']??0);
$stmt=$conn->prepare("SELECT id,title,content_type,publication_status FROM manual_contents WHERE id=? LIMIT 1");
$stmt->bind_param('i',$id);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();
include '../includes/header.php';include '../includes/sidebar.php';
?>
<div class="container-fluid">
<h2>Edit <?php echo htmlspecialchars(ucwords(str_replace('_',' ',(string)($row['content_type']??'Content'))));?></h2>
<div class="alert alert-info">The universal editor can create this content type now. Universal editing for this newly migrated type will be enabled in Phase 2. Existing Admit Card and Result editing remains fully available.</div>
<a href="manage-content.php" class="btn btn-primary">Back to Content Manager</a>
</div>
<?php include '../includes/footer.php';?>

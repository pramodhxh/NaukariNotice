<?php
declare(strict_types=1);

include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/nn-news-functions.php';
if (!nnNewsReady($conn)) die('Import the NN News migration first.');
nnNewsSession();
if (empty($_SESSION['nn_news_admin_csrf'])) $_SESSION['nn_news_admin_csrf'] = bin2hex(random_bytes(24));
$csrf = (string) $_SESSION['nn_news_admin_csrf'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($csrf,(string)($_POST['csrf']??''))) die('Invalid request.');
    $id=(int)($_POST['id']??0);$action=(string)($_POST['action']??'');
    if(in_array($action,['approved','pending','spam'],true)){$s=$conn->prepare('UPDATE nn_news_comments SET status=? WHERE id=?');$s->bind_param('si',$action,$id);$s->execute();}
    elseif($action==='delete'){$s=$conn->prepare('DELETE FROM nn_news_comments WHERE id=?');$s->bind_param('i',$id);$s->execute();}
    header('Location: comments.php?updated=1');exit;
}
$status=(string)($_GET['status']??'pending');if(!in_array($status,['pending','approved','spam','all'],true))$status='pending';
$sql="SELECT cm.*,p.title post_title,p.slug post_slug FROM nn_news_comments cm JOIN nn_news_posts p ON p.id=cm.post_id".($status!=='all'?" WHERE cm.status=?":'').' ORDER BY cm.created_at DESC';
$s=$conn->prepare($sql);if($status!=='all')$s->bind_param('s',$status);$s->execute();$comments=$s->get_result();
$pageTitle='NN News Comments';include '../includes/header.php';include '../includes/sidebar.php';
?>
<div class="container-fluid"><div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="fw-bold mb-1">Comment Moderation</h2><p class="text-muted">Approve reader comments before they appear publicly.</p></div><a class="btn btn-outline-secondary" href="manage-posts.php">News Manager</a></div>
<?php if(isset($_GET['updated'])):?><div class="alert alert-success">Comment updated.</div><?php endif;?>
<div class="btn-group mb-3"><?php foreach(['pending'=>'Pending','approved'=>'Approved','spam'=>'Spam','all'=>'All'] as $key=>$label):?><a class="btn btn-<?= $status===$key?'primary':'outline-primary' ?>" href="?status=<?= $key ?>"><?= $label ?></a><?php endforeach;?></div>
<div class="table-responsive bg-white border rounded"><table class="table table-hover align-middle mb-0"><thead class="table-dark"><tr><th>Reader</th><th>Comment</th><th>Post</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>
<?php if(!$comments->num_rows):?><tr><td colspan="6" class="text-center py-4 text-muted">No comments found.</td></tr><?php endif;?>
<?php while($c=$comments->fetch_assoc()):?><tr><td><strong><?= nnNewsEscape($c['commenter_name']) ?></strong><br><small><?= nnNewsEscape($c['commenter_email']) ?></small></td><td style="min-width:300px"><?= nl2br(nnNewsEscape($c['comment_text'])) ?></td><td><?= nnNewsEscape($c['post_title']) ?></td><td><span class="badge bg-<?= $c['status']==='approved'?'success':($c['status']==='spam'?'danger':'warning text-dark') ?>"><?= nnNewsEscape(ucfirst($c['status'])) ?></span></td><td><small><?= nnNewsEscape(nnNewsDate($c['created_at'],'d M Y, h:i A')) ?></small></td><td><div class="d-flex gap-1 flex-wrap"><?php foreach(['approved'=>'Approve','pending'=>'Pending','spam'=>'Spam','delete'=>'Delete'] as $action=>$label):?><form method="post" <?= $action==='delete'?'onsubmit="return confirm(\'Delete this comment permanently?\')"':'' ?>><input type="hidden" name="csrf" value="<?= nnNewsEscape($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="action" value="<?= $action ?>"><button class="btn btn-sm btn-outline-<?= $action==='approved'?'success':($action==='delete'?'danger':'secondary') ?>"><?= $label ?></button></form><?php endforeach;?></div></td></tr><?php endwhile;?>
</tbody></table></div></div><?php include '../includes/footer.php'; ?>

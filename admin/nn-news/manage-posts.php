<?php
declare(strict_types=1);

include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/nn-news-functions.php';

$pageTitle = 'NN News';
if (!nnNewsReady($conn)) {
    include '../includes/header.php';
    include '../includes/sidebar.php';
    echo '<div class="alert alert-warning">Import <code>migrations/20260723_create_nn_news.sql</code> before using NN News.</div>';
    include '../includes/footer.php';
    exit;
}

nnNewsSession();
if (empty($_SESSION['nn_news_admin_csrf'])) $_SESSION['nn_news_admin_csrf'] = bin2hex(random_bytes(24));
$adminCsrf = (string) $_SESSION['nn_news_admin_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!hash_equals($adminCsrf, (string) ($_POST['csrf'] ?? ''))) die('Invalid request.');
    $deleteId = (int) $_POST['delete_id'];
    $stmt = $conn->prepare('DELETE FROM nn_news_posts WHERE id = ?');
    $stmt->bind_param('i', $deleteId);
    $stmt->execute();
    header('Location: manage-posts.php?deleted=1');
    exit;
}

$status = (string) ($_GET['status'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$search = trim((string) ($_GET['q'] ?? ''));
$where = ['1=1'];
$params = [];
$types = '';
if (in_array($status, ['draft', 'published'], true)) {
    $where[] = 'p.publication_status = ?'; $params[] = $status; $types .= 's';
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?'; $params[] = $categoryId; $types .= 'i';
}
if ($search !== '') {
    $where[] = '(p.title LIKE ? OR p.slug LIKE ? OR p.excerpt LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like); $types .= 'sss';
}
$sql = "
    SELECT p.*, c.name AS category_name,
           (SELECT COUNT(*) FROM nn_news_likes l WHERE l.post_id=p.id) AS likes,
           (SELECT COUNT(*) FROM nn_news_comments cm WHERE cm.post_id=p.id AND cm.status='approved') AS comments
    FROM nn_news_posts p LEFT JOIN nn_news_categories c ON c.id=p.category_id
    WHERE " . implode(' AND ', $where) . ' ORDER BY p.updated_at DESC, p.id DESC';
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$posts = $stmt->get_result();
$categories = $conn->query('SELECT id, name FROM nn_news_categories WHERE is_active=1 ORDER BY sort_order, name');
$counts = $conn->query("SELECT COUNT(*) total, SUM(publication_status='published') published, SUM(publication_status='draft') drafts, SUM(is_featured=1) featured FROM nn_news_posts")->fetch_assoc();
$pending = (int) ($conn->query("SELECT COUNT(*) total FROM nn_news_comments WHERE status='pending'")->fetch_assoc()['total'] ?? 0);

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<style>
.nnm-stat{padding:17px;border:1px solid #dde4ee;border-radius:13px;background:#fff;box-shadow:0 6px 20px rgba(22,34,52,.06)}
.nnm-stat span{color:#687386;font-size:.84rem}.nnm-stat strong{display:block;color:#172033;font-size:1.65rem}
.nnm-wrap{overflow:hidden;border:1px solid #dde4ee;border-radius:13px;background:#fff}.nnm-title{font-weight:800;color:#172033}
</style>
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div><h2 class="fw-bold mb-1">NN News Manager</h2><p class="text-muted mb-0">Publish career news, hot topics, education and evolving technology stories.</p></div>
        <div class="d-flex gap-2"><a class="btn btn-outline-danger" href="comments.php"><i class="bi bi-chat-left-text"></i> Comments <?= $pending ? '<span class="badge bg-danger">'.$pending.'</span>' : '' ?></a><a class="btn btn-primary" href="edit-post.php"><i class="bi bi-plus-circle"></i> Add News</a></div>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="nnm-stat"><span>All posts</span><strong><?= (int) ($counts['total'] ?? 0) ?></strong></div></div>
        <div class="col-6 col-lg-3"><div class="nnm-stat"><span>Published</span><strong><?= (int) ($counts['published'] ?? 0) ?></strong></div></div>
        <div class="col-6 col-lg-3"><div class="nnm-stat"><span>Drafts</span><strong><?= (int) ($counts['drafts'] ?? 0) ?></strong></div></div>
        <div class="col-6 col-lg-3"><div class="nnm-stat"><span>Pending comments</span><strong><?= $pending ?></strong></div></div>
    </div>
    <?php if (isset($_GET['saved'])): ?><div class="alert alert-success">News post saved successfully.</div><?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">News post deleted.</div><?php endif; ?>
    <form class="card card-body mb-3" method="get"><div class="row g-2">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= nnNewsEscape($search) ?>" placeholder="Search title, slug or summary"></div>
        <div class="col-md-3"><select class="form-select" name="category"><option value="0">All categories</option><?php while ($cat=$categories->fetch_assoc()): ?><option value="<?= (int)$cat['id'] ?>" <?= $categoryId===(int)$cat['id']?'selected':'' ?>><?= nnNewsEscape($cat['name']) ?></option><?php endwhile; ?></select></div>
        <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><option value="published" <?= $status==='published'?'selected':'' ?>>Published</option><option value="draft" <?= $status==='draft'?'selected':'' ?>>Draft</option></select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Apply</button></div>
    </div></form>
    <div class="nnm-wrap"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-dark"><tr><th>ID</th><th>Post</th><th>Category</th><th>Status</th><th>Performance</th><th>Updated</th><th>Actions</th></tr></thead>
        <tbody><?php if (!$posts->num_rows): ?><tr><td colspan="7" class="text-center py-4 text-muted">No NN News posts found.</td></tr><?php endif; ?>
        <?php while ($post=$posts->fetch_assoc()): ?><tr>
            <td><?= (int)$post['id'] ?></td>
            <td style="min-width:300px"><div class="nnm-title"><?= nnNewsEscape($post['title']) ?></div><small class="text-muted"><?= nnNewsEscape($post['slug']) ?></small><?php if($post['is_featured']):?> <span class="badge bg-danger">Featured</span><?php endif;?></td>
            <td><?= nnNewsEscape($post['category_name'] ?: 'Uncategorised') ?></td>
            <td><span class="badge <?= $post['publication_status']==='published'?'bg-success':'bg-secondary' ?>"><?= nnNewsEscape(ucfirst($post['publication_status'])) ?></span></td>
            <td><small><i class="bi bi-eye"></i> <?= (int)$post['view_count'] ?> &nbsp; <i class="bi bi-hand-thumbs-up"></i> <?= (int)$post['likes'] ?> &nbsp; <i class="bi bi-chat"></i> <?= (int)$post['comments'] ?></small></td>
            <td><small><?= nnNewsEscape(nnNewsDate($post['updated_at'], 'd M Y, h:i A')) ?></small></td>
            <td><div class="d-flex gap-1 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="edit-post.php?id=<?= (int)$post['id'] ?>">Edit</a><?php if($post['publication_status']==='published'):?><a class="btn btn-sm btn-outline-success" target="_blank" href="../../nn-news/<?= rawurlencode($post['slug']) ?>">View</a><?php endif;?><form method="post" onsubmit="return confirm('Delete this news post and its comments permanently?')"><input type="hidden" name="csrf" value="<?= nnNewsEscape($adminCsrf) ?>"><input type="hidden" name="delete_id" value="<?= (int)$post['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td>
        </tr><?php endwhile; ?></tbody>
    </table></div></div>
</div>
<?php include '../includes/footer.php'; ?>

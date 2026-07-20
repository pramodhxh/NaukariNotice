<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$id = (int) ($_GET['id'] ?? 0);
$revision = null;

if (ensureJobRevisionsTable($conn) && $id > 0) {
    $stmt = $conn->prepare('SELECT * FROM job_revisions WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $revision = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$snapshot = $revision ? json_decode((string) $revision['snapshot'], true) : null;
$pageTitle = 'View Job Revision';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1">Job Revision</h2>
            <?php if ($revision): ?>
                <div class="text-muted"><?= htmlspecialchars((string) $revision['created_at']) ?></div>
            <?php endif; ?>
        </div>
        <?php if ($revision): ?>
            <a class="btn btn-outline-primary" href="job-revisions.php?id=<?= (int) $revision['job_id'] ?>">Back to History</a>
        <?php endif; ?>
    </div>

    <?php if (!$revision): ?>
        <div class="alert alert-warning">Revision not found.</div>
    <?php elseif (!is_array($snapshot)): ?>
        <div class="alert alert-danger">This revision snapshot is invalid.</div>
    <?php else: ?>
        <div class="card">
            <div class="card-header"><?= htmlspecialchars((string) ($revision['change_summary'] ?: 'Job updated')) ?></div>
            <div class="card-body">
                <pre class="mb-0" style="white-space:pre-wrap;word-break:break-word"><?= htmlspecialchars((string) json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

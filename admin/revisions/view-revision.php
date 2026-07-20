<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$id = (int) ($_GET['id'] ?? 0);
$source = (string) ($_GET['source'] ?? 'job');
$revision = null;

if ($source === 'content' && ensureContentRevisionsTable($conn) && $id > 0) {
    $stmt = $conn->prepare(
        "SELECT id, source_id AS job_id, content_title, content_type,
                change_summary, created_at, snapshot
         FROM content_revisions
         WHERE id = ?
         LIMIT 1"
    );
} elseif (ensureJobRevisionsTable($conn) && $id > 0) {
    $source = 'job';
    $stmt = $conn->prepare('SELECT * FROM job_revisions WHERE id = ? LIMIT 1');
}

if (isset($stmt) && $stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $revision = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$snapshot = $revision ? json_decode((string) $revision['snapshot'], true) : null;
$pageTitle = 'View Content Revision';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1"><?= $source === 'content' ? 'Manual Content Revision' : 'Job Revision' ?></h2>
            <?php if ($revision): ?>
                <div class="text-muted">
                    <?= htmlspecialchars((string) ($revision['content_title'] ?? $revision['created_at'])) ?>
                    · <?= htmlspecialchars((string) $revision['created_at']) ?>
                </div>
            <?php endif; ?>
        </div>
        <a class="btn btn-outline-primary" href="job-revisions.php<?= $source === 'job' && $revision ? '?id=' . (int) $revision['job_id'] : '' ?>">Back to History</a>
    </div>

    <?php if (!$revision): ?>
        <div class="alert alert-warning">Revision not found.</div>
    <?php elseif (!is_array($snapshot)): ?>
        <div class="alert alert-danger">This revision snapshot is invalid.</div>
    <?php else: ?>
        <div class="card">
            <div class="card-header"><?= htmlspecialchars((string) ($revision['change_summary'] ?: 'Content updated')) ?></div>
            <div class="card-body">
                <pre class="mb-0" style="white-space:pre-wrap;word-break:break-word"><?= htmlspecialchars((string) json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

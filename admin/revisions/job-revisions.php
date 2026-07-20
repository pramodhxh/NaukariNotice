<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$jobId = (int) ($_GET['id'] ?? 0);
$ready = ensureJobRevisionsTable($conn);
$job = null;
$rows = false;

if ($jobId > 0) {
    $jobStmt = $conn->prepare('SELECT id, title FROM jobs WHERE id = ? LIMIT 1');
    if ($jobStmt) {
        $jobStmt->bind_param('i', $jobId);
        $jobStmt->execute();
        $job = $jobStmt->get_result()->fetch_assoc();
        $jobStmt->close();
    }
}

if ($ready && $job) {
    $stmt = $conn->prepare(
        'SELECT id, admin_id, change_summary, created_at
         FROM job_revisions
         WHERE job_id = ?
         ORDER BY id DESC'
    );
    if ($stmt) {
        $stmt->bind_param('i', $jobId);
        $stmt->execute();
        $rows = $stmt->get_result();
    }
}

$pageTitle = 'Job Revisions';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1">Revision History</h2>
            <div class="text-muted"><?= htmlspecialchars((string) ($job['title'] ?? 'Unknown job')) ?></div>
        </div>
        <?php if ($job): ?>
            <a class="btn btn-outline-primary" href="../jobs/edit-job.php?id=<?= $jobId ?>">Back to Job</a>
        <?php endif; ?>
    </div>

    <?php if (!$ready): ?>
        <div class="alert alert-danger">The revision-history database could not be initialized.</div>
    <?php elseif (!$job): ?>
        <div class="alert alert-warning">Job not found.</div>
    <?php elseif (!($rows instanceof mysqli_result) || $rows->num_rows === 0): ?>
        <div class="alert alert-info mb-0">
            No revisions are available yet. A snapshot will be created the next time this job is updated.
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Date</th><th>Summary</th><th>Admin ID</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php while ($revision = $rows->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $revision['created_at']) ?></td>
                            <td><?= htmlspecialchars((string) ($revision['change_summary'] ?: 'Job updated')) ?></td>
                            <td><?= $revision['admin_id'] ? (int) $revision['admin_id'] : '—' ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="view-revision.php?id=<?= (int) $revision['id'] ?>">View</a>
                                <form action="restore-revision.php" method="post" class="d-inline" onsubmit="return confirm('Restore this revision? The current version will be saved first.');">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= (int) $revision['id'] ?>">
                                    <button class="btn btn-sm btn-warning" type="submit">Restore</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

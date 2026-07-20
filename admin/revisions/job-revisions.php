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

    if ($ready && $job) {
        $stmt = $conn->prepare(
            'SELECT r.id, r.job_id, r.admin_id, r.change_summary, r.created_at,
                    j.title AS job_title
             FROM job_revisions r
             LEFT JOIN jobs j ON j.id = r.job_id
             WHERE r.job_id = ?
             ORDER BY r.id DESC'
        );
        if ($stmt) {
            $stmt->bind_param('i', $jobId);
            $stmt->execute();
            $rows = $stmt->get_result();
        }
    }
} elseif ($ready) {
    $rows = $conn->query(
        'SELECT r.id, r.job_id, r.admin_id, r.change_summary, r.created_at,
                j.title AS job_title
         FROM job_revisions r
         LEFT JOIN jobs j ON j.id = r.job_id
         ORDER BY r.id DESC
         LIMIT 250'
    );
}

$pageTitle = $jobId > 0 ? 'Job Revision History' : 'Job Revisions';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1"><?= $jobId > 0 ? 'Revision History' : 'Job Revisions' ?></h2>
            <div class="text-muted">
                <?php if ($jobId > 0): ?>
                    <?= htmlspecialchars((string) ($job['title'] ?? 'Unknown job')) ?>
                <?php else: ?>
                    Recent snapshots created when jobs are updated
                <?php endif; ?>
            </div>
        </div>
        <?php if ($job): ?>
            <a class="btn btn-outline-primary" href="../jobs/edit-job.php?id=<?= $jobId ?>">Back to Job</a>
        <?php endif; ?>
    </div>

    <?php if (!$ready): ?>
        <div class="alert alert-danger">The revision-history database could not be initialized.</div>
    <?php elseif ($jobId > 0 && !$job): ?>
        <div class="alert alert-warning">
            Job not found. <a href="job-revisions.php" class="alert-link">View all job revisions</a>.
        </div>
    <?php elseif (!($rows instanceof mysqli_result) || $rows->num_rows === 0): ?>
        <div class="alert alert-info mb-0">
            <?= $jobId > 0
                ? 'No revisions are available yet. A snapshot will be created the next time this job is updated.'
                : 'No job revisions are available yet. A snapshot will be created when a job is updated.' ?>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <?php if ($jobId === 0): ?><th>Job</th><?php endif; ?>
                            <th>Summary</th>
                            <th>Admin ID</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($revision = $rows->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $revision['created_at']) ?></td>
                            <?php if ($jobId === 0): ?>
                                <td>
                                    <a href="job-revisions.php?id=<?= (int) $revision['job_id'] ?>">
                                        <?= htmlspecialchars((string) ($revision['job_title'] ?: 'Deleted job #' . $revision['job_id'])) ?>
                                    </a>
                                </td>
                            <?php endif; ?>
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

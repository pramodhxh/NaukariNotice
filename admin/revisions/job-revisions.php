<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$jobId = (int) ($_GET['id'] ?? 0);
$jobReady = ensureJobRevisionsTable($conn);
$contentReady = ensureContentRevisionsTable($conn);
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

    if ($jobReady && $job) {
        $stmt = $conn->prepare(
            "SELECT 'job' AS revision_source, r.id, r.job_id AS source_id,
                    'job' AS content_type, j.title AS content_title,
                    r.admin_id, r.change_summary, r.created_at
             FROM job_revisions r
             LEFT JOIN jobs j ON j.id = r.job_id
             WHERE r.job_id = ?
             ORDER BY r.id DESC"
        );
        if ($stmt) {
            $stmt->bind_param('i', $jobId);
            $stmt->execute();
            $rows = $stmt->get_result();
        }
    }
} elseif ($jobReady && $contentReady) {
    $rows = $conn->query(
        "SELECT *
         FROM (
            SELECT 'job' AS revision_source, r.id, r.job_id AS source_id,
                   'job' AS content_type,
                   COALESCE(j.title, CONCAT('Deleted job #', r.job_id)) AS content_title,
                   r.admin_id, r.change_summary, r.created_at
            FROM job_revisions r
            LEFT JOIN jobs j ON j.id = r.job_id

            UNION ALL

            SELECT 'content' AS revision_source, c.id, c.source_id,
                   c.content_type, c.content_title,
                   c.admin_id, c.change_summary, c.created_at
            FROM content_revisions c
         ) revisions
         ORDER BY created_at DESC, id DESC
         LIMIT 250"
    );
}

$pageTitle = $jobId > 0 ? 'Job Revision History' : 'Content Revisions';
include '../includes/header.php';
include '../includes/sidebar.php';

function revisionTypeLabel(string $type): string {
    return match ($type) {
        'job' => 'Job',
        'admit_card' => 'Admit Card',
        'answer_key' => 'Answer Key',
        'syllabus' => 'Syllabus',
        'admission' => 'Admission',
        'scholarship' => 'Scholarship',
        'scheme' => 'Scheme',
        'important_link' => 'Important Link',
        'result' => 'Result',
        default => ucwords(str_replace('_', ' ', $type)),
    };
}
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1"><?= $jobId > 0 ? 'Revision History' : 'Content Revisions' ?></h2>
            <div class="text-muted">
                <?= $jobId > 0
                    ? htmlspecialchars((string) ($job['title'] ?? 'Unknown job'))
                    : 'Recent snapshots created when jobs or manually managed content are updated' ?>
            </div>
        </div>
        <?php if ($job): ?>
            <a class="btn btn-outline-primary" href="../jobs/edit-job.php?id=<?= $jobId ?>">Back to Job</a>
        <?php endif; ?>
    </div>

    <?php if (!$jobReady || !$contentReady): ?>
        <div class="alert alert-danger">The revision-history database could not be initialized.</div>
    <?php elseif ($jobId > 0 && !$job): ?>
        <div class="alert alert-warning">
            Job not found. <a href="job-revisions.php" class="alert-link">View all content revisions</a>.
        </div>
    <?php elseif (!($rows instanceof mysqli_result) || $rows->num_rows === 0): ?>
        <div class="alert alert-info mb-0">
            No revisions are available yet. A snapshot will be created the next time content is updated.
        </div>
    <?php else: ?>
        <div class="card">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <?php if ($jobId === 0): ?><th>Type</th><th>Content</th><?php endif; ?>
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
                                <td><span class="badge bg-secondary"><?= htmlspecialchars(revisionTypeLabel((string) $revision['content_type'])) ?></span></td>
                                <td>
                                    <?php if ($revision['revision_source'] === 'job'): ?>
                                        <a href="job-revisions.php?id=<?= (int) $revision['source_id'] ?>">
                                            <?= htmlspecialchars((string) $revision['content_title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars((string) $revision['content_title']) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars((string) ($revision['change_summary'] ?: 'Content updated')) ?></td>
                            <td><?= $revision['admin_id'] ? (int) $revision['admin_id'] : '—' ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="view-revision.php?source=<?= urlencode((string) $revision['revision_source']) ?>&id=<?= (int) $revision['id'] ?>">View</a>
                                <?php if ($revision['revision_source'] === 'job'): ?>
                                    <form action="restore-revision.php" method="post" class="d-inline" onsubmit="return confirm('Restore this revision? The current version will be saved first.');">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="id" value="<?= (int) $revision['id'] ?>">
                                        <button class="btn btn-sm btn-warning" type="submit">Restore</button>
                                    </form>
                                <?php endif; ?>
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

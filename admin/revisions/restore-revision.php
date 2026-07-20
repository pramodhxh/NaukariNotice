<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$dashboardUrl = rtrim(SITE_URL, '/') . '/admin/dashboard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $dashboardUrl, true, 303);
    exit;
}

verifyCsrf();

if (!ensureJobRevisionsTable($conn)) {
    redirectWithMessage($dashboardUrl, 'Revision history is unavailable.', 'danger');
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $conn->prepare('SELECT job_id, snapshot FROM job_revisions WHERE id = ? LIMIT 1');

if (!$stmt) {
    redirectWithMessage($dashboardUrl, 'Could not read the selected revision.', 'danger');
}

$stmt->bind_param('i', $id);
$stmt->execute();
$revision = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$revision) {
    redirectWithMessage($dashboardUrl, 'Revision not found.', 'warning');
}

$jobId = (int) $revision['job_id'];
$data = json_decode((string) $revision['snapshot'], true);

if (!is_array($data)) {
    redirectWithMessage($dashboardUrl, 'Revision snapshot is invalid.', 'danger');
}

$currentStmt = $conn->prepare('SELECT * FROM jobs WHERE id = ? LIMIT 1');
$currentStmt->bind_param('i', $jobId);
$currentStmt->execute();
$currentJob = $currentStmt->get_result()->fetch_assoc();
$currentStmt->close();

if (!$currentJob) {
    redirectWithMessage($dashboardUrl, 'The job for this revision no longer exists.', 'danger');
}

$allowed = [
    'title', 'slug', 'department', 'total_posts', 'qualification', 'location',
    'eligibility', 'age_limit', 'fees', 'apply_link', 'notification_link',
    'official_website', 'vacancy_details', 'important_dates', 'publication_status'
];
$set = [];
$types = '';
$values = [];

foreach ($allowed as $column) {
    if (array_key_exists($column, $data) && array_key_exists($column, $currentJob)) {
        $set[] = "`{$column}` = ?";
        $types .= 's';
        $values[] = (string) $data[$column];
    }
}

if ($set === []) {
    redirectWithMessage(
        rtrim(SITE_URL, '/') . '/admin/revisions/job-revisions.php?id=' . $jobId,
        'This revision has no restorable fields.',
        'warning'
    );
}

saveJobRevision($conn, $jobId, $currentJob, 'Before restoring revision #' . $id);

$values[] = $jobId;
$types .= 'i';
$update = $conn->prepare('UPDATE jobs SET ' . implode(', ', $set) . ', updated_at = NOW() WHERE id = ?');

if (!$update) {
    redirectWithMessage($dashboardUrl, 'Could not prepare the revision restore.', 'danger');
}

$update->bind_param($types, ...$values);

if (!$update->execute()) {
    redirectWithMessage($dashboardUrl, 'Could not restore the revision.', 'danger');
}

$update->close();
redirectWithMessage(
    rtrim(SITE_URL, '/') . '/admin/revisions/job-revisions.php?id=' . $jobId,
    'Revision restored successfully.'
);

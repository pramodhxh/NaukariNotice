<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Repair Sanjeevani English Test Timers';
$rows = [];
$error = '';

try {
    $instituteName = 'Sanjeevani Institute Lucknow';
    $findInstitute = $conn->prepare("SELECT id, name FROM mock_test_institutes WHERE LOWER(TRIM(name)) = LOWER(?) LIMIT 1");
    $findInstitute->bind_param('s', $instituteName);
    $findInstitute->execute();
    $institute = $findInstitute->get_result()->fetch_assoc();

    if (!$institute) {
        throw new RuntimeException('Sanjeevani Institute Lucknow was not found.');
    }

    $instituteId = (int)$institute['id'];

    // Repair every English/grammar private test belonging to this institute.
    // This also fixes accidental duplicate test records that may be linked in the menu.
    $select = $conn->prepare("SELECT id, title, slug, access_code, duration_minutes
        FROM mock_tests
        WHERE institute_id = ?
          AND visibility = 'private'
          AND (
              LOWER(title) LIKE '%english%'
              OR LOWER(title) LIKE '%grammar%'
              OR UPPER(COALESCE(access_code, '')) LIKE 'SANJEEVANI-ENG%'
          )
        ORDER BY id");
    $select->bind_param('i', $instituteId);
    $select->execute();
    $result = $select->get_result();

    while ($row = $result->fetch_assoc()) {
        $before = (int)$row['duration_minutes'];
        $testId = (int)$row['id'];
        $update = $conn->prepare('UPDATE mock_tests SET duration_minutes = 50 WHERE id = ?');
        $update->bind_param('i', $testId);
        $update->execute();
        $row['before_duration'] = $before;
        $row['duration_minutes'] = 50;
        $rows[] = $row;
    }

    if (!$rows) {
        throw new RuntimeException('No English or grammar private test was found under this institute.');
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="container-fluid">
    <div class="card shadow-sm" style="max-width:1000px">
        <div class="card-header bg-primary text-white">
            <h2 class="h5 mb-0">Repair Sanjeevani English Test Timers</h2>
        </div>
        <div class="card-body">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></div>
            <?php else: ?>
                <div class="alert alert-success"><strong>Completed.</strong> Every matching Sanjeevani English/Grammar private test is now set to <strong>50 minutes</strong>.</div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>ID</th><th>Test</th><th>Slug</th><th>Access Code</th><th>Before</th><th>Now</th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?=(int)$row['id']?></td>
                                <td><?=htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8')?></td>
                                <td><code><?=htmlspecialchars((string)$row['slug'], ENT_QUOTES, 'UTF-8')?></code></td>
                                <td><?=htmlspecialchars((string)($row['access_code'] ?? ''), ENT_QUOTES, 'UTF-8')?></td>
                                <td><?=(int)$row['before_duration']?> minute(s)</td>
                                <td><strong class="text-success">50 minutes</strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="mb-0">Close every already-open test tab, then log in and start the test again. An open tab keeps the old timer value in memory.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

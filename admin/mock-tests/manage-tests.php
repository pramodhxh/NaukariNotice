<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$pageTitle = 'Manage Mock Tests';
include '../includes/header.php';
include '../includes/sidebar.php';

$tableExists = false;
$check = $conn->query("SHOW TABLES LIKE 'mock_tests'");
if ($check && $check->num_rows) $tableExists = true;

$visibility = ($_GET['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
$instituteId = max(0, (int)($_GET['institute_id'] ?? 0));

if (isset($_GET['delete']) && $tableExists) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM mock_tests WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: manage-tests.php?visibility=' . urlencode($visibility) . ($instituteId ? '&institute_id=' . $instituteId : ''));
    exit;
}

$institute = null;
if ($instituteId > 0) {
    $stmt = $conn->prepare('SELECT id,name,code FROM mock_test_institutes WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $instituteId);
    $stmt->execute();
    $institute = $stmt->get_result()->fetch_assoc() ?: null;
}

$tests = [];
if ($tableExists) {
    $baseSelect = "SELECT t.*, c.name AS category_name, i.name AS institute_name,
        (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count,
        (SELECT COUNT(*) FROM mock_test_attempts a WHERE a.test_id=t.id AND a.status='submitted') AS attempt_count
        FROM mock_tests t
        LEFT JOIN mock_test_categories c ON c.id=t.category_id
        LEFT JOIN mock_test_institutes i ON i.id=t.institute_id";

    if ($visibility === 'public') {
        $sql = $baseSelect . " WHERE (t.visibility='public' OR t.visibility IS NULL OR TRIM(t.visibility)='')
            ORDER BY COALESCE(t.updated_at,t.created_at) DESC, t.id DESC";
        $query = $conn->query($sql);
        if ($query) $tests = $query->fetch_all(MYSQLI_ASSOC);
    } else {
        $sql = $baseSelect . " WHERE t.visibility='private'";
        if ($instituteId > 0) $sql .= ' AND t.institute_id=?';
        $sql .= ' ORDER BY COALESCE(t.updated_at,t.created_at) DESC, t.id DESC';
        $stmt = $conn->prepare($sql);
        if ($instituteId > 0) $stmt->bind_param('i', $instituteId);
        $stmt->execute();
        $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<div class="container-fluid">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
  <div>
    <h2 class="mb-1"><?= $visibility === 'private' ? 'Private Institute Tests' : 'Public Mock Tests' ?></h2>
    <p class="text-muted mb-0">
      <?php if ($institute): ?>
        <?= htmlspecialchars($institute['name'], ENT_QUOTES, 'UTF-8') ?> · Institute code: <strong><?= htmlspecialchars($institute['code'], ENT_QUOTES, 'UTF-8') ?></strong>
      <?php elseif ($visibility === 'public'): ?>
        Only public tests are listed here. Institute tests remain separate.
      <?php else: ?>
        Private institute tests are managed independently from public tests.
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn <?= $visibility === 'public' ? 'btn-primary' : 'btn-outline-primary' ?>" href="?visibility=public"><i class="bi bi-globe2"></i> Public Tests</a>
    <a class="btn <?= $visibility === 'private' ? 'btn-dark' : 'btn-outline-dark' ?>" href="?visibility=private"><i class="bi bi-buildings"></i> Private Tests</a>
    <?php if ($visibility === 'public'): ?>
      <a class="btn btn-success" href="edit-test.php"><i class="bi bi-plus-lg"></i> Add Public Test</a>
    <?php elseif ($institute): ?>
      <a class="btn btn-success" href="<?= SITE_URL ?>/admin/institute-test-builder.php?institute_id=<?= $instituteId ?>"><i class="bi bi-plus-lg"></i> Add Private Test</a>
    <?php else: ?>
      <a class="btn btn-outline-secondary" href="<?= SITE_URL ?>/admin/institution-mock-tests.php">Choose Institute</a>
    <?php endif; ?>
  </div>
</div>

<?php if (!$tableExists): ?>
  <div class="alert alert-warning">Import the mock-test migrations first.</div>
<?php elseif (!$tests): ?>
  <div class="alert alert-info">No <?= $visibility === 'private' ? 'private institute' : 'public' ?> tests found.</div>
<?php else: ?>
<div class="accordion d-grid gap-3" id="testRecordsAccordion">
<?php foreach ($tests as $test): $collapse = 'attempts' . (int)$test['id']; ?>
  <div class="accordion-item border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="p-3 bg-white d-flex flex-wrap align-items-center gap-3">
      <button class="accordion-button collapsed flex-grow-1 p-0 bg-transparent shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapse ?>">
        <span>
          <strong class="fs-5"><?= htmlspecialchars($test['title'], ENT_QUOTES, 'UTF-8') ?></strong>
          <span class="d-block text-muted small mt-1">
            <?= $visibility === 'public' ? 'NaukariNotice Public Test' : htmlspecialchars($test['institute_name'] ?: 'Unassigned Institute', ENT_QUOTES, 'UTF-8') ?>
            · <?= (int)$test['question_count'] ?> questions · <?= (int)$test['attempt_count'] ?> completed
            · <span class="badge <?= ($test['publication_status'] ?? '') === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($test['publication_status'] ?? 'draft', ENT_QUOTES, 'UTF-8') ?></span>
          </span>
        </span>
      </button>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-warning" href="<?= $visibility === 'private' ? SITE_URL . '/admin/institute-test-builder.php?institute_id=' . (int)$test['institute_id'] . '&id=' . (int)$test['id'] : 'edit-test.php?id=' . (int)$test['id'] ?>">Edit</a>
        <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= SITE_URL ?>/<?= $visibility === 'private' ? 'private-test' : 'public-test' ?>/<?= rawurlencode((string)$test['slug']) ?>">View</a>
        <a class="btn btn-sm btn-danger" href="?visibility=<?= $visibility ?><?= $instituteId ? '&institute_id=' . $instituteId : '' ?>&delete=<?= (int)$test['id'] ?>" onclick="return confirm('Delete this test and its linked records?')">Delete</a>
      </div>
    </div>
    <div id="<?= $collapse ?>" class="accordion-collapse collapse" data-bs-parent="#testRecordsAccordion">
      <div class="accordion-body p-0">
      <?php
      $attempts = [];
      $attemptStmt = $conn->prepare("SELECT id,student_name,class_name,email,mobile,score,percentage,correct_answers,incorrect_answers,unanswered,time_taken_seconds,created_at FROM mock_test_attempts WHERE test_id=? AND status='submitted' ORDER BY id DESC");
      $attemptStmt->bind_param('i', $test['id']);
      $attemptStmt->execute();
      $attempts = $attemptStmt->get_result()->fetch_all(MYSQLI_ASSOC);
      ?>
      <?php if (!$attempts): ?>
        <div class="p-4 text-center text-muted">No completed attempts yet.</div>
      <?php else: ?>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr><th>Student</th><th>Class</th><th>Contact</th><th>Score</th><th>Correct</th><th>Wrong</th><th>Unanswered</th><th>Time</th><th>Completed</th></tr></thead>
          <tbody><?php foreach ($attempts as $attempt): ?><tr>
            <td><strong><?= htmlspecialchars($attempt['student_name'] ?: 'Public Candidate', ENT_QUOTES, 'UTF-8') ?></strong></td>
            <td><?= htmlspecialchars($attempt['class_name'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
            <td><small><?= htmlspecialchars($attempt['mobile'] ?: '—', ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars($attempt['email'] ?: '—', ENT_QUOTES, 'UTF-8') ?></small></td>
            <td><strong><?= number_format((float)$attempt['score'], 2) ?></strong><br><span class="badge bg-primary"><?= number_format((float)$attempt['percentage'], 1) ?>%</span></td>
            <td class="text-success"><?= (int)$attempt['correct_answers'] ?></td><td class="text-danger"><?= (int)$attempt['incorrect_answers'] ?></td><td><?= (int)$attempt['unanswered'] ?></td>
            <td><?= gmdate('i:s', max(0, (int)$attempt['time_taken_seconds'])) ?></td><td><small><?= htmlspecialchars($attempt['created_at'], ENT_QUOTES, 'UTF-8') ?></small></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

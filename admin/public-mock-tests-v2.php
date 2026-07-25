<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
$pageTitle = 'Public Mock Tests';

$message = '';
if (isset($_GET['delete'])) {
    $id = max(0, (int)$_GET['delete']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM mock_tests WHERE id=? AND (visibility='public' OR visibility IS NULL OR visibility='')");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: ' . rtrim(SITE_URL, '/') . '/admin/public-mock-tests-v2.php?deleted=1');
        exit;
    }
}

$tests = [];
$sql = "SELECT t.*, c.name AS category_name,
        (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count,
        (SELECT COUNT(*) FROM mock_test_attempts a WHERE a.test_id=t.id AND a.status='submitted') AS attempt_count
        FROM mock_tests t
        LEFT JOIN mock_test_categories c ON c.id=t.category_id
        WHERE (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
        ORDER BY COALESCE(t.updated_at,t.created_at) DESC, t.id DESC";
$result = $conn->query($sql);
if ($result) $tests = $result->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>
<div class="container-fluid">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Public Mock Tests</h2>
            <p class="text-muted mb-0">Only public tests are listed here. Institute tests are managed separately.</p>
        </div>
        <a class="btn btn-success" href="<?= SITE_URL ?>/admin/mock-tests/edit-test.php"><i class="bi bi-plus-lg"></i> Add Public Test</a>
    </div>

    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success">Public test deleted successfully.</div><?php endif; ?>

    <div class="alert alert-primary d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><strong><?= count($tests) ?></strong> public test record(s) found in the database.</span>
        <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= SITE_URL ?>/mock-tests.php">Open Public Frontend</a>
    </div>

    <?php if (!$tests): ?>
        <div class="alert alert-info">No public mock tests found.</div>
    <?php else: ?>
        <div class="table-responsive bg-white rounded-4 shadow-sm">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>ID</th><th>Test</th><th>Status</th><th>Questions</th><th>Attempts</th><th>Duration</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($tests as $test): ?>
                    <tr>
                        <td><?= (int)$test['id'] ?></td>
                        <td><strong><?= htmlspecialchars($test['title'], ENT_QUOTES, 'UTF-8') ?></strong><div class="small text-muted"><?= htmlspecialchars($test['slug'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($test['category_name'] ?: 'Uncategorised', ENT_QUOTES, 'UTF-8') ?></div></td>
                        <td><span class="badge <?= $test['publication_status']==='published'?'bg-success':'bg-secondary' ?>"><?= htmlspecialchars(ucfirst($test['publication_status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= (int)$test['question_count'] ?></td>
                        <td><?= (int)$test['attempt_count'] ?></td>
                        <td><?= (int)$test['duration_minutes'] ?> min</td>
                        <td><div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-warning" href="<?= SITE_URL ?>/admin/mock-tests/edit-test.php?id=<?= (int)$test['id'] ?>">Edit</a>
                            <a class="btn btn-sm btn-outline-primary" target="_blank" href="<?= SITE_URL ?>/public-test/<?= rawurlencode($test['slug']) ?>">View</a>
                            <a class="btn btn-sm btn-danger" href="?delete=<?= (int)$test['id'] ?>" onclick="return confirm('Delete this public test?')">Delete</a>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
$pageTitle = 'Free Mock Tests - Naukari Notice';
$metaDescription = 'Practice free mock tests for SSC, Railway, Banking, General Knowledge and Current Affairs with instant results and explanations.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-tests';
include 'includes/header.php';
include 'includes/navbar.php';

$tests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'mock_tests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $sql = "SELECT t.*, c.name AS category_name,
            (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
            FROM mock_tests t
            LEFT JOIN mock_test_categories c ON c.id=t.category_id
            WHERE t.publication_status='published'
              AND (t.start_at IS NULL OR t.start_at <= NOW())
              AND (t.expire_at IS NULL OR t.expire_at >= NOW())
            ORDER BY t.updated_at DESC, t.id DESC";
    if ($result = $conn->query($sql)) {
        while ($row = $result->fetch_assoc()) $tests[] = $row;
    }
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/mock-tests.css'), ENT_QUOTES, 'UTF-8') ?>">
<main class="mt-page"><div class="container">
<section class="mt-hero"><h1><i class="bi bi-ui-checks-grid me-2"></i>Free Mock Tests</h1><p>Practice exam-style questions with a timer, instant score, negative marking and detailed answer review.</p></section>
<?php if (!$tests): ?>
<div class="mt-empty"><i class="bi bi-journal-x fs-2 text-muted"></i><h2 class="h5 mt-2">No mock tests available yet</h2><p class="text-muted mb-0">New practice tests will appear here after they are published.</p></div>
<?php else: ?>
<div class="mt-grid">
<?php foreach ($tests as $test): ?>
<article class="mt-card">
<div><span class="badge bg-primary"><?= htmlspecialchars($test['category_name'] ?: 'Mock Test') ?></span></div>
<h2><?= htmlspecialchars($test['title']) ?></h2>
<?php if (!empty($test['description'])): ?><p class="text-muted small mb-0"><?= htmlspecialchars($test['description']) ?></p><?php endif; ?>
<div class="mt-meta">
<span class="mt-chip"><i class="bi bi-question-circle"></i> <?= (int)$test['question_count'] ?> Questions</span>
<span class="mt-chip"><i class="bi bi-clock"></i> <?= (int)$test['duration_minutes'] ?> Minutes</span>
<span class="mt-chip"><i class="bi bi-translate"></i> <?= htmlspecialchars($test['language']) ?></span>
<?php if ((float)$test['negative_marks'] > 0): ?><span class="mt-chip"><i class="bi bi-dash-circle"></i> -<?= rtrim(rtrim(number_format((float)$test['negative_marks'], 2), '0'), '.') ?></span><?php endif; ?>
</div>
<a class="btn btn-primary mt-auto" href="<?= htmlspecialchars(SITE_URL . '/mock-test/' . $test['slug']) ?>">Start Test <i class="bi bi-arrow-right ms-1"></i></a>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>
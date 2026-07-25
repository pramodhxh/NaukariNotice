<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
$pageTitle = 'Free & Institution Mock Tests - Naukari Notice';
$metaDescription = 'Practice free mock tests and access private coaching institute or college tests with student registration, results and detailed explanations.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-tests';
include 'includes/header.php';
include 'includes/navbar.php';

$publicTests = [];
$privateTests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'mock_tests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $sql = "SELECT t.*, c.name AS category_name, i.name AS institute_name, i.code AS institute_code,
            (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
            FROM mock_tests t
            LEFT JOIN mock_test_categories c ON c.id=t.category_id
            LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
            WHERE t.publication_status='published'
              AND (t.start_at IS NULL OR t.start_at <= NOW())
              AND (t.expire_at IS NULL OR t.expire_at >= NOW())
            ORDER BY t.updated_at DESC, t.id DESC";
    if ($result = $conn->query($sql)) {
        while ($row = $result->fetch_assoc()) {
            if (($row['visibility'] ?? 'public') === 'private') {
                $privateTests[] = $row;
            } else {
                $publicTests[] = $row;
            }
        }
    }
}

function renderMockTestCard(array $test, bool $private = false): void
{
    $buttonText = $private ? 'Student Login' : 'Start Test';
    $buttonClass = $private ? 'btn-dark' : 'btn-primary';
    ?>
    <article class="mt-card">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge <?= $private ? 'bg-dark' : 'bg-primary' ?>"><?= htmlspecialchars($test['category_name'] ?: 'Mock Test') ?></span>
            <?php if ($private): ?><span class="badge bg-warning text-dark"><i class="bi bi-lock-fill me-1"></i>Private</span><?php endif; ?>
        </div>
        <h2><?= htmlspecialchars($test['title']) ?></h2>
        <?php if ($private && !empty($test['institute_name'])): ?>
            <p class="mb-0 fw-semibold"><i class="bi bi-buildings me-1"></i><?= htmlspecialchars($test['institute_name']) ?></p>
        <?php endif; ?>
        <?php if (!empty($test['description'])): ?><p class="text-muted small mb-0"><?= htmlspecialchars($test['description']) ?></p><?php endif; ?>
        <div class="mt-meta">
            <span class="mt-chip"><i class="bi bi-question-circle"></i> <?= (int)$test['question_count'] ?> Questions</span>
            <span class="mt-chip"><i class="bi bi-clock"></i> <?= (int)$test['duration_minutes'] ?> Minutes</span>
            <span class="mt-chip"><i class="bi bi-translate"></i> <?= htmlspecialchars($test['language']) ?></span>
            <?php if ((float)$test['negative_marks'] > 0): ?><span class="mt-chip"><i class="bi bi-dash-circle"></i> -<?= rtrim(rtrim(number_format((float)$test['negative_marks'], 2), '0'), '.') ?></span><?php endif; ?>
        </div>
        <a class="btn <?= $buttonClass ?> mt-auto" href="<?= htmlspecialchars(SITE_URL . '/mock-test/' . $test['slug']) ?>"><?= $buttonText ?> <i class="bi bi-arrow-right ms-1"></i></a>
    </article>
    <?php
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/mock-tests.css'), ENT_QUOTES, 'UTF-8') ?>">
<main class="mt-page"><div class="container">
<section class="mt-hero"><h1><i class="bi bi-ui-checks-grid me-2"></i>Online Mock Tests</h1><p>Practice free tests or enter a private test organised by your coaching institute, college or organisation.</p></section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end gap-3 mb-3">
        <div><h2 class="h3 mb-1">Free Mock Tests</h2><p class="text-muted mb-0">Open practice tests with timer, instant score and detailed answer review.</p></div>
    </div>
    <?php if (!$publicTests): ?>
        <div class="mt-empty"><i class="bi bi-journal-x fs-2 text-muted"></i><h3 class="h5 mt-2">No free mock tests available yet</h3><p class="text-muted mb-0">New practice tests will appear here after publication.</p></div>
    <?php else: ?>
        <div class="mt-grid"><?php foreach ($publicTests as $test) renderMockTestCard($test, false); ?></div>
    <?php endif; ?>
</section>

<section>
    <div class="p-3 p-md-4 mb-3 rounded-3 border bg-light">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
            <div><h2 class="h3 mb-1"><i class="bi bi-buildings me-2"></i>Institution Mock Tests</h2><p class="text-muted mb-0">For students of participating coaching institutes and colleges. Student details and access code may be required.</p></div>
            <span class="badge bg-dark fs-6 align-self-start">Private Access</span>
        </div>
    </div>
    <?php if (!$privateTests): ?>
        <div class="mt-empty"><i class="bi bi-lock fs-2 text-muted"></i><h3 class="h5 mt-2">No institution tests are currently open</h3><p class="text-muted mb-0">Your institute will share the test link when a private test is published.</p></div>
    <?php else: ?>
        <div class="mt-grid"><?php foreach ($privateTests as $test) renderMockTestCard($test, true); ?></div>
    <?php endif; ?>
</section>
</div></main>
<?php include 'includes/footer.php'; ?>
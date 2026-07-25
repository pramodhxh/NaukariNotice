<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
$pageTitle = 'Free & Institution Mock Tests - Naukari Notice';
$metaDescription = 'Practice free mock tests or enter your institute access code for private tests.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-tests';
include 'includes/header.php';
include 'includes/navbar.php';

$publicTests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'mock_tests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $sql = "SELECT t.*, c.name AS category_name,
            (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
            FROM mock_tests t
            LEFT JOIN mock_test_categories c ON c.id=t.category_id
            WHERE t.publication_status='published'
              AND COALESCE(t.visibility,'public')='public'
              AND (t.start_at IS NULL OR t.start_at <= NOW())
              AND (t.expire_at IS NULL OR t.expire_at >= NOW())
            ORDER BY t.updated_at DESC, t.id DESC";
    if ($result = $conn->query($sql)) $publicTests = $result->fetch_all(MYSQLI_ASSOC);
}

function renderPublicMockTestCard(array $test): void
{
    ?>
    <article class="mt-card">
        <span class="badge bg-primary"><?= htmlspecialchars($test['category_name'] ?: 'Mock Test') ?></span>
        <h2><?= htmlspecialchars($test['title']) ?></h2>
        <?php if (!empty($test['description'])): ?><p class="text-muted small mb-0"><?= htmlspecialchars($test['description']) ?></p><?php endif; ?>
        <div class="mt-meta">
            <span class="mt-chip"><i class="bi bi-question-circle"></i> <?= (int)$test['question_count'] ?> Questions</span>
            <span class="mt-chip"><i class="bi bi-clock"></i> <?= (int)$test['duration_minutes'] ?> Minutes</span>
            <span class="mt-chip"><i class="bi bi-translate"></i> <?= htmlspecialchars($test['language']) ?></span>
        </div>
        <a class="btn btn-primary mt-auto" href="<?= htmlspecialchars(SITE_URL . '/mock-test/' . $test['slug']) ?>">Start Test <i class="bi bi-arrow-right ms-1"></i></a>
    </article>
    <?php
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/mock-tests.css'), ENT_QUOTES, 'UTF-8') ?>">
<main class="mt-page"><div class="container">
<section class="mt-hero"><h1><i class="bi bi-ui-checks-grid me-2"></i>Online Mock Tests</h1><p>Public practice tests and private institute examinations now use separate workflows.</p></section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end gap-3 mb-3"><div><h2 class="h3 mb-1">Free Public Mock Tests</h2><p class="text-muted mb-0">Open practice tests available to every visitor.</p></div></div>
    <?php if (!$publicTests): ?><div class="mt-empty"><i class="bi bi-journal-x fs-2 text-muted"></i><h3 class="h5 mt-2">No public mock tests available yet</h3></div><?php else: ?><div class="mt-grid"><?php foreach ($publicTests as $test) renderPublicMockTestCard($test); ?></div><?php endif; ?>
</section>

<section class="card border-0 shadow-sm overflow-hidden" style="border-radius:20px!important">
    <div class="row g-0 align-items-center">
        <div class="col-md-8 p-4 p-md-5" style="background:linear-gradient(135deg,#f7f1ff,#eef8ff)">
            <span class="badge bg-dark mb-3">Private Institute Access</span>
            <h2 class="h3">Tests organised by your coaching institute, college or organisation</h2>
            <p class="text-muted mb-3">Enter the access code shared by your institute. After verification, you can see every private test published for that institute.</p>
            <div class="d-flex flex-wrap gap-3 small"><span><i class="bi bi-person-check text-success me-1"></i>Only name required</span><span><i class="bi bi-list-check text-primary me-1"></i>All institute tests together</span><span><i class="bi bi-file-earmark-bar-graph text-warning me-1"></i>Detailed result and marksheet</span></div>
        </div>
        <div class="col-md-4 p-4 p-md-5 text-center text-white" style="background:linear-gradient(135deg,#6f2dbd,#4361ee)">
            <i class="bi bi-buildings fs-1"></i><h3 class="h5 mt-3">Institute Student Login</h3>
            <a class="btn btn-light btn-lg mt-2" href="<?=htmlspecialchars(rtrim(SITE_URL,'/').'/private-mock-tests.php')?>">Enter Access Code <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    </div>
</section>
</div></main>
<?php include 'includes/footer.php'; ?>
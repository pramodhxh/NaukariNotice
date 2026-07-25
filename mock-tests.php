<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
$pageTitle = 'Public & Private Mock Tests - Naukari Notice';
$metaDescription = 'Browse public NaukariNotice practice tests or private institute tests with separate access workflows.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-tests';

$publicTests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'mock_tests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $sql = "SELECT t.*, c.name AS category_name,
            (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
            FROM mock_tests t
            LEFT JOIN mock_test_categories c ON c.id=t.category_id
            WHERE t.publication_status='published'
              AND (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
            ORDER BY COALESCE(t.updated_at,t.created_at) DESC, t.id DESC";
    if ($queryResult = $conn->query($sql)) $publicTests = $queryResult->fetch_all(MYSQLI_ASSOC);
}

include 'includes/header.php';
include 'includes/navbar.php';

function renderPublicMockTestCard(array $publicTest): void
{
    $slug = trim((string)($publicTest['slug'] ?? ''));
    if ($slug === '') return;
    $testUrl = rtrim(SITE_URL, '/') . '/public-test/' . rawurlencode($slug);
    ?>
    <article class="mt-card">
        <span class="badge bg-primary"><?= htmlspecialchars($publicTest['category_name'] ?: 'Public Mock Test', ENT_QUOTES, 'UTF-8') ?></span>
        <h2><?= htmlspecialchars($publicTest['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if (!empty($publicTest['description'])): ?><p class="text-muted small mb-0"><?= htmlspecialchars($publicTest['description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <div class="mt-meta">
            <span class="mt-chip"><i class="bi bi-question-circle"></i> <?= (int)$publicTest['question_count'] ?> Questions</span>
            <span class="mt-chip"><i class="bi bi-clock"></i> <?= (int)$publicTest['duration_minutes'] ?> Minutes</span>
            <span class="mt-chip"><i class="bi bi-translate"></i> <?= htmlspecialchars((string)$publicTest['language'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <a class="btn btn-primary mt-auto" href="<?= htmlspecialchars($testUrl, ENT_QUOTES, 'UTF-8') ?>">Start Public Test <i class="bi bi-arrow-right ms-1"></i></a>
    </article>
    <?php
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/mock-tests.css'), ENT_QUOTES, 'UTF-8') ?>">
<style>
.mock-module-card{border:0;border-radius:22px;overflow:hidden;box-shadow:0 15px 40px rgba(15,23,42,.11);height:100%}.mock-module-public{background:linear-gradient(135deg,#eef6ff,#fff)}.mock-module-private{background:linear-gradient(135deg,#f8f1ff,#fff)}.mock-module-icon{width:62px;height:62px;border-radius:18px;display:grid;place-items:center;font-size:1.65rem}.mock-module-public .mock-module-icon{background:#dbeafe;color:#1d4ed8}.mock-module-private .mock-module-icon{background:#ede9fe;color:#6d28d9}.module-separation-note{border-left:5px solid #16a34a;background:#f0fdf4}
</style>
<main class="mt-page"><div class="container">
<section class="mt-hero"><h1><i class="bi bi-ui-checks-grid me-2"></i>Online Mock Tests</h1><p>Public practice tests and institute-private examinations now run as completely separate modules.</p></section>
<div class="alert module-separation-note mb-4"><strong>Separate workflows:</strong> Public tests use NaukariNotice branding and require no institute access. Private tests are institute-specific and require their assigned access code.</div>
<section class="row g-4 mb-5" aria-label="Mock test modules">
 <div class="col-md-6"><article class="card mock-module-card mock-module-public"><div class="card-body p-4 p-lg-5"><div class="mock-module-icon mb-3"><i class="bi bi-globe2"></i></div><span class="badge bg-primary mb-2">NaukariNotice Public Module</span><h2 class="h3">Public Mock Tests</h2><p class="text-muted">Open practice tests with NaukariNotice marksheets. No institute, student login or access code is involved.</p><a class="btn btn-primary btn-lg" href="#public-tests">View Public Tests <i class="bi bi-arrow-down ms-1"></i></a></div></article></div>
 <div class="col-md-6"><article class="card mock-module-card mock-module-private"><div class="card-body p-4 p-lg-5"><div class="mock-module-icon mb-3"><i class="bi bi-shield-lock"></i></div><span class="badge bg-dark mb-2">Institute Private Module</span><h2 class="h3">Private Mock Tests</h2><p class="text-muted">Institute-wise tests with student details and a unique access code for each test.</p><a class="btn btn-dark btn-lg" href="<?=htmlspecialchars(rtrim(SITE_URL,'/').'/private-mock-tests.php',ENT_QUOTES,'UTF-8')?>">Browse Private Tests <i class="bi bi-arrow-right ms-1"></i></a></div></article></div>
</section>
<section class="mb-5" id="public-tests"><div class="mb-3"><h2 class="h3 mb-1">Public Mock Tests</h2><p class="text-muted mb-0">Only public records are listed here.</p></div><?php if(!$publicTests):?><div class="mt-empty"><i class="bi bi-journal-x fs-2 text-muted"></i><h3 class="h5 mt-2">No public mock tests available yet</h3></div><?php else:?><div class="mt-grid"><?php foreach($publicTests as $publicTest)renderPublicMockTestCard($publicTest);?></div><?php endif;?></section>
</div></main>
<?php include 'includes/footer.php'; ?>

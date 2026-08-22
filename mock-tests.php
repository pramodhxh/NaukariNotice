<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
$seoTitle = 'Free Online Mock Test for Government Exams | Naukari Notice';
$seoDescription = 'Practice free online mock tests for government and competitive exams. Attempt timed questions, check instant results and improve exam preparation on Naukari Notice.';
$seoCanonical = rtrim(SITE_URL, '/') . '/mock-tests';
$seoType = 'website';
$seoBreadcrumbs = [
    ['name' => 'Naukari Notice', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Online Mock Tests', 'url' => $seoCanonical],
];
$seoAdditionalSchemas = [[
    '@type' => 'CollectionPage',
    '@id' => $seoCanonical . '#webpage',
    'url' => $seoCanonical,
    'name' => 'Free Online Mock Tests for Government Exams',
    'description' => $seoDescription,
    'isPartOf' => ['@id' => rtrim(SITE_URL, '/') . '/#website'],
    'about' => [
        ['@type' => 'Thing', 'name' => 'Government Exam Mock Tests'],
        ['@type' => 'Thing', 'name' => 'Competitive Exam Practice'],
        ['@type' => 'Thing', 'name' => 'Online Practice Tests']
    ],
    'inLanguage' => ['en-IN', 'hi-IN']
]];

$publicTests = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'mock_tests'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $sql = "SELECT t.*, c.name AS category_name,
            (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
            FROM mock_tests t
            LEFT JOIN mock_test_categories c ON c.id=t.category_id
            WHERE t.publication_status='published'
              AND (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
              AND (t.start_at IS NULL OR t.start_at<=NOW())
              AND (t.expire_at IS NULL OR t.expire_at>=NOW())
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
        <h2><a class="text-decoration-none text-reset" href="<?= htmlspecialchars($testUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($publicTest['title'], ENT_QUOTES, 'UTF-8') ?></a></h2>
        <?php if (!empty($publicTest['description'])): ?><p class="text-muted small mb-0"><?= htmlspecialchars($publicTest['description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <div class="mt-meta">
            <span class="mt-chip"><i class="bi bi-question-circle"></i> <?= (int)$publicTest['question_count'] ?> Questions</span>
            <span class="mt-chip"><i class="bi bi-clock"></i> <?= (int)$publicTest['duration_minutes'] ?> Minutes</span>
            <span class="mt-chip"><i class="bi bi-translate"></i> <?= htmlspecialchars((string)$publicTest['language'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <a class="btn btn-primary mt-auto" href="<?= htmlspecialchars($testUrl, ENT_QUOTES, 'UTF-8') ?>">Start Free Mock Test <i class="bi bi-arrow-right ms-1"></i></a>
    </article>
    <?php
}
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/mock-tests.css'), ENT_QUOTES, 'UTF-8') ?>">
<style>
.mock-module-card{border:0;border-radius:22px;overflow:hidden;box-shadow:0 15px 40px rgba(15,23,42,.11);height:100%}.mock-module-public{background:linear-gradient(135deg,#eef6ff,#fff)}.mock-module-private{background:linear-gradient(135deg,#f8f1ff,#fff)}.mock-module-icon{width:62px;height:62px;border-radius:18px;display:grid;place-items:center;font-size:1.65rem}.mock-module-public .mock-module-icon{background:#dbeafe;color:#1d4ed8}.mock-module-private .mock-module-icon{background:#ede9fe;color:#6d28d9}.module-separation-note{border-left:5px solid #16a34a;background:#f0fdf4}.mock-seo-intro{max-width:920px;margin:0 auto 24px;padding:18px 20px;border:1px solid #e5e7eb;border-radius:16px;background:#fff}.mock-seo-intro h2{font-size:1.25rem;font-weight:800;margin-bottom:8px}.mock-seo-intro p{margin:0;color:#64748b;line-height:1.65}.mock-seo-points{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.mock-seo-points span{font-size:.78rem;font-weight:700;padding:6px 9px;border-radius:999px;background:#f1f5f9;color:#334155}
</style>
<main class="mt-page"><div class="container">
<section class="mt-hero"><h1><i class="bi bi-ui-checks-grid me-2"></i>Free Online Mock Tests for Government Exams</h1><p>Practice government and competitive exam mock tests online with timed questions, instant results and marksheets.</p></section>
<section class="mock-seo-intro" aria-labelledby="mockPracticeTitle"><h2 id="mockPracticeTitle">Practice Government & Competitive Exam Mock Tests</h2><p>Choose a free public mock test below and practice exam-style questions online. Each test shows the number of questions, duration and language before you start. Use timed practice to check your preparation and review your result or marksheet after submission.</p><div class="mock-seo-points"><span>Free mock tests</span><span>Timed practice</span><span>Instant result</span><span>Mobile friendly</span></div></section>
<div class="alert module-separation-note mb-4"><strong>Separate workflows:</strong> Public tests use Naukari Notice branding and require no institute access. Private tests are institute-specific and require their assigned access code.</div>
<section class="row g-4 mb-5" aria-label="Mock test modules">
 <div class="col-md-6"><article class="card mock-module-card mock-module-public"><div class="card-body p-4 p-lg-5"><div class="mock-module-icon mb-3"><i class="bi bi-globe2"></i></div><span class="badge bg-primary mb-2">Naukari Notice Public Module</span><h2 class="h3">Free Public Mock Tests</h2><p class="text-muted">Open practice tests with Naukari Notice marksheets. No institute, student login or access code is involved.</p><a class="btn btn-primary btn-lg" href="#public-tests">View Free Mock Tests <i class="bi bi-arrow-down ms-1"></i></a></div></article></div>
 <div class="col-md-6"><article class="card mock-module-card mock-module-private"><div class="card-body p-4 p-lg-5"><div class="mock-module-icon mb-3"><i class="bi bi-shield-lock"></i></div><span class="badge bg-dark mb-2">Institute Private Module</span><h2 class="h3">Private Mock Tests</h2><p class="text-muted">Institute-wise tests with student details and a unique access code for each test.</p><a class="btn btn-dark btn-lg" href="<?=htmlspecialchars(rtrim(SITE_URL,'/').'/private-mock-tests.php',ENT_QUOTES,'UTF-8')?>">Browse Private Tests <i class="bi bi-arrow-right ms-1"></i></a></div></article></div>
</section>
<section class="mb-5" id="public-tests"><div class="mb-3"><h2 class="h3 mb-1">Available Online Mock Tests</h2><p class="text-muted mb-0">Choose a published test below to view its details and start practicing.</p></div><?php if(!$publicTests):?><div class="mt-empty"><i class="bi bi-journal-x fs-2 text-muted"></i><h3 class="h5 mt-2">No public mock tests available yet</h3></div><?php else:?><div class="mt-grid"><?php foreach($publicTests as $publicTest)renderPublicMockTestCard($publicTest);?></div><?php endif;?></section>
<section class="mock-seo-intro" aria-labelledby="mockMoreTitle"><h2 id="mockMoreTitle">More Naukari Notice Resources</h2><p>After practice, explore <a href="<?=htmlspecialchars(rtrim(SITE_URL,'/').'/jobs.php',ENT_QUOTES,'UTF-8')?>">latest government jobs</a>, prepare application photos with the <a href="<?=htmlspecialchars(rtrim(SITE_URL,'/').'/tools/image-resizer',ENT_QUOTES,'UTF-8')?>">free online image resizer</a>, or take a break and <a href="<?=htmlspecialchars(rtrim(SITE_URL,'/').'/chess/',ENT_QUOTES,'UTF-8')?>">play chess online</a>.</p></section>
</div></main>
<?php include 'includes/footer.php'; ?>

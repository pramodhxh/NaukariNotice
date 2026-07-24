<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'SEO & Sitemap Audit';

function seoAuditTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function seoAuditColumnExists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function seoAuditCount(mysqli $conn, string $sql): int
{
    try {
        $result = $conn->query($sql);
        if (!$result) return 0;
        $row = $result->fetch_row();
        return (int) ($row[0] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function seoAuditPublishedCondition(mysqli $conn, string $table): string
{
    if (seoAuditColumnExists($conn, $table, 'publication_status')) {
        return "publication_status = 'published'";
    }
    if (seoAuditColumnExists($conn, $table, 'status')) {
        return "status IN ('published','Active')";
    }
    return '1=1';
}

$baseUrl = rtrim((string) SITE_URL, '/');
$rows = [];

$staticPaths = [
    '/', '/jobs.php', '/private-jobs.php', '/results.php', '/admit-card.php',
    '/answer-keys.php', '/syllabus.php', '/admissions.php', '/scholarships.php',
    '/schemes.php', '/important-links.php', '/contact-us.php', '/about-us.php',
    '/privacy-policy.php', '/disclaimer.php', '/terms-and-conditions.php',
    '/editorial-policy.php', '/why-trust-us.php', '/dmca-policy.php'
];
$staticCount = 0;
foreach ($staticPaths as $path) {
    $file = dirname(__DIR__) . ($path === '/' ? '/index.php' : $path);
    if ($path === '/' || is_file($file)) $staticCount++;
}
if (is_file(dirname(__DIR__) . '/image-resizer.php')) $staticCount++;
$rows[] = ['Static pages', 'static-sitemap.xml', $staticCount, $staticCount, 0, 'Homepage, listing pages, policy pages and image resizer'];

if (seoAuditTableExists($conn, 'jobs')) {
    $published = seoAuditPublishedCondition($conn, 'jobs');
    $deleted = seoAuditColumnExists($conn, 'jobs', 'deleted_at') ? ' AND deleted_at IS NULL' : '';
    $eligible = seoAuditCount($conn, "SELECT COUNT(*) FROM jobs WHERE {$published}{$deleted}");
    $inSitemap = seoAuditCount($conn, "SELECT COUNT(*) FROM jobs WHERE {$published}{$deleted} AND slug IS NOT NULL AND TRIM(slug) <> ''");
    $rows[] = ['Jobs', 'jobs-sitemap.xml', $eligible, $inSitemap, max(0, $eligible - $inSitemap), 'Published jobs with a valid slug'];
}

if (seoAuditTableExists($conn, 'mock_tests')) {
    $published = seoAuditPublishedCondition($conn, 'mock_tests');
    $timeRules = '';
    if (seoAuditColumnExists($conn, 'mock_tests', 'start_at')) $timeRules .= ' AND (start_at IS NULL OR start_at <= NOW())';
    if (seoAuditColumnExists($conn, 'mock_tests', 'expire_at')) $timeRules .= ' AND (expire_at IS NULL OR expire_at >= NOW())';
    $eligible = seoAuditCount($conn, "SELECT COUNT(*) FROM mock_tests WHERE {$published}{$timeRules}") + 1;
    $inSitemap = seoAuditCount($conn, "SELECT COUNT(*) FROM mock_tests WHERE {$published}{$timeRules} AND slug IS NOT NULL AND TRIM(slug) <> ''") + 1;
    $rows[] = ['Mock tests', 'mock-tests-sitemap.xml', $eligible, $inSitemap, max(0, $eligible - $inSitemap), 'Includes the mock-test listing page'];
}

if (seoAuditTableExists($conn, 'nn_news_posts')) {
    $published = seoAuditPublishedCondition($conn, 'nn_news_posts');
    $dateRule = seoAuditColumnExists($conn, 'nn_news_posts', 'published_at') ? ' AND published_at IS NOT NULL AND published_at <= NOW()' : '';
    $eligible = seoAuditCount($conn, "SELECT COUNT(*) FROM nn_news_posts WHERE {$published}{$dateRule}") + 1;
    $inSitemap = seoAuditCount($conn, "SELECT COUNT(*) FROM nn_news_posts WHERE {$published}{$dateRule} AND slug IS NOT NULL AND TRIM(slug) <> ''") + 1;
    $rows[] = ['NN News', 'nn-news-sitemap.xml', $eligible, $inSitemap, max(0, $eligible - $inSitemap), 'Includes the NN News listing page'];
}

$manualTypes = [
    'result' => ['Results', 'results-sitemap.xml'],
    'admit_card' => ['Admit cards', 'admit-cards-sitemap.xml'],
    'answer_key' => ['Answer keys', 'answer-keys-sitemap.xml'],
    'syllabus' => ['Syllabus', 'syllabus-sitemap.xml'],
    'admission' => ['Admissions', 'admissions-sitemap.xml'],
    'scholarship' => ['Scholarships', 'scholarships-sitemap.xml'],
    'scheme' => ['Schemes', 'schemes-sitemap.xml'],
    'important_link' => ['Important links', 'important-links-sitemap.xml'],
];

if (seoAuditTableExists($conn, 'manual_contents')) {
    foreach ($manualTypes as $type => [$label, $sitemap]) {
        $safeType = $conn->real_escape_string($type);
        $published = seoAuditPublishedCondition($conn, 'manual_contents');
        $eligible = seoAuditCount($conn, "SELECT COUNT(*) FROM manual_contents WHERE content_type = '{$safeType}' AND {$published}");
        $inSitemap = seoAuditCount($conn, "SELECT COUNT(*) FROM manual_contents WHERE content_type = '{$safeType}' AND {$published} AND slug IS NOT NULL AND TRIM(slug) <> ''");
        $rows[] = [$label, $sitemap, $eligible, $inSitemap, max(0, $eligible - $inSitemap), 'Published manual-content records with a valid slug'];
    }
}

$totalEligible = array_sum(array_column($rows, 2));
$totalInSitemap = array_sum(array_column($rows, 3));
$totalMissing = array_sum(array_column($rows, 4));
$health = $totalEligible > 0 ? (int) round(($totalInSitemap / $totalEligible) * 100) : 100;

$missingJobs = [];
if (seoAuditTableExists($conn, 'jobs')) {
    $published = seoAuditPublishedCondition($conn, 'jobs');
    $deleted = seoAuditColumnExists($conn, 'jobs', 'deleted_at') ? ' AND deleted_at IS NULL' : '';
    $result = $conn->query("SELECT id, title FROM jobs WHERE {$published}{$deleted} AND (slug IS NULL OR TRIM(slug) = '') ORDER BY id DESC LIMIT 100");
    if ($result) $missingJobs = $result->fetch_all(MYSQLI_ASSOC);
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="mb-1">SEO &amp; Sitemap Audit</h2>
            <p class="text-muted mb-0">Compares published database records with URLs eligible for your XML sitemaps.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="<?= htmlspecialchars($baseUrl . '/sitemap.xml', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><i class="bi bi-diagram-3 me-1"></i> Open Sitemap</a>
            <a class="btn btn-primary" href="<?= SITE_URL ?>/admin/seo-dashboard.php"><i class="bi bi-arrow-clockwise me-1"></i> Refresh Audit</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">SEO sitemap health</div><div class="display-6 fw-bold"><?= $health ?>%</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Eligible public URLs</div><div class="display-6 fw-bold"><?= $totalEligible ?></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">URLs generated</div><div class="display-6 fw-bold text-success"><?= $totalInSitemap ?></div></div></div></div>
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Missing from sitemap</div><div class="display-6 fw-bold <?= $totalMissing ? 'text-danger' : 'text-success' ?>"><?= $totalMissing ?></div></div></div></div>
    </div>

    <div class="alert alert-info">
        <strong>Important:</strong> “URLs generated” is your current sitemap coverage. Google Search Console’s discovered-page number can update later after Google rereads the child sitemaps. This dashboard does not claim a URL is indexed; Google indexing status requires Search Console data.
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-list-check me-1"></i> Sitemap coverage by content type</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Section</th><th>Sitemap</th><th>Eligible</th><th>Generated</th><th>Missing</th><th>Status</th><th>Notes</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as [$label, $sitemap, $eligible, $generated, $missing, $note]): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><a href="<?= htmlspecialchars($baseUrl . '/' . $sitemap, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><?= htmlspecialchars($sitemap, ENT_QUOTES, 'UTF-8') ?></a></td>
                            <td><?= (int) $eligible ?></td>
                            <td><?= (int) $generated ?></td>
                            <td class="<?= $missing ? 'text-danger fw-bold' : 'text-success' ?>"><?= (int) $missing ?></td>
                            <td><span class="badge <?= $missing ? 'text-bg-danger' : 'text-bg-success' ?>"><?= $missing ? 'Needs attention' : 'Healthy' ?></span></td>
                            <td class="text-muted small"><?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr class="table-light fw-bold"><td colspan="2">Total</td><td><?= $totalEligible ?></td><td><?= $totalInSitemap ?></td><td><?= $totalMissing ?></td><td colspan="2"></td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>

    <?php if ($missingJobs): ?>
        <div class="card mb-4 border-danger">
            <div class="card-header text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Published jobs missing a slug</div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>ID</th><th>Title</th><th></th></tr></thead><tbody>
            <?php foreach ($missingJobs as $job): ?><tr><td><?= (int) $job['id'] ?></td><td><?= htmlspecialchars($job['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= SITE_URL ?>/admin/jobs/edit-job.php?id=<?= (int) $job['id'] ?>">Fix</a></td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><i class="bi bi-google me-1"></i> Search Console comparison</div>
        <div class="card-body">
            <p class="mb-2">Compare <strong><?= $totalInSitemap ?></strong> generated webpage URLs with the latest “Discovered pages” number shown for <code>sitemap.xml</code> in Google Search Console.</p>
            <p class="mb-0 text-muted">Image sitemap entries and Google News-specific processing are not counted as ordinary canonical webpage URLs in this total.</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

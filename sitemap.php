<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=1800, stale-while-revalidate=3600');

function smEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function smDate($value): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') return '';
    $timestamp = strtotime($value);
    return $timestamp !== false ? date('c', $timestamp) : '';
}

function smTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function smColumnExists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function smPrintUrlset(array $urls): void
{
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $url) {
        echo "  <url>\n";
        echo '    <loc>' . smEscape($url['loc']) . "</loc>\n";
        if (!empty($url['lastmod'])) {
            echo '    <lastmod>' . smEscape($url['lastmod']) . "</lastmod>\n";
        }
        echo "  </url>\n";
    }
    echo '</urlset>';
}

function smLatestDatabaseDate(mysqli $conn, string $table, array $dateColumns, array $conditions = []): string
{
    if (!smTableExists($conn, $table)) return '';

    $dateColumn = '';
    foreach ($dateColumns as $candidate) {
        if (smColumnExists($conn, $table, $candidate)) {
            $dateColumn = $candidate;
            break;
        }
    }
    if ($dateColumn === '') return '';

    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $sql = "SELECT MAX(`{$dateColumn}`) AS latest_date FROM `{$safeTable}`";
    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $result = $conn->query($sql);
    if (!$result instanceof mysqli_result) return '';
    $row = $result->fetch_assoc();
    return smDate($row['latest_date'] ?? '');
}

$baseUrl = defined('SITE_URL') ? rtrim((string) SITE_URL, '/') : 'https://www.naukarinotice.in';
$type = strtolower(trim((string) ($_GET['type'] ?? 'index')));

$typeMap = [
    'results' => 'result',
    'admit-cards' => 'admit_card',
    'answer-keys' => 'answer_key',
    'syllabus' => 'syllabus',
    'admissions' => 'admission',
    'scholarships' => 'scholarship',
    'schemes' => 'scheme',
    'important-links' => 'important_link',
];

$sitemapTypes = ['static', 'jobs', 'mock-tests', 'nn-news', 'results', 'admit-cards', 'answer-keys', 'syllabus', 'admissions', 'scholarships', 'schemes', 'important-links', 'chess'];

if ($type === 'index') {
    $staticFiles = [
        '/index.php', '/jobs.php', '/private-jobs.php', '/results.php', '/admit-card.php',
        '/answer-keys.php', '/syllabus.php', '/admissions.php', '/scholarships.php',
        '/schemes.php', '/important-links.php', '/contact-us.php', '/about-us.php',
        '/privacy-policy.php', '/disclaimer.php', '/terms-and-conditions.php',
        '/editorial-policy.php', '/why-trust-us.php', '/dmca-policy.php', '/site-map.php',
        '/image-resizer.php',
    ];
    $latestStaticTimestamp = 0;
    foreach ($staticFiles as $relativeFile) {
        $file = __DIR__ . $relativeFile;
        if (is_file($file)) $latestStaticTimestamp = max($latestStaticTimestamp, (int) filemtime($file));
    }

    $indexLastmods = [
        'static' => $latestStaticTimestamp > 0 ? date('c', $latestStaticTimestamp) : '',
        'jobs' => smLatestDatabaseDate(
            $conn,
            'jobs',
            ['updated_at', 'published_at', 'created_at', 'post_update'],
            array_values(array_filter([
                smColumnExists($conn, 'jobs', 'publication_status') ? "publication_status = 'published'" : null,
                smColumnExists($conn, 'jobs', 'deleted_at') ? 'deleted_at IS NULL' : null,
            ]))
        ),
        'mock-tests' => smLatestDatabaseDate(
            $conn,
            'mock_tests',
            ['updated_at', 'published_at', 'created_at'],
            array_values(array_filter([
                smColumnExists($conn, 'mock_tests', 'publication_status') ? "publication_status = 'published'" : null,
                smColumnExists($conn, 'mock_tests', 'visibility') ? "(visibility = 'public' OR visibility IS NULL OR visibility = '')" : null,
                smColumnExists($conn, 'mock_tests', 'start_at') ? '(start_at IS NULL OR start_at <= NOW())' : null,
                smColumnExists($conn, 'mock_tests', 'expire_at') ? '(expire_at IS NULL OR expire_at >= NOW())' : null,
            ]))
        ),
        'nn-news' => smLatestDatabaseDate(
            $conn,
            'nn_news_posts',
            ['updated_at', 'published_at', 'created_at'],
            array_values(array_filter([
                smColumnExists($conn, 'nn_news_posts', 'publication_status') ? "publication_status = 'published'" : null,
                smColumnExists($conn, 'nn_news_posts', 'published_at') ? 'published_at IS NOT NULL AND published_at <= NOW()' : null,
            ]))
        ),
    ];

    foreach ($typeMap as $sitemapName => $contentType) {
        $conditions = ["content_type = '" . $conn->real_escape_string($contentType) . "'"];
        if (smColumnExists($conn, 'manual_contents', 'publication_status')) {
            $conditions[] = "publication_status = 'published'";
        }
        $indexLastmods[$sitemapName] = smLatestDatabaseDate(
            $conn,
            'manual_contents',
            ['updated_at', 'published_at', 'created_at'],
            $conditions
        );
    }

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($sitemapTypes as $name) {
        echo "  <sitemap>\n";
        echo '    <loc>' . smEscape($baseUrl . '/' . $name . '-sitemap.xml') . "</loc>\n";
        $lastmod = $indexLastmods[$name] ?? '';
        if ($lastmod !== '') {
            echo '    <lastmod>' . smEscape($lastmod) . "</lastmod>\n";
        }
        echo "  </sitemap>\n";
    }
    echo '</sitemapindex>';
    exit;
}

$urls = [];
$seen = [];
$addUrl = static function (string $loc, string $lastmod = '') use (&$urls, &$seen): void {
    $loc = trim($loc);
    if ($loc === '' || isset($seen[$loc])) return;
    $seen[$loc] = true;
    $urls[] = ['loc' => $loc, 'lastmod' => $lastmod];
};

if ($type === 'static') {
    $staticPages = [
        '/', '/jobs.php', '/private-jobs.php', '/results.php', '/admit-card.php',
        '/answer-keys.php', '/syllabus.php', '/admissions.php', '/scholarships.php',
        '/schemes.php', '/important-links.php', '/contact-us.php', '/about-us.php',
        '/privacy-policy.php', '/disclaimer.php', '/terms-and-conditions.php',
        '/editorial-policy.php', '/why-trust-us.php', '/dmca-policy.php',
    ];
    foreach ($staticPages as $path) {
        $file = __DIR__ . ($path === '/' ? '/index.php' : $path);
        if ($path !== '/' && !is_file($file)) continue;
        $addUrl($baseUrl . $path, is_file($file) ? date('c', filemtime($file)) : '');
    }
    $siteMapFile = __DIR__ . '/site-map.php';
    if (is_file($siteMapFile)) {
        // This human-readable sitemap also renders recent database content.
        // Omit lastmod instead of publishing a misleading PHP file timestamp.
        $addUrl($baseUrl . '/site-map');
    }
    $imageResizerFile = __DIR__ . '/image-resizer.php';
    if (is_file($imageResizerFile)) {
        $addUrl($baseUrl . '/tools/image-resizer', date('c', filemtime($imageResizerFile)));
    }
    smPrintUrlset($urls);
    exit;
}

if ($type === 'jobs' && smTableExists($conn, 'jobs')) {
    $select = ['id', 'title', 'slug'];
    foreach (['updated_at', 'published_at', 'created_at', 'post_update'] as $column) {
        if (smColumnExists($conn, 'jobs', $column)) $select[] = $column;
    }
    $conditions = ['id > 0'];
    if (smColumnExists($conn, 'jobs', 'publication_status')) $conditions[] = "publication_status = 'published'";
    elseif (smColumnExists($conn, 'jobs', 'status')) $conditions[] = "status = 'published'";
    if (smColumnExists($conn, 'jobs', 'deleted_at')) $conditions[] = 'deleted_at IS NULL';

    $sql = 'SELECT ' . implode(', ', array_unique($select)) . ' FROM jobs WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id DESC';
    $result = $conn->query($sql);
    if ($result instanceof mysqli_result) {
        while ($job = $result->fetch_assoc()) {
            $dateValue = $job['updated_at'] ?? $job['published_at'] ?? $job['created_at'] ?? $job['post_update'] ?? '';
            $addUrl(jobPublicUrl($job, 'jobs'), smDate($dateValue));
        }
    }
    smPrintUrlset($urls);
    exit;
}

if ($type === 'mock-tests') {
    $listingFile = __DIR__ . '/mock-tests.php';
    $addUrl($baseUrl . '/mock-tests', is_file($listingFile) ? date('c', filemtime($listingFile)) : '');

    if (smTableExists($conn, 'mock_tests')) {
        $select = ['id', 'slug'];
        foreach (['updated_at', 'published_at', 'created_at'] as $column) {
            if (smColumnExists($conn, 'mock_tests', $column)) $select[] = $column;
        }
        $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];
        if (smColumnExists($conn, 'mock_tests', 'publication_status')) $conditions[] = "publication_status = 'published'";
        elseif (smColumnExists($conn, 'mock_tests', 'status')) $conditions[] = "status = 'published'";
        if (smColumnExists($conn, 'mock_tests', 'visibility')) $conditions[] = "(visibility = 'public' OR visibility IS NULL OR visibility = '')";
        if (smColumnExists($conn, 'mock_tests', 'start_at')) $conditions[] = '(start_at IS NULL OR start_at <= NOW())';
        if (smColumnExists($conn, 'mock_tests', 'expire_at')) $conditions[] = '(expire_at IS NULL OR expire_at >= NOW())';

        $sql = 'SELECT ' . implode(', ', array_unique($select)) . ' FROM mock_tests WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id DESC';
        $result = $conn->query($sql);
        if ($result instanceof mysqli_result) {
            while ($test = $result->fetch_assoc()) {
                $dateValue = $test['updated_at'] ?? $test['published_at'] ?? $test['created_at'] ?? '';
                $addUrl($baseUrl . '/public-test/' . rawurlencode((string) $test['slug']), smDate($dateValue));
            }
        }
    }
    smPrintUrlset($urls);
    exit;
}

if ($type === 'nn-news') {
    $listingFile = __DIR__ . '/nn-news.php';
    $addUrl($baseUrl . '/nn-news', is_file($listingFile) ? date('c', filemtime($listingFile)) : '');

    if (smTableExists($conn, 'nn_news_posts')) {
        $select = ['id', 'slug'];
        foreach (['updated_at', 'published_at', 'created_at'] as $column) {
            if (smColumnExists($conn, 'nn_news_posts', $column)) $select[] = $column;
        }
        $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];
        if (smColumnExists($conn, 'nn_news_posts', 'publication_status')) $conditions[] = "publication_status = 'published'";
        if (smColumnExists($conn, 'nn_news_posts', 'published_at')) $conditions[] = 'published_at IS NOT NULL AND published_at <= NOW()';

        $sql = 'SELECT ' . implode(', ', array_unique($select)) . ' FROM nn_news_posts WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id DESC';
        $result = $conn->query($sql);
        if ($result instanceof mysqli_result) {
            while ($post = $result->fetch_assoc()) {
                $dateValue = $post['updated_at'] ?? $post['published_at'] ?? $post['created_at'] ?? '';
                $addUrl($baseUrl . '/nn-news/' . rawurlencode((string) $post['slug']), smDate($dateValue));
            }
        }
    }
    smPrintUrlset($urls);
    exit;
}

$contentType = $typeMap[$type] ?? '';
if ($contentType !== '' && smTableExists($conn, 'manual_contents')) {
    $select = ['id', 'content_type', 'slug'];
    foreach (['updated_at', 'published_at', 'created_at'] as $column) {
        if (smColumnExists($conn, 'manual_contents', $column)) $select[] = $column;
    }
    $conditions = ["content_type = '" . $conn->real_escape_string($contentType) . "'"];
    if (smColumnExists($conn, 'manual_contents', 'publication_status')) $conditions[] = "publication_status = 'published'";

    $sql = 'SELECT ' . implode(', ', array_unique($select)) . ' FROM manual_contents WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id DESC';
    $result = $conn->query($sql);
    if ($result instanceof mysqli_result) {
        while ($content = $result->fetch_assoc()) {
            $dateValue = $content['updated_at'] ?? $content['published_at'] ?? $content['created_at'] ?? '';
            $addUrl(contentPublicUrl($content, $contentType), smDate($dateValue));
        }
    }
    smPrintUrlset($urls);
    exit;
}

http_response_code(404);
smPrintUrlset([]);

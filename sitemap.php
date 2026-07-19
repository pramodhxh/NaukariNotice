<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=1800, stale-while-revalidate=3600');

function sitemapXmlEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function sitemapIsoDate($value): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') return '';

    $timestamp = strtotime($value);
    return $timestamp !== false ? date('Y-m-d', $timestamp) : '';
}

function sitemapTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function sitemapColumnExists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

$baseUrl = defined('SITE_URL')
    ? rtrim((string) SITE_URL, '/')
    : 'https://www.naukarinotice.in';

$urls = [];
$seen = [];

$addUrl = static function (string $loc, string $lastmod = '') use (&$urls, &$seen): void {
    $loc = trim($loc);

    if ($loc === '' || isset($seen[$loc])) return;

    $seen[$loc] = true;
    $urls[] = ['loc' => $loc, 'lastmod' => $lastmod];
};

$staticPages = [
    '/',
    '/jobs.php',
    '/private-jobs.php',
    '/results.php',
    '/admit-card.php',
    '/answer-keys.php',
    '/syllabus.php',
    '/admissions.php',
    '/scholarships.php',
    '/schemes.php',
    '/important-links.php',
    '/contact-us.php',
    '/about-us.php',
    '/privacy-policy.php',
    '/disclaimer.php',
    '/terms-and-conditions.php',
    '/editorial-policy.php',
    '/why-trust-us.php',
    '/dmca-policy.php',
];

foreach ($staticPages as $path) {
    $absolutePath = __DIR__ . ($path === '/' ? '/index.php' : $path);

    if ($path === '/' || is_file($absolutePath)) {
        $lastmod = is_file($absolutePath)
            ? date('Y-m-d', filemtime($absolutePath))
            : '';

        $addUrl($baseUrl . $path, $lastmod);
    }
}

if (sitemapTableExists($conn, 'jobs')) {
    $select = ['id', 'title', 'slug'];

    foreach (['updated_at', 'created_at', 'published_at', 'post_update'] as $dateColumn) {
        if (sitemapColumnExists($conn, 'jobs', $dateColumn)) {
            $select[] = $dateColumn;
        }
    }

    $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];

    if (sitemapColumnExists($conn, 'jobs', 'publication_status')) {
        $conditions[] = "publication_status = 'published'";
    } elseif (sitemapColumnExists($conn, 'jobs', 'status')) {
        $conditions[] = "status = 'published'";
    }

    if (sitemapColumnExists($conn, 'jobs', 'deleted_at')) {
        $conditions[] = 'deleted_at IS NULL';
    }

    $sql = 'SELECT ' . implode(', ', array_unique($select))
        . ' FROM jobs WHERE ' . implode(' AND ', $conditions)
        . ' ORDER BY id DESC';

    $result = $conn->query($sql);

    if ($result instanceof mysqli_result) {
        while ($job = $result->fetch_assoc()) {
            $dateValue = $job['updated_at']
                ?? $job['published_at']
                ?? $job['created_at']
                ?? $job['post_update']
                ?? '';

            $addUrl(jobPublicUrl($job, 'jobs'), sitemapIsoDate($dateValue));
        }
    }
}

if (sitemapTableExists($conn, 'manual_contents')) {
    $manualRoutes = [
        'result' => 'result',
        'admit_card' => 'admit-card',
        'answer_key' => 'answer-key',
        'syllabus' => 'syllabus',
        'admission' => 'admission',
        'scholarship' => 'scholarship',
        'scheme' => 'scheme',
        'important_link' => 'important-link',
    ];
    $select = ['id', 'content_type', 'slug'];

    foreach (['updated_at', 'published_at', 'created_at'] as $dateColumn) {
        if (sitemapColumnExists($conn, 'manual_contents', $dateColumn)) {
            $select[] = $dateColumn;
        }
    }

    $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];
    if (sitemapColumnExists($conn, 'manual_contents', 'publication_status')) {
        $conditions[] = "publication_status = 'published'";
    }

    $sql = 'SELECT ' . implode(', ', array_unique($select))
        . ' FROM manual_contents WHERE ' . implode(' AND ', $conditions)
        . ' ORDER BY id DESC';
    $result = $conn->query($sql);

    if ($result instanceof mysqli_result) {
        while ($content = $result->fetch_assoc()) {
            $route = $manualRoutes[(string) ($content['content_type'] ?? '')] ?? '';
            if ($route === '') continue;

            $dateValue = $content['updated_at']
                ?? $content['published_at']
                ?? $content['created_at']
                ?? '';
            $addUrl(
                $baseUrl . '/' . $route . '/' . rawurlencode((string) $content['slug']),
                sitemapIsoDate($dateValue)
            );
        }
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . sitemapXmlEscape($url['loc']) . "</loc>\n";

    if ($url['lastmod'] !== '') {
        echo '    <lastmod>' . sitemapXmlEscape($url['lastmod']) . "</lastmod>\n";
    }

    echo "  </url>\n";
}

echo '</urlset>';


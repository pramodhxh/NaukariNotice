<?php
/**
 * NaukariNotice Dynamic XML Sitemap
 * Compatible with local, staging and production databases.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/xml; charset=UTF-8');

function sitemapEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function sitemapUrl(string $path = ''): string
{
    $baseUrl = defined('SITE_URL') ? rtrim((string) SITE_URL, '/') : '';

    if ($path === '' || $path === '/') {
        return $baseUrl . '/';
    }

    return $baseUrl . '/' . ltrim($path, '/');
}

function sitemapDate($value): string
{
    $value = trim((string) ($value ?? ''));

    if ($value === '') {
        return '';
    }

    $value = preg_replace('/\s*\|\s*.*/', '', $value);
    $value = trim((string) $value);

    $formats = [
        'Y-m-d H:i:s',
        'Y-m-d',
        'd/m/Y',
        'd-m-Y',
        'd.m.Y',
        'd F Y',
        'j F Y',
        'd M Y',
        'j M Y'
    ];

    foreach ($formats as $format) {
        $date = DateTime::createFromFormat('!' . $format, $value);

        if ($date instanceof DateTime) {
            $errors = DateTime::getLastErrors();

            if (
                $errors === false ||
                (
                    (int) ($errors['warning_count'] ?? 0) === 0 &&
                    (int) ($errors['error_count'] ?? 0) === 0
                )
            ) {
                return $date->format('Y-m-d');
            }
        }
    }

    $timestamp = strtotime($value);

    return $timestamp !== false ? date('Y-m-d', $timestamp) : '';
}

function getJobsTableColumns(mysqli $conn): array
{
    $columns = [];
    $result = $conn->query('SHOW COLUMNS FROM jobs');

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    }

    return $columns;
}

$staticPages = [
    ['loc' => sitemapUrl('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
    ['loc' => sitemapUrl('jobs.php'), 'changefreq' => 'daily', 'priority' => '0.9'],
    ['loc' => sitemapUrl('results.php'), 'changefreq' => 'daily', 'priority' => '0.8'],
    ['loc' => sitemapUrl('admit-card.php'), 'changefreq' => 'daily', 'priority' => '0.8'],
    ['loc' => sitemapUrl('answer-key.php'), 'changefreq' => 'daily', 'priority' => '0.8'],
    ['loc' => sitemapUrl('syllabus.php'), 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['loc' => sitemapUrl('admissions.php'), 'changefreq' => 'weekly', 'priority' => '0.7'],
    ['loc' => sitemapUrl('scholarships.php'), 'changefreq' => 'weekly', 'priority' => '0.7'],
    ['loc' => sitemapUrl('schemes.php'), 'changefreq' => 'weekly', 'priority' => '0.7']
];

$jobPages = [];
$columns = getJobsTableColumns($conn);

$dateColumns = [];
foreach (['updated_at', 'created_at', 'post_update'] as $column) {
    if (in_array($column, $columns, true)) {
        $dateColumns[] = $column;
    }
}

$selectColumns = ['id', 'slug'];
foreach ($dateColumns as $column) {
    $selectColumns[] = $column;
}

$sql = 'SELECT ' . implode(', ', $selectColumns) . ' FROM jobs ORDER BY id DESC';
$result = $conn->query($sql);

if ($result) {
    while ($job = $result->fetch_assoc()) {
        $lastModified = '';

        foreach ($dateColumns as $column) {
            $candidate = sitemapDate($job[$column] ?? '');

            if ($candidate !== '') {
                $lastModified = $candidate;
                break;
            }
        }

        $jobPages[] = [
            'loc' => sitemapUrl(
                'job/' . rawurlencode(
                    trim((string) ($job['slug'] ?? '')) !== ''
                        ? (string) $job['slug']
                        : 'job-' . (int) $job['id']
                )
            ),
            'lastmod' => $lastModified,
            'changefreq' => 'weekly',
            'priority' => '0.8'
        ];
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

foreach (array_merge($staticPages, $jobPages) as $page) {
    echo "    <url>" . PHP_EOL;
    echo '        <loc>' . sitemapEscape($page['loc']) . '</loc>' . PHP_EOL;

    if (!empty($page['lastmod'])) {
        echo '        <lastmod>' . sitemapEscape($page['lastmod']) . '</lastmod>' . PHP_EOL;
    }

    echo '        <changefreq>' . sitemapEscape($page['changefreq']) . '</changefreq>' . PHP_EOL;
    echo '        <priority>' . sitemapEscape($page['priority']) . '</priority>' . PHP_EOL;
    echo "    </url>" . PHP_EOL;
}

echo '</urlset>';

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=1800, stale-while-revalidate=3600');

function pmsEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function pmsColumnExists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = $conn->real_escape_string($column);
    try {
        $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        return $result instanceof mysqli_result && $result->num_rows > 0;
    } catch (Throwable $exception) {
        return false;
    }
}

function pmsDate($value): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') return '';
    $timestamp = strtotime($value);
    return $timestamp === false ? '' : date('c', $timestamp);
}

$baseUrl = defined('SITE_URL')
    ? rtrim((string) SITE_URL, '/')
    : 'https://www.naukarinotice.in';
$urls = [];
$urls[] = [
    'loc' => $baseUrl . '/mock-tests',
    'lastmod' => is_file(__DIR__ . '/mock-tests.php')
        ? date('c', (int) filemtime(__DIR__ . '/mock-tests.php'))
        : '',
];

try {
    $tableResult = $conn->query("SHOW TABLES LIKE 'mock_tests'");
    if ($tableResult instanceof mysqli_result && $tableResult->num_rows > 0) {
        $select = ['id', 'slug'];
        foreach (['updated_at', 'published_at', 'created_at'] as $column) {
            if (pmsColumnExists($conn, 'mock_tests', $column)) $select[] = $column;
        }

        $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];
        if (pmsColumnExists($conn, 'mock_tests', 'publication_status')) {
            $conditions[] = "publication_status = 'published'";
        } elseif (pmsColumnExists($conn, 'mock_tests', 'status')) {
            $conditions[] = "status = 'published'";
        }
        if (pmsColumnExists($conn, 'mock_tests', 'visibility')) {
            $conditions[] = "(visibility = 'public' OR visibility IS NULL OR visibility = '')";
        }
        if (pmsColumnExists($conn, 'mock_tests', 'start_at')) {
            $conditions[] = '(start_at IS NULL OR start_at <= NOW())';
        }
        if (pmsColumnExists($conn, 'mock_tests', 'expire_at')) {
            $conditions[] = '(expire_at IS NULL OR expire_at >= NOW())';
        }

        $sql = 'SELECT ' . implode(', ', array_unique($select))
            . ' FROM mock_tests WHERE ' . implode(' AND ', $conditions)
            . ' ORDER BY id DESC';
        $result = $conn->query($sql);
        if ($result instanceof mysqli_result) {
            while ($test = $result->fetch_assoc()) {
                $dateValue = $test['updated_at']
                    ?? $test['published_at']
                    ?? $test['created_at']
                    ?? '';
                $urls[] = [
                    'loc' => $baseUrl . '/public-test/' . rawurlencode((string) $test['slug']),
                    'lastmod' => pmsDate($dateValue),
                ];
            }
        }
    }
} catch (Throwable $exception) {
    // Keep the sitemap valid even when the optional mock-test tables are unavailable.
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . pmsEscape((string) $url['loc']) . "</loc>\n";
    if ((string) $url['lastmod'] !== '') {
        echo '    <lastmod>' . pmsEscape((string) $url['lastmod']) . "</lastmod>\n";
    }
    echo "  </url>\n";
}
echo '</urlset>';

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';
require_once __DIR__ . '/includes/nn-news-functions.php';

header('Content-Type: application/rss+xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=900, stale-while-revalidate=1800');

function rssEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function rssTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function rssColumnExists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safe = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

$baseUrl = rtrim(defined('SITE_URL') ? SITE_URL : 'https://www.naukarinotice.in', '/');
$items = [];

if (rssTableExists($conn, 'jobs')) {
    $select = ['id', 'title', 'slug'];
    foreach (['short_info', 'description', 'updated_at', 'published_at', 'created_at', 'post_update', 'post_date'] as $column) {
        if (rssColumnExists($conn, 'jobs', $column)) $select[] = $column;
    }
    $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];
    if (rssColumnExists($conn, 'jobs', 'publication_status')) $conditions[] = "publication_status = 'published'";
    elseif (rssColumnExists($conn, 'jobs', 'status')) $conditions[] = "status = 'published'";
    if (rssColumnExists($conn, 'jobs', 'deleted_at')) $conditions[] = 'deleted_at IS NULL';

    $dateColumns = array_values(array_filter(['updated_at', 'published_at', 'created_at', 'post_update', 'post_date'], static fn(string $column): bool => in_array($column, $select, true)));
    $orderBy = $dateColumns ? 'COALESCE(' . implode(', ', $dateColumns) . ') DESC' : 'id DESC';
    $sql = 'SELECT ' . implode(', ', array_unique($select)) . ' FROM jobs WHERE ' . implode(' AND ', $conditions) . ' ORDER BY ' . $orderBy . ' LIMIT 30';
    $jobs = $conn->query($sql);
    if ($jobs instanceof mysqli_result) {
        while ($row = $jobs->fetch_assoc()) {
            $date = '';
            foreach ($dateColumns as $column) {
                if (!empty($row[$column])) { $date = (string) $row[$column]; break; }
            }
            $description = (string) ($row['short_info'] ?? $row['description'] ?? '');
            $items[] = ['title' => $row['title'], 'link' => jobPublicUrl($row, 'jobs'), 'description' => $description, 'date' => $date, 'type' => 'Job'];
        }
    }
}

if (nnNewsReady($conn)) {
    $news = $conn->query("SELECT id, title, slug, excerpt, published_at, updated_at FROM nn_news_posts WHERE publication_status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() ORDER BY published_at DESC LIMIT 30");
    if ($news instanceof mysqli_result) {
        while ($row = $news->fetch_assoc()) {
            $items[] = ['title' => $row['title'], 'link' => nnNewsPostUrl($row), 'description' => $row['excerpt'] ?? '', 'date' => $row['updated_at'] ?: $row['published_at'], 'type' => 'NN News'];
        }
    }
}

usort($items, static fn(array $a, array $b): int => strtotime((string) $b['date']) <=> strtotime((string) $a['date']));
$items = array_slice($items, 0, 50);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<rss version="2.0"><channel>' . "\n";
echo '<title>NaukariNotice Latest Updates</title>' . "\n";
echo '<link>' . rssEscape($baseUrl) . '</link>' . "\n";
echo '<description>Latest government jobs, results, admit cards, education and career news from NaukariNotice.</description>' . "\n";
echo '<language>en-in</language>' . "\n";
echo '<lastBuildDate>' . gmdate(DATE_RSS) . '</lastBuildDate>' . "\n";
foreach ($items as $item) {
    $timestamp = strtotime((string) $item['date']);
    echo '<item>' . "\n";
    echo '<title>' . rssEscape((string) $item['title']) . '</title>' . "\n";
    echo '<link>' . rssEscape((string) $item['link']) . '</link>' . "\n";
    echo '<guid isPermaLink="true">' . rssEscape((string) $item['link']) . '</guid>' . "\n";
    echo '<category>' . rssEscape((string) $item['type']) . '</category>' . "\n";
    if ($timestamp !== false) echo '<pubDate>' . gmdate(DATE_RSS, $timestamp) . '</pubDate>' . "\n";
    echo '<description>' . rssEscape(strip_tags((string) $item['description'])) . '</description>' . "\n";
    echo '</item>' . "\n";
}
echo '</channel></rss>';

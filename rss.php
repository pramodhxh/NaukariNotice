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

$baseUrl = rtrim(defined('SITE_URL') ? SITE_URL : 'https://www.naukarinotice.in', '/');
$items = [];

$jobs = $conn->query("SELECT id, title, slug, short_info, updated_at, published_at, created_at FROM jobs WHERE slug IS NOT NULL AND TRIM(slug) <> '' AND publication_status = 'published' AND deleted_at IS NULL ORDER BY COALESCE(updated_at, published_at, created_at) DESC LIMIT 30");
if ($jobs instanceof mysqli_result) {
    while ($row = $jobs->fetch_assoc()) {
        $date = $row['updated_at'] ?: ($row['published_at'] ?: $row['created_at']);
        $items[] = ['title' => $row['title'], 'link' => jobPublicUrl($row, 'jobs'), 'description' => $row['short_info'] ?? '', 'date' => $date, 'type' => 'Job'];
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
    echo '<title>' . rssEscape($item['title']) . '</title>' . "\n";
    echo '<link>' . rssEscape($item['link']) . '</link>' . "\n";
    echo '<guid isPermaLink="true">' . rssEscape($item['link']) . '</guid>' . "\n";
    echo '<category>' . rssEscape($item['type']) . '</category>' . "\n";
    if ($timestamp !== false) echo '<pubDate>' . gmdate(DATE_RSS, $timestamp) . '</pubDate>' . "\n";
    echo '<description>' . rssEscape(strip_tags((string) $item['description'])) . '</description>' . "\n";
    echo '</item>' . "\n";
}
echo '</channel></rss>';

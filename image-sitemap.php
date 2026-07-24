<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/nn-news-functions.php';
require_once __DIR__ . '/includes/url-helper.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=1800, stale-while-revalidate=3600');

function imEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function imTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function imColumnExists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safe = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

$entries = [];
$seen = [];
$addImage = static function (string $pageUrl, string $imageUrl, string $title = '') use (&$entries, &$seen): void {
    $pageUrl = trim($pageUrl);
    $imageUrl = trim($imageUrl);
    if ($pageUrl === '' || $imageUrl === '') return;
    $key = $pageUrl . '|' . $imageUrl;
    if (isset($seen[$key])) return;
    $seen[$key] = true;
    $entries[] = ['page' => $pageUrl, 'image' => $imageUrl, 'title' => trim($title)];
};

if (imTableExists($conn, 'nn_news_posts')) {
    $columns = ['title', 'slug'];
    foreach (['featured_image', 'gallery_images'] as $column) {
        if (imColumnExists($conn, 'nn_news_posts', $column)) $columns[] = $column;
    }
    $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''"];
    if (imColumnExists($conn, 'nn_news_posts', 'publication_status')) $conditions[] = "publication_status = 'published'";
    if (imColumnExists($conn, 'nn_news_posts', 'published_at')) $conditions[] = 'published_at IS NOT NULL AND published_at <= NOW()';
    $sql = 'SELECT ' . implode(', ', array_unique($columns)) . ' FROM nn_news_posts WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id DESC LIMIT 5000';
    $result = $conn->query($sql);
    if ($result instanceof mysqli_result) {
        while ($post = $result->fetch_assoc()) {
            $pageUrl = nnNewsPostUrl($post);
            if (!empty($post['featured_image'])) $addImage($pageUrl, nnNewsImageUrl((string) $post['featured_image']), (string) $post['title']);
            $gallery = json_decode((string) ($post['gallery_images'] ?? '[]'), true);
            if (is_array($gallery)) {
                foreach ($gallery as $image) $addImage($pageUrl, nnNewsImageUrl((string) $image), (string) $post['title']);
            }
        }
    }
}

if (imTableExists($conn, 'jobs')) {
    $imageColumn = '';
    foreach (['featured_image', 'image', 'thumbnail'] as $candidate) {
        if (imColumnExists($conn, 'jobs', $candidate)) { $imageColumn = $candidate; break; }
    }
    if ($imageColumn !== '') {
        $conditions = ["slug IS NOT NULL", "TRIM(slug) <> ''", "`{$imageColumn}` IS NOT NULL", "TRIM(`{$imageColumn}`) <> ''"];
        if (imColumnExists($conn, 'jobs', 'publication_status')) $conditions[] = "publication_status = 'published'";
        if (imColumnExists($conn, 'jobs', 'deleted_at')) $conditions[] = 'deleted_at IS NULL';
        $sql = "SELECT id, title, slug, `{$imageColumn}` AS image_path FROM jobs WHERE " . implode(' AND ', $conditions) . ' ORDER BY id DESC LIMIT 5000';
        $result = $conn->query($sql);
        if ($result instanceof mysqli_result) {
            while ($job = $result->fetch_assoc()) {
                $image = trim((string) $job['image_path']);
                if (!preg_match('~^https?://~i', $image)) $image = rtrim(SITE_URL, '/') . '/' . ltrim($image, '/');
                $addImage(jobPublicUrl($job, 'jobs'), $image, (string) $job['title']);
            }
        }
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($entries as $entry) {
    echo "  <url>\n";
    echo '    <loc>' . imEscape($entry['page']) . "</loc>\n";
    echo "    <image:image>\n";
    echo '      <image:loc>' . imEscape($entry['image']) . "</image:loc>\n";
    if ($entry['title'] !== '') echo '      <image:title>' . imEscape($entry['title']) . "</image:title>\n";
    echo "    </image:image>\n";
    echo "  </url>\n";
}
echo '</urlset>';

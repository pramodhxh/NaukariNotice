<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/nn-news-functions.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300, stale-while-revalidate=900');

function gnsEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$baseUrl = nnNewsBaseUrl();
$publicationName = 'NaukariNotice';
$publicationLanguage = 'en';

$posts = [];
if (nnNewsReady($conn)) {
    $sql = "
        SELECT id, title, slug, published_at, updated_at
        FROM nn_news_posts
        WHERE publication_status = 'published'
          AND published_at IS NOT NULL
          AND published_at <= NOW()
          AND published_at >= DATE_SUB(NOW(), INTERVAL 2 DAY)
          AND slug IS NOT NULL
          AND TRIM(slug) <> ''
        ORDER BY published_at DESC
        LIMIT 1000
    ";
    $result = $conn->query($sql);
    if ($result instanceof mysqli_result) {
        while ($row = $result->fetch_assoc()) {
            $posts[] = $row;
        }
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";

foreach ($posts as $post) {
    $url = nnNewsPostUrl($post);
    $publishedAt = date('c', strtotime((string) $post['published_at']));
    $title = trim((string) $post['title']);

    echo "  <url>\n";
    echo '    <loc>' . gnsEscape($url) . "</loc>\n";
    echo "    <news:news>\n";
    echo "      <news:publication>\n";
    echo '        <news:name>' . gnsEscape($publicationName) . "</news:name>\n";
    echo '        <news:language>' . gnsEscape($publicationLanguage) . "</news:language>\n";
    echo "      </news:publication>\n";
    echo '      <news:publication_date>' . gnsEscape($publishedAt) . "</news:publication_date>\n";
    echo '      <news:title>' . gnsEscape($title) . "</news:title>\n";
    echo "    </news:news>\n";
    echo "  </url>\n";
}

echo '</urlset>';

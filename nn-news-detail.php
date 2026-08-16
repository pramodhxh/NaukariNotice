<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/nn-news-functions.php';

$slug = nnNewsRequestSlug();
if ($slug === '' || !nnNewsReady($conn)) {
    http_response_code(404);
    $pageTitle = 'News not found';
    $seoRobots = 'noindex,nofollow,noarchive';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container py-5"><div class="alert alert-warning">This news article is not available.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$stmt = $conn->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color,
           (SELECT COUNT(*) FROM nn_news_likes l WHERE l.post_id = p.id) AS like_count,
           (SELECT COUNT(*) FROM nn_news_comments cm WHERE cm.post_id = p.id AND cm.status = 'approved') AS comment_count
    FROM nn_news_posts p
    LEFT JOIN nn_news_categories c ON c.id = p.category_id
    WHERE p.slug = ? AND p.publication_status = 'published'
      AND p.published_at IS NOT NULL AND p.published_at <= NOW()
    LIMIT 1
");
$stmt->bind_param('s', $slug);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
if (!$post) {
    http_response_code(404);
    $pageTitle = 'News not found';
    $seoRobots = 'noindex,nofollow,noarchive';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container py-5"><div class="alert alert-warning">This news article is not available.</div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$canonicalPath = (string) parse_url(nnNewsPostUrl($post), PHP_URL_PATH);
$isFriendlyNewsEntry = (bool) preg_match('~/nn-news/[^/]+/?$~i', $requestPath);
$friendlyPathMismatch = $isFriendlyNewsEntry
    && rtrim(rawurldecode($requestPath), '/') !== rtrim(rawurldecode($canonicalPath), '/');
$hasPublicQueryString = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)) !== '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && (preg_match('~/nn-news-detail\.php$~i', $requestPath)
        || $friendlyPathMismatch
        || $hasPublicQueryString)
    && !headers_sent()) {
    header('Location: ' . nnNewsPostUrl($post), true, 301);
    exit;
}

$postId = (int) $post['id'];
$conn->query('UPDATE nn_news_posts SET view_count = view_count + 1 WHERE id = ' . $postId);
$post['view_count'] = (int) $post['view_count'] + 1;

$visitorHash = nnNewsVisitorHash();
$liked = false;
$likeCheck = $conn->prepare('SELECT id FROM nn_news_likes WHERE post_id = ? AND visitor_hash = ? LIMIT 1');
$likeCheck->bind_param('is', $postId, $visitorHash);
$likeCheck->execute();
$liked = (bool) $likeCheck->get_result()->fetch_assoc();

$comments = [];
$commentStmt = $conn->prepare("
    SELECT id, parent_id, commenter_name, comment_text, created_at
    FROM nn_news_comments
    WHERE post_id = ? AND status = 'approved'
    ORDER BY created_at ASC, id ASC
");
$commentStmt->bind_param('i', $postId);
$commentStmt->execute();
$commentResult = $commentStmt->get_result();
while ($row = $commentResult->fetch_assoc()) $comments[] = $row;

$related = $conn->prepare("
    SELECT p.id, p.title, p.slug, p.featured_image, p.published_at
    FROM nn_news_posts p
    WHERE p.publication_status = 'published' AND p.published_at <= NOW()
      AND p.id <> ? AND (? = 0 OR p.category_id = ?)
    ORDER BY p.published_at DESC LIMIT 4
");
$categoryId = (int) ($post['category_id'] ?? 0);
$related->bind_param('iii', $postId, $categoryId, $categoryId);
$related->execute();
$relatedResult = $related->get_result();

$baseUrl = nnNewsBaseUrl();
$pageTitle = (string) $post['title'];
$seoTitle = trim((string) ($post['seo_title'] ?: $post['title'])) . ' | NN News';
$seoDescription = trim((string) ($post['seo_description'] ?: nnNewsExcerpt($post, 160)));
$seoCanonical = nnNewsPostUrl($post);
$seoImage = nnNewsImageUrl($post['featured_image']);
$seoType = 'article';
$publishedIso = date('c', strtotime((string) $post['published_at']));
$modifiedIso = date('c', strtotime((string) $post['updated_at']));

$plainContent = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $post['content'])) ?? '');
$wordCount = max(1, str_word_count($plainContent));
$readingMinutes = max(1, (int) ceil($wordCount / 200));
$publishedTimestamp = strtotime((string) $post['published_at']) ?: 0;
$updatedTimestamp = strtotime((string) $post['updated_at']) ?: 0;
$showUpdated = $updatedTimestamp > 0 && $updatedTimestamp > ($publishedTimestamp + 300);

$highlights = [];
if (preg_match_all('/<(h2|h3)[^>]*>(.*?)<\/\1>/isu', (string) $post['content'], $headingMatches)) {
    foreach ($headingMatches[2] as $heading) {
        $text = trim(html_entity_decode(strip_tags((string) $heading), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($text !== '' && mb_strlen($text) <= 110 && !in_array($text, $highlights, true)) $highlights[] = $text;
        if (count($highlights) >= 6) break;
    }
}
if (count($highlights) < 3 && preg_match_all('/<li[^>]*>(.*?)<\/li>/isu', (string) $post['content'], $listMatches)) {
    foreach ($listMatches[1] as $item) {
        $text = trim(html_entity_decode(strip_tags((string) $item), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($text !== '' && mb_strlen($text) <= 110 && !in_array($text, $highlights, true)) $highlights[] = $text;
        if (count($highlights) >= 6) break;
    }
}

include __DIR__ . '/includes/visitor-counter.php';
include __DIR__ . '/includes/header.php';
?>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $post['title'],
    'description' => $seoDescription,
    'image' => $seoImage !== '' ? [$seoImage] : [],
    'datePublished' => $publishedIso,
    'dateModified' => $modifiedIso,
    'author' => ['@type' => 'Organization', 'name' => $post['author_name']],
    'publisher' => ['@type' => 'Organization', 'name' => 'NaukariNotice', 'url' => $baseUrl],
    'mainEntityOfPage' => $seoCanonical,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<div class="site-shell">
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="nn-news-page nn-news-article-page">
    <div class="container">
        <nav class="nn-news-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= nnNewsEscape($baseUrl) ?>">Home</a><i class="bi bi-chevron-right"></i>
            <a href="<?= nnNewsEscape($baseUrl . '/nn-news') ?>">NN News</a>
            <?php if ($post['category_name']): ?><i class="bi bi-chevron-right"></i><span><?= nnNewsEscape($post['category_name']) ?></span><?php endif; ?>
        </nav>

        <div class="nn-news-article-grid">
            <article class="nn-news-article">
                <header>
                    <?php if ($post['category_name']): ?><a class="nn-news-badge" style="--badge-color:<?= nnNewsEscape($post['category_color']) ?>" href="<?= nnNewsEscape($baseUrl . '/nn-news?category=' . rawurlencode($post['category_slug'])) ?>"><?= nnNewsEscape($post['category_name']) ?></a><?php endif; ?>
                    <h1><?= nnNewsEscape($post['title']) ?></h1>
                    <p class="nn-news-article-excerpt"><?= nnNewsEscape(nnNewsExcerpt($post, 320)) ?></p>
                    <div class="nn-news-premium-meta">
                        <span><i class="bi bi-person-circle"></i><?= nnNewsEscape($post['author_name']) ?></span>
                        <span><i class="bi bi-calendar3"></i>Published: <?= nnNewsEscape(nnNewsDate($post['published_at'], 'F j, Y')) ?></span>
                        <?php if ($showUpdated): ?><span class="nn-news-updated"><i class="bi bi-arrow-repeat"></i>Updated: <?= nnNewsEscape(nnNewsDate($post['updated_at'], 'F j, Y')) ?></span><?php endif; ?>
                        <span><i class="bi bi-clock"></i><?= $readingMinutes ?> min read</span>
                        <span><i class="bi bi-eye"></i><?= nnNewsEscape(nnNewsCountLabel((int) $post['view_count'])) ?> Views</span>
                    </div>
                </header>

                <?php if ($post['featured_image']): ?>
                    <figure class="nn-news-article-image">
                        <img src="<?= nnNewsEscape(nnNewsImageUrl($post['featured_image'])) ?>" alt="<?= nnNewsEscape($post['featured_image_alt'] ?: $post['title']) ?>" width="1280" height="720" fetchpriority="high" decoding="async">
                        <span class="nn-news-image-brand">NaukariNotice.in</span>
                    </figure>
                <?php endif; ?>

                <?php if ($highlights): ?>
                    <section class="nn-news-highlight-box" aria-labelledby="nnHighlightsTitle">
                        <h2 id="nnHighlightsTitle"><i class="bi bi-pin-angle-fill"></i> मुख्य बातें</h2>
                        <ul><?php foreach ($highlights as $highlight): ?><li><i class="bi bi-check-circle-fill"></i><span><?= nnNewsEscape($highlight) ?></span></li><?php endforeach; ?></ul>
                    </section>
                <?php endif; ?>

                <blockquote class="nn-news-summary-quote">“<?= nnNewsEscape(nnNewsExcerpt($post, 220)) ?>”</blockquote>

                <?php if ($post['video_type'] === 'youtube' && ($embed = nnNewsYoutubeEmbed($post['video_url']))): ?>
                    <div class="nn-news-video"><iframe src="<?= nnNewsEscape($embed) ?>" title="<?= nnNewsEscape($post['title']) ?>" loading="lazy" allowfullscreen></iframe></div>
                <?php elseif ($post['video_type'] === 'upload' && $post['video_url']): ?>
                    <div class="nn-news-video"><video controls preload="metadata"><source src="<?= nnNewsEscape(nnNewsImageUrl($post['video_url'])) ?>"></video></div>
                <?php endif; ?>

                <div class="nn-news-article-content"><?= (string) $post['content'] ?></div>

                <?php
                $galleryImages = json_decode((string) ($post['gallery_images'] ?? '[]'), true);
                if (!is_array($galleryImages)) $galleryImages = [];
                ?>
                <?php if ($galleryImages): ?>
                    <div class="nn-news-gallery">
                        <?php foreach ($galleryImages as $galleryImage): ?>
                            <a href="<?= nnNewsEscape(nnNewsImageUrl((string) $galleryImage)) ?>" target="_blank" rel="noopener">
                                <img src="<?= nnNewsEscape(nnNewsImageUrl((string) $galleryImage)) ?>" alt="<?= nnNewsEscape($post['title']) ?>" loading="lazy" decoding="async">
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <section class="nn-news-author-box" aria-label="Author information">
                    <div class="nn-news-author-mark">NN</div>
                    <div><h2><?= nnNewsEscape($post['author_name'] ?: 'NaukariNotice Editorial Team') ?></h2><p>Verified government job, education and career information prepared from official and reliable sources.</p></div>
                </section>
                <div class="nn-news-disclaimer"><strong>Disclaimer:</strong> यह लेख उपलब्ध आधिकारिक और विश्वसनीय स्रोतों के आधार पर तैयार किया गया है। किसी महत्वपूर्ण निर्णय से पहले संबंधित आधिकारिक अधिसूचना या वेबसाइट अवश्य देखें।</div>

                <div class="nn-news-actions">
                    <button class="nn-news-like-button<?= $liked ? ' liked' : '' ?>" data-post-id="<?= $postId ?>" data-csrf="<?= nnNewsEscape(nnNewsCsrfToken()) ?>"><i class="bi bi-hand-thumbs-up-fill"></i><span><?= $liked ? 'Liked' : 'Like' ?></span><strong><?= (int) $post['like_count'] ?></strong></button>
                    <button type="button" class="nn-news-share-button" data-share-url="<?= nnNewsEscape($seoCanonical) ?>" data-share-title="<?= nnNewsEscape($post['title']) ?>"><i class="bi bi-share"></i> Share</button>
                    <a href="#comments"><i class="bi bi-chat"></i> Comments (<?= (int) $post['comment_count'] ?>)</a>
                </div>

                <section class="nn-news-comments" id="comments">
                    <h2>Comments (<?= count($comments) ?>)</h2>
                    <?php if ($comments): ?><div class="nn-news-comment-list"><?php foreach ($comments as $comment): ?><article><div class="nn-news-avatar"><?= nnNewsEscape(mb_strtoupper(mb_substr($comment['commenter_name'], 0, 1))) ?></div><div><header><strong><?= nnNewsEscape($comment['commenter_name']) ?></strong><time><?= nnNewsEscape(nnNewsDate($comment['created_at'], 'M j, Y \a\t g:i A')) ?></time></header><p><?= nl2br(nnNewsEscape($comment['comment_text'])) ?></p></div></article><?php endforeach; ?></div><?php else: ?><p class="text-muted">Be the first reader to comment on this story.</p><?php endif; ?>
                    <?php if ((int) $post['allow_comments'] === 1): ?><form class="nn-news-comment-form"><h3>Leave a comment</h3><p>Your email will not be displayed. Comments are published after moderation.</p><div class="row g-3"><div class="col-md-6"><label>Name</label><input name="name" maxlength="120" required></div><div class="col-md-6"><label>Email</label><input type="email" name="email" maxlength="190" required></div><div class="col-12"><label>Comment</label><textarea name="comment" rows="5" maxlength="2000" required></textarea></div></div><input type="hidden" name="post_id" value="<?= $postId ?>"><input type="hidden" name="csrf" value="<?= nnNewsEscape(nnNewsCsrfToken()) ?>"><button type="submit">Submit Comment</button><div class="nn-news-form-status" role="status"></div></form><?php endif; ?>
                </section>
            </article>

            <aside class="nn-news-article-sidebar">
                <section><h2>Related Education News</h2><?php while ($item = $relatedResult->fetch_assoc()): ?><a class="nn-news-related" href="<?= nnNewsEscape(nnNewsPostUrl($item)) ?>"><?php if ($item['featured_image']): ?><img src="<?= nnNewsEscape(nnNewsImageUrl($item['featured_image'])) ?>" alt="" loading="lazy"><?php else: ?><span><i class="bi bi-newspaper"></i></span><?php endif; ?><div><strong><?= nnNewsEscape($item['title']) ?></strong><small><?= nnNewsEscape(nnNewsDate($item['published_at'])) ?></small></div></a><?php endwhile; ?></section>
                <section><h2>You may also like</h2><div class="nn-news-quick-links"><a href="<?= nnNewsEscape($baseUrl . '/jobs.php') ?>"><i class="bi bi-briefcase-fill"></i>Latest Jobs</a><a href="<?= nnNewsEscape($baseUrl . '/schemes.php') ?>"><i class="bi bi-building-fill"></i>Govt. Schemes</a><a href="<?= nnNewsEscape($baseUrl . '/mock-tests') ?>"><i class="bi bi-ui-checks-grid"></i>Mock Tests</a><a href="<?= nnNewsEscape($baseUrl . '/tools/image-resizer') ?>"><i class="bi bi-aspect-ratio-fill"></i>Image Resizer</a></div></section>
                <section class="nn-news-newsletter"><h2><i class="bi bi-envelope"></i> Newsletter</h2><p>Get the latest career news delivered to your inbox.</p><form class="nn-news-subscribe-form"><input type="email" name="email" placeholder="Email address" required><input type="hidden" name="csrf" value="<?= nnNewsEscape(nnNewsCsrfToken()) ?>"><button type="submit">Subscribe</button></form><div class="nn-news-form-status" role="status"></div></section>
            </aside>
        </div>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</div>
<link rel="stylesheet" href="<?= nnNewsEscape(assetUrl('css/nn-news.css')) ?>">
<link rel="stylesheet" href="<?= nnNewsEscape(assetUrl('css/nn-news-premium.css')) ?>">
<script defer src="<?= nnNewsEscape(assetUrl('js/nn-news.js')) ?>"></script>

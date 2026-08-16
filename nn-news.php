<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/nn-news-functions.php';
require_once __DIR__ . '/includes/url-helper.php';

$baseUrl = nnNewsBaseUrl();
$categorySlug = isset($_GET['category']) && is_scalar($_GET['category'])
    ? trim((string) $_GET['category'])
    : '';
$rawNewsPage = isset($_GET['page']) && is_scalar($_GET['page']) ? trim((string) $_GET['page']) : '';
$newsPage = max(1, (int) ($rawNewsPage !== '' ? $rawNewsPage : 1));
$newsPerPage = 9;
$newsTotalPages = 1;
$categories = [];
$selectedCategory = null;

if (nnNewsReady($conn)) {
    $categoryResult = $conn->query("SELECT id, name, slug, icon, color FROM nn_news_categories WHERE is_active = 1 ORDER BY sort_order, name");
    while ($categoryResult && $row = $categoryResult->fetch_assoc()) $categories[] = $row;

    foreach ($categories as $category) {
        if ($category['slug'] === $categorySlug) $selectedCategory = $category;
    }

    if ($categorySlug !== '' && $selectedCategory === null && !headers_sent()) {
        header('Location: ' . $baseUrl . '/nn-news', true, 301);
        exit;
    }

    $countSql = "SELECT COUNT(*) AS total FROM nn_news_posts p WHERE p.publication_status='published' AND p.published_at IS NOT NULL AND p.published_at<=NOW()";
    if ($selectedCategory) $countSql .= ' AND p.category_id=' . (int) $selectedCategory['id'];
    $countResult = $conn->query($countSql);
    $publishedNewsCount = (int) (($countResult ? $countResult->fetch_assoc()['total'] : 0) ?? 0);
    $archiveNewsCount = max(0, $publishedNewsCount - ($publishedNewsCount > 0 ? 1 : 0));
    $newsTotalPages = max(1, (int) ceil($archiveNewsCount / $newsPerPage));
    $normalizedNewsPage = min($newsPage, $newsTotalPages);
    $normalizedNewsUrl = publicPageUrl('/nn-news', $normalizedNewsPage, ['category' => $categorySlug]);
    $newsPageNeedsRedirect = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)
        !== (string) parse_url($normalizedNewsUrl, PHP_URL_QUERY);

    if ($newsPageNeedsRedirect && !headers_sent()) {
        header('Location: ' . $normalizedNewsUrl, true, 301);
        exit;
    }
    $newsPage = $normalizedNewsPage;
}

$pageTitle = 'NN News - Career News, Hot Topics & Emerging Technology';
$seoTitle = ($newsPage > 1 ? $pageTitle . ' – Page ' . $newsPage : $pageTitle) . ' | NaukariNotice';
$seoDescription = 'Read trusted career news, education updates, hot topics, government developments and evolving technology stories from NN News.';
$seoCanonical = publicPageUrl('/nn-news', $newsPage, ['category' => $categorySlug]);
$seoType = 'website';

include __DIR__ . '/includes/visitor-counter.php';
include __DIR__ . '/includes/header.php';
?>
<div class="site-shell">
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="nn-news-page">
    <div class="container">
        <?php if (!nnNewsReady($conn)): ?>
            <div class="nn-news-empty">
                <i class="bi bi-newspaper"></i>
                <h1>NN News is being prepared</h1>
                <p>The database migration must be imported before publishing news.</p>
            </div>
        <?php else: ?>
            <?php
            $postSelect = "
                SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       c.icon AS category_icon, c.color AS category_color,
                       (SELECT COUNT(*) FROM nn_news_likes l WHERE l.post_id = p.id) AS like_count,
                       (SELECT COUNT(*) FROM nn_news_comments cm WHERE cm.post_id = p.id AND cm.status = 'approved') AS comment_count
                FROM nn_news_posts p
                LEFT JOIN nn_news_categories c ON c.id = p.category_id
            ";
            $publicWhere = "p.publication_status = 'published' AND p.published_at IS NOT NULL AND p.published_at <= NOW()";

            $featuredSql = $postSelect . " WHERE {$publicWhere}";
            if ($selectedCategory) $featuredSql .= ' AND p.category_id = ' . (int) $selectedCategory['id'];
            $featuredSql .= ' ORDER BY p.is_featured DESC, p.published_at DESC, p.id DESC LIMIT 1';
            $featured = ($result = $conn->query($featuredSql)) ? $result->fetch_assoc() : null;
            $featuredId = (int) ($featured['id'] ?? 0);

            $trendingSql = $postSelect . " WHERE {$publicWhere}";
            if ($selectedCategory) $trendingSql .= ' AND p.category_id = ' . (int) $selectedCategory['id'];
            if ($featuredId > 0) $trendingSql .= ' AND p.id <> ' . $featuredId;
            $trendingSql .= ' ORDER BY (p.view_count + (SELECT COUNT(*) * 8 FROM nn_news_likes lx WHERE lx.post_id = p.id)) DESC, p.published_at DESC LIMIT 5';
            $trending = $conn->query($trendingSql);

            $latestSql = $postSelect . " WHERE {$publicWhere}";
            if ($selectedCategory) $latestSql .= ' AND p.category_id = ' . (int) $selectedCategory['id'];
            if ($featuredId > 0) $latestSql .= ' AND p.id <> ' . $featuredId;
            $newsOffset = ($newsPage - 1) * $newsPerPage;
            $latestSql .= ' ORDER BY p.published_at DESC, p.id DESC LIMIT '
                . $newsPerPage . ' OFFSET ' . $newsOffset;
            $latest = $conn->query($latestSql);
            ?>

            <header class="nn-news-masthead">
                <div class="nn-news-title"><i class="bi bi-newspaper"></i><h1><span>NN</span> News</h1></div>
                <p>Career insight, important developments and technology that shapes your future.</p>
            </header>

            <nav class="nn-news-categories" aria-label="NN News categories">
                <a class="<?= $selectedCategory === null ? 'active' : '' ?>" href="<?= nnNewsEscape($baseUrl . '/nn-news') ?>">
                    <i class="bi bi-grid-fill"></i><span>All News</span>
                </a>
                <?php foreach ($categories as $category): ?>
                    <a class="<?= $categorySlug === $category['slug'] ? 'active' : '' ?>"
                       style="--category-color:<?= nnNewsEscape($category['color']) ?>"
                       href="<?= nnNewsEscape($baseUrl . '/nn-news?category=' . rawurlencode($category['slug'])) ?>">
                        <i class="bi <?= nnNewsEscape($category['icon']) ?>"></i>
                        <span><?= nnNewsEscape($category['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ($featured && $newsPage === 1): ?>
                <section class="nn-news-lead-grid">
                    <article class="nn-news-featured">
                        <a class="nn-news-featured-media" href="<?= nnNewsEscape(nnNewsPostUrl($featured)) ?>">
                            <?php if ($featured['featured_image']): ?>
                                <img src="<?= nnNewsEscape(nnNewsImageUrl($featured['featured_image'])) ?>"
                                     alt="<?= nnNewsEscape($featured['featured_image_alt'] ?: $featured['title']) ?>">
                            <?php else: ?>
                                <span class="nn-news-media-placeholder"><i class="bi bi-newspaper"></i></span>
                            <?php endif; ?>
                            <?php if (($featured['video_type'] ?? 'none') !== 'none'): ?><i class="bi bi-play-fill nn-news-play"></i><?php endif; ?>
                        </a>
                        <div class="nn-news-featured-copy">
                            <?php if ($featured['category_name']): ?>
                                <span class="nn-news-badge" style="--badge-color:<?= nnNewsEscape($featured['category_color']) ?>">
                                    <?= nnNewsEscape($featured['category_name']) ?>
                                </span>
                            <?php endif; ?>
                            <h2><a href="<?= nnNewsEscape(nnNewsPostUrl($featured)) ?>"><?= nnNewsEscape($featured['title']) ?></a></h2>
                            <p><?= nnNewsEscape(nnNewsExcerpt($featured, 210)) ?></p>
                            <div class="nn-news-meta">
                                <span><i class="bi bi-calendar3"></i><?= nnNewsEscape(nnNewsDate($featured['published_at'])) ?></span>
                                <span><i class="bi bi-eye"></i><?= nnNewsEscape(nnNewsCountLabel((int) $featured['view_count'])) ?> Views</span>
                                <span><i class="bi bi-hand-thumbs-up"></i><?= (int) $featured['like_count'] ?></span>
                            </div>
                            <a class="nn-news-read-more" href="<?= nnNewsEscape(nnNewsPostUrl($featured)) ?>">Read More</a>
                        </div>
                    </article>

                    <aside class="nn-news-top-stories" aria-label="Top stories">
                        <?php $topIndex = 0; while ($trending && ($post = $trending->fetch_assoc()) && $topIndex < 3): $topIndex++; ?>
                            <article>
                                <a class="nn-news-top-thumb" href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>">
                                    <?php if ($post['featured_image']): ?>
                                        <img src="<?= nnNewsEscape(nnNewsImageUrl($post['featured_image'])) ?>" alt="">
                                    <?php else: ?><i class="bi bi-newspaper"></i><?php endif; ?>
                                </a>
                                <div>
                                    <h3><a href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>"><?= nnNewsEscape($post['title']) ?></a></h3>
                                    <div class="nn-news-meta">
                                        <span><?= nnNewsEscape(nnNewsDate($post['published_at'])) ?></span>
                                        <span><i class="bi bi-eye"></i><?= nnNewsEscape(nnNewsCountLabel((int) $post['view_count'])) ?></span>
                                        <span><i class="bi bi-hand-thumbs-up"></i><?= (int) $post['like_count'] ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </aside>
                </section>
            <?php endif; ?>

            <?php $hasLatestNews = $latest && $latest->num_rows > 0; ?>
            <div class="nn-news-content-grid"<?= $hasLatestNews ? '' : ' style="grid-template-columns:1fr"' ?>>
                <?php if ($hasLatestNews): ?>
                <section>
                    <div class="nn-news-section-title"><h2><?= $newsPage > 1 ? 'News Archive – Page ' . $newsPage : 'Latest News' ?></h2></div>
                    <div class="nn-news-card-grid">
                            <?php while ($post = $latest->fetch_assoc()): ?>
                                <article class="nn-news-card">
                                    <a class="nn-news-card-media" href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>">
                                        <?php if ($post['featured_image']): ?>
                                            <img src="<?= nnNewsEscape(nnNewsImageUrl($post['featured_image'])) ?>" alt="<?= nnNewsEscape($post['featured_image_alt'] ?: $post['title']) ?>">
                                        <?php else: ?><span class="nn-news-media-placeholder"><i class="bi bi-newspaper"></i></span><?php endif; ?>
                                        <?php if (($post['video_type'] ?? 'none') !== 'none'): ?><i class="bi bi-play-fill nn-news-play"></i><?php endif; ?>
                                    </a>
                                    <div class="nn-news-card-body">
                                        <?php if ($post['category_name']): ?><span class="nn-news-badge" style="--badge-color:<?= nnNewsEscape($post['category_color']) ?>"><?= nnNewsEscape($post['category_name']) ?></span><?php endif; ?>
                                        <h3><a href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>"><?= nnNewsEscape($post['title']) ?></a></h3>
                                        <p><?= nnNewsEscape(nnNewsExcerpt($post, 105)) ?></p>
                                        <div class="nn-news-meta"><span><i class="bi bi-calendar3"></i><?= nnNewsEscape(nnNewsDate($post['published_at'])) ?></span></div>
                                    </div>
                                    <footer><span><i class="bi bi-hand-thumbs-up"></i><?= (int) $post['like_count'] ?></span><span><i class="bi bi-chat"></i><?= (int) $post['comment_count'] ?></span></footer>
                                </article>
                            <?php endwhile; ?>
                    </div>
                </section>
                <?php endif; ?>

                <aside class="nn-news-sidebar"<?= $hasLatestNews ? '' : ' style="width:min(100%,355px);justify-self:end"' ?>>
                    <?php
                    $ranked = $conn->query($trendingSql);
                    $rank = 0;
                    ?>
                    <section class="nn-news-trending">
                        <h2><i class="bi bi-graph-up-arrow"></i> Trending News</h2>
                        <ol>
                            <?php while ($ranked && ($post = $ranked->fetch_assoc())): $rank++; ?>
                                <li><span><?= $rank ?></span><a href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>"><?= nnNewsEscape($post['title']) ?></a><small><i class="bi bi-eye"></i><?= nnNewsEscape(nnNewsCountLabel((int) $post['view_count'])) ?></small></li>
                            <?php endwhile; ?>
                        </ol>
                    </section>
                    <section class="nn-news-newsletter">
                        <h2><i class="bi bi-envelope"></i> Newsletter</h2>
                        <p>Get the latest career news and job updates delivered to your inbox.</p>
                        <form class="nn-news-subscribe-form">
                            <input type="email" name="email" placeholder="Enter your email address" required>
                            <input type="hidden" name="csrf" value="<?= nnNewsEscape(nnNewsCsrfToken()) ?>">
                            <button type="submit">Subscribe</button>
                        </form>
                        <small>We respect your privacy. Unsubscribe anytime.</small>
                        <div class="nn-news-form-status" role="status"></div>
                    </section>
                </aside>
            </div>
            <?php if ($newsTotalPages > 1): ?>
            <nav class="d-flex flex-wrap justify-content-center gap-2 mt-4" aria-label="NN News pagination">
                <?php if ($newsPage > 1): ?>
                    <a class="btn btn-outline-primary btn-sm" rel="prev" href="<?= nnNewsEscape(publicPageUrl('/nn-news', $newsPage - 1, ['category' => $categorySlug])) ?>">Previous</a>
                <?php endif; ?>
                <?php for ($pageNumber = 1; $pageNumber <= $newsTotalPages; $pageNumber++): ?>
                    <a class="btn btn-sm <?= $pageNumber === $newsPage ? 'btn-primary' : 'btn-outline-primary' ?>"
                       href="<?= nnNewsEscape(publicPageUrl('/nn-news', $pageNumber, ['category' => $categorySlug])) ?>"
                       <?= $pageNumber === $newsPage ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
                <?php endfor; ?>
                <?php if ($newsPage < $newsTotalPages): ?>
                    <a class="btn btn-outline-primary btn-sm" rel="next" href="<?= nnNewsEscape(publicPageUrl('/nn-news', $newsPage + 1, ['category' => $categorySlug])) ?>">Next</a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</div>
<link rel="stylesheet" href="<?= nnNewsEscape(assetUrl('css/nn-news.css')) ?>">
<script defer src="<?= nnNewsEscape(assetUrl('js/nn-news.js')) ?>"></script>

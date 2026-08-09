<?php
require_once __DIR__ . '/nn-news-functions.php';
if (!isset($conn) || !($conn instanceof mysqli) || !nnNewsReady($conn)) return;
$homeNews = $conn->query("
    SELECT p.title,p.slug,p.excerpt,p.content,p.featured_image,p.featured_image_alt,p.published_at,
           c.name category_name,c.color category_color
    FROM nn_news_posts p
    LEFT JOIN nn_news_categories c ON c.id=p.category_id
    WHERE p.publication_status='published' AND p.published_at<=NOW()
    ORDER BY p.published_at DESC, p.id DESC LIMIT 8
");
if (!$homeNews || !$homeNews->num_rows) return;
?>
<style>
/* Homepage NN News: one-row, touch-friendly horizontal carousel */
.nn-news-home-grid{
    display:flex!important;
    grid-template-columns:none!important;
    gap:12px;
    overflow-x:auto;
    overflow-y:hidden;
    padding:2px 2px 12px;
    scroll-snap-type:x proximity;
    overscroll-behavior-inline:contain;
    -webkit-overflow-scrolling:touch;
    scrollbar-width:thin;
}
.nn-news-home-grid article{
    flex:0 0 clamp(300px,42vw,520px);
    min-width:300px;
    scroll-snap-align:start;
}
.nn-news-home-media{
    overflow:hidden;
    background:#eef2f7;
}
.nn-news-home-media img{
    display:block;
    width:100%;
    height:100%;
    object-fit:cover;
}
@media(max-width:575px){
    .nn-news-home-grid{
        margin-right:-12px;
        padding-right:12px;
    }
    .nn-news-home-grid article{
        flex-basis:86vw;
        min-width:280px;
        grid-template-columns:115px 1fr!important;
    }
}
</style>
<section class="container nn-news-home">
    <div class="nn-news-home-head"><div><span>NN</span><h2>Latest News</h2></div><a href="<?= nnNewsEscape(nnNewsBaseUrl().'/nn-news') ?>">View all news <i class="bi bi-arrow-right"></i></a></div>
    <div class="nn-news-home-grid" aria-label="Latest NN News">
        <?php while($post=$homeNews->fetch_assoc()): ?>
        <article>
            <a class="nn-news-home-media" href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>">
                <?php if($post['featured_image']):?><img src="<?= nnNewsEscape(nnNewsImageUrl($post['featured_image'])) ?>" alt="<?= nnNewsEscape($post['featured_image_alt']?:$post['title']) ?>" width="520" height="300" loading="lazy" decoding="async"><?php else:?><i class="bi bi-newspaper"></i><?php endif;?>
            </a>
            <div><?php if($post['category_name']):?><span style="--badge-color:<?= nnNewsEscape($post['category_color']) ?>"><?= nnNewsEscape($post['category_name']) ?></span><?php endif;?><h3><a href="<?= nnNewsEscape(nnNewsPostUrl($post)) ?>"><?= nnNewsEscape($post['title']) ?></a></h3><small><i class="bi bi-calendar3"></i> <?= nnNewsEscape(nnNewsDate($post['published_at'])) ?></small></div>
        </article>
        <?php endwhile;?>
    </div>
</section>
<?php
$nnChessHeroB64 = '';
$nnChessHeroB64Path = dirname(__DIR__) . '/assets/images/nn-chess-hero-approved-real.webp';
if (is_file($nnChessHeroB64Path)) {
    $nnChessHeroB64 = preg_replace('/\s+/', '', (string) @file_get_contents($nnChessHeroB64Path));
}
?>
<section class="nn-chess-home-hero" aria-label="NN Chess Arena">
<style>
.nn-chess-home-hero{background:#081426;padding:10px 0 12px}
.nn-chess-home-hero .container{position:relative}
.nn-chess-approved-card{position:relative;display:block;width:100%;max-width:978px;margin:0 auto;border-radius:18px;overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,.28);background:#10172a}
.nn-chess-approved-card img{display:block;width:100%;height:auto;aspect-ratio:978/305;object-fit:cover}
.nn-chess-approved-link{position:absolute;inset:0;z-index:2;border-radius:18px;text-indent:-9999px;overflow:hidden}
.nn-chess-approved-link:focus-visible{outline:3px solid #ffd35a;outline-offset:-5px}
@media(max-width:767.98px){.nn-chess-home-hero{padding:6px 0 8px}.nn-chess-approved-card{border-radius:12px}.nn-chess-approved-link{border-radius:12px}}
</style>
<div class="container">
    <div class="nn-chess-approved-card">
        <?php if ($nnChessHeroB64 !== ''): ?>
        <img
            src="data:image/webp;base64,<?= htmlspecialchars($nnChessHeroB64, ENT_QUOTES, 'UTF-8') ?>"
            alt="NN Chess Arena — Play Chess, Make Friends, Chat Live"
            width="978"
            height="305"
            loading="eager"
            decoding="async"
            fetchpriority="high"
        >
        <?php else: ?>
        <div style="aspect-ratio:978/305;display:grid;place-items:center;color:#ffd35a;font-weight:800">NN CHESS ARENA</div>
        <?php endif; ?>
        <a
            class="nn-chess-approved-link"
            href="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/chess/', ENT_QUOTES, 'UTF-8') ?>"
            aria-label="Open NN Chess Arena and play now"
        >Open NN Chess Arena</a>
    </div>
</div>
</section>

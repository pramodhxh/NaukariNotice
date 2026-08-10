<?php
declare(strict_types=1);

/*
 * SEO wrapper for the public NN Chess Arena landing page.
 * The game UI remains untouched; only the public landing page is indexable.
 */
if (function_exists('header_remove')) {
    header_remove('X-Robots-Tag');
}
header('X-Robots-Tag: index, follow', true);

ob_start();
require __DIR__ . '/index.php';
$html = (string) ob_get_clean();

$canonical = 'https://www.naukarinotice.in/chess/';
$title = 'Play Chess Online Free - Live Multiplayer Chess | Naukari Notice';
$description = 'Play chess online free on Naukari Notice. Join live multiplayer matches, find opponents, watch active tables, chat with players and enjoy NN Chess Arena.';

$html = str_replace(
    '<meta name="robots" content="noindex,nofollow,noarchive">',
    '<meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">',
    $html
);
$html = str_replace(
    '<meta name="googlebot" content="noindex,nofollow,noarchive">',
    '<meta name="googlebot" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">',
    $html
);
$html = preg_replace(
    '/<meta name="description" content="[^"]*">/i',
    '<meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">',
    $html,
    1
) ?? $html;
$html = preg_replace(
    '/<title>.*?<\/title>/is',
    '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>'
    . "\n    <link rel=\"canonical\" href=\"{$canonical}\">"
    . "\n    <meta property=\"og:type\" content=\"website\">"
    . "\n    <meta property=\"og:site_name\" content=\"Naukari Notice\">"
    . "\n    <meta property=\"og:title\" content=\"" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "\">"
    . "\n    <meta property=\"og:description\" content=\"" . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . "\">"
    . "\n    <meta property=\"og:url\" content=\"{$canonical}\">",
    $html,
    1
) ?? $html;

$seoContent = <<<'HTML'
<section class="nn-chess-seo" aria-labelledby="nnChessSeoTitle">
  <div class="nn-chess-seo-inner">
    <h1 id="nnChessSeoTitle">Play Chess Online Free with NN Chess Arena</h1>
    <p>Play real-time multiplayer chess online on Naukari Notice. Use Quick Play to find an opponent, play with friends, watch live tables and chat with players while matches are running.</p>
    <div class="nn-chess-seo-grid">
      <article><strong>Quick Play</strong><span>Find an available opponent and start a live chess match.</span></article>
      <article><strong>Play with Friends</strong><span>Invite another player and enjoy a private or friendly chess game.</span></article>
      <article><strong>Watch Live Games</strong><span>Open active chess tables as a spectator and follow matches in real time.</span></article>
      <article><strong>Live Chess Community</strong><span>Use player profiles, chat and social features while enjoying online chess.</span></article>
    </div>
  </div>
</section>
<style>
.nn-chess-seo{background:#17120e;color:#eadcc3;border-top:1px solid rgba(214,166,84,.25);padding:18px 14px 22px;font-family:Arial,sans-serif}.nn-chess-seo-inner{max-width:900px;margin:auto}.nn-chess-seo h1{margin:0 0 7px;color:#f3c86e;font-size:18px;line-height:1.25}.nn-chess-seo p{margin:0 0 12px;font-size:12px;line-height:1.55;color:#d8c9b0}.nn-chess-seo-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.nn-chess-seo article{padding:9px;border:1px solid rgba(214,166,84,.18);border-radius:8px;background:rgba(255,255,255,.025)}.nn-chess-seo strong{display:block;color:#f0c36d;font-size:11px;margin-bottom:3px}.nn-chess-seo span{font-size:10px;line-height:1.4;color:#cdbfa9}@media(max-width:650px){.nn-chess-seo{padding:14px 10px 18px}.nn-chess-seo h1{font-size:16px}.nn-chess-seo-grid{grid-template-columns:1fr 1fr}.nn-chess-seo p{font-size:11px}}
</style>
HTML;

if (stripos($html, '</body>') !== false) {
    $html = preg_replace('/<\/body>/i', $seoContent . "\n</body>", $html, 1) ?? $html;
} else {
    $html .= $seoContent;
}

echo $html;

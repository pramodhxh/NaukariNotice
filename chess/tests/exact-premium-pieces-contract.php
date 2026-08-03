<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$assets = file_get_contents($root . '/assets/js/piece-assets.js');
$online = file_get_contents($root . '/assets/js/online-game.js');
$quick = file_get_contents($root . '/assets/js/quick-play.js');
$page = file_get_contents($root . '/play-online.php');
$session = file_get_contents($root . '/assets/js/player-session.js');
$compact = file_get_contents($root . '/assets/css/online-compact.css');
foreach (['wp','wn','wb','wr','wq','wk','bp','bn','bb','br','bq','bk'] as $key) {
    if (!str_contains($assets, '"' . $key . '":"data:image/webp;base64,')) {
        fwrite(STDERR, "Missing approved WebP asset: {$key}
"); exit(1);
    }
}
$checks = [
    [$assets, "premiumThemes = new Set(['royal-wooden-3d', 'modern-glass-3d'])", 'premium theme map'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260804-1', 'online asset loader'],
    [$session, 'piece-assets.js?v=20260804-1', 'waiting asset loader'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];
foreach ($checks as [$content,$needle,$label]) {
    if (!str_contains($content,$needle)) { fwrite(STDERR,"Exact piece contract failed: {$label}
"); exit(1); }
}
if (substr_count($assets, 'data:image/webp;base64,') !== 12) {
    fwrite(STDERR, "Expected exactly 12 approved WebP assets.
"); exit(1);
}
echo "Exact premium piece contract: PASS
";

<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$assets = file_get_contents($root . '/assets/js/piece-assets.js');
$bridge = file_get_contents($root . '/assets/js/piece-theme-bridge.js');
$online = file_get_contents($root . '/assets/js/online-game.js');
$quick = file_get_contents($root . '/assets/js/quick-play.js');
$page = file_get_contents($root . '/play-online.php');
$session = file_get_contents($root . '/assets/js/player-session.js');
$settings = file_get_contents($root . '/includes/board-settings.php');
$compact = file_get_contents($root . '/assets/css/online-compact.css');

$checks = [
    [$assets, "version:'20260804-reference-sprite-1'", 'approved sprite renderer version'],
    [$assets, "approved-reference-sprite", 'approved reference artwork marker'],
    [$assets, "backgroundSize = '600% 200%'", 'six-by-two sprite scale'],
    [$assets, "'current-default', 'royal-wooden-3d', 'modern-glass-3d'", 'premium theme map'],
    [$bridge, "version:'20260804-6'", 'mobile-safe sprite bridge version'],
    [$bridge, "version:'20260804-unified-facade-2'", 'stable renderer facade'],
    [$bridge, 'getSourceRenderer', 'single source renderer registry'],
    [$bridge, 'fallbackVisual', 'centralized renderer fallback'],
    [$bridge, "backgroundSize = '600% 200%'", 'mobile-safe CSS sprite scale'],
    [$bridge, "pieceRenderMode = 'css-background-sprite'", 'CSS background render marker'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260804-3', 'online approved sprite loader'],
    [$session, 'piece-assets.js?v=20260804-3', 'waiting approved sprite loader'],
    [$settings, 'piece-theme-bridge.js?v=20260804-6', 'renderer hotfix cache key'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];

foreach ($checks as [$content, $needle, $label]) {
    if (!str_contains($content, $needle)) {
        fwrite(STDERR, "Approved reference piece contract failed: {$label}\n");
        exit(1);
    }
}

foreach (['wp','wn','wb','wr','wq','wk','bp','bn','bb','br','bq','bk'] as $key) {
    if (!str_contains($assets, '"' . $key . '":[')) {
        fwrite(STDERR, "Missing approved sprite position: {$key}\n");
        exit(1);
    }
}

if (substr_count($assets, 'data:image/webp;base64,') !== 1) {
    fwrite(STDERR, "Expected exactly one approved transparent WebP sprite.\n");
    exit(1);
}

if (
    str_contains($bridge, 'approved-piece-sprite-clip') ||
    str_contains($bridge, 'approved-piece-sprite-source') ||
    str_contains($bridge, "pieceRenderMode = 'clipped-reference-sprite'")
) {
    fwrite(STDERR, "Blank-prone clipped image renderer is still active.\n");
    exit(1);
}

if (str_contains($bridge, 'approved-3d-svg') || str_contains($assets, 'approved-3d-svg')) {
    fwrite(STDERR, "Old SVG approximation is still active.\n");
    exit(1);
}

if (str_contains($assets, 'PLACEHOLDER')) {
    fwrite(STDERR, "Piece asset bundle contains an invalid placeholder.\n");
    exit(1);
}

echo "Approved mobile-safe background piece contract: PASS\n";

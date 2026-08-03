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
    [$bridge, "version:'20260804-2'", '3D bridge version'],
    [$bridge, "svg.dataset.pieceAsset = 'approved-3d-svg'", 'real SVG asset marker'],
    [$bridge, "glossy-ivory-crystal", 'ivory crystal finish'],
    [$bridge, "glossy-gunmetal-crystal", 'gunmetal crystal finish'],
    [$bridge, 'drawPawn', 'pawn silhouette'],
    [$bridge, 'drawKnight', 'knight silhouette'],
    [$bridge, 'drawBishop', 'bishop silhouette'],
    [$bridge, 'drawRook', 'rook silhouette'],
    [$bridge, 'drawQueen', 'queen silhouette'],
    [$bridge, 'drawKing', 'king silhouette'],
    [$bridge, "requestedTheme !== ELEGANT_THEME", 'premium SVG routing'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260804-2', 'online fallback loader'],
    [$session, 'piece-assets.js?v=20260804-2', 'waiting fallback loader'],
    [$settings, 'piece-theme-bridge.js?v=20260804-2', '3D bridge cache key'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];
foreach ($checks as [$content,$needle,$label]) {
    if (!str_contains($content,$needle)) {
        fwrite(STDERR,"Exact piece contract failed: {$label}\n");
        exit(1);
    }
}

if (substr_count($assets, 'data:image/webp;base64,') !== 12) {
    fwrite(STDERR, "Expected 12 legacy fallback WebP assets.\n");
    exit(1);
}
if (str_contains($bridge, "return originalCreate(piece, { ...options, theme:rendererTheme(requestedTheme) })")) {
    fwrite(STDERR, "Premium themes still route to the old flat WebP renderer.\n");
    exit(1);
}
echo "Exact glossy 3D premium piece contract: PASS\n";

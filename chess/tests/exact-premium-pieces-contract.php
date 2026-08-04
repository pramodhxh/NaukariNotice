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
    [$bridge, "NNChessPieceThemeBridge?.version === '20260804-2'", 'per-theme bridge boot guard'],
    [$bridge, "version:'20260804-2'", 'per-theme bridge version'],
    [$bridge, "const SVG_NS = 'http://www.w3.org/2000/svg'", 'browser-native SVG namespace'],
    [$bridge, 'function createPremiumPiece', 'premium SVG renderer'],
    [$bridge, "pieceAsset = 'approved-3d-svg'", 'approved inline SVG marker'],
    [$bridge, "viewBox:'0 0 100 116'", 'stable SVG viewport'],
    [$bridge, "svg.style.display = 'block'", 'force-visible SVG display'],
    [$bridge, "svg.style.width = '92%'", 'visible board width'],
    [$bridge, "svg.style.height = '92%'", 'visible board height'],
    [$bridge, "const DRAWERS = Object.freeze({ p:drawPawn, r:drawRook, n:drawKnight, b:drawBishop, q:drawQueen, k:drawKing })", 'all six piece drawers'],
    [$bridge, "return originalCreate(piece, { ...options, theme:ELEGANT_THEME })", 'Elegant Classic 2D fallback'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260804-3', 'online base renderer loader'],
    [$session, 'piece-assets.js?v=20260804-3', 'waiting base renderer loader'],
    [$settings, 'piece-theme-bridge.js?v=20260804-8', 'current renderer cache key'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];

foreach ($checks as [$content, $needle, $label]) {
    if (!str_contains($content, $needle)) {
        fwrite(STDERR, "Visible SVG piece contract failed: {$label}\n");
        exit(1);
    }
}

foreach (['drawPawn', 'drawKnight', 'drawBishop', 'drawRook', 'drawQueen', 'drawKing'] as $drawer) {
    if (!str_contains($bridge, 'function ' . $drawer . '(')) {
        fwrite(STDERR, "Missing inline SVG drawer: {$drawer}\n");
        exit(1);
    }
}

foreach ([
    'approved-piece-sprite-clip',
    'approved-piece-sprite-source',
    "pieceRenderMode = 'clipped-reference-sprite'",
] as $forbidden) {
    if (str_contains($bridge, $forbidden)) {
        fwrite(STDERR, "Blank-prone clipped renderer remains active: {$forbidden}\n");
        exit(1);
    }
}

// The base asset renderer remains necessary for Elegant Classic 2D. Its exact
// artwork can evolve, but it must remain valid and publish NNChessPieces.
if (!str_contains($assets, 'window.NNChessPieces')) {
    fwrite(STDERR, "Base piece renderer is malformed.\n");
    exit(1);
}
if (str_contains($assets, 'PLACEHOLDER')) {
    fwrite(STDERR, "Piece asset bundle contains an invalid placeholder.\n");
    exit(1);
}

echo "Approved per-theme visible SVG piece contract: PASS\n";

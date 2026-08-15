<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$assets = file_get_contents($root . '/assets/js/piece-assets.js');
$bridge = file_get_contents($root . '/assets/js/piece-theme-bridge.js');
$online = file_get_contents($root . '/assets/js/online-game-20260815-preview-2.js');
$quick = file_get_contents($root . '/assets/js/quick-play.js');
$page = file_get_contents($root . '/play-online.php');
$session = file_get_contents($root . '/assets/js/player-session.js');
$settings = file_get_contents($root . '/includes/board-settings.php');
$compact = file_get_contents($root . '/assets/css/online-compact.css');

$checks = [
    [$assets, "version:'20260804-reference-sprite-1'", 'active reference-sprite renderer version'],
    [$assets, "const PREMIUM_THEMES = new Set(['current-default', 'royal-wooden-3d', 'modern-glass-3d'])", 'premium theme set'],
    [$assets, 'const SPRITE = "data:image/webp;base64,', 'embedded premium sprite'],
    [$assets, 'function create(piece, options = {})', 'piece renderer'],
    [$assets, "if (isPremiumTheme(theme))", 'premium theme branch'],
    [$assets, "visual.dataset.pieceAsset = 'approved-reference-sprite'", 'approved premium asset marker'],
    [$assets, "visual.style.backgroundSize = '600% 200%'", 'full sprite sizing'],
    [$assets, "visual.style.backgroundOrigin = 'content-box'", 'sprite content box'],
    [$assets, "captured ? 'captured-piece-image' : 'piece-image'", 'captured/live piece classes'],
    [$assets, "glyph.dataset.pieceAsset = 'classic-2d-glyph'", 'Elegant Classic fallback'],
    [$assets, 'window.NNChessPieces = renderer', 'published renderer'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260811-recovery-1', 'online base renderer loader'],
    [$session, 'piece-assets.js?v=20260811-recovery-1', 'waiting base renderer loader'],
    [$settings, 'quick-play-v2-pieces.js?v=20260808-contained-1', 'Quick Play v2 renderer loader'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];

foreach ($checks as [$content, $needle, $label]) {
    if (!str_contains($content, $needle)) {
        fwrite(STDERR, "Visible SVG piece contract failed: {$label}\n");
        exit(1);
    }
}

// The active renderer uses one complete sprite with CSS positioning; the
// deprecated clipped bridge must not be present in the published bundle.
foreach ([
    'approved-piece-sprite-clip',
    'approved-piece-sprite-source',
    "pieceRenderMode = 'clipped-reference-sprite'",
] as $forbidden) {
    if (str_contains($assets, $forbidden)) {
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

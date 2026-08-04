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
    [$bridge, "version:'20260804-7'", 'asset-free bridge version'],
    [$bridge, "version:'20260804-asset-free-facade-1'", 'asset-free renderer facade'],
    [$bridge, "pieceAsset = 'asset-free-unicode'", 'asset-free piece marker'],
    [$bridge, "pieceRenderMode = 'inline-glyph'", 'inline glyph render mode'],
    [$bridge, "visibility = 'visible'", 'forced piece visibility'],
    [$bridge, "opacity = '1'", 'forced piece opacity'],
    [$bridge, "sprite:''", 'empty image sprite source'],
    [$bridge, "sourceVersion:() => 'asset-free-unicode-1'", 'asset-free renderer source version'],
    [$bridge, 'Ignore late image renderer registration', 'late asset renderer guard'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260804-3', 'legacy online asset loader compatibility'],
    [$session, 'piece-assets.js?v=20260804-3', 'legacy waiting asset loader compatibility'],
    [$settings, 'piece-theme-bridge.js?v=20260804-7', 'asset-free renderer cache key'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];

foreach ($checks as [$content, $needle, $label]) {
    if (!str_contains($content, $needle)) {
        fwrite(STDERR, "Asset-free piece contract failed: {$label}\n");
        exit(1);
    }
}

foreach ([
    "wp:'♙'", "wn:'♘'", "wb:'♗'", "wr:'♖'", "wq:'♕'", "wk:'♔'",
    "bp:'♟'", "bn:'♞'", "bb:'♝'", "br:'♜'", "bq:'♛'", "bk:'♚'",
] as $glyph) {
    if (!str_contains($bridge, $glyph)) {
        fwrite(STDERR, "Missing inline chess glyph: {$glyph}\n");
        exit(1);
    }
}

foreach ([
    'approved-piece-sprite-clip',
    'approved-piece-sprite-source',
    "pieceRenderMode = 'clipped-reference-sprite'",
    "pieceRenderMode = 'css-background-sprite'",
    'backgroundImage',
    'data:image/',
    '<img',
    '<svg',
] as $forbidden) {
    if (str_contains($bridge, $forbidden)) {
        fwrite(STDERR, "Asset-dependent renderer remains active: {$forbidden}\n");
        exit(1);
    }
}

// The old sprite bundle remains a compatibility file, but the bridge must
// ignore its late registration. Keep its source valid until the loader is
// removed in a separate backward-compatible cleanup.
if (!str_contains($assets, "version:'20260804-reference-sprite-1'")) {
    fwrite(STDERR, "Legacy compatibility sprite bundle is malformed.\n");
    exit(1);
}
if (substr_count($assets, 'data:image/webp;base64,') !== 1) {
    fwrite(STDERR, "Expected one legacy compatibility WebP sprite.\n");
    exit(1);
}
if (str_contains($assets, 'PLACEHOLDER')) {
    fwrite(STDERR, "Piece asset bundle contains an invalid placeholder.\n");
    exit(1);
}

echo "Asset-free force-visible piece contract: PASS\n";

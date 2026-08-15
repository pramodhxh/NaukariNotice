<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$files = [
    'quickJs' => $root . '/chess/assets/js/quick-play.js',
    'quickCss' => $root . '/chess/assets/css/quick-play.css',
    'onlinePage' => $root . '/chess/play-online.php',
    'compactCss' => $root . '/chess/assets/css/online-compact.css',
    'session' => $root . '/chess/assets/js/player-session.js',
    'stability' => $root . '/chess/assets/js/quick-play-stability.js',
    'boardSettings' => $root . '/chess/includes/board-settings.php',
];

foreach ($files as $name => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "Missing {$name}: {$path}\n");
        exit(1);
    }
    $files[$name] = file_get_contents($path);
}

$checks = [
    ['quickJs', 'quick-play-screen', 'full-screen Quick Play arena'],
    ['quickJs', 'quickPlayBoard', 'waiting board'],
    ['quickJs', 'childElementCount === 64', '64-square render guard'],
    ['quickJs', 'Waiting for opponent…', 'waiting state'],
    ['quickJs', 'Match starts in ${seconds}', 'countdown state'],
    ['quickJs', " + ' entered'", 'opponent entered toast'],
    ['quickJs', "action: 'reject'", 'owner reject action'],
    ['quickJs', "action: 'close_room'", 'waiting table close'],
    ['quickCss', '.quick-play-board-frame', 'square waiting board'],
    ['quickCss', 'body[data-board-theme="modern-glass-3d"]', 'waiting theme application'],
    ['onlinePage', 'online-main-compact', 'compact active match layout'],
    ['onlinePage', 'online-captured-white', 'white captured row'],
    ['onlinePage', 'online-captured-black', 'black captured row'],
    ['onlinePage', 'online-compact.css?v=20260811-captured-align-2', 'compact stylesheet cache key'],
    ['compactCss', 'Compact board-first Quick Play match layout', 'compact CSS marker'],
    ['compactCss', '#gameMessage', 'hidden long game description'],
    ['compactCss', 'Online gameplay theme lock', 'live board theme lock'],
    ['session', 'quick-play.js?v=20260811-recovery-1', 'Quick Play cache bump'],
    ['session', 'quickPlayLoadPromise', 'single in-flight Quick Play loader'],
    ['session', 'findScript(selector, pathname)', 'source-aware duplicate script detection'],
    ['session', "window.__NNChessSessionBoot = 'loading'", 'session boot race guard'],
    ['stability', "version:'20260804-2'", 'lifecycle stabilizer version'],
    ['stability', 'managedAssetPaths', 'managed chess asset registry'],
    ['stability', 'removedDuplicateAssetCount', 'duplicate asset diagnostics'],
    ['stability', 'activeThemeObserver', 'single Quick Play theme observer'],
    ['stability', 'connectLifecycleObservers', 'BFCache lifecycle reconnect'],
    ['stability', 'event.persisted', 'BFCache restore handling'],
    ['stability', 'activeThemeObserver?.resume()', 'theme observer resume'],
    ['boardSettings', 'quick-play-v2.js?v=20260805-1', 'Quick Play board bootstrap'],
];

foreach ($checks as [$file, $needle, $label]) {
    if (!str_contains((string) $files[$file], $needle)) {
        fwrite(STDERR, "Contract failed: {$label}\n");
        exit(1);
    }
}

if (str_contains((string) $files['session'], 'quick-play.js?v=20260804-5')) {
    fwrite(STDERR, "Contract failed: stale Quick Play loader cache key remains.\n");
    exit(1);
}

if (str_contains((string) $files['onlinePage'], 'fighter-capture-row')) {
    fwrite(STDERR, "Contract failed: captured pieces are still inside the large player cards.\n");
    exit(1);
}

$whiteTop = strpos((string) $files['compactCss'], 'data-viewer-color="white"] .online-captured-black');
$blackTop = strpos((string) $files['compactCss'], 'data-viewer-color="black"] .online-captured-white');
if ($whiteTop === false || $blackTop === false) {
    fwrite(STDERR, "Contract failed: captured rows do not follow the viewer orientation.\n");
    exit(1);
}

echo "Compact Quick Play UI contract: PASS\n";

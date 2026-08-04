<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$session = file_get_contents($root . '/assets/js/player-session.js');
$stability = file_get_contents($root . '/assets/js/quick-play-stability.js');
$settings = file_get_contents($root . '/includes/board-settings.php');

if ($session === false || $stability === false || $settings === false) {
    fwrite(STDERR, "Quick Play stability sources could not be loaded.\n");
    exit(1);
}

$checks = [
    [$session, 'quickPlayLoadPromise', 'single in-flight Quick Play loader'],
    [$session, 'findScript(selector, pathname)', 'source-aware script lookup'],
    [$session, "window.__NNChessSessionBoot = 'loading'", 'session boot guard'],
    [$session, 'quick-play.js?v=20260804-6', 'fresh Quick Play loader cache key'],
    [$stability, 'managedAssetPaths', 'managed asset registry'],
    [$stability, 'removedDuplicateAssets', 'duplicate asset removal'],
    [$stability, 'activeThemeObserver', 'single theme observer tracking'],
    [$stability, 'releaseHiddenQuickPlayObserver', 'observer cleanup after overlay close'],
    [$settings, 'quick-play-stability.js?v=20260804-1', 'early stability bootstrap'],
];

foreach ($checks as [$source, $needle, $label]) {
    if (!str_contains($source, $needle)) {
        fwrite(STDERR, "Quick Play stability contract failed: {$label}.\n");
        exit(1);
    }
}

if (str_contains($session, 'quick-play.js?v=20260804-5')) {
    fwrite(STDERR, "Quick Play stability contract failed: stale loader remains.\n");
    exit(1);
}

echo "Quick Play stability contract: PASS\n";

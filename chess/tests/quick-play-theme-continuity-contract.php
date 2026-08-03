<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$quick = file_get_contents($root . '/assets/js/quick-play.js');
$page = file_get_contents($root . '/play-online.php');
$preference = file_get_contents($root . '/assets/js/board-preferences.js');
$index = file_get_contents($root . '/index.php');
$session = file_get_contents($root . '/assets/js/player-session.js');

$checks = [
    [$quick, "target.searchParams.set('theme', boardTheme)", 'waiting-to-live theme URL'],
    [$quick, 'window.NNBoardPreference?.get?.()', 'saved waiting theme source'],
    [$page, '$allowedBoardThemes', 'server theme allow-list'],
    [$page, 'data-board-theme="<?php echo htmlspecialchars($initialBoardTheme', 'first-paint live theme'],
    [$preference, 'pageTheme || storageGet() || DEFAULT_THEME', 'page theme priority'],
    [$preference, 'if (pageTheme) storageSet(pageTheme)', 'theme persistence'],
    [$index, 'board-preferences.js?v=20260804-1', 'lobby preference cache bump'],
    [$page, 'board-preferences.js?v=20260804-1', 'live preference cache bump'],
    [$session, 'quick-play.js?v=20260804-5', 'Quick Play cache bump'],
];
foreach ($checks as [$source, $needle, $label]) {
    if (!str_contains($source, $needle)) {
        fwrite(STDERR, "Theme continuity contract failed: {$label}\n");
        exit(1);
    }
}
echo "Quick Play theme continuity contract: PASS\n";

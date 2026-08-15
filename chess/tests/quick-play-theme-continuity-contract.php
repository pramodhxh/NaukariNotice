<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$quick = file_get_contents($root . '/assets/js/quick-play.js');
$page = file_get_contents($root . '/play-online.php');
$preference = file_get_contents($root . '/assets/js/board-preferences.js');
$transitionCss = file_get_contents($root . '/assets/css/board-transition-fix.css');
$index = file_get_contents($root . '/index.php');
$session = file_get_contents($root . '/assets/js/player-session.js');

$checks = [
    [$quick, "target.searchParams.set('theme', boardTheme)", 'waiting-to-live theme URL'],
    [$quick, 'window.NNBoardPreference?.get?.()', 'saved waiting theme source'],
    [$page, '$allowedBoardThemes', 'server theme allow-list'],
    [$page, 'data-board-theme="<?php echo htmlspecialchars($initialBoardTheme', 'first-paint live theme'],
    [$preference, "const THEME = 'royal-wooden-3d';", 'active Royal Wooden theme priority'],
    [$preference, 'persistRoyalTheme()', 'theme persistence'],
    [$preference, 'board-transition-fix.css?v=20260804-1', 'board parity stylesheet loader'],
    [$transitionCss, '.quick-play-board .piece-image.quick-play-piece', 'premium waiting pieces'],
    [$transitionCss, 'body[data-board-theme="current-default"] .quick-play-board-frame', 'default waiting board parity'],
    [$transitionCss, 'width:min(calc(100vw - 10px),480px) !important', 'mobile width-driven live board'],
    [$transitionCss, 'height:auto !important', 'mobile page scrolling instead of board shrinking'],
    [$index, 'board-preferences.js?v=20260804-1', 'lobby preference cache key'],
    [$page, 'board-preferences.js?v=20260811-shared-board-1', 'live preference cache key'],
    [$session, 'quick-play.js?v=20260811-recovery-1', 'Quick Play cache key'],
];
foreach ($checks as [$source, $needle, $label]) {
    if (!str_contains((string) $source, $needle)) {
        fwrite(STDERR, "Theme continuity contract failed: {$label}\n");
        exit(1);
    }
}
echo "Quick Play theme continuity contract: PASS\n";

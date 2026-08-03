from pathlib import Path


def replace(path: str, old: str, new: str) -> None:
    file = Path(path)
    source = file.read_text(encoding='utf-8')
    if old not in source:
        raise SystemExit(f'Missing expected block in {path}: {old[:100]}')
    file.write_text(source.replace(old, new), encoding='utf-8')


replace(
    'chess/assets/js/quick-play.js',
    """    function redirectToGame(gameId) {
        clearTimers();
        setCenterStatus('Starting match…', '', 'starting');
        countdown.textContent = 'GO';
        rejectButton.hidden = true;
        cancelButton.disabled = true;
        window.setTimeout(() => {
            window.location.href = 'play-online.php?game=' + encodeURIComponent(gameId);
        }, 120);
    }
""",
    """    function redirectToGame(gameId) {
        clearTimers();
        setCenterStatus('Starting match…', '', 'starting');
        countdown.textContent = 'GO';
        rejectButton.hidden = true;
        cancelButton.disabled = true;
        const boardTheme = String(
            window.NNBoardPreference?.get?.()
            || document.body.dataset.boardTheme
            || 'current-default'
        );
        const target = new URL('play-online.php', window.location.href);
        target.searchParams.set('game', String(gameId));
        target.searchParams.set('theme', boardTheme);
        window.setTimeout(() => {
            window.location.assign(target.href);
        }, 120);
    }
"""
)

replace(
    'chess/play-online.php',
    """require_once __DIR__ . '/includes/api.php';
header('Content-Type: text/html; charset=utf-8');

try {
""",
    """require_once __DIR__ . '/includes/api.php';
header('Content-Type: text/html; charset=utf-8');

$allowedBoardThemes = [
    'current-default',
    'elegant-classic-2d',
    'royal-wooden-3d',
    'modern-glass-3d',
];
$requestedBoardTheme = strtolower(trim((string) ($_GET['theme'] ?? '')));
$initialBoardTheme = in_array($requestedBoardTheme, $allowedBoardThemes, true)
    ? $requestedBoardTheme
    : '';

try {
"""
)
replace(
    'chess/play-online.php',
    """<body class=\"kingdom-body battle-body online-game-body\"
    data-game-id=\"<?php echo isset($gamePublicId) ? htmlspecialchars($gamePublicId, ENT_QUOTES, 'UTF-8') : ''; ?>\"
    data-viewer-color=\"<?php echo isset($viewerColor) ? htmlspecialchars($viewerColor, ENT_QUOTES, 'UTF-8') : ''; ?>\">""",
    """<body class=\"kingdom-body battle-body online-game-body\"
    data-game-id=\"<?php echo isset($gamePublicId) ? htmlspecialchars($gamePublicId, ENT_QUOTES, 'UTF-8') : ''; ?>\"
    data-viewer-color=\"<?php echo isset($viewerColor) ? htmlspecialchars($viewerColor, ENT_QUOTES, 'UTF-8') : ''; ?>\"
    data-board-theme=\"<?php echo htmlspecialchars($initialBoardTheme, ENT_QUOTES, 'UTF-8'); ?>\">"""
)

replace(
    'chess/assets/js/board-preferences.js',
    """    const savedTheme = applyTheme(storageGet() || DEFAULT_THEME);
""",
    """    const pageThemeValue = String(document.body?.dataset.boardTheme || '').trim();
    const pageTheme = THEMES.has(pageThemeValue) ? pageThemeValue : '';
    const savedTheme = applyTheme(pageTheme || storageGet() || DEFAULT_THEME);
    if (pageTheme) storageSet(pageTheme);
"""
)

replace('chess/index.php', 'board-preferences.js?v=20260801-3', 'board-preferences.js?v=20260804-1')
replace('chess/play-online.php', 'board-preferences.js?v=20260801-3', 'board-preferences.js?v=20260804-1')
replace('chess/assets/js/player-session.js', 'quick-play.js?v=20260804-4', 'quick-play.js?v=20260804-5')

Path('chess/tests/quick-play-theme-continuity-contract.php').write_text(r'''<?php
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
''', encoding='utf-8')

Path('chess/tests/board-theme-handoff-ui-test.js').write_text(r'''const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const source = fs.readFileSync(path.join(__dirname, '../assets/js/board-preferences.js'), 'utf8');
const dom = new JSDOM('<!doctype html><body data-board-theme="modern-glass-3d"></body>', {
    url: 'https://example.test/chess/play-online.php?game=test&theme=modern-glass-3d',
    runScripts: 'outside-only'
});
dom.window.localStorage.setItem('nn_chess_board_theme', 'royal-wooden-3d');
dom.window.eval(source);
if (dom.window.document.body.dataset.boardTheme !== 'modern-glass-3d') {
    throw new Error('The live page theme did not override the stale stored theme.');
}
if (dom.window.localStorage.getItem('nn_chess_board_theme') !== 'modern-glass-3d') {
    throw new Error('The handed-off live theme was not persisted.');
}
console.log('Board theme handoff browser test: PASS');
''', encoding='utf-8')

workflow = Path('.github/workflows/chess-online-game-check.yml')
source = workflow.read_text(encoding='utf-8')
for old, new in [
    ('          php -l chess/tests/exact-premium-pieces-contract.php\n',
     '          php -l chess/tests/exact-premium-pieces-contract.php\n          php -l chess/tests/quick-play-theme-continuity-contract.php\n'),
    ('          node --check chess/tests/live-game-interaction-ui-test.js\n',
     '          node --check chess/tests/live-game-interaction-ui-test.js\n          node --check chess/tests/board-theme-handoff-ui-test.js\n'),
    ('          php chess/tests/exact-premium-pieces-contract.php\n',
     '          php chess/tests/exact-premium-pieces-contract.php\n          php chess/tests/quick-play-theme-continuity-contract.php\n'),
    ('          NODE_PATH=/tmp/nn-quick-play-test/node_modules node chess/tests/live-game-interaction-ui-test.js\n',
     '          NODE_PATH=/tmp/nn-quick-play-test/node_modules node chess/tests/live-game-interaction-ui-test.js\n          NODE_PATH=/tmp/nn-quick-play-test/node_modules node chess/tests/board-theme-handoff-ui-test.js\n'),
]:
    if old not in source:
        raise SystemExit(f'Missing workflow insertion point: {old.strip()}')
    source = source.replace(old, new)
workflow.write_text(source, encoding='utf-8')

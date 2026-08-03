from pathlib import Path
import re


def read(path: str) -> str:
    return Path(path).read_text(encoding='utf-8')


def write(path: str, content: str) -> None:
    Path(path).write_text(content, encoding='utf-8')


def replace_once(path: str, old: str, new: str) -> None:
    source = read(path)
    count = source.count(old)
    if count != 1:
        raise SystemExit(f'Expected one match in {path}, found {count}: {old[:100]}')
    write(path, source.replace(old, new, 1))


# Waiting screen: use the approved renderer at render time rather than capturing
# an unavailable/stale renderer when the module first evaluates.
quick_path = 'chess/assets/js/quick-play.js'
quick = read(quick_path)
quick = quick.replace("stylesheet.href = 'assets/css/quick-play.css?v=20260804-3';", "stylesheet.href = 'assets/css/quick-play.css?v=20260804-4';", 1)
quick = quick.replace("    const pieceRenderer = window.NNChessPieces || null;\n", "", 1)
old_waiting = """        const theme = String(document.body.dataset.boardTheme || 'royal-wooden-3d');
        if (!board || (!force && board.childElementCount === 64 && state.renderedBoardTheme === theme)) return;
        state.renderedBoardTheme = theme;
        board.replaceChildren();
"""
new_waiting = """        const theme = String(document.body.dataset.boardTheme || 'royal-wooden-3d');
        if (!board || (!force && board.childElementCount === 64 && state.renderedBoardTheme === theme)) return;
        const useClassicGlyphs = theme === 'elegant-classic-2d';
        const pieceRenderer = useClassicGlyphs ? null : (window.NNChessPieces || null);
        state.renderedBoardTheme = theme;
        board.replaceChildren();
"""
if old_waiting not in quick:
    raise SystemExit('Waiting-board renderer anchor missing')
quick = quick.replace(old_waiting, new_waiting, 1)
write(quick_path, quick)

# Ensure the dynamically loaded assets and Quick Play files receive fresh cache keys.
replace_once('chess/assets/js/player-session.js', "assets/js/quick-play.js?v=20260804-5", "assets/js/quick-play.js?v=20260804-6")
replace_once('chess/assets/js/player-session.js', "assets/js/piece-assets.js?v=20260804-2", "assets/js/piece-assets.js?v=20260804-3")
replace_once('chess/index.php', "assets/js/player-session.js?v=20260804-1", "assets/js/player-session.js?v=20260804-2")

# Live screen: mobile sizing is width-first. Server sync must not repeatedly
# shrink the board based on the remaining vertical space.
online_path = 'chess/assets/js/online-game.js'
online = read(online_path)
pattern = re.compile(r"    function fitBoard\(\) \{.*?\n\}\n\nfunction renderBoard\(\) \{", re.S)
replacement = """    function fitBoard() {
        const main = document.querySelector('.online-main');
        const frame = document.querySelector('.online-board-frame');
        if (!main || !frame) return;
        const mainStyle = getComputedStyle(main);
        const horizontalPadding = parseFloat(mainStyle.paddingLeft || '0') + parseFloat(mainStyle.paddingRight || '0');
        const verticalPadding = parseFloat(mainStyle.paddingTop || '0') + parseFloat(mainStyle.paddingBottom || '0');
        const availableWidth = Math.max(0, main.clientWidth - horizontalPadding);
        const isMobile = window.matchMedia
            ? window.matchMedia('(max-width:699.98px)').matches
            : window.innerWidth < 700;

        if (isMobile) {
            const fallbackWidth = Math.max(0, window.innerWidth - horizontalPadding - 10);
            const widthFirstSize = Math.floor(Math.min(468, availableWidth || fallbackWidth));
            if (widthFirstSize > 0) {
                frame.style.setProperty('--online-board-size', Math.max(240, widthFirstSize) + 'px');
            }
            return;
        }

        let occupied = verticalPadding;
        for (const child of main.children) {
            if (child === frame || child.hidden) continue;
            const style = getComputedStyle(child);
            if (style.position === 'absolute' || style.position === 'fixed' || style.display === 'none') continue;
            occupied += child.getBoundingClientRect().height
                + parseFloat(style.marginTop || '0')
                + parseFloat(style.marginBottom || '0');
        }
        const availableHeight = Math.max(0, main.clientHeight - occupied - 8);
        const size = Math.max(240, Math.floor(Math.min(availableWidth, availableHeight)));
        frame.style.setProperty('--online-board-size', size + 'px');
    }

function renderBoard() {"""
online, count = pattern.subn(replacement, online, count=1)
if count != 1:
    raise SystemExit(f'fitBoard replacement failed: {count}')
write(online_path, online)

# Mobile layout may scroll vertically on short screens instead of shrinking the board.
compact_path = 'chess/assets/css/online-compact.css'
compact = read(compact_path)
marker = '/* Mobile board size lock: preserve readable width after every server sync. */'
if marker not in compact:
    compact += """

/* Mobile board size lock: preserve readable width after every server sync. */
@media (max-width:699.98px) {
    body.online-game-body .online-main-compact {
        overflow-x:hidden !important;
        overflow-y:auto !important;
        overscroll-behavior-y:contain;
        -webkit-overflow-scrolling:touch;
    }
    body.online-game-body .online-main-compact .online-board-frame {
        flex-shrink:0 !important;
        max-width:calc(100vw - 10px) !important;
    }
}
"""
write(compact_path, compact)

# Cache-bust live assets on the game page.
replace_once('chess/play-online.php', 'online-game.css?v=20260804-2', 'online-game.css?v=20260804-3')
replace_once('chess/play-online.php', 'online-compact.css?v=20260804-3', 'online-compact.css?v=20260804-4')
replace_once('chess/play-online.php', 'piece-assets.js?v=20260804-2', 'piece-assets.js?v=20260804-3')
replace_once('chess/play-online.php', 'online-game.js?v=20260804-6', 'online-game.js?v=20260804-7')

# Keep permanent regression contracts aligned with this bug.
contract_path = 'chess/tests/compact-quick-play-ui-contract.php'
contract = read(contract_path)
contract = contract.replace("    'session' => $root . '/chess/assets/js/player-session.js',\n", "    'session' => $root . '/chess/assets/js/player-session.js',\n    'onlineJs' => $root . '/chess/assets/js/online-game.js',\n", 1)
contract = contract.replace("    ['session', 'quick-play.js?v=20260804-5', 'Quick Play cache bump'],\n", "    ['session', 'quick-play.js?v=20260804-6', 'Quick Play cache bump'],\n    ['quickJs', \"theme === 'elegant-classic-2d'\", 'theme-specific waiting piece renderer'],\n    ['quickJs', 'window.NNChessPieces || null', 'render-time approved waiting pieces'],\n    ['onlineJs', \"matchMedia('(max-width:699.98px)')\", 'mobile width-first board sizing'],\n    ['onlineJs', 'Math.min(468, availableWidth || fallbackWidth)', 'mobile board width cap'],\n    ['compactCss', 'Mobile board size lock', 'mobile no-shrink CSS lock'],\n    ['compactCss', 'overflow-y:auto !important', 'short-screen board scrolling'],\n", 1)
write(contract_path, contract)

theme_contract_path = 'chess/tests/quick-play-theme-continuity-contract.php'
theme_contract = read(theme_contract_path)
theme_contract = theme_contract.replace("    [$session, 'quick-play.js?v=20260804-5', 'Quick Play cache bump'],\n", "    [$session, 'quick-play.js?v=20260804-6', 'Quick Play cache bump'],\n    [$session, 'piece-assets.js?v=20260804-3', 'waiting piece asset cache bump'],\n    [$quick, \"theme === 'elegant-classic-2d'\", 'selected waiting piece set'],\n    [$quick, 'window.NNChessPieces || null', 'approved image renderer at render time'],\n    [$index, 'player-session.js?v=20260804-2', 'lobby session cache bump'],\n    [$page, 'online-game.js?v=20260804-7', 'live sizing cache bump'],\n    [$page, 'online-compact.css?v=20260804-4', 'live layout cache bump'],\n", 1)
write(theme_contract_path, theme_contract)

print('Board fidelity and mobile size fix applied.')

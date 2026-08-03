#!/usr/bin/env python3
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parents[2]
CHESS = ROOT / 'chess'


def read(path):
    return path.read_text(encoding='utf-8')


def write(path, content):
    path.write_text(content, encoding='utf-8')


def replace_once(path, old, new, label):
    source = read(path)
    if new in source:
        return
    count = source.count(old)
    if count != 1:
        raise SystemExit(f'{label}: expected one match, found {count}')
    write(path, source.replace(old, new, 1))


local_game = CHESS / 'assets/js/local-game.js'
local_source = read(local_game)
match = re.search(r'    const pieceAssets = (\{.*?\});\n', local_source)
if not match:
    raise SystemExit('Could not locate approved pieceAssets map in local-game.js')
asset_object = match.group(1)

shared = f"""(() => {{
    'use strict';
    if (window.NNChessPieces) return;
    const assets = Object.freeze({asset_object});
    const glyphs = Object.freeze({{
        wp:'♙', wn:'♘', wb:'♗', wr:'♖', wq:'♕', wk:'♔',
        bp:'♟', bn:'♞', bb:'♝', br:'♜', bq:'♛', bk:'♚'
    }});
    const names = Object.freeze({{ p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king' }});
    const premiumThemes = new Set(['royal-wooden-3d', 'modern-glass-3d']);
    function currentTheme() {{ return String(document.body?.dataset.boardTheme || 'royal-wooden-3d'); }}
    function pieceKey(piece) {{
        if (piece && typeof piece === 'object') {{
            const color = String(piece.color || '').toLowerCase() === 'w' ? 'w' : 'b';
            return color + String(piece.type || '').toLowerCase();
        }}
        const token = String(piece || '');
        if (!/^[prnbqkPRNBQK]$/.test(token)) return '';
        return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
    }}
    function colorFor(key) {{ return key.startsWith('w') ? 'white' : 'black'; }}
    function create(piece, options = {{}}) {{
        const key = pieceKey(piece);
        const theme = String(options.theme || currentTheme());
        const color = colorFor(key);
        const type = key.slice(1);
        const extraClass = String(options.extraClass || '').trim();
        const captured = Boolean(options.captured);
        if (key && premiumThemes.has(theme) && assets[key]) {{
            const image = document.createElement('img');
            image.className = [captured ? 'captured-piece-image' : 'piece-image', color, 'piece-' + type, extraClass].filter(Boolean).join(' ');
            image.src = assets[key];
            image.alt = '';
            image.draggable = false;
            image.setAttribute('role', 'img');
            image.setAttribute('aria-label', (color === 'white' ? 'White ' : 'Black ') + (names[type] || 'piece'));
            image.dataset.pieceKey = key;
            image.dataset.pieceAsset = 'approved-webp';
            return image;
        }}
        const glyph = document.createElement('span');
        glyph.className = [captured ? 'captured-piece-glyph' : 'piece-glyph', color, 'piece-' + type, extraClass].filter(Boolean).join(' ');
        glyph.textContent = glyphs[key] || '';
        glyph.dataset.glyph = glyphs[key] || '';
        glyph.dataset.pieceKey = key;
        glyph.setAttribute('aria-hidden', 'true');
        return glyph;
    }}
    window.NNChessPieces = Object.freeze({{
        assets, glyphs, premiumThemes, currentTheme, pieceKey, create,
        isPremiumTheme: theme => premiumThemes.has(String(theme || currentTheme()))
    }});
}})();
"""
write(CHESS / 'assets/js/piece-assets.js', shared)

online = CHESS / 'assets/js/online-game.js'
source = read(online)
if 'const pieceRenderer = window.NNChessPieces || null;' not in source:
    source = source.replace(
        "    const pieceNames = { p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king' };\n",
        "    const pieceNames = { p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king' };\n    const pieceRenderer = window.NNChessPieces || null;\n",
        1
    )
old_board = """                const glyph = document.createElement('span');
                const glyphText = glyphs[piece] || '';
                glyph.className = `piece-glyph ${pieceColor(piece)} piece-${pieceNames[piece.toLowerCase()] || 'piece'}`;
                glyph.textContent = glyphText;
                glyph.dataset.glyph = glyphText;
                glyph.setAttribute('aria-hidden', 'true');
                square.appendChild(glyph);
"""
new_board = """                const visual = pieceRenderer?.create
                    ? pieceRenderer.create(piece, { extraClass:'online-piece' })
                    : (() => {
                        const glyph = document.createElement('span');
                        const glyphText = glyphs[piece] || '';
                        glyph.className = `piece-glyph ${pieceColor(piece)} piece-${pieceNames[piece.toLowerCase()] || 'piece'}`;
                        glyph.textContent = glyphText;
                        glyph.dataset.glyph = glyphText;
                        glyph.setAttribute('aria-hidden', 'true');
                        return glyph;
                    })();
                square.appendChild(visual);
"""
if old_board in source:
    source = source.replace(old_board, new_board, 1)
elif new_board not in source:
    raise SystemExit('online board renderer block not found')
old_capture = """                    const span = document.createElement('span');
                    const glyphText = glyphs[piece] || '';
                    span.className = `captured-piece-glyph ${pieceColor(piece)} piece-${pieceNames[piece.toLowerCase()] || 'piece'}`;
                    span.textContent = glyphText;
                    span.dataset.glyph = glyphText;
                    element.appendChild(span);
"""
new_capture = """                    const visual = pieceRenderer?.create
                        ? pieceRenderer.create(piece, { captured:true, extraClass:'online-captured-piece' })
                        : (() => {
                            const span = document.createElement('span');
                            const glyphText = glyphs[piece] || '';
                            span.className = `captured-piece-glyph ${pieceColor(piece)} piece-${pieceNames[piece.toLowerCase()] || 'piece'}`;
                            span.textContent = glyphText;
                            span.dataset.glyph = glyphText;
                            return span;
                        })();
                    element.appendChild(visual);
"""
if old_capture in source:
    source = source.replace(old_capture, new_capture, 1)
elif new_capture not in source:
    raise SystemExit('online captured renderer block not found')
observer_anchor = "    window.addEventListener('resize', fitBoard, { passive:true });\n"
observer_block = """    const boardThemeObserver = new MutationObserver(mutations => {
        if (!mutations.some(mutation => mutation.attributeName === 'data-board-theme')) return;
        renderBoard();
        renderCaptured();
        fitBoard();
    });
    boardThemeObserver.observe(document.body, { attributes:true, attributeFilter:['data-board-theme'] });

    window.addEventListener('resize', fitBoard, { passive:true });
"""
if observer_block not in source:
    if observer_anchor not in source:
        raise SystemExit('online theme observer anchor not found')
    source = source.replace(observer_anchor, observer_block, 1)
write(online, source)

quick = CHESS / 'assets/js/quick-play.js'
source = read(quick)
if "renderedBoardTheme: ''" not in source:
    source = source.replace("        announcedRequestId: ''\n", "        announcedRequestId: '',\n        renderedBoardTheme: ''\n", 1)
if 'const pieceRenderer = window.NNChessPieces || null;' not in source:
    source = source.replace(
        "    const startingRanks = ['rnbqkbnr','pppppppp','8','8','8','8','PPPPPPPP','RNBQKBNR'];\n",
        "    const startingRanks = ['rnbqkbnr','pppppppp','8','8','8','8','PPPPPPPP','RNBQKBNR'];\n    const pieceRenderer = window.NNChessPieces || null;\n",
        1
    )
source = source.replace(
    """    function renderWaitingBoard() {
        const board = byId('quickPlayBoard');
        if (!board || board.childElementCount === 64) return;
        board.replaceChildren();
""",
    """    function renderWaitingBoard(force = false) {
        const board = byId('quickPlayBoard');
        const theme = String(document.body.dataset.boardTheme || 'royal-wooden-3d');
        if (!board || (!force && board.childElementCount === 64 && state.renderedBoardTheme === theme)) return;
        state.renderedBoardTheme = theme;
        board.replaceChildren();
""",
    1
)
old_wait = """                    const piece = document.createElement('span');
                    const color = token === token.toUpperCase() ? 'white' : 'black';
                    piece.className = 'quick-play-piece ' + color;
                    piece.textContent = glyphs[token];
                    piece.setAttribute('aria-hidden', 'true');
                    square.appendChild(piece);
"""
new_wait = """                    const visual = pieceRenderer?.create
                        ? pieceRenderer.create(token, { extraClass:'quick-play-piece' })
                        : (() => {
                            const piece = document.createElement('span');
                            const color = token === token.toUpperCase() ? 'white' : 'black';
                            piece.className = 'quick-play-piece ' + color;
                            piece.textContent = glyphs[token];
                            piece.setAttribute('aria-hidden', 'true');
                            return piece;
                        })();
                    square.appendChild(visual);
"""
if old_wait in source:
    source = source.replace(old_wait, new_wait, 1)
elif new_wait not in source:
    raise SystemExit('waiting renderer block not found')
observer = """    const quickPlayThemeObserver = new MutationObserver(mutations => {
        if (!mutations.some(mutation => mutation.attributeName === 'data-board-theme')) return;
        renderWaitingBoard(true);
    });
    quickPlayThemeObserver.observe(document.body, { attributes:true, attributeFilter:['data-board-theme'] });

    renderWaitingBoard();
"""
if observer not in source:
    anchor = "    renderWaitingBoard();\n"
    index = source.rfind(anchor)
    if index < 0:
        raise SystemExit('quick play initialization anchor not found')
    source = source[:index] + observer + source[index + len(anchor):]
write(quick, source)

replace_once(
    CHESS / 'play-online.php',
    '<script src="assets/js/online-game.js?v=20260804-4"></script>',
    '<script src="assets/js/piece-assets.js?v=20260804-1"></script>\n<script src="assets/js/online-game.js?v=20260804-5"></script>',
    'online asset loader'
)

session = CHESS / 'assets/js/player-session.js'
source = read(session)
old_loader = """    function loadQuickPlay() {
        if (document.querySelector('script[data-nn-quick-play]')) return;
        const script = document.createElement('script');
        script.src = 'assets/js/quick-play.js?v=20260804-2';
        script.async = false;
        script.dataset.nnQuickPlay = '1';
        document.body.appendChild(script);
    }
"""
new_loader = """    function loadQuickPlay() {
        if (document.querySelector('script[data-nn-quick-play]')) return;
        const appendQuickPlay = () => {
            if (document.querySelector('script[data-nn-quick-play]')) return;
            const script = document.createElement('script');
            script.src = 'assets/js/quick-play.js?v=20260804-3';
            script.async = false;
            script.dataset.nnQuickPlay = '1';
            document.body.appendChild(script);
        };
        if (window.NNChessPieces) {
            appendQuickPlay();
            return;
        }
        const existing = document.querySelector('script[data-nn-piece-assets]');
        if (existing) {
            existing.addEventListener('load', appendQuickPlay, { once:true });
            return;
        }
        const assets = document.createElement('script');
        assets.src = 'assets/js/piece-assets.js?v=20260804-1';
        assets.async = false;
        assets.dataset.nnPieceAssets = '1';
        assets.addEventListener('load', appendQuickPlay, { once:true });
        document.body.appendChild(assets);
    }
"""
if old_loader in source:
    source = source.replace(old_loader, new_loader, 1)
elif new_loader not in source:
    raise SystemExit('Quick Play loader not found')
write(session, source)

compact = CHESS / 'assets/css/online-compact.css'
source = read(compact)
if 'Exact approved transparent WebP pieces shared with the original local game.' not in source:
    source += """

/* Exact approved transparent WebP pieces shared with the original local game. */
.online-chessboard .piece-image {
    position:relative; z-index:2; display:block; width:96%; height:96%;
    object-fit:contain; object-position:center bottom; pointer-events:none;
    user-select:none; -webkit-user-drag:none;
    filter:drop-shadow(0 .18rem .12rem rgba(0,0,0,.46));
    transform:translateY(-2%); transition:transform .16s ease,filter .16s ease;
}
.online-chessboard .square:hover .piece-image,
.online-chessboard .square.selected .piece-image {
    transform:translateY(-7%) scale(1.045);
    filter:drop-shadow(0 .34rem .2rem rgba(0,0,0,.58));
}
.online-captured-row .captured-piece-image {
    display:block; width:15px; height:16px; flex:0 0 15px;
    object-fit:contain; object-position:center bottom; pointer-events:none;
    filter:drop-shadow(0 1px 1px rgba(0,0,0,.5));
}
.online-opponent-alert-compact[hidden] { display:none !important; }
"""
write(compact, source)

quick_css = CHESS / 'assets/css/quick-play.css'
source = read(quick_css)
if 'Waiting board uses the same approved transparent WebP piece set as live play.' not in source:
    source += """

/* Waiting board uses the same approved transparent WebP piece set as live play. */
.quick-play-board .piece-image.quick-play-piece {
    position:relative; z-index:2; display:block; width:96%; height:96%;
    object-fit:contain; object-position:center bottom; pointer-events:none;
    user-select:none; -webkit-user-drag:none;
    filter:drop-shadow(0 .18rem .12rem rgba(0,0,0,.46)); transform:translateY(-2%);
}
"""
write(quick_css, source)

for test_name, target in [('live-game-interaction-ui-test.js','online-game.js'), ('compact-quick-play-ui-test.js','quick-play.js')]:
    path = CHESS / 'tests' / test_name
    source = read(path)
    old = f"const script = fs.readFileSync(path.join(root, 'assets/js/{target}'), 'utf8');"
    new = "const pieceAssetsScript = fs.readFileSync(path.join(root, 'assets/js/piece-assets.js'), 'utf8');\n" + old
    if new not in source:
        if old not in source:
            raise SystemExit(f'{test_name}: script loader missing')
        source = source.replace(old, new, 1)
    if 'window.eval(pieceAssetsScript);' not in source:
        source = source.replace('  window.eval(script);', '  window.eval(pieceAssetsScript);\n  window.eval(script);', 1)
    write(path, source)

live_test = CHESS / 'tests/live-game-interaction-ui-test.js'
source = read(live_test)
old = """  const pawn = square('e2').querySelector('.piece-glyph');
  assert(pawn && pawn.dataset.glyph === '♙' && pawn.classList.contains('piece-pawn'), 'theme-ready piece metadata missing');
"""
new = """  const pawn = square('e2').querySelector('.piece-image');
  assert(pawn && pawn.dataset.pieceAsset === 'approved-webp' && pawn.src.startsWith('data:image/webp;base64,'),
    'approved premium WebP piece was not rendered');
"""
if old in source:
    source = source.replace(old, new, 1)
elif new not in source:
    raise SystemExit('premium piece test assertion missing')
write(live_test, source)

contract = """<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$assets = file_get_contents($root . '/assets/js/piece-assets.js');
$online = file_get_contents($root . '/assets/js/online-game.js');
$quick = file_get_contents($root . '/assets/js/quick-play.js');
$page = file_get_contents($root . '/play-online.php');
$session = file_get_contents($root . '/assets/js/player-session.js');
$compact = file_get_contents($root . '/assets/css/online-compact.css');
foreach (['wp','wn','wb','wr','wq','wk','bp','bn','bb','br','bq','bk'] as $key) {
    if (!str_contains($assets, '"' . $key . '":"data:image/webp;base64,')) {
        fwrite(STDERR, "Missing approved WebP asset: {$key}\n"); exit(1);
    }
}
$checks = [
    [$assets, "premiumThemes = new Set(['royal-wooden-3d', 'modern-glass-3d'])", 'premium theme map'],
    [$online, "pieceRenderer.create(piece, { extraClass:'online-piece' })", 'live board pieces'],
    [$online, "pieceRenderer.create(piece, { captured:true", 'captured pieces'],
    [$online, 'boardThemeObserver', 'live theme switch'],
    [$quick, "pieceRenderer.create(token, { extraClass:'quick-play-piece' })", 'waiting pieces'],
    [$quick, 'quickPlayThemeObserver', 'waiting theme switch'],
    [$page, 'piece-assets.js?v=20260804-1', 'online asset loader'],
    [$session, 'piece-assets.js?v=20260804-1', 'waiting asset loader'],
    [$compact, '.online-opponent-alert-compact[hidden]', 'hidden reconnect banner'],
];
foreach ($checks as [$content,$needle,$label]) {
    if (!str_contains($content,$needle)) { fwrite(STDERR,"Exact piece contract failed: {$label}\n"); exit(1); }
}
if (substr_count($assets, 'data:image/webp;base64,') !== 12) {
    fwrite(STDERR, "Expected exactly 12 approved WebP assets.\n"); exit(1);
}
echo "Exact premium piece contract: PASS\n";
"""
write(CHESS / 'tests/exact-premium-pieces-contract.php', contract)
print('Exact premium piece patch applied.')

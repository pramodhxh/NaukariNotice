const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const bridgeSource = fs.readFileSync(path.join(__dirname, '../assets/js/piece-theme-bridge.js'), 'utf8');
const assetSource = fs.readFileSync(path.join(__dirname, '../assets/js/piece-assets.js'), 'utf8');
const dom = new JSDOM('<!doctype html><body data-board-theme="current-default"></body>', {
    url: 'https://example.test/chess/',
    runScripts: 'outside-only'
});

const { window } = dom;
window.eval(bridgeSource);

const facade = window.NNChessPieces;
if (!facade || facade.version !== '20260804-asset-free-facade-1') {
    throw new Error('Asset-free renderer facade was not published.');
}
if (window.NNChessPieceThemeBridge?.version !== '20260804-7') {
    throw new Error('Asset-free piece bridge version is incorrect.');
}
if (facade.sprite !== '' || Object.keys(facade.positions).length !== 0) {
    throw new Error('Asset-free renderer unexpectedly exposes image assets.');
}

const glyphs = {
    P:'♙', N:'♘', B:'♗', R:'♖', Q:'♕', K:'♔',
    p:'♟', n:'♞', b:'♝', r:'♜', q:'♛', k:'♚'
};

function assertVisibleGlyph(visual, piece, captured = false) {
    const key = (piece === piece.toUpperCase() ? 'w' : 'b') + piece.toLowerCase();
    if (visual.tagName !== 'SPAN') throw new Error(`${piece} did not render as a span.`);
    if (visual.dataset.pieceKey !== key) throw new Error(`${piece} has the wrong piece key.`);
    if (visual.dataset.pieceAsset !== 'asset-free-unicode') throw new Error(`${piece} used an image asset.`);
    if (visual.dataset.pieceRenderMode !== 'inline-glyph') throw new Error(`${piece} did not use inline glyph mode.`);
    if (visual.textContent !== glyphs[piece]) throw new Error(`${piece} has the wrong Unicode glyph.`);
    if (visual.querySelector('img, svg, picture, source')) throw new Error(`${piece} contains a hidden asset element.`);
    if (visual.style.display !== 'flex') throw new Error(`${piece} is not force-displayed.`);
    if (visual.style.visibility !== 'visible' || visual.style.opacity !== '1') {
        throw new Error(`${piece} is not forced visible.`);
    }
    if (!visual.style.width || !visual.style.height || !visual.style.fontSize) {
        throw new Error(`${piece} is missing inline dimensions.`);
    }
    if (captured && !visual.classList.contains('captured-piece-glyph')) {
        throw new Error(`${piece} lost its captured-piece class.`);
    }
    if (!captured && !visual.classList.contains('piece-glyph')) {
        throw new Error(`${piece} lost its board-piece class.`);
    }
}

const initial = facade.create('P', { extraClass:'initial-test' });
assertVisibleGlyph(initial, 'P');
if (!initial.classList.contains('initial-test')) {
    throw new Error('Asset-free renderer lost the caller class.');
}

// The legacy asset bundle may still load for compatibility, but its late
// registration must never replace the force-visible asset-free facade.
window.eval(assetSource);
if (window.NNChessPieces !== facade) {
    throw new Error('Late image asset registration replaced the asset-free facade.');
}
if (window.NNChessPieceThemeBridge.getRenderer() !== facade) {
    throw new Error('Waiting and live controllers do not share the asset-free facade.');
}
if (window.NNChessPieceThemeBridge.getSourceRenderer() !== facade) {
    throw new Error('A hidden source image renderer remains active.');
}

for (const theme of ['current-default', 'elegant-classic-2d', 'royal-wooden-3d', 'modern-glass-3d']) {
    window.document.body.dataset.boardTheme = theme;
    for (const piece of Object.keys(glyphs)) {
        const visual = facade.create(piece, { extraClass:'theme-test' });
        assertVisibleGlyph(visual, piece);
        if (visual.dataset.pieceTheme !== theme) {
            throw new Error(`${theme}/${piece} did not preserve the selected board theme.`);
        }
        if (!visual.classList.contains('theme-test')) {
            throw new Error(`${theme}/${piece} lost the caller class.`);
        }
    }
}

const captured = facade.create('q', { captured:true, extraClass:'captured-test' });
assertVisibleGlyph(captured, 'q', true);
if (!captured.classList.contains('captured-test') || captured.style.width !== '1.15em') {
    throw new Error('Captured asset-free piece sizing is incorrect.');
}

console.log('Asset-free force-visible piece renderer test: PASS');

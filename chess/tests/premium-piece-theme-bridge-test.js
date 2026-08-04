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

if (window.NNChessPieceThemeBridge?.version !== '20260804-2') {
    throw new Error('Approved per-theme piece bridge did not initialize.');
}
if (window.NNChessPieces !== null) {
    throw new Error('Bridge should wait for the base renderer when assets have not loaded yet.');
}

window.eval(assetSource);
const renderer = window.NNChessPieces;
if (!renderer || typeof renderer.create !== 'function') {
    throw new Error('Base renderer did not attach behind the per-theme bridge.');
}
if (window.NNChessPieceThemeBridge.getRenderer() !== renderer) {
    throw new Error('Waiting and live controllers are not receiving the same wrapped renderer.');
}

const premiumThemes = ['current-default', 'royal-wooden-3d', 'modern-glass-3d'];
const pieces = ['P','N','B','R','Q','K','p','n','b','r','q','k'];
const expectedKeys = ['wp','wn','wb','wr','wq','wk','bp','bn','bb','br','bq','bk'];

function assertVisibleSvg(visual, piece, expectedKey, theme, captured = false) {
    if (!visual || visual.namespaceURI !== 'http://www.w3.org/2000/svg' || visual.tagName.toLowerCase() !== 'svg') {
        throw new Error(`${theme}/${piece} did not render as an inline SVG.`);
    }
    if (visual.dataset.pieceAsset !== 'approved-3d-svg') {
        throw new Error(`${theme}/${piece} lost the approved SVG marker.`);
    }
    if (visual.dataset.pieceKey !== expectedKey) {
        throw new Error(`${theme}/${piece} has the wrong piece key.`);
    }
    if (visual.getAttribute('viewBox') !== '0 0 100 116') {
        throw new Error(`${theme}/${piece} has no stable SVG viewport.`);
    }
    if (visual.style.display !== 'block' || visual.style.pointerEvents !== 'none') {
        throw new Error(`${theme}/${piece} is not force-displayed safely.`);
    }
    if (!captured && (visual.style.width !== '92%' || visual.style.height !== '92%')) {
        throw new Error(`${theme}/${piece} has no visible board dimensions.`);
    }
    if (!visual.querySelector('defs') || !visual.querySelector('g') || !visual.querySelector('path, circle, ellipse, rect')) {
        throw new Error(`${theme}/${piece} SVG artwork is empty.`);
    }
    if (visual.querySelector('img, picture, source')) {
        throw new Error(`${theme}/${piece} unexpectedly depends on an external image.`);
    }
    if (captured && !visual.classList.contains('captured-piece-image')) {
        throw new Error(`${theme}/${piece} lost the captured-piece class.`);
    }
    if (!captured && !visual.classList.contains('piece-image')) {
        throw new Error(`${theme}/${piece} lost the board-piece class.`);
    }
}

for (const theme of premiumThemes) {
    window.document.body.dataset.boardTheme = theme;
    pieces.forEach((piece, index) => {
        const visual = renderer.create(piece, { extraClass:'test-piece' });
        assertVisibleSvg(visual, piece, expectedKeys[index], theme);
        if (!visual.classList.contains('test-piece')) {
            throw new Error(`${theme}/${piece} lost the caller class.`);
        }
        if (visual.dataset.pieceTheme !== theme) {
            throw new Error(`${theme}/${piece} lost the selected board theme.`);
        }
    });
}

window.document.body.dataset.boardTheme = 'royal-wooden-3d';
const captured = renderer.create('q', { captured:true, extraClass:'captured-test' });
assertVisibleSvg(captured, 'q', 'bq', 'royal-wooden-3d', true);
if (!captured.classList.contains('captured-test')) {
    throw new Error('Captured SVG lost the caller class.');
}

window.document.body.dataset.boardTheme = 'elegant-classic-2d';
const classic = renderer.create('P', { extraClass:'classic-test' });
if (
    classic.tagName !== 'SPAN' ||
    classic.textContent !== '♙' ||
    classic.dataset.glyph !== '♙' ||
    classic.dataset.pieceKey !== 'wp' ||
    !classic.classList.contains('piece-glyph') ||
    !classic.classList.contains('classic-test') ||
    classic.querySelector('img, svg, picture, source')
) {
    throw new Error('Elegant Classic did not use its visible asset-free 2D glyph.');
}

console.log('Approved per-theme inline SVG renderer test: PASS');

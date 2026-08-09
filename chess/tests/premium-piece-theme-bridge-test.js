const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const assetSource = fs.readFileSync(path.join(__dirname, '../assets/js/piece-assets.js'), 'utf8');
const dom = new JSDOM('<!doctype html><body data-board-theme="current-default"></body>', {
    url: 'https://example.test/chess/',
    runScripts: 'outside-only'
});

const { window } = dom;
window.eval(assetSource);

const renderer = window.NNChessPieces;
if (!renderer || renderer.version !== '20260804-reference-sprite-1' || typeof renderer.create !== 'function') {
    throw new Error('Active premium piece renderer did not initialize.');
}

const premiumThemes = ['current-default', 'royal-wooden-3d', 'modern-glass-3d'];
const pieces = ['P','N','B','R','Q','K','p','n','b','r','q','k'];
const expectedKeys = ['wp','wn','wb','wr','wq','wk','bp','bn','bb','br','bq','bk'];

function assertVisiblePremiumPiece(visual, piece, expectedKey, theme, captured = false) {
    if (!visual || visual.tagName.toLowerCase() !== 'span') {
        throw new Error(`${theme}/${piece} did not render as a premium piece node.`);
    }
    if (visual.dataset.pieceAsset !== 'approved-reference-sprite') {
        throw new Error(`${theme}/${piece} lost the approved sprite marker.`);
    }
    if (visual.dataset.pieceKey !== expectedKey || visual.dataset.pieceTheme !== theme) {
        throw new Error(`${theme}/${piece} lost its piece key or selected theme.`);
    }
    if (visual.style.display !== 'block' || visual.style.pointerEvents !== 'none') {
        throw new Error(`${theme}/${piece} is not force-displayed safely.`);
    }
    if (visual.style.backgroundSize !== '600% 200%' || !visual.style.backgroundPosition) {
        throw new Error(`${theme}/${piece} has no complete sprite positioning.`);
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
        assertVisiblePremiumPiece(visual, piece, expectedKeys[index], theme);
        if (!visual.classList.contains('test-piece')) {
            throw new Error(`${theme}/${piece} lost the caller class.`);
        }
    });
}

window.document.body.dataset.boardTheme = 'royal-wooden-3d';
const captured = renderer.create('q', { captured:true, extraClass:'captured-test' });
assertVisiblePremiumPiece(captured, 'q', 'bq', 'royal-wooden-3d', true);
if (!captured.classList.contains('captured-test')) {
    throw new Error('Captured premium piece lost the caller class.');
}

window.document.body.dataset.boardTheme = 'elegant-classic-2d';
const classic = renderer.create('P', { extraClass:'classic-test' });
if (
    classic.tagName !== 'SPAN' ||
    classic.textContent !== '♙' ||
    classic.dataset.pieceAsset !== 'classic-2d-glyph' ||
    classic.dataset.pieceKey !== 'wp' ||
    !classic.classList.contains('piece-glyph') ||
    !classic.classList.contains('classic-test') ||
    classic.querySelector('img, svg, picture, source')
) {
    throw new Error('Elegant Classic did not use its visible asset-free 2D glyph.');
}

console.log('Approved premium sprite renderer test: PASS');

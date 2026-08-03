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
window.eval(assetSource);

const premiumThemes = ['current-default', 'royal-wooden-3d', 'modern-glass-3d'];
const pieces = ['P','N','B','R','Q','K','p','n','b','r','q','k'];

for (const theme of premiumThemes) {
    window.document.body.dataset.boardTheme = theme;
    for (const piece of pieces) {
        const visual = window.NNChessPieces.create(piece, { extraClass:'test-piece' });
        if (visual.localName !== 'svg' || visual.namespaceURI !== 'http://www.w3.org/2000/svg') {
            throw new Error(`${theme}/${piece} rendered ${visual.tagName} instead of a real 3D SVG piece.`);
        }
        if (visual.dataset.pieceAsset !== 'approved-3d-svg') {
            throw new Error(`${theme}/${piece} did not use the approved 3D SVG renderer.`);
        }
        if (!visual.classList.contains('test-piece')) {
            throw new Error(`${theme}/${piece} lost the caller's renderer class.`);
        }
        if (!visual.dataset.pieceFinish?.includes('glossy-')) {
            throw new Error(`${theme}/${piece} is missing the approved glossy finish marker.`);
        }
        if (visual.querySelectorAll('linearGradient, radialGradient').length < 5) {
            throw new Error(`${theme}/${piece} is missing dimensional material gradients.`);
        }
        if (visual.querySelectorAll('path, ellipse, circle, rect').length < 12) {
            throw new Error(`${theme}/${piece} is not built from a layered 3D silhouette.`);
        }
        if (!visual.querySelector('filter feDropShadow')) {
            throw new Error(`${theme}/${piece} is missing its grounded shadow.`);
        }
        if (visual.querySelector('image')) {
            throw new Error(`${theme}/${piece} still embeds the old flat WebP artwork.`);
        }
    }
}

window.document.body.dataset.boardTheme = 'royal-wooden-3d';
const captured = window.NNChessPieces.create('q', { captured:true, extraClass:'captured-test' });
if (!captured.classList.contains('captured-piece-image') || captured.dataset.pieceKey !== 'bq') {
    throw new Error('Captured premium piece did not use the shared 3D renderer.');
}

window.document.body.dataset.boardTheme = 'elegant-classic-2d';
const classic = window.NNChessPieces.create('P');
if (classic.tagName !== 'SPAN' || classic.dataset.pieceAsset === 'approved-3d-svg') {
    throw new Error('Elegant Classic must remain the intentional 2D piece set.');
}

console.log('Premium 3D SVG piece renderer test: PASS');

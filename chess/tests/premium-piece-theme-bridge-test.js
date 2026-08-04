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
const expectedPositions = new Set([
    '0% 0%', '20% 0%', '40% 0%', '60% 0%', '80% 0%', '100% 0%',
    '0% 100%', '20% 100%', '40% 100%', '60% 100%', '80% 100%', '100% 100%'
]);
const seenPositions = new Set();

for (const theme of premiumThemes) {
    window.document.body.dataset.boardTheme = theme;
    for (const piece of pieces) {
        const visual = window.NNChessPieces.create(piece, { extraClass:'test-piece' });
        if (visual.tagName !== 'SPAN') {
            throw new Error(`${theme}/${piece} rendered ${visual.tagName} instead of the approved sprite element.`);
        }
        if (visual.dataset.pieceAsset !== 'approved-reference-sprite') {
            throw new Error(`${theme}/${piece} did not use the approved reference artwork.`);
        }
        if (!visual.classList.contains('test-piece')) {
            throw new Error(`${theme}/${piece} lost the caller's renderer class.`);
        }
        if (!visual.style.backgroundImage.includes('data:image/webp;base64,')) {
            throw new Error(`${theme}/${piece} is missing the embedded transparent WebP sprite.`);
        }
        if (visual.style.backgroundSize !== '600% 200%') {
            throw new Error(`${theme}/${piece} has an invalid sprite scale.`);
        }
        if (!expectedPositions.has(visual.style.backgroundPosition)) {
            throw new Error(`${theme}/${piece} has an invalid sprite position: ${visual.style.backgroundPosition}`);
        }
        seenPositions.add(visual.style.backgroundPosition);
    }
}

if (seenPositions.size !== 12) {
    throw new Error(`Expected 12 distinct approved piece cells, found ${seenPositions.size}.`);
}

window.document.body.dataset.boardTheme = 'royal-wooden-3d';
const captured = window.NNChessPieces.create('q', { captured:true, extraClass:'captured-test' });
if (
    !captured.classList.contains('captured-piece-image') ||
    captured.dataset.pieceKey !== 'bq' ||
    captured.style.width !== '1.15em' ||
    captured.style.height !== '1.4em'
) {
    throw new Error('Captured piece did not use the approved reference sprite renderer.');
}

window.document.body.dataset.boardTheme = 'elegant-classic-2d';
const classic = window.NNChessPieces.create('P');
if (
    classic.tagName !== 'SPAN' ||
    classic.dataset.pieceAsset !== 'classic-2d-glyph' ||
    classic.textContent !== '♙'
) {
    throw new Error('Elegant Classic must remain the intentional 2D piece set.');
}

console.log('Approved reference sprite renderer test: PASS');

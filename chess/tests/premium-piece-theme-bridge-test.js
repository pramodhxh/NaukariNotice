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

function expectImage(theme, piece = 'P') {
    window.document.body.dataset.boardTheme = theme;
    const visual = window.NNChessPieces.create(piece, { extraClass: 'test-piece' });
    if (visual.tagName !== 'IMG') {
        throw new Error(`${theme} rendered ${visual.tagName} instead of the approved WebP image.`);
    }
    if (visual.dataset.pieceAsset !== 'approved-webp') {
        throw new Error(`${theme} did not use the approved WebP asset marker.`);
    }
    if (!visual.classList.contains('test-piece')) {
        throw new Error(`${theme} lost the caller's renderer class.`);
    }
}

expectImage('current-default', 'P');
expectImage('royal-wooden-3d', 'n');
expectImage('modern-glass-3d', 'q');

window.document.body.dataset.boardTheme = 'elegant-classic-2d';
const classic = window.NNChessPieces.create('P');
if (classic.tagName !== 'SPAN' || classic.dataset.pieceAsset === 'approved-webp') {
    throw new Error('Elegant Classic must remain the intentional 2D piece set.');
}

console.log('Premium piece theme bridge test: PASS');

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

const unifiedFacade = window.NNChessPieces;
if (!unifiedFacade || unifiedFacade.version !== '20260804-unified-facade-1') {
    throw new Error('Piece bridge did not publish the stable unified renderer facade before assets loaded.');
}
const earlyFallback = unifiedFacade.create('P', { extraClass:'early-fallback' });
if (
    earlyFallback.dataset.pieceAsset !== 'unified-fallback-glyph' ||
    !earlyFallback.classList.contains('early-fallback') ||
    earlyFallback.textContent !== '♙'
) {
    throw new Error('Unified facade did not provide the centralized pre-asset fallback.');
}

window.eval(assetSource);

if (window.NNChessPieces !== unifiedFacade) {
    throw new Error('Piece asset registration replaced the stable renderer facade identity.');
}
if (window.NNChessPieceThemeBridge.getRenderer() !== unifiedFacade) {
    throw new Error('Waiting and live controllers are not receiving the same canonical renderer facade.');
}
if (window.NNChessPieceThemeBridge.getSourceRenderer()?.version !== '20260804-reference-sprite-1') {
    throw new Error('Approved sprite renderer was not attached behind the unified facade.');
}

const premiumThemes = ['current-default', 'royal-wooden-3d', 'modern-glass-3d'];
const pieces = ['P','N','B','R','Q','K','p','n','b','r','q','k'];
const seenTransforms = new Set();

for (const theme of premiumThemes) {
    window.document.body.dataset.boardTheme = theme;
    for (const piece of pieces) {
        const visual = window.NNChessPieces.create(piece, { extraClass:'test-piece' });
        if (visual.tagName !== 'SPAN') {
            throw new Error(`${theme}/${piece} rendered ${visual.tagName} instead of the approved sprite container.`);
        }
        if (visual.dataset.pieceAsset !== 'approved-reference-sprite') {
            throw new Error(`${theme}/${piece} did not use the approved reference artwork.`);
        }
        if (visual.dataset.pieceRenderMode !== 'clipped-reference-sprite') {
            throw new Error(`${theme}/${piece} did not use the clipped image renderer.`);
        }
        if (!visual.classList.contains('test-piece')) {
            throw new Error(`${theme}/${piece} lost the caller's renderer class.`);
        }

        const clip = visual.querySelector('.approved-piece-sprite-clip');
        const source = visual.querySelector('.approved-piece-sprite-source');
        if (!clip || !source || source.tagName !== 'IMG') {
            throw new Error(`${theme}/${piece} is missing its clipped sprite image.`);
        }
        if (!source.src.startsWith('data:image/webp;base64,')) {
            throw new Error(`${theme}/${piece} is missing the approved transparent WebP source.`);
        }
        if (source.style.height !== '200%' || source.style.width !== 'auto') {
            throw new Error(`${theme}/${piece} does not preserve the approved piece aspect ratio.`);
        }
        if (!source.style.transform.startsWith('translate(')) {
            throw new Error(`${theme}/${piece} is missing its sprite-cell translation.`);
        }
        seenTransforms.add(source.style.transform);
    }
}

if (seenTransforms.size !== 12) {
    throw new Error(`Expected 12 distinct approved piece cells, found ${seenTransforms.size}.`);
}

window.document.body.dataset.boardTheme = 'royal-wooden-3d';
const captured = window.NNChessPieces.create('q', { captured:true, extraClass:'captured-test' });
const capturedSource = captured.querySelector('.approved-piece-sprite-source');
if (
    !captured.classList.contains('captured-piece-image') ||
    captured.dataset.pieceKey !== 'bq' ||
    !capturedSource?.src.startsWith('data:image/webp;base64,')
) {
    throw new Error('Captured piece did not use the approved reference image renderer.');
}

window.document.body.dataset.boardTheme = 'elegant-classic-2d';
const classic = window.NNChessPieces.create('P');
if (
    classic.tagName !== 'SPAN' ||
    classic.dataset.pieceAsset !== 'classic-2d-glyph' ||
    classic.textContent !== '♙' ||
    classic.querySelector('img')
) {
    throw new Error('Elegant Classic must remain the intentional 2D piece set.');
}

console.log('Approved clipped reference sprite renderer test: PASS');

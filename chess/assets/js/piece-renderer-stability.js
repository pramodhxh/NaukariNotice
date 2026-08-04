(() => {
    'use strict';

    if (window.NNPieceRendererStability?.version === '20260804-1') return;

    const glyphs = Object.freeze({
        wp:'♙', wn:'♘', wb:'♗', wr:'♖', wq:'♕', wk:'♔',
        bp:'♟', bn:'♞', bb:'♝', br:'♜', bq:'♛', bk:'♚'
    });
    let approvedRenderer = null;

    function pieceKey(piece) {
        if (piece && typeof piece === 'object') {
            const color = String(piece.color || '').toLowerCase() === 'w' ? 'w' : 'b';
            const type = String(piece.type || '').toLowerCase();
            return /^[prnbqk]$/.test(type) ? color + type : '';
        }
        const token = String(piece || '');
        if (!/^[prnbqk]$/i.test(token)) return '';
        return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
    }

    function currentTheme(options = {}) {
        return String(options.theme || document.body?.dataset.boardTheme || 'current-default');
    }

    function cssSpriteVisual(piece, options = {}, renderer = approvedRenderer) {
        const key = renderer?.pieceKey?.(piece) || pieceKey(piece);
        const position = renderer?.positions?.[key];
        if (!key || !renderer?.sprite || !Array.isArray(position)) return null;

        const visual = document.createElement('span');
        visual.className = [
            options.captured ? 'captured-piece-image' : 'piece-image',
            key[0] === 'w' ? 'white' : 'black',
            `piece-${key[1]}`,
            String(options.extraClass || '')
        ].filter(Boolean).join(' ');
        visual.dataset.pieceKey = key;
        visual.dataset.pieceTheme = currentTheme(options);
        visual.dataset.pieceAsset = 'approved-reference-sprite';
        visual.dataset.pieceRenderMode = 'css-approved-sprite';
        visual.setAttribute('aria-hidden', 'true');
        visual.style.backgroundImage = `url("${renderer.sprite}")`;
        visual.style.backgroundRepeat = 'no-repeat';
        visual.style.backgroundSize = '600% 200%';
        visual.style.backgroundPosition = `${Number(position[0]) * 20}% ${Number(position[1]) * 100}%`;
        visual.style.backgroundColor = 'transparent';
        visual.style.display = 'block';
        visual.style.width = options.captured ? '100%' : '96%';
        visual.style.height = options.captured ? '100%' : '96%';
        visual.style.margin = 'auto';
        visual.style.pointerEvents = 'none';
        visual.style.userSelect = 'none';
        return visual;
    }

    function emergencyVisual(piece, options = {}) {
        const key = pieceKey(piece);
        const visual = document.createElement('span');
        visual.className = [options.captured ? 'captured-piece-glyph' : 'piece-glyph', key[0] === 'w' ? 'white' : 'black', String(options.extraClass || '')].filter(Boolean).join(' ');
        visual.dataset.pendingApprovedPiece = '1';
        visual.dataset.pieceToken = String(piece || '');
        visual.dataset.pieceOptions = JSON.stringify(options || {});
        visual.textContent = glyphs[key] || '';
        visual.setAttribute('aria-hidden', 'true');
        return visual;
    }

    function create(piece, options = {}) {
        return cssSpriteVisual(piece, options) || emergencyVisual(piece, options);
    }

    const provisional = Object.freeze({
        version:'20260804-stable-provisional-1',
        create,
        pieceKey,
        get sprite() { return approvedRenderer?.sprite || ''; },
        get positions() { return approvedRenderer?.positions || Object.freeze({}); },
        currentTheme:() => currentTheme(),
        isPremiumTheme:(theme = '') => String(theme || currentTheme()) !== 'elegant-classic-2d'
    });

    function hydratePending() {
        if (!approvedRenderer?.sprite) return;
        document.querySelectorAll('[data-pending-approved-piece="1"]').forEach(node => {
            let options = {};
            try { options = JSON.parse(node.dataset.pieceOptions || '{}'); } catch (error) {}
            const replacement = cssSpriteVisual(node.dataset.pieceToken || '', options);
            if (replacement) node.replaceWith(replacement);
        });
    }

    function normalizeRenderedPieces(root = document) {
        if (!approvedRenderer?.sprite) return;
        root.querySelectorAll?.('[data-piece-asset="approved-reference-sprite"]:not([data-piece-render-mode="css-approved-sprite"])').forEach(node => {
            const key = String(node.dataset.pieceKey || '');
            const token = key ? (key[0] === 'w' ? key[1].toUpperCase() : key[1]) : '';
            const replacement = cssSpriteVisual(token, {
                captured:node.classList.contains('captured-piece-image'),
                extraClass:[...node.classList].filter(name => !['piece-image','captured-piece-image','white','black'].includes(name)).join(' '),
                theme:node.dataset.pieceTheme || currentTheme()
            });
            if (replacement) node.replaceWith(replacement);
        });
    }

    const initial = window.NNChessPieces;
    if (initial?.sprite && initial?.positions) approvedRenderer = initial;

    if (!approvedRenderer) {
        try { window.NNChessPieces = provisional; } catch (error) {}
    }

    document.addEventListener('nn:piece-renderer-ready', event => {
        const renderer = event.detail?.renderer;
        if (renderer && renderer !== provisional && renderer.sprite && renderer.positions) {
            approvedRenderer = renderer;
            hydratePending();
            normalizeRenderedPieces();
        }
    });

    const observer = new MutationObserver(mutations => {
        for (const mutation of mutations) {
            mutation.addedNodes.forEach(node => {
                if (node.nodeType !== 1) return;
                normalizeRenderedPieces(node);
            });
        }
    });
    observer.observe(document.documentElement, {childList:true, subtree:true});

    window.NNPieceRendererStability = Object.freeze({
        version:'20260804-1',
        create,
        hydratePending,
        normalizeRenderedPieces,
        getApprovedRenderer:() => approvedRenderer
    });
})();

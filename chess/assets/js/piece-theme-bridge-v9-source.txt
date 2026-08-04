(() => {
    'use strict';

    if (window.NNChessPieceThemeBridge?.version === '20260804-9') return;

    const DEFAULT_THEME = 'current-default';
    const ELEGANT_THEME = 'elegant-classic-2d';
    const GLYPHS = {
        wp:'♙', wn:'♘', wb:'♗', wr:'♖', wq:'♕', wk:'♔',
        bp:'♟', bn:'♞', bb:'♝', br:'♜', bq:'♛', bk:'♚'
    };
    let sourceRenderer = null;
    let facade = null;

    function selectedTheme(value = '') {
        return String(value || document.body?.dataset.boardTheme || DEFAULT_THEME).trim() || DEFAULT_THEME;
    }

    function normalizedPieceKey(piece) {
        const token = String(piece || '');
        if (!/^[pnbrqk]$/i.test(token)) return '';
        return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
    }

    function fallbackVisual(piece, options = {}) {
        const key = normalizedPieceKey(piece);
        if (!key) return document.createTextNode('');
        const visual = document.createElement('span');
        visual.className = [options.captured ? 'captured-piece-glyph' : 'piece-glyph', key[0] === 'w' ? 'white' : 'black', `piece-${key[1]}`, String(options.extraClass || '')].filter(Boolean).join(' ');
        visual.textContent = GLYPHS[key];
        visual.dataset.pieceKey = key;
        visual.dataset.pieceAsset = 'emergency-fallback-only';
        visual.dataset.pieceTheme = selectedTheme(options.theme);
        visual.setAttribute('aria-hidden', 'true');
        return visual;
    }

    function publish(renderer) {
        if (!renderer || renderer === facade || typeof renderer.create !== 'function') return;
        sourceRenderer = renderer;
        document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {
            detail:{renderer:facade, sourceRenderer}
        }));
    }

    facade = Object.freeze({
        version:'20260804-approved-artwork-facade-1',
        get sprite() { return sourceRenderer?.sprite || ''; },
        get positions() { return sourceRenderer?.positions || Object.freeze({}); },
        pieceKey(piece) { return sourceRenderer?.pieceKey?.(piece) || normalizedPieceKey(piece); },
        currentTheme() { return selectedTheme(); },
        isPremiumTheme(theme = '') {
            return sourceRenderer?.isPremiumTheme?.(theme) ?? selectedTheme(theme) !== ELEGANT_THEME;
        },
        create(piece, options = {}) {
            const themedOptions = {...options, theme:selectedTheme(options.theme)};
            const visual = sourceRenderer?.create?.(piece, themedOptions);
            return visual && typeof visual.nodeType === 'number' ? visual : fallbackVisual(piece, themedOptions);
        },
        sourceVersion() { return String(sourceRenderer?.version || 'loading'); }
    });

    const initialRenderer = window.NNChessPieces || null;
    publish(initialRenderer);

    try {
        const descriptor = Object.getOwnPropertyDescriptor(window, 'NNChessPieces');
        if (!descriptor || descriptor.configurable) {
            Object.defineProperty(window, 'NNChessPieces', {
                configurable:true,
                enumerable:true,
                get() { return facade; },
                set(value) { publish(value); }
            });
        }
    } catch (error) {
        publish(initialRenderer);
    }

    window.NNChessPieceThemeBridge = Object.freeze({
        version:'20260804-9',
        selectedTheme,
        normalizedPieceKey,
        fallbackVisual,
        getRenderer:() => facade,
        getSourceRenderer:() => sourceRenderer
    });

    if (!sourceRenderer) {
        const script = document.createElement('script');
        script.src = 'assets/js/piece-assets.js?v=20260804-4';
        script.async = false;
        script.dataset.nnApprovedPieceAssets = '1';
        document.head.appendChild(script);
    }
})();

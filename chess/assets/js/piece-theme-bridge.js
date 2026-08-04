(() => {
    'use strict';

    if (window.NNChessPieceThemeBridge?.version === '20260804-7') return;

    const DEFAULT_THEME = 'current-default';
    const ELEGANT_THEME = 'elegant-classic-2d';
    const GLYPHS = {
        wp:'♙', wn:'♘', wb:'♗', wr:'♖', wq:'♕', wk:'♔',
        bp:'♟', bn:'♞', bb:'♝', br:'♜', bq:'♛', bk:'♚'
    };
    const PIECE_NAMES = {
        p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king'
    };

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

        const color = key[0] === 'w' ? 'white' : 'black';
        const type = key[1];
        const captured = Boolean(options.captured);
        const extraClass = String(options.extraClass || '').trim();
        const visual = document.createElement('span');

        visual.textContent = GLYPHS[key];
        visual.className = [
            captured ? 'captured-piece-glyph' : 'piece-glyph',
            color,
            `piece-${type}`,
            extraClass
        ].filter(Boolean).join(' ');

        visual.dataset.pieceKey = key;
        visual.dataset.pieceAsset = 'asset-free-unicode';
        visual.dataset.pieceRenderMode = 'inline-glyph';
        visual.dataset.pieceTheme = selectedTheme(options.theme);
        visual.setAttribute('aria-label', `${color === 'white' ? 'White' : 'Black'} ${PIECE_NAMES[type]}`);

        // Inline sizing prevents theme CSS, image failures, Android WebView and
        // browser cache from hiding pieces during waiting or live Quick Play.
        visual.style.display = 'flex';
        visual.style.alignItems = 'center';
        visual.style.justifyContent = 'center';
        visual.style.width = captured ? '1.15em' : '100%';
        visual.style.height = captured ? '1.15em' : '100%';
        visual.style.fontFamily = '"DejaVu Sans", "Segoe UI Symbol", "Noto Sans Symbols 2", serif';
        visual.style.fontSize = captured ? '1.35rem' : 'clamp(2rem, 8vw, 4.5rem)';
        visual.style.fontWeight = '700';
        visual.style.lineHeight = '1';
        visual.style.color = color === 'white' ? '#fff4cf' : '#111827';
        visual.style.textShadow = color === 'white'
            ? '0 1px 1px #4b2e16, 0 2px 3px rgba(0,0,0,.65)'
            : '0 1px 1px #dbeafe, 0 2px 3px rgba(0,0,0,.45)';
        visual.style.pointerEvents = 'none';
        visual.style.userSelect = 'none';
        visual.style.webkitUserSelect = 'none';
        visual.style.background = 'none';
        visual.style.opacity = '1';
        visual.style.visibility = 'visible';

        return visual;
    }

    // Stabilization mode deliberately avoids every PNG/WebP/SVG/data-URI path.
    // Both waiting and live boards already call NNChessPieces.create(), so this
    // single renderer guarantees visible pieces in browsers and Android WebView.
    const facade = Object.freeze({
        version:'20260804-asset-free-facade-1',
        sprite:'',
        positions:Object.freeze({}),
        pieceKey:normalizedPieceKey,
        currentTheme:() => selectedTheme(),
        isPremiumTheme:(theme = '') => selectedTheme(theme) !== ELEGANT_THEME,
        create:(piece, options = {}) => fallbackVisual(piece, options),
        sourceVersion:() => 'asset-free-unicode-1'
    });

    try {
        Object.defineProperty(window, 'NNChessPieces', {
            configurable:true,
            enumerable:true,
            get() { return facade; },
            set() { /* Ignore late image renderer registration during stabilization. */ }
        });
    } catch (error) {
        window.NNChessPieces = facade;
    }

    document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {
        detail:{renderer:facade, sourceRenderer:facade}
    }));

    window.NNChessPieceThemeBridge = Object.freeze({
        version:'20260804-7',
        selectedTheme,
        normalizedPieceKey,
        fallbackVisual,
        attachApprovedSpriteImage:(visual) => visual,
        wrapRenderer:() => facade,
        getRenderer:() => facade,
        getSourceRenderer:() => facade
    });
})();
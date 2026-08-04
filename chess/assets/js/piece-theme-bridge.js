(() => {
    'use strict';

    if (window.NNChessPieceThemeBridge?.version === '20260804-6') return;

    const DEFAULT_THEME = 'current-default';
    const ELEGANT_THEME = 'elegant-classic-2d';
    const GLYPHS = {
        wp:'♙', wn:'♘', wb:'♗', wr:'♖', wq:'♕', wk:'♔',
        bp:'♟', bn:'♞', bb:'♝', br:'♜', bq:'♛', bk:'♚'
    };
    const PIECE_NAMES = {
        p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king'
    };

    let rendererValue = null;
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
        visual.dataset.pieceAsset = 'unified-fallback-glyph';
        visual.dataset.pieceTheme = selectedTheme(options.theme);
        visual.setAttribute('aria-label', `${color === 'white' ? 'White' : 'Black'} ${PIECE_NAMES[type]}`);
        return visual;
    }

    /**
     * Keep the source renderer's CSS background sprite intact.
     *
     * The previous bridge converted the working background into an absolutely
     * positioned data-URI <img>. Mobile Chrome/WebView could render that clipped
     * image as blank, leaving both waiting and live boards without pieces.
     */
    function attachApprovedSpriteImage(visual, renderer) {
        if (
            !visual ||
            visual.nodeType !== 1 ||
            visual.dataset.pieceAsset !== 'approved-reference-sprite' ||
            !renderer?.sprite
        ) return visual;

        const key = String(visual.dataset.pieceKey || '');
        const position = renderer.positions?.[key];
        if (!Array.isArray(position) || position.length !== 2) return visual;

        const column = Number(position[0]);
        const row = Number(position[1]);
        if (!Number.isFinite(column) || !Number.isFinite(row)) return visual;

        // Remove any stale clipped-image child produced by an older bridge, then
        // restore the renderer's mobile-safe background sprite dimensions.
        visual.replaceChildren();
        visual.style.backgroundImage = `url("${renderer.sprite}")`;
        visual.style.backgroundRepeat = 'no-repeat';
        visual.style.backgroundSize = '600% 200%';
        visual.style.backgroundPosition = `${column * 20}% ${row * 100}%`;
        visual.style.backgroundOrigin = 'content-box';
        visual.style.backgroundClip = 'content-box';
        visual.style.display = 'block';
        visual.style.pointerEvents = 'none';
        visual.dataset.pieceRenderMode = 'css-background-sprite';
        return visual;
    }

    function wrapRenderer(renderer) {
        if (!renderer || renderer === facade || typeof renderer.create !== 'function') return null;
        if (renderer.__nnPieceThemeBridgeVersion === '20260804-6') return renderer;

        const originalCreate = renderer.create.bind(renderer);
        return Object.freeze({
            ...renderer,
            __nnPieceThemeBridge:true,
            __nnPieceThemeBridgeVersion:'20260804-6',
            create(piece, options = {}) {
                const visual = originalCreate(piece, {
                    ...options,
                    theme:selectedTheme(options.theme)
                });
                return attachApprovedSpriteImage(visual, renderer);
            },
            currentTheme() {
                return selectedTheme();
            },
            isPremiumTheme(theme = '') {
                return selectedTheme(theme) !== ELEGANT_THEME;
            }
        });
    }

    function publishRenderer(renderer) {
        const wrapped = wrapRenderer(renderer);
        if (!wrapped) return;
        rendererValue = wrapped;
        document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {
            detail:{renderer:facade, sourceRenderer:rendererValue}
        }));
    }

    facade = Object.freeze({
        version:'20260804-unified-facade-2',
        get sprite() {
            return rendererValue?.sprite || '';
        },
        get positions() {
            return rendererValue?.positions || Object.freeze({});
        },
        pieceKey(piece) {
            return rendererValue?.pieceKey?.(piece) || normalizedPieceKey(piece);
        },
        currentTheme() {
            return selectedTheme();
        },
        isPremiumTheme(theme = '') {
            return rendererValue?.isPremiumTheme?.(theme) ?? selectedTheme(theme) !== ELEGANT_THEME;
        },
        create(piece, options = {}) {
            return rendererValue?.create?.(piece, options) || fallbackVisual(piece, options);
        },
        sourceVersion() {
            return String(rendererValue?.version || 'fallback');
        }
    });

    const initialRenderer = window.NNChessPieces || null;
    publishRenderer(initialRenderer);

    try {
        const descriptor = Object.getOwnPropertyDescriptor(window, 'NNChessPieces');
        if (!descriptor || descriptor.configurable) {
            Object.defineProperty(window, 'NNChessPieces', {
                configurable:true,
                enumerable:true,
                get() { return facade; },
                set(value) { publishRenderer(value); }
            });
        }
    } catch (error) {
        rendererValue = wrapRenderer(initialRenderer) || rendererValue;
    }

    window.NNChessPieceThemeBridge = Object.freeze({
        version:'20260804-6',
        selectedTheme,
        normalizedPieceKey,
        fallbackVisual,
        attachApprovedSpriteImage,
        wrapRenderer,
        getRenderer:() => facade,
        getSourceRenderer:() => rendererValue
    });
})();

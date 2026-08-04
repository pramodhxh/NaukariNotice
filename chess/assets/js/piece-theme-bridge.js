(() => {
    'use strict';

    if (window.NNChessPieceThemeBridge?.version === '20260804-3') return;

    const DEFAULT_THEME = 'current-default';
    const ELEGANT_THEME = 'elegant-classic-2d';
    let rendererValue = null;

    function selectedTheme(value = '') {
        return String(value || document.body?.dataset.boardTheme || DEFAULT_THEME).trim() || DEFAULT_THEME;
    }

    function wrapRenderer(renderer) {
        if (!renderer || typeof renderer.create !== 'function') return renderer || null;
        if (renderer.__nnPieceThemeBridgeVersion === '20260804-3') return renderer;

        const originalCreate = renderer.create.bind(renderer);
        return Object.freeze({
            ...renderer,
            __nnPieceThemeBridge:true,
            __nnPieceThemeBridgeVersion:'20260804-3',
            create(piece, options = {}) {
                return originalCreate(piece, {
                    ...options,
                    theme:selectedTheme(options.theme)
                });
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
        rendererValue = wrapRenderer(renderer);
        if (rendererValue) {
            document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {
                detail:{renderer:rendererValue}
            }));
        }
    }

    publishRenderer(window.NNChessPieces || null);

    try {
        const descriptor = Object.getOwnPropertyDescriptor(window, 'NNChessPieces');
        if (!descriptor || descriptor.configurable) {
            Object.defineProperty(window, 'NNChessPieces', {
                configurable:true,
                enumerable:true,
                get() { return rendererValue; },
                set(value) { publishRenderer(value); }
            });
        }
    } catch (error) {
        rendererValue = wrapRenderer(window.NNChessPieces || rendererValue);
    }

    window.NNChessPieceThemeBridge = Object.freeze({
        version:'20260804-3',
        selectedTheme,
        wrapRenderer,
        getRenderer:() => rendererValue
    });
})();

(() => {
    'use strict';

    if (window.NNChessPieceThemeBridge) return;

    const DEFAULT_THEME = 'current-default';
    const ELEGANT_THEME = 'elegant-classic-2d';
    const DEFAULT_PREMIUM_THEME = 'royal-wooden-3d';
    let rendererValue = null;

    function selectedTheme(value = '') {
        return String(value || document.body?.dataset.boardTheme || DEFAULT_THEME).trim() || DEFAULT_THEME;
    }

    function rendererTheme(value = '') {
        const theme = selectedTheme(value);
        return theme === DEFAULT_THEME ? DEFAULT_PREMIUM_THEME : theme;
    }

    function wrapRenderer(renderer) {
        if (!renderer || typeof renderer.create !== 'function') return renderer || null;
        if (renderer.__nnPieceThemeBridge === true) return renderer;

        const originalCreate = renderer.create.bind(renderer);
        const originalCurrentTheme = typeof renderer.currentTheme === 'function'
            ? renderer.currentTheme.bind(renderer)
            : () => selectedTheme();

        const wrapped = {
            ...renderer,
            __nnPieceThemeBridge: true,
            create(piece, options = {}) {
                const requestedTheme = selectedTheme(options.theme || originalCurrentTheme());
                return originalCreate(piece, {
                    ...options,
                    theme: rendererTheme(requestedTheme)
                });
            },
            currentTheme() {
                return selectedTheme();
            },
            isPremiumTheme(theme = '') {
                return rendererTheme(theme) !== ELEGANT_THEME;
            }
        };

        return Object.freeze(wrapped);
    }

    function publishRenderer(renderer) {
        rendererValue = wrapRenderer(renderer);
        if (rendererValue) {
            document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {
                detail: { renderer: rendererValue }
            }));
        }
    }

    const existing = window.NNChessPieces || null;
    publishRenderer(existing);

    try {
        const descriptor = Object.getOwnPropertyDescriptor(window, 'NNChessPieces');
        if (!descriptor || descriptor.configurable) {
            Object.defineProperty(window, 'NNChessPieces', {
                configurable: true,
                enumerable: true,
                get() {
                    return rendererValue;
                },
                set(value) {
                    publishRenderer(value);
                }
            });
        } else if (existing) {
            rendererValue = wrapRenderer(existing);
        }
    } catch (error) {
        rendererValue = wrapRenderer(existing);
    }

    window.NNChessPieceThemeBridge = Object.freeze({
        selectedTheme,
        rendererTheme,
        wrapRenderer,
        getRenderer: () => rendererValue
    });
})();

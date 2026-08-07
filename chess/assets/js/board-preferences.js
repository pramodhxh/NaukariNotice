(() => {
    'use strict';

    const THEME = 'royal-wooden-3d';
    const STORAGE_KEY = 'nn_chess_board_theme';

    function ensureTransitionFixStylesheet() {
        if (document.querySelector('link[data-nn-board-transition-fix]')) return;
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'assets/css/board-transition-fix.css?v=20260804-1';
        link.dataset.nnBoardTransitionFix = '1';
        document.head.appendChild(link);
    }

    function persistRoyalTheme() {
        try { window.localStorage.setItem(STORAGE_KEY, THEME); } catch (error) {}
    }

    function applyRoyalTheme() {
        const previousTheme = String(document.body?.dataset.boardTheme || '');
        if (document.body) document.body.dataset.boardTheme = THEME;
        persistRoyalTheme();

        if (previousTheme && previousTheme !== THEME) {
            document.dispatchEvent(new CustomEvent('nn:board-theme-changed', {
                detail:{theme:THEME, previousTheme}
            }));
        }

        document.querySelectorAll('[data-current-board-name]').forEach(node => {
            node.textContent = 'Royal Wooden 3D';
        });
        return THEME;
    }

    function removeBoardControls() {
        // Keep the shared [data-board-settings] gear visible. It is now used by
        // the main Settings menu. Only the legacy Quick Play board control and
        // the old board settings modal are retired.
        const quickPlayBoardSettings = document.getElementById('quickPlayBoardSettings');
        if (quickPlayBoardSettings) {
            quickPlayBoardSettings.hidden = true;
            quickPlayBoardSettings.setAttribute('aria-hidden', 'true');
            quickPlayBoardSettings.setAttribute('tabindex', '-1');
        }
        document.getElementById('boardSettingsModal')?.remove();
    }

    ensureTransitionFixStylesheet();
    applyRoyalTheme();

    document.addEventListener('DOMContentLoaded', () => {
        applyRoyalTheme();
        removeBoardControls();
    });

    const observer = new MutationObserver(() => {
        if (document.body?.dataset.boardTheme !== THEME) applyRoyalTheme();
        removeBoardControls();
    });
    observer.observe(document.documentElement, {
        childList:true,
        subtree:true,
        attributes:true,
        attributeFilter:['data-board-theme']
    });

    window.NNBoardPreference = Object.freeze({
        get:() => THEME,
        apply:() => applyRoyalTheme(),
        theme:THEME
    });
})();
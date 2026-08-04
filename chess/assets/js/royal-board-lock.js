(() => {
    'use strict';

    if (window.NNRoyalBoardLock?.version === '20260804-1') return;
    const THEME = 'royal-wooden-3d';
    const STORAGE_KEY = 'nn_chess_board_theme';

    function lockTheme() {
        if (document.body && document.body.dataset.boardTheme !== THEME) {
            const previousTheme = String(document.body.dataset.boardTheme || '');
            document.body.dataset.boardTheme = THEME;
            document.dispatchEvent(new CustomEvent('nn:board-theme-changed', {
                detail:{theme:THEME, previousTheme}
            }));
        }
        try { window.localStorage.setItem(STORAGE_KEY, THEME); } catch (error) {}

        document.querySelectorAll('[data-board-settings], #quickPlayBoardSettings').forEach(button => {
            button.hidden = true;
            button.style.display = 'none';
            button.setAttribute('aria-hidden', 'true');
            button.setAttribute('tabindex', '-1');
        });
        document.getElementById('boardSettingsModal')?.remove();
    }

    lockTheme();
    document.addEventListener('DOMContentLoaded', lockTheme);
    document.addEventListener('nn:board-theme-changed', event => {
        if (event.detail?.theme !== THEME) queueMicrotask(lockTheme);
    });

    const observer = new MutationObserver(lockTheme);
    observer.observe(document.documentElement, {
        childList:true,
        subtree:true,
        attributes:true,
        attributeFilter:['data-board-theme']
    });

    window.NNRoyalBoardLock = Object.freeze({
        version:'20260804-1',
        theme:THEME,
        apply:lockTheme
    });
})();
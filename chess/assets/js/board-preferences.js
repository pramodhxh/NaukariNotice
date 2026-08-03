(() => {
    'use strict';

    const STORAGE_KEY = 'nn_chess_board_theme';
    const DEFAULT_THEME = 'current-default';
    const THEMES = new Set([
        DEFAULT_THEME,
        'elegant-classic-2d',
        'royal-wooden-3d',
        'modern-glass-3d'
    ]);

    function ensureTransitionFixStylesheet() {
        if (document.querySelector('link[data-nn-board-transition-fix]')) return;
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'assets/css/board-transition-fix.css?v=20260804-1';
        link.dataset.nnBoardTransitionFix = '1';
        document.head.appendChild(link);
    }

    ensureTransitionFixStylesheet();

    function storageGet() {
        try { return window.localStorage.getItem(STORAGE_KEY); } catch (error) { return null; }
    }

    function storageSet(value) {
        try { window.localStorage.setItem(STORAGE_KEY, value); return true; } catch (error) { return false; }
    }

    function validTheme(value) {
        return THEMES.has(value) ? value : DEFAULT_THEME;
    }

    function applyTheme(value) {
        const theme = validTheme(value);
        const previousTheme = document.body.dataset.boardTheme || '';
        document.body.dataset.boardTheme = theme;
        if (previousTheme && previousTheme !== theme) {
            document.dispatchEvent(new CustomEvent('nn:board-theme-changed', {
                detail: { theme, previousTheme }
            }));
        }
        document.querySelectorAll('[data-current-board-name]').forEach(node => {
            const label = document.querySelector('input[name="board_theme"][value="' + theme + '"]')?.dataset.label;
            node.textContent = label || 'Current Default';
        });
        return theme;
    }

    const pageThemeValue = String(document.body?.dataset.boardTheme || '').trim();
    const pageTheme = THEMES.has(pageThemeValue) ? pageThemeValue : '';
    const savedTheme = applyTheme(pageTheme || storageGet() || DEFAULT_THEME);
    if (pageTheme) storageSet(pageTheme);

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('boardSettingsModal');
        if (!modal) return;

        const radios = [...modal.querySelectorAll('input[name="board_theme"]')];
        const savedMessage = document.getElementById('boardThemeSaved');
        const selected = radios.find(input => input.value === savedTheme);
        if (selected) selected.checked = true;

        radios.forEach(input => {
            input.addEventListener('change', () => applyTheme(input.value));
        });

        modal.querySelector('[data-save-board-theme]')?.addEventListener('click', () => {
            const chosen = validTheme(radios.find(input => input.checked)?.value || DEFAULT_THEME);
            const stored = storageSet(chosen);
            applyTheme(chosen);
            if (savedMessage) {
                savedMessage.textContent = stored
                    ? 'Saved. This board will be used for every future match.'
                    : 'Board applied, but this browser blocked permanent storage.';
            }
            window.setTimeout(() => {
                modal.hidden = true;
                document.body.style.overflow = '';
                if (savedMessage) savedMessage.textContent = '';
            }, 850);
        });

        modal.querySelectorAll('[data-close-board-settings]').forEach(button => {
            button.addEventListener('click', () => {
                applyTheme(storageGet() || DEFAULT_THEME);
                const persisted = validTheme(storageGet() || DEFAULT_THEME);
                const radio = radios.find(input => input.value === persisted);
                if (radio) radio.checked = true;
                modal.hidden = true;
                document.body.style.overflow = '';
            });
        });

        document.querySelectorAll('[data-board-settings]').forEach(button => {
            button.addEventListener('click', () => {
                const persisted = validTheme(storageGet() || DEFAULT_THEME);
                applyTheme(persisted);
                const radio = radios.find(input => input.value === persisted);
                if (radio) radio.checked = true;
                modal.hidden = false;
                document.body.style.overflow = 'hidden';
            });
        });
    });

    window.NNBoardPreference = Object.freeze({ get: () => validTheme(storageGet() || DEFAULT_THEME), apply: applyTheme });
})();
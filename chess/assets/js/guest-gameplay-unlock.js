(() => {
    'use strict';

    function unlockGuestGameplay() {
        document.querySelectorAll('[data-table-mode="quick"], [data-table-mode="friend"]').forEach(button => {
            button.removeAttribute('data-account-required');
        });

        document.querySelectorAll('#createLocalTable, #friendLocalTable').forEach(button => {
            button.removeAttribute('data-account-required');
        });
    }

    unlockGuestGameplay();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', unlockGuestGameplay, { once:true });
    }

    window.NNGuestGameplayUnlock = Object.freeze({ refresh: unlockGuestGameplay });
})();
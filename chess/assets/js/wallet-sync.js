(() => {
    'use strict';

    if (window.NNChessWalletSync) return;

    let serverBalance = null;

    function normalize(value) {
        const amount = Number(value);
        return Number.isFinite(amount) ? Math.max(0, Math.trunc(amount)) : 0;
    }

    function render(balance) {
        serverBalance = normalize(balance);
        const formatted = serverBalance.toLocaleString('en-IN');
        document.querySelectorAll('#coinBalance,[data-coin-balance]').forEach(element => {
            element.textContent = formatted;
            element.dataset.walletSource = 'server';
        });
    }

    function applyPlayer(player) {
        if (!player || typeof player !== 'object') return;
        render(player.coinBalance);
    }

    window.addEventListener('nn:player-session', event => {
        if (event.detail?.state === 'authenticated') {
            applyPlayer(event.detail.player);
        }
    });

    const observer = new MutationObserver(() => {
        if (serverBalance === null) return;
        const element = document.getElementById('coinBalance');
        if (element && element.dataset.walletSource !== 'server') render(serverBalance);
    });
    observer.observe(document.documentElement, { childList:true, subtree:true });

    window.NNChessWalletSync = Object.freeze({
        render,
        getBalance: () => serverBalance
    });
})();

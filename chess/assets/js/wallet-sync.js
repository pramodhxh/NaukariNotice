(() => {
    'use strict';

    if (window.NNChessWalletSync) return;

    let serverBalance = null;
    let renderQueued = false;

    function normalize(value) {
        const amount = Number(value);
        return Number.isFinite(amount) ? Math.max(0, Math.trunc(amount)) : 0;
    }

    function formattedBalance() {
        return serverBalance === null ? '' : serverBalance.toLocaleString('en-IN');
    }

    function render(balance = serverBalance) {
        if (balance !== null) serverBalance = normalize(balance);
        if (serverBalance === null) return;

        const formatted = formattedBalance();
        document.querySelectorAll('#coinBalance,[data-coin-balance]').forEach(element => {
            if (element.textContent.trim() !== formatted) element.textContent = formatted;
            element.dataset.walletSource = 'server';
        });
    }

    function queueRender() {
        if (renderQueued || serverBalance === null) return;
        renderQueued = true;
        window.requestAnimationFrame(() => {
            renderQueued = false;
            render();
        });
    }

    function applyPlayer(player) {
        if (!player || typeof player !== 'object') return;
        render(player.coinBalance);
    }

    window.addEventListener('nn:player-session', event => {
        if (event.detail?.state === 'authenticated') applyPlayer(event.detail.player);
    });

    const observer = new MutationObserver(() => {
        if (serverBalance === null) return;
        const expected = formattedBalance();
        const mismatch = [...document.querySelectorAll('#coinBalance,[data-coin-balance]')]
            .some(element => element.textContent.trim() !== expected || element.dataset.walletSource !== 'server');
        if (mismatch) queueRender();
    });
    observer.observe(document.documentElement, {
        childList:true,
        subtree:true,
        characterData:true
    });

    window.NNChessWalletSync = Object.freeze({
        render,
        getBalance: () => serverBalance
    });
})();

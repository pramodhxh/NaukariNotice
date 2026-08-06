(() => {
    'use strict';

    if (window.NNChessWalletSync) return;

    const endpoint = 'api/v1/wallet.php';
    let serverBalance = null;
    let renderQueued = false;
    let spinning = false;
    let wheelRotation = 0;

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

    async function request(method = 'GET', body = null) {
        const headers = { Accept:'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = String(window.NNChessSession?.getCsrfToken?.() || '');
        }
        const response = await fetch(endpoint, {
            method,
            credentials:'same-origin',
            cache:'no-store',
            headers,
            body:body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const error = new Error(String(payload?.error?.message || 'Wallet service unavailable.'));
            error.code = String(payload?.error?.code || 'wallet_failed');
            throw error;
        }
        return payload.data || {};
    }

    function updateSpinUi(data) {
        const used = Math.max(0, Math.min(3, Number(data?.spinsUsed || 0)));
        const remaining = Math.max(0, 3 - used);
        const button = document.getElementById('spinWheel');
        const note = document.getElementById('spinNote');
        const tickets = document.getElementById('spinTickets');
        if (button) {
            button.disabled = spinning || remaining === 0;
            button.textContent = spinning
                ? 'Spinning…'
                : remaining === 0
                    ? 'Come Back Tomorrow'
                    : used > 0 ? 'Spin Again' : 'Spin Now';
        }
        if (note) {
            note.textContent = remaining
                ? remaining + ' of 3 free spins remaining today'
                : '3 spins used · Resets at midnight UTC';
        }
        tickets?.querySelectorAll('span').forEach((ticket, index) => {
            ticket.classList.toggle('used', index < used);
        });
    }

    async function refresh() {
        const data = await request('GET');
        render(data.balance);
        updateSpinUi(data);
        return data;
    }

    function applyPlayer(player) {
        if (!player || typeof player !== 'object') return;
        render(player.coinBalance);
        refresh().catch(() => {});
    }

    function animateWheel(rewardIndex) {
        const wheel = document.getElementById('rewardWheel');
        if (!wheel) return Promise.resolve();
        const targetRotation = (337.5 - (Number(rewardIndex) * 45) + 360) % 360;
        const currentRotation = ((wheelRotation % 360) + 360) % 360;
        const rotationDelta = (targetRotation - currentRotation + 360) % 360;
        wheelRotation += 1440 + rotationDelta;
        wheel.style.transform = 'rotate(' + wheelRotation + 'deg)';
        window.NNSound?.wheelSpin?.(4100);
        return new Promise(resolve => window.setTimeout(resolve, 4200));
    }

    async function spin() {
        if (spinning) return;
        spinning = true;
        const button = document.getElementById('spinWheel');
        const result = document.getElementById('spinResult');
        if (button) {
            button.disabled = true;
            button.textContent = 'Spinning…';
        }
        if (result) result.textContent = '';

        try {
            const data = await request('POST', { action:'spin' });
            await animateWheel(data.rewardIndex);
            render(data.balance);
            updateSpinUi(data);
            if (result) {
                result.textContent = 'You won ' + Number(data.reward || 0).toLocaleString('en-IN') + ' coins!';
            }
            window.NNSound?.play?.('reward');
        } catch (error) {
            if (result) result.textContent = error.message;
            try {
                const data = await refresh();
                updateSpinUi(data);
            } catch (refreshError) {
            }
        } finally {
            spinning = false;
            try {
                const data = await refresh();
                updateSpinUi(data);
            } catch (error) {
                if (button) button.disabled = false;
            }
        }
    }

    window.addEventListener('nn:player-session', event => {
        if (event.detail?.state === 'authenticated') applyPlayer(event.detail.player);
    });

    document.addEventListener('click', event => {
        const button = event.target.closest('#spinWheel');
        if (!button) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        void spin();
    }, true);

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
        refresh,
        spin,
        getBalance: () => serverBalance
    });
})();

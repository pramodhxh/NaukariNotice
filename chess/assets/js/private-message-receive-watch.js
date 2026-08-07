(() => {
    'use strict';

    if (window.NNPrivateMessageReceiveWatch) return;

    const pollMs = 2500;
    let timer = null;
    let busy = false;

    function pmIsOpen() {
        const overlay = document.querySelector('.nn-pm-overlay');
        return Boolean(overlay && !overlay.hidden);
    }

    async function refresh() {
        if (busy || document.visibilityState === 'hidden' || !pmIsOpen()) return;
        const api = window.NNPrivateMessages;
        if (!api?.refresh) return;
        busy = true;
        try {
            await api.refresh();
        } catch (_) {
            // The core PM UI handles request errors. Keep the receive loop alive.
        } finally {
            busy = false;
        }
    }

    function start() {
        if (timer) return;
        timer = window.setInterval(() => { void refresh(); }, pollMs);
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') void refresh();
    });

    window.addEventListener('focus', () => { void refresh(); }, { passive: true });

    start();
    window.NNPrivateMessageReceiveWatch = Object.freeze({ refresh });
})();

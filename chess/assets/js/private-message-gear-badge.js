(() => {
    'use strict';

    if (window.NNPrivateMessageGearBadge) return;

    const endpoint = 'api/v1/private-messages.php';
    const pollMs = 4000;
    let timer = null;
    let busy = false;
    let lastCount = 0;
    let badge = null;

    function ensureStyles() {
        if (document.getElementById('nnPrivateMessageGearBadgeStyle')) return;
        const style = document.createElement('style');
        style.id = 'nnPrivateMessageGearBadgeStyle';
        style.textContent = `
            .nn-pm-gear-badge{
                position:fixed;
                min-width:18px;
                height:18px;
                padding:0 5px;
                display:grid;
                place-items:center;
                border:2px solid #f9d9d9;
                border-radius:999px;
                background:#c62832;
                color:#fff;
                font:700 10px/1 Arial,sans-serif;
                box-shadow:0 2px 6px rgba(0,0,0,.5);
                z-index:2147483000;
                pointer-events:none;
                box-sizing:border-box
            }
            .nn-pm-gear-badge[hidden]{display:none!important}
            @media(max-width:699.98px){
                .nn-pm-gear-badge{min-width:17px;height:17px;padding:0 4px;font-size:9px}
            }
        `;
        document.head.appendChild(style);
    }

    function getGear() {
        const gears = [...document.querySelectorAll('[data-board-settings]')];
        return gears.find(el => {
            const r = el.getBoundingClientRect();
            const s = getComputedStyle(el);
            return r.width > 0 && r.height > 0 && s.display !== 'none' && s.visibility !== 'hidden';
        }) || null;
    }

    function ensureBadge() {
        if (badge && badge.isConnected) return badge;
        badge = document.createElement('span');
        badge.className = 'nn-pm-gear-badge';
        badge.hidden = true;
        badge.setAttribute('aria-hidden', 'true');
        document.body.appendChild(badge);
        return badge;
    }

    function setHidden(node, hidden) {
        if (node.hidden !== hidden) node.hidden = hidden;
    }

    function place() {
        const gear = getGear();
        const node = ensureBadge();
        if (!gear || lastCount < 1) {
            setHidden(node, true);
            return;
        }
        const r = gear.getBoundingClientRect();
        const left = Math.round(r.right - 8) + 'px';
        const top = Math.round(r.top - 7) + 'px';
        setHidden(node, false);
        if (node.style.left !== left) node.style.left = left;
        if (node.style.top !== top) node.style.top = top;
    }

    function render(count) {
        lastCount = Math.max(0, Number(count) || 0);
        const node = ensureBadge();
        const text = lastCount > 99 ? '99+' : String(lastCount);
        if (node.textContent !== text) node.textContent = text;
        place();
    }

    async function refresh() {
        if (busy || document.visibilityState === 'hidden' || !navigator.onLine) return;
        busy = true;
        try {
            const response = await fetch(endpoint, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload?.ok) return;
            const conversations = Array.isArray(payload.data?.messages) ? payload.data.messages : [];
            const unread = conversations.reduce((total, item) => total + Math.max(0, Number(item?.unreadCount) || 0), 0);
            render(unread);
        } catch (_) {
            place();
        } finally {
            busy = false;
        }
    }

    function start() {
        if (timer) clearInterval(timer);
        timer = setInterval(() => { void refresh(); }, pollMs);
    }

    ensureStyles();
    ensureBadge();

    window.addEventListener('resize', place, { passive: true });
    window.addEventListener('scroll', place, { passive: true });
    window.visualViewport?.addEventListener('resize', place, { passive: true });
    window.visualViewport?.addEventListener('scroll', place, { passive: true });
    window.addEventListener('focus', () => void refresh(), { passive: true });
    window.addEventListener('online', () => void refresh(), { passive: true });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') void refresh();
    });
    document.addEventListener('click', event => {
        if (event.target.closest?.('[data-nn-setting="pm"]')) {
            setTimeout(() => void refresh(), 800);
            setTimeout(() => void refresh(), 2200);
        }
    }, true);

    start();
    void refresh();

    window.NNPrivateMessageGearBadge = Object.freeze({ refresh, render });
})();

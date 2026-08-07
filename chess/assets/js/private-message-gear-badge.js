(() => {
    'use strict';

    if (window.NNPrivateMessageGearBadge) return;

    const endpoint = 'api/v1/private-message-unread.php';
    const pollMs = 5000;
    let timer = null;
    let busy = false;
    let lastCount = -1;

    function ensureStyles() {
        if (document.getElementById('nnPrivateMessageGearBadgeStyle')) return;
        const style = document.createElement('style');
        style.id = 'nnPrivateMessageGearBadgeStyle';
        style.textContent = `
            [data-board-settings]{position:relative!important;overflow:visible!important}
            .nn-pm-gear-badge{
                position:absolute;
                top:-7px;
                right:-8px;
                min-width:18px;
                height:18px;
                padding:0 5px;
                display:grid;
                place-items:center;
                border:2px solid rgba(255,224,208,.88);
                border-radius:999px;
                background:linear-gradient(180deg,#d84f51,#a91f27);
                color:#fff;
                font:700 10px/1 Arial,sans-serif;
                text-shadow:0 1px rgba(0,0,0,.28);
                box-shadow:0 2px 6px rgba(0,0,0,.48),inset 0 1px rgba(255,255,255,.2);
                z-index:9;
                pointer-events:none;
                box-sizing:border-box
            }
            .nn-pm-gear-badge[hidden]{display:none!important}
            @media(max-width:699.98px){
                .nn-pm-gear-badge{top:-6px;right:-7px;min-width:17px;height:17px;padding:0 4px;font-size:9px}
            }
        `;
        document.head.appendChild(style);
    }

    function badgeFor(gear) {
        let badge = gear.querySelector(':scope > .nn-pm-gear-badge');
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'nn-pm-gear-badge';
            badge.hidden = true;
            badge.setAttribute('aria-hidden', 'true');
            gear.appendChild(badge);
        }
        return badge;
    }

    function render(count) {
        const safe = Math.max(0, Number(count) || 0);
        lastCount = safe;
        document.querySelectorAll('[data-board-settings]').forEach(gear => {
            const badge = badgeFor(gear);
            if (safe < 1) {
                badge.hidden = true;
                badge.textContent = '';
                gear.removeAttribute('data-pm-unread');
                return;
            }
            badge.hidden = false;
            badge.textContent = safe > 99 ? '99+' : String(safe);
            gear.dataset.pmUnread = String(safe);
        });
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
            render(payload.data?.unreadCount || 0);
        } catch (_) {
            // Keep the last known count during temporary network loss.
        } finally {
            busy = false;
        }
    }

    function start() {
        if (timer) window.clearInterval(timer);
        timer = window.setInterval(refresh, pollMs);
    }

    ensureStyles();
    const observer = new MutationObserver(() => {
        if (lastCount >= 0) render(lastCount);
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') void refresh();
    });
    window.addEventListener('online', () => void refresh(), { passive: true });
    document.addEventListener('click', event => {
        if (event.target.closest?.('[data-nn-setting="pm"]')) {
            window.setTimeout(refresh, 700);
            window.setTimeout(refresh, 2200);
        }
    }, true);

    start();
    void refresh();

    window.NNPrivateMessageGearBadge = Object.freeze({ refresh, render });
})();

(() => {
    'use strict';

    const isAndroidShell = /NNChessArenaAndroid\/0\.3/i.test(navigator.userAgent);
    const isBrowserLanding = document.body?.classList.contains('kingdom-body') && !isAndroidShell;

    if (isAndroidShell) return;

    // The browser landing page should use Chrome/Safari's native pull-to-refresh.
    // The custom gesture previously applied overscroll-behavior: contain, which
    // blocked the browser refresh gesture on this fixed-height screen.
    if (isBrowserLanding) {
        document.documentElement.style.overscrollBehaviorY = 'auto';
        document.body.style.overscrollBehaviorY = 'auto';

        // Keep a tiny real scroll range so mobile browsers consistently expose
        // their native pull-to-refresh gesture without changing the visible UI.
        const nativeScrollShim = document.createElement('span');
        nativeScrollShim.setAttribute('aria-hidden', 'true');
        nativeScrollShim.style.cssText = [
            'display:block',
            'width:1px',
            'height:2px',
            'margin:0',
            'padding:0',
            'border:0',
            'opacity:0',
            'pointer-events:none'
        ].join(';');
        document.body.appendChild(nativeScrollShim);
        return;
    }

    if (!('ontouchstart' in window) || window.__NN_CHESS_PULL_REFRESH__) return;
    window.__NN_CHESS_PULL_REFRESH__ = true;

    const TRIGGER_DISTANCE = 64;
    const MAX_DISTANCE = 112;
    const START_TOLERANCE = 3;

    let tracking = false;
    let refreshing = false;
    let startX = 0;
    let startY = 0;
    let distance = 0;

    const style = document.createElement('style');
    style.textContent = `
        html.nn-pull-refresh-enabled,
        html.nn-pull-refresh-enabled body {
            overscroll-behavior-y: contain;
        }
        .nn-pull-refresh-scroll-shim {
            display: block;
            width: 1px;
            height: 3px;
            margin: 0;
            padding: 0;
            border: 0;
            opacity: 0;
            pointer-events: none;
        }
        .nn-pull-refresh {
            position: fixed;
            top: max(10px, env(safe-area-inset-top));
            left: 50%;
            z-index: 2147483646;
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 38px;
            padding: 8px 13px;
            border: 1px solid rgba(255, 214, 132, .5);
            border-radius: 999px;
            background: rgba(35, 16, 10, .96);
            color: #ffe0a3;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .36);
            font: 700 12px/1.2 system-ui, sans-serif;
            pointer-events: none;
            opacity: 0;
            transform: translate(-50%, -64px) scale(.92);
            transition: transform 160ms ease, opacity 160ms ease;
            will-change: transform, opacity;
        }
        .nn-pull-refresh.visible { opacity: 1; }
        .nn-pull-refresh-icon {
            display: grid;
            place-items: center;
            width: 22px;
            height: 22px;
            border: 2px solid rgba(255, 224, 163, .34);
            border-top-color: #ffe0a3;
            border-radius: 50%;
            font-size: 0;
            transform: rotate(var(--nn-pull-rotation, 0deg));
        }
        .nn-pull-refresh.ready .nn-pull-refresh-icon { border-top-color: #7ef3a5; }
        .nn-pull-refresh.refreshing .nn-pull-refresh-icon {
            animation: nn-pull-spin .72s linear infinite;
        }
        @keyframes nn-pull-spin { to { transform: rotate(360deg); } }
    `;
    document.head.appendChild(style);
    document.documentElement.classList.add('nn-pull-refresh-enabled');

    const scrollShim = document.createElement('span');
    scrollShim.className = 'nn-pull-refresh-scroll-shim';
    scrollShim.setAttribute('aria-hidden', 'true');
    document.body.appendChild(scrollShim);

    const indicator = document.createElement('div');
    indicator.className = 'nn-pull-refresh';
    indicator.setAttribute('role', 'status');
    indicator.setAttribute('aria-live', 'polite');

    const icon = document.createElement('span');
    icon.className = 'nn-pull-refresh-icon';
    const label = document.createElement('span');
    label.textContent = 'Pull to refresh';
    indicator.append(icon, label);
    document.body.appendChild(indicator);

    function pageAtTop() {
        return Math.max(
            window.scrollY || 0,
            document.documentElement?.scrollTop || 0,
            document.body?.scrollTop || 0
        ) <= START_TOLERANCE;
    }

    function interactionBlocked(target) {
        if (!(target instanceof Element)) return false;
        if (target.closest('input, textarea, select, [contenteditable="true"]')) return true;
        return Boolean(document.querySelector(
            '.arena-modal:not([hidden]), .friend-modal:not([hidden]), .modal.show, dialog[open], [aria-modal="true"]:not([hidden])'
        ));
    }

    function resetIndicator() {
        tracking = false;
        distance = 0;
        indicator.classList.remove('visible', 'ready');
        indicator.style.transform = 'translate(-50%, -64px) scale(.92)';
        indicator.style.removeProperty('--nn-pull-rotation');
        label.textContent = 'Pull to refresh';
    }

    window.addEventListener('touchstart', event => {
        if (refreshing || event.touches.length !== 1 || !pageAtTop() || interactionBlocked(event.target)) {
            tracking = false;
            return;
        }

        const touch = event.touches[0];
        startX = touch.clientX;
        startY = touch.clientY;
        distance = 0;
        tracking = true;
    }, { passive: true, capture: true });

    window.addEventListener('touchmove', event => {
        if (!tracking || refreshing || event.touches.length !== 1) return;

        const touch = event.touches[0];
        const deltaX = touch.clientX - startX;
        const deltaY = touch.clientY - startY;

        if (deltaY <= 0 || Math.abs(deltaX) > deltaY * .8 || !pageAtTop()) {
            if (deltaY < -8 || Math.abs(deltaX) > 24) resetIndicator();
            return;
        }

        distance = Math.min(MAX_DISTANCE, deltaY * .72);
        if (distance < 5) return;

        if (event.cancelable) event.preventDefault();
        const progress = Math.min(1, distance / TRIGGER_DISTANCE);
        const y = -52 + (distance * .72);
        indicator.classList.add('visible');
        indicator.classList.toggle('ready', progress >= 1);
        indicator.style.transform = `translate(-50%, ${y}px) scale(${.92 + progress * .08})`;
        indicator.style.setProperty('--nn-pull-rotation', `${Math.round(progress * 300)}deg`);
        label.textContent = progress >= 1 ? 'Release to refresh' : 'Pull to refresh';
    }, { passive: false, capture: true });

    window.addEventListener('touchend', () => {
        if (!tracking || refreshing) return;
        const shouldRefresh = distance >= TRIGGER_DISTANCE;
        tracking = false;

        if (!shouldRefresh) {
            resetIndicator();
            return;
        }

        refreshing = true;
        indicator.classList.add('visible', 'refreshing');
        indicator.classList.remove('ready');
        indicator.style.transform = 'translate(-50%, 0) scale(1)';
        label.textContent = 'Refreshing…';

        window.setTimeout(() => window.location.reload(), 120);
    }, { passive: true, capture: true });

    window.addEventListener('touchcancel', resetIndicator, { passive: true, capture: true });
})();

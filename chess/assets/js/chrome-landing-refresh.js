(() => {
    'use strict';

    const isLanding = document.body?.classList.contains('kingdom-body');
    const isAndroidApp = /NNChessArenaAndroid\//i.test(navigator.userAgent);
    const isTouchDevice = navigator.maxTouchPoints > 0 || 'ontouchstart' in window;

    if (!isLanding || isAndroidApp || !isTouchDevice || window.__NN_CHROME_LANDING_REFRESH_V3__) {
        return;
    }
    window.__NN_CHROME_LANDING_REFRESH_V3__ = true;
    document.documentElement.dataset.nnRefreshVersion = '3';

    const TRIGGER_DISTANCE = 48;
    const MAX_DISTANCE = 120;
    const START_TOLERANCE = 6;

    let tracking = false;
    let refreshing = false;
    let activeTouchId = null;
    let startX = 0;
    let startY = 0;
    let distance = 0;

    const style = document.createElement('style');
    style.textContent = `
        html.nn-chrome-refresh-v3,
        html.nn-chrome-refresh-v3 body.kingdom-body,
        html.nn-chrome-refresh-v3 .mobile-arena,
        html.nn-chrome-refresh-v3 .kingdom-lobby {
            overscroll-behavior-y: none !important;
            touch-action: pan-x pinch-zoom !important;
        }
        html.nn-chrome-refresh-v3 .arena-modal,
        html.nn-chrome-refresh-v3 .stone-dialog,
        html.nn-chrome-refresh-v3 dialog[open] {
            touch-action: pan-y pinch-zoom !important;
        }
        .nn-chrome-refresh-indicator {
            position: fixed;
            top: max(10px, env(safe-area-inset-top));
            left: 50%;
            z-index: 2147483646;
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 38px;
            padding: 8px 13px;
            border: 1px solid rgba(255, 214, 132, .52);
            border-radius: 999px;
            color: #ffe0a3;
            background: rgba(35, 16, 10, .97);
            box-shadow: 0 10px 30px rgba(0, 0, 0, .38);
            font: 700 12px/1.2 system-ui, sans-serif;
            pointer-events: none;
            opacity: 0;
            transform: translate(-50%, -62px) scale(.92);
            transition: transform 140ms ease, opacity 140ms ease;
            will-change: transform, opacity;
        }
        .nn-chrome-refresh-indicator.visible { opacity: 1; }
        .nn-chrome-refresh-icon {
            width: 22px;
            height: 22px;
            border: 2px solid rgba(255, 224, 163, .32);
            border-top-color: #ffe0a3;
            border-radius: 50%;
            transform: rotate(var(--nn-refresh-rotation, 0deg));
        }
        .nn-chrome-refresh-indicator.ready .nn-chrome-refresh-icon {
            border-top-color: #7ef3a5;
        }
        .nn-chrome-refresh-indicator.refreshing .nn-chrome-refresh-icon {
            animation: nn-chrome-refresh-spin .7s linear infinite;
        }
        @keyframes nn-chrome-refresh-spin {
            to { transform: rotate(360deg); }
        }
    `;
    document.head.appendChild(style);
    document.documentElement.classList.add('nn-chrome-refresh-v3');

    const indicator = document.createElement('div');
    indicator.className = 'nn-chrome-refresh-indicator';
    indicator.setAttribute('role', 'status');
    indicator.setAttribute('aria-live', 'polite');

    const icon = document.createElement('span');
    icon.className = 'nn-chrome-refresh-icon';
    icon.setAttribute('aria-hidden', 'true');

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

    function modalOpen() {
        return Boolean(document.querySelector(
            '.arena-modal:not([hidden]), .friend-modal:not([hidden]), .modal.show, dialog[open], [aria-modal="true"]:not([hidden])'
        ));
    }

    function targetBlocked(target) {
        if (!(target instanceof Element)) return false;
        if (modalOpen()) return true;
        return Boolean(target.closest(
            'input, textarea, select, [contenteditable="true"], .stone-dialog, .arena-modal'
        ));
    }

    function reset() {
        tracking = false;
        activeTouchId = null;
        distance = 0;
        indicator.classList.remove('visible', 'ready', 'refreshing');
        indicator.style.transform = 'translate(-50%, -62px) scale(.92)';
        indicator.style.removeProperty('--nn-refresh-rotation');
        label.textContent = 'Pull to refresh';
    }

    function findTouch(touchList, identifier) {
        for (let index = 0; index < touchList.length; index += 1) {
            if (touchList[index].identifier === identifier) return touchList[index];
        }
        return null;
    }

    function begin(event) {
        if (refreshing || event.touches.length !== 1 || !pageAtTop() || targetBlocked(event.target)) {
            tracking = false;
            return;
        }

        const touch = event.touches[0];
        activeTouchId = touch.identifier;
        startX = touch.clientX;
        startY = touch.clientY;
        distance = 0;
        tracking = true;
    }

    function move(event) {
        if (!tracking || refreshing || activeTouchId === null) return;

        const touch = findTouch(event.touches, activeTouchId);
        if (!touch) return;

        const deltaX = touch.clientX - startX;
        const deltaY = touch.clientY - startY;

        if (deltaY <= 0 || Math.abs(deltaX) > deltaY * .82 || !pageAtTop()) {
            if (deltaY < -8 || Math.abs(deltaX) > 30) reset();
            return;
        }

        distance = Math.min(MAX_DISTANCE, Math.max(0, (deltaY - 2) * .82));
        if (distance < 3) return;

        if (event.cancelable) event.preventDefault();

        const progress = Math.min(1, distance / TRIGGER_DISTANCE);
        const y = -50 + distance * .82;
        indicator.classList.add('visible');
        indicator.classList.toggle('ready', progress >= 1);
        indicator.style.transform = `translate(-50%, ${y}px) scale(${.92 + progress * .08})`;
        indicator.style.setProperty('--nn-refresh-rotation', `${Math.round(progress * 320)}deg`);
        label.textContent = progress >= 1 ? 'Release to refresh' : 'Pull to refresh';
    }

    function finish(event) {
        if (!tracking || refreshing || activeTouchId === null) return;

        const endedTouch = findTouch(event.changedTouches, activeTouchId);
        if (!endedTouch) return;

        const shouldRefresh = distance >= TRIGGER_DISTANCE;
        tracking = false;
        activeTouchId = null;

        if (!shouldRefresh) {
            reset();
            return;
        }

        refreshing = true;
        indicator.classList.add('visible', 'refreshing');
        indicator.classList.remove('ready');
        indicator.style.transform = 'translate(-50%, 0) scale(1)';
        label.textContent = 'Refreshing…';

        window.setTimeout(() => {
            const url = new URL(window.location.href);
            url.searchParams.set('nn_refresh', String(Date.now()));
            window.location.assign(url.toString());
        }, 120);
    }

    window.addEventListener('touchstart', begin, { passive: true, capture: true });
    window.addEventListener('touchmove', move, { passive: false, capture: true });
    window.addEventListener('touchend', finish, { passive: true, capture: true });
    window.addEventListener('touchcancel', reset, { passive: true, capture: true });
})();

(() => {
    'use strict';

    const isLanding = document.body?.classList.contains('kingdom-body');
    const isAndroidApp = /NNChessArenaAndroid\//i.test(navigator.userAgent);
    const isTouchDevice = navigator.maxTouchPoints > 0 || 'ontouchstart' in window;

    if (!isLanding || isAndroidApp || !isTouchDevice || window.__NN_CHROME_LANDING_REFRESH__) {
        return;
    }
    window.__NN_CHROME_LANDING_REFRESH__ = true;

    const TRIGGER_DISTANCE = 52;
    const MAX_DISTANCE = 118;
    const START_TOLERANCE = 4;

    let tracking = false;
    let refreshing = false;
    let activePointerId = null;
    let startX = 0;
    let startY = 0;
    let distance = 0;

    const style = document.createElement('style');
    style.textContent = `
        html.nn-chrome-refresh,
        html.nn-chrome-refresh body.kingdom-body {
            overscroll-behavior-y: none !important;
        }
        body.kingdom-body.nn-chrome-refresh-ready {
            touch-action: pan-x pinch-zoom;
        }
        body.kingdom-body.nn-chrome-refresh-modal-open {
            touch-action: auto;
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
    document.documentElement.classList.add('nn-chrome-refresh');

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

    function refreshTouchAction() {
        const open = modalOpen();
        document.body.classList.toggle('nn-chrome-refresh-ready', !open);
        document.body.classList.toggle('nn-chrome-refresh-modal-open', open);
    }

    const modalObserver = new MutationObserver(refreshTouchAction);
    document.querySelectorAll('.arena-modal, .friend-modal, dialog, [aria-modal="true"]').forEach(modal => {
        modalObserver.observe(modal, {
            attributes: true,
            attributeFilter: ['hidden', 'open', 'class', 'aria-hidden']
        });
    });
    refreshTouchAction();

    function targetBlocked(target) {
        if (!(target instanceof Element)) return false;
        if (modalOpen()) return true;
        return Boolean(target.closest(
            'input, textarea, select, [contenteditable="true"], .stone-dialog, .arena-modal'
        ));
    }

    function reset() {
        tracking = false;
        activePointerId = null;
        distance = 0;
        indicator.classList.remove('visible', 'ready', 'refreshing');
        indicator.style.transform = 'translate(-50%, -62px) scale(.92)';
        indicator.style.removeProperty('--nn-refresh-rotation');
        label.textContent = 'Pull to refresh';
    }

    function begin(clientX, clientY, target, pointerId = null) {
        if (refreshing || !pageAtTop() || targetBlocked(target)) {
            return false;
        }
        startX = clientX;
        startY = clientY;
        distance = 0;
        tracking = true;
        activePointerId = pointerId;
        return true;
    }

    function move(clientX, clientY, event) {
        if (!tracking || refreshing) return;

        const deltaX = clientX - startX;
        const deltaY = clientY - startY;

        if (deltaY <= 0 || Math.abs(deltaX) > deltaY * .78 || !pageAtTop()) {
            if (deltaY < -8 || Math.abs(deltaX) > 28) reset();
            return;
        }

        distance = Math.min(MAX_DISTANCE, Math.max(0, (deltaY - 4) * .76));
        if (distance < 5) return;

        if (event.cancelable) event.preventDefault();

        const progress = Math.min(1, distance / TRIGGER_DISTANCE);
        const y = -50 + distance * .82;
        indicator.classList.add('visible');
        indicator.classList.toggle('ready', progress >= 1);
        indicator.style.transform = `translate(-50%, ${y}px) scale(${.92 + progress * .08})`;
        indicator.style.setProperty('--nn-refresh-rotation', `${Math.round(progress * 320)}deg`);
        label.textContent = progress >= 1 ? 'Release to refresh' : 'Pull to refresh';
    }

    function finish() {
        if (!tracking || refreshing) return;

        const shouldRefresh = distance >= TRIGGER_DISTANCE;
        tracking = false;
        activePointerId = null;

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
            window.location.replace(url.toString());
        }, 140);
    }

    if ('PointerEvent' in window) {
        document.addEventListener('pointerdown', event => {
            if (event.pointerType !== 'touch' || !event.isPrimary) return;
            begin(event.clientX, event.clientY, event.target, event.pointerId);
        }, { passive: true, capture: true });

        document.addEventListener('pointermove', event => {
            if (!tracking || event.pointerId !== activePointerId) return;
            move(event.clientX, event.clientY, event);
        }, { passive: false, capture: true });

        document.addEventListener('pointerup', event => {
            if (event.pointerId === activePointerId) finish();
        }, { passive: true, capture: true });

        document.addEventListener('pointercancel', event => {
            if (event.pointerId === activePointerId) reset();
        }, { passive: true, capture: true });
    } else {
        document.addEventListener('touchstart', event => {
            if (event.touches.length !== 1) return;
            const touch = event.touches[0];
            begin(touch.clientX, touch.clientY, event.target);
        }, { passive: true, capture: true });

        document.addEventListener('touchmove', event => {
            if (!tracking || event.touches.length !== 1) return;
            const touch = event.touches[0];
            move(touch.clientX, touch.clientY, event);
        }, { passive: false, capture: true });

        document.addEventListener('touchend', finish, { passive: true, capture: true });
        document.addEventListener('touchcancel', reset, { passive: true, capture: true });
    }
})();

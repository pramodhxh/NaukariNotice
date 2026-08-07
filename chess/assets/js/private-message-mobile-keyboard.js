(() => {
    'use strict';

    if (window.NNPrivateMessageMobileKeyboard) return;

    const mobileQuery = window.matchMedia('(max-width: 699.98px)');
    const edgeGap = 6;
    let savedPosition = null;
    let baselineHeight = Math.max(window.innerHeight || 0, window.visualViewport?.height || 0);
    let keyboardActive = false;
    let resizeTimer = null;

    function isMobile() {
        return mobileQuery.matches;
    }

    function getParts() {
        const card = document.querySelector('.nn-pm-card');
        const input = card?.querySelector('.nn-pm-compose input');
        const content = card?.querySelector('[data-pm-content]');
        const thread = card?.querySelector('.nn-pm-thread');
        const compose = card?.querySelector('.nn-pm-compose');
        return { card, input, content, thread, compose };
    }

    function visualHeight() {
        return window.visualViewport?.height || window.innerHeight;
    }

    function visualTop() {
        return window.visualViewport?.offsetTop || 0;
    }

    function keyboardLooksOpen(input) {
        if (!isMobile() || !input || document.activeElement !== input) return false;

        const current = visualHeight();
        baselineHeight = Math.max(baselineHeight, window.innerHeight || 0, current);
        const viewportLoss = baselineHeight - current;
        const layoutLoss = (window.innerHeight || baselineHeight) - current;

        return viewportLoss > 75 || layoutLoss > 90;
    }

    function savePosition(card) {
        if (savedPosition || !card) return;
        const rect = card.getBoundingClientRect();
        savedPosition = {
            left: rect.left,
            top: rect.top,
            height: card.style.height,
            maxHeight: card.style.maxHeight
        };
    }

    function fitAboveKeyboard(parts) {
        const { card, content, thread, compose } = parts;
        if (!card) return;

        savePosition(card);
        keyboardActive = true;
        card.classList.add('nn-pm-mobile-keyboard');

        const viewport = window.visualViewport;
        const width = viewport?.width || window.innerWidth;
        const leftOffset = viewport?.offsetLeft || 0;
        const currentHeight = visualHeight();
        const availableHeight = Math.max(180, currentHeight - (edgeGap * 2));
        const cardWidth = card.offsetWidth;
        const currentRect = card.getBoundingClientRect();
        const minLeft = leftOffset + edgeGap;
        const maxLeft = Math.max(minLeft, leftOffset + width - cardWidth - edgeGap);
        const left = Math.min(maxLeft, Math.max(minLeft, currentRect.left));

        card.style.transform = 'none';
        card.style.left = Math.round(left) + 'px';
        card.style.top = Math.round(visualTop() + edgeGap) + 'px';
        card.style.height = Math.round(availableHeight) + 'px';
        card.style.maxHeight = Math.round(availableHeight) + 'px';

        if (content) {
            content.style.display = 'flex';
            content.style.flexDirection = 'column';
            content.style.minHeight = '0';
            content.style.flex = '1 1 auto';
            content.style.overflow = 'hidden';
        }

        if (compose) {
            compose.style.flex = '0 0 auto';
            compose.style.flexShrink = '0';
            compose.style.position = 'relative';
            compose.style.zIndex = '5';
        }

        if (thread) {
            thread.style.minHeight = '0';
            thread.style.maxHeight = 'none';
            thread.style.flex = '1 1 auto';
            thread.style.minBlockSize = '0';
            thread.style.overflowY = 'auto';
            requestAnimationFrame(() => {
                thread.scrollTop = thread.scrollHeight;
            });
        }
    }

    function restore(parts) {
        const { card, content, thread, compose } = parts;
        if (!card) return;
        card.classList.remove('nn-pm-mobile-keyboard');

        if (savedPosition) {
            card.style.transform = 'none';
            card.style.left = Math.round(savedPosition.left) + 'px';
            card.style.top = Math.round(savedPosition.top) + 'px';
            card.style.height = savedPosition.height || '';
            card.style.maxHeight = savedPosition.maxHeight || '';
        } else {
            card.style.height = '';
            card.style.maxHeight = '';
        }

        if (content) {
            content.style.display = '';
            content.style.flexDirection = '';
            content.style.minHeight = '';
            content.style.flex = '';
            content.style.overflow = '';
        }

        if (thread) {
            thread.style.minHeight = '';
            thread.style.maxHeight = '';
            thread.style.flex = '';
            thread.style.minBlockSize = '';
            thread.style.overflowY = '';
        }

        if (compose) {
            compose.style.flex = '';
            compose.style.flexShrink = '';
            compose.style.position = '';
            compose.style.zIndex = '';
        }

        savedPosition = null;
        keyboardActive = false;
        baselineHeight = Math.max(baselineHeight, window.innerHeight || 0, visualHeight());
    }

    function update() {
        if (!isMobile()) {
            if (keyboardActive) restore(getParts());
            return;
        }

        const parts = getParts();
        if (!parts.card || parts.card.closest('[hidden]')) return;

        if (keyboardLooksOpen(parts.input)) {
            fitAboveKeyboard(parts);
        } else if (keyboardActive && document.activeElement !== parts.input) {
            restore(parts);
        } else if (!keyboardActive && document.activeElement !== parts.input) {
            baselineHeight = Math.max(baselineHeight, window.innerHeight || 0, visualHeight());
        }
    }

    function scheduleUpdate(delay = 0) {
        if (resizeTimer) window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(update, delay);
    }

    document.addEventListener('focusin', event => {
        if (!isMobile() || !event.target.matches?.('.nn-pm-compose input')) return;
        baselineHeight = Math.max(baselineHeight, window.innerHeight || 0, visualHeight());
        savedPosition = null;
        scheduleUpdate(40);
        window.setTimeout(() => scheduleUpdate(0), 120);
        window.setTimeout(() => scheduleUpdate(0), 280);
    });

    document.addEventListener('focusout', event => {
        if (!event.target.matches?.('.nn-pm-compose input')) return;
        window.setTimeout(() => {
            if (document.activeElement?.matches?.('.nn-pm-compose input')) return;
            restore(getParts());
        }, 220);
    });

    window.visualViewport?.addEventListener('resize', () => scheduleUpdate(10), { passive: true });
    window.visualViewport?.addEventListener('scroll', () => scheduleUpdate(10), { passive: true });
    window.addEventListener('resize', () => {
        if (!keyboardActive) baselineHeight = Math.max(baselineHeight, window.innerHeight || 0, visualHeight());
        scheduleUpdate(20);
    }, { passive: true });
    window.addEventListener('orientationchange', () => {
        baselineHeight = 0;
        savedPosition = null;
        keyboardActive = false;
        window.setTimeout(() => {
            baselineHeight = Math.max(window.innerHeight || 0, visualHeight());
            scheduleUpdate(0);
        }, 320);
    }, { passive: true });

    window.NNPrivateMessageMobileKeyboard = Object.freeze({ refresh: update });
})();

(() => {
    'use strict';

    if (window.NNPrivateMessageMobileKeyboard) return;

    const mobileQuery = window.matchMedia('(max-width: 699.98px)');
    const edgeGap = 6;
    let savedPosition = null;
    let baselineHeight = 0;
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
        return { card, input, content, thread };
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
        if (!baselineHeight) baselineHeight = current;
        const viewportLoss = baselineHeight - current;
        const layoutLoss = window.innerHeight - current;
        return viewportLoss > 90 || layoutLoss > 120;
    }

    function savePosition(card) {
        if (savedPosition || !card) return;
        const rect = card.getBoundingClientRect();
        savedPosition = {
            left: rect.left,
            top: rect.top,
            maxHeight: card.style.maxHeight,
            userPositioned: card.style.transform === 'none'
        };
    }

    function fitAboveKeyboard(parts) {
        const { card, content, thread } = parts;
        if (!card) return;
        savePosition(card);
        keyboardActive = true;
        card.classList.add('nn-pm-mobile-keyboard');

        const viewport = window.visualViewport;
        const width = viewport?.width || window.innerWidth;
        const leftOffset = viewport?.offsetLeft || 0;
        const availableHeight = Math.max(190, visualHeight() - (edgeGap * 2));
        const cardWidth = card.offsetWidth;
        const currentRect = card.getBoundingClientRect();
        const minLeft = leftOffset + edgeGap;
        const maxLeft = Math.max(minLeft, leftOffset + width - cardWidth - edgeGap);
        const left = Math.min(maxLeft, Math.max(minLeft, currentRect.left));

        card.style.transform = 'none';
        card.style.left = Math.round(left) + 'px';
        card.style.top = Math.round(visualTop() + edgeGap) + 'px';
        card.style.maxHeight = Math.round(availableHeight) + 'px';

        if (content) {
            content.style.display = 'flex';
            content.style.flexDirection = 'column';
            content.style.minHeight = '0';
            content.style.flex = '1 1 auto';
            content.style.overflow = 'hidden';
        }
        if (thread) {
            thread.style.minHeight = '80px';
            thread.style.maxHeight = 'none';
            thread.style.flex = '1 1 auto';
            thread.style.minBlockSize = '0';
        }
    }

    function restore(parts) {
        const { card, content, thread } = parts;
        if (!card) return;
        card.classList.remove('nn-pm-mobile-keyboard');

        if (savedPosition) {
            card.style.transform = 'none';
            card.style.left = Math.round(savedPosition.left) + 'px';
            card.style.top = Math.round(savedPosition.top) + 'px';
            card.style.maxHeight = savedPosition.maxHeight || '';
        } else {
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
        }

        savedPosition = null;
        keyboardActive = false;
        baselineHeight = visualHeight();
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
        } else if (keyboardActive) {
            restore(parts);
        } else if (document.activeElement !== parts.input) {
            baselineHeight = Math.max(baselineHeight, visualHeight());
        }
    }

    function scheduleUpdate(delay = 0) {
        if (resizeTimer) window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(update, delay);
    }

    document.addEventListener('focusin', event => {
        if (!isMobile() || !event.target.matches?.('.nn-pm-compose input')) return;
        baselineHeight = visualHeight();
        savedPosition = null;
        scheduleUpdate(80);
        scheduleUpdate(220);
    });

    document.addEventListener('focusout', event => {
        if (!event.target.matches?.('.nn-pm-compose input')) return;
        scheduleUpdate(220);
    });

    window.visualViewport?.addEventListener('resize', () => scheduleUpdate(20), { passive: true });
    window.visualViewport?.addEventListener('scroll', () => scheduleUpdate(20), { passive: true });
    window.addEventListener('orientationchange', () => {
        baselineHeight = 0;
        savedPosition = null;
        keyboardActive = false;
        scheduleUpdate(300);
    }, { passive: true });

    window.NNPrivateMessageMobileKeyboard = Object.freeze({ refresh: update });
})();

(() => {
    'use strict';

    if (document.getElementById('nnPrivateMessageMobileCompact')) return;

    const mobileQuery = window.matchMedia('(max-width:699.98px)');
    const recentVisibleCount = 4;
    let resizeFrame = 0;

    const style = document.createElement('style');
    style.id = 'nnPrivateMessageMobileCompact';
    style.textContent = `
    @media (max-width:699.98px) {
        .nn-pm-card:not(.nn-pm-mobile-keyboard) [data-pm-content] {
            display:block!important;
            flex:none!important;
            min-height:0!important;
            overflow:visible!important;
        }

        .nn-pm-card:not(.nn-pm-mobile-keyboard) .nn-pm-thread {
            display:block!important;
            flex:none!important;
            height:var(--nn-pm-four-height,205px)!important;
            min-height:var(--nn-pm-four-height,205px)!important;
            max-height:var(--nn-pm-four-height,205px)!important;
            overflow-x:hidden!important;
            overflow-y:auto!important;
            overscroll-behavior:contain;
            -webkit-overflow-scrolling:touch;
        }

        .nn-pm-card:not(.nn-pm-mobile-keyboard) .nn-pm-compose {
            position:relative!important;
            flex:none!important;
        }

        .nn-pm-card.nn-pm-mobile-keyboard [data-pm-content] {
            display:flex!important;
            flex:1 1 auto!important;
            flex-direction:column!important;
            min-height:0!important;
            overflow:hidden!important;
        }

        .nn-pm-card.nn-pm-mobile-keyboard .nn-pm-thread {
            flex:1 1 auto!important;
            height:auto!important;
            min-height:80px!important;
            max-height:none!important;
            overflow-x:hidden!important;
            overflow-y:auto!important;
        }

        .nn-pm-card.nn-pm-mobile-keyboard .nn-pm-compose {
            flex:0 0 auto!important;
            position:relative!important;
            z-index:3!important;
        }
    }
    `;

    document.head.appendChild(style);

    function scheduleFit() {
        if (resizeFrame) cancelAnimationFrame(resizeFrame);
        resizeFrame = requestAnimationFrame(fitRecentMessages);
    }

    function fitRecentMessages() {
        resizeFrame = 0;
        if (!mobileQuery.matches) return;

        const card = document.querySelector('.nn-pm-card');
        const thread = card?.querySelector('.nn-pm-thread');
        if (!card || !thread || card.classList.contains('nn-pm-mobile-keyboard')) return;

        const bubbles = [...thread.querySelectorAll('.nn-pm-bubble')];
        if (!bubbles.length) {
            thread.style.setProperty('--nn-pm-four-height', '205px');
            return;
        }

        const recent = bubbles.slice(-recentVisibleCount);
        const threadStyle = getComputedStyle(thread);
        const paddingTop = parseFloat(threadStyle.paddingTop) || 0;
        const paddingBottom = parseFloat(threadStyle.paddingBottom) || 0;
        let height = paddingTop + paddingBottom;

        recent.forEach(bubble => {
            const bubbleStyle = getComputedStyle(bubble);
            height += bubble.getBoundingClientRect().height;
            height += parseFloat(bubbleStyle.marginTop) || 0;
            height += parseFloat(bubbleStyle.marginBottom) || 0;
        });

        // Keep the panel compact even if one message is unusually long.
        height = Math.max(175, Math.min(245, Math.ceil(height)));
        thread.style.setProperty('--nn-pm-four-height', `${height}px`);
        thread.scrollTop = thread.scrollHeight;
    }

    const observer = new MutationObserver(scheduleFit);

    function attachObserver() {
        const thread = document.querySelector('.nn-pm-thread');
        if (!thread) return;
        observer.disconnect();
        observer.observe(thread, { childList: true, subtree: true, characterData: true });
        scheduleFit();
    }

    const pageObserver = new MutationObserver(() => {
        if (document.querySelector('.nn-pm-thread')) attachObserver();
    });
    pageObserver.observe(document.body, { childList: true, subtree: true });

    mobileQuery.addEventListener?.('change', scheduleFit);
    window.addEventListener('resize', scheduleFit, { passive: true });
    window.visualViewport?.addEventListener('resize', scheduleFit, { passive: true });

    attachObserver();
})();

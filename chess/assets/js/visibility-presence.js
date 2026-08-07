(() => {
    'use strict';

    if (window.NNChessVisibilityGuard) return;

    const onFriendPage = /\/chess\/play-friend\.php$/i.test(window.location.pathname);
    if (document.readyState === 'loading') {
        const writeScript = src => document.write('<script src="' + src + '"></' + 'script>');
        if (onFriendPage) {
            writeScript('assets/js/guest-capabilities.js?v=20260808-2');
            writeScript('assets/js/direct-friend-invite.js?v=20260808-3');
        } else {
            writeScript('assets/js/friend-invite-notifier.js?v=20260808-1');
        }
    }

    const originalFetch = window.fetch.bind(window);
    const guardedApiPattern = /\/api\/v1\/(?:quick-play|friend-table|friend-tables|friend-table-invites)\.php(?:[?#]|$)/i;
    let awaySentForCurrentHiddenState = false;

    function pageIsVisible() {
        return document.visibilityState === 'visible';
    }

    function requestUrl(input) {
        try {
            const value = input instanceof Request ? input.url : String(input || '');
            return new URL(value, window.location.href);
        } catch (error) {
            return null;
        }
    }

    function isGuardedApi(input) {
        const url = requestUrl(input);
        if (!url || url.origin !== window.location.origin) return false;
        return guardedApiPattern.test(url.pathname + url.search);
    }

    window.fetch = function guardedFetch(input, init = undefined) {
        if (!isGuardedApi(input)) {
            return originalFetch(input, init);
        }

        if (!pageIsVisible()) {
            return Promise.reject(new DOMException('Matchmaking paused while the page is hidden.', 'AbortError'));
        }

        const options = { ...(init || {}) };
        const inheritedHeaders = input instanceof Request ? input.headers : undefined;
        const headers = new Headers(options.headers || inheritedHeaders || {});
        headers.set('X-NN-Page-Visible', '1');
        options.headers = headers;
        return originalFetch(input, options);
    };

    function csrfToken() {
        return String(window.NNChessSession?.getCsrfToken?.() || '');
    }

    function hasPlayerSession() {
        return Boolean(window.NNChessSession?.getPlayer?.());
    }

    function sendAway() {
        if (awaySentForCurrentHiddenState) return;
        const token = csrfToken();
        if (!token || !hasPlayerSession()) return;

        awaySentForCurrentHiddenState = true;
        originalFetch('api/v1/presence.php', {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': token
            },
            body: JSON.stringify({ action: 'away' })
        }).catch(() => {});
    }

    function markVisible() {
        if (!pageIsVisible()) return;
        awaySentForCurrentHiddenState = false;
    }

    document.addEventListener('visibilitychange', () => {
        if (pageIsVisible()) {
            markVisible();
        } else {
            sendAway();
        }
    }, { capture: true });

    window.addEventListener('pagehide', sendAway, { capture: true });
    window.addEventListener('pageshow', markVisible, { capture: true });
    document.addEventListener('freeze', sendAway, { capture: true });

    window.NNChessVisibilityGuard = Object.freeze({
        sendAway,
        isVisible: pageIsVisible
    });
})();

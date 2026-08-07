(() => {
    'use strict';

    if (window.NNQuickPlaySessionGuard) return;

    const nativeFetch = window.fetch.bind(window);
    let refreshPromise = null;

    function isQuickPlayPost(input, init = {}) {
        const method = String(init?.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        if (method !== 'POST') return false;
        const rawUrl = input instanceof Request ? input.url : String(input || '');
        try {
            const url = new URL(rawUrl, window.location.href);
            return url.pathname.endsWith('/chess/api/v1/quick-play.php');
        } catch (_) {
            return false;
        }
    }

    function currentToken() {
        return String(window.NNChessSession?.getCsrfToken?.() || '').trim();
    }

    async function refreshSession() {
        if (!refreshPromise) {
            refreshPromise = Promise.resolve(window.NNChessSession?.refresh?.())
                .finally(() => { refreshPromise = null; });
        }
        await refreshPromise;
        return currentToken();
    }

    function withToken(init, token) {
        const next = { ...(init || {}) };
        const headers = new Headers(init?.headers || {});
        if (token) headers.set('X-CSRF-Token', token);
        next.headers = headers;
        return next;
    }

    async function isCsrfFailure(response) {
        if (response.status !== 403) return false;
        try {
            const payload = await response.clone().json();
            return payload?.error?.code === 'csrf_failed';
        } catch (_) {
            return false;
        }
    }

    window.fetch = async function guardedFetch(input, init = {}) {
        if (!isQuickPlayPost(input, init)) {
            return nativeFetch(input, init);
        }

        let token = currentToken();
        if (!token) {
            token = await refreshSession();
        }

        let response = await nativeFetch(input, withToken(init, token));
        if (!(await isCsrfFailure(response))) {
            return response;
        }

        // The PHP session/CSRF token may have rotated after a restored guest
        // session, tab resume or social-login transition. Refresh once and retry
        // the exact Quick Play action instead of surfacing a false token error.
        token = await refreshSession();
        if (!token) return response;
        response = await nativeFetch(input, withToken(init, token));
        return response;
    };

    window.NNQuickPlaySessionGuard = Object.freeze({ refreshSession });
})();
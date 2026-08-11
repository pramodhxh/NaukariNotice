(() => {
    'use strict';

    const previousBootAt = Number(window.__NNChessSessionBootAt || 0);
    if (window.NNChessSession) return;
    if (window.__NNChessSessionBoot === 'loading' && Date.now() - previousBootAt < 15000) return;
    window.__NNChessSessionBoot = 'loading';
    window.__NNChessSessionBootAt = Date.now();

    const endpoint = 'api/v1/session.php';
    let csrfToken = '';
    let currentPlayer = null;
    let loginProviders = { google: false, facebook: false };
    let refreshPromise = null;
    let bootstrapRetryTimer = 0;

    const guestPublicIdStorageKey = 'nn_chess_guest_public_id';
    const guestCreationLockStorageKey = 'nn_chess_guest_creation_lock';
    let quickPlayLoadPromise = null;

    function findScript(selector, pathname) {
        const marked = document.querySelector(selector);
        if (marked) return marked;
        return [...document.scripts].find(script => {
            if (!script.src) return false;
            try {
                return new URL(script.src, document.baseURI).pathname.endsWith(pathname);
            } catch (error) {
                return false;
            }
        }) || null;
    }

    function ensureScript({ src, selector, datasetKey, pathname, ready, acceptExisting = false }) {
        if (ready?.()) return Promise.resolve(null);
        const existing = findScript(selector, pathname);
        if (existing && (acceptExisting || existing.dataset.nnAssetLoaded === '1')) {
            return Promise.resolve(existing);
        }

        return new Promise((resolve, reject) => {
            const script = existing || document.createElement('script');
            let timeoutId = 0;
            const cleanup = () => {
                script.removeEventListener('load', onLoad);
                script.removeEventListener('error', onError);
                window.clearTimeout(timeoutId);
            };
            const onLoad = () => {
                script.dataset.nnAssetLoaded = '1';
                cleanup();
                resolve(script);
            };
            const onError = () => {
                cleanup();
                reject(new Error('asset_load_failed:' + pathname));
            };

            script.addEventListener('load', onLoad, { once:true });
            script.addEventListener('error', onError, { once:true });
            timeoutId = window.setTimeout(() => {
                if (ready?.()) {
                    onLoad();
                    return;
                }
                cleanup();
                reject(new Error('asset_load_timeout:' + pathname));
            }, 8000);

            if (!existing) {
                script.src = src;
                script.async = false;
                script.dataset[datasetKey] = '1';
                document.body.appendChild(script);
            } else {
                window.setTimeout(() => {
                    if (ready?.()) onLoad();
                }, 0);
            }
        });
    }

    function loadPullToRefresh() {
        if (!('ontouchstart' in window)) return Promise.resolve(null);
        return ensureScript({
            src:'assets/js/pull-to-refresh.js?v=20260803-3',
            selector:'script[data-nn-pull-refresh]',
            datasetKey:'nnPullRefresh',
            pathname:'/chess/assets/js/pull-to-refresh.js',
            ready:() => Boolean(window.NNChessPullToRefresh),
            acceptExisting:true
        });
    }

    function loadQuickPlay() {
        if (window.NNQuickPlay) return Promise.resolve(window.NNQuickPlay);
        if (quickPlayLoadPromise) return quickPlayLoadPromise;

        quickPlayLoadPromise = ensureScript({
            src:'assets/js/piece-assets.js?v=20260811-shared-wait-1',
            selector:'script[data-nn-piece-assets]',
            datasetKey:'nnPieceAssets',
            pathname:'/chess/assets/js/piece-assets.js',
            ready:() => Boolean(window.NNChessPieces)
        }).then(() => ensureScript({
            src:'assets/js/quick-play.js?v=20260811-shared-wait-1',
            selector:'script[data-nn-quick-play]',
            datasetKey:'nnQuickPlay',
            pathname:'/chess/assets/js/quick-play.js',
            ready:() => Boolean(window.NNQuickPlay)
        })).catch(error => {
            quickPlayLoadPromise = null;
            throw error;
        });
        return quickPlayLoadPromise;
    }

    void loadPullToRefresh();

    function publishState(state, player = null) {
        document.documentElement.dataset.playerSession = state;
        window.dispatchEvent(new CustomEvent('nn:player-session', {
            detail: { state, player }
        }));
    }

    function initials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return 'G';
        return (parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : parts[0][0]).toUpperCase();
    }

    function renderAvatar(container, player, fallbackSelector = 'span') {
        if (!container) return;
        const displayName = String(player?.displayName || 'Guest Player');
        const avatarUrl = String(player?.avatarUrl || '');
        let image = container.querySelector('img');
        let fallback = container.querySelector(fallbackSelector);

        if (avatarUrl) {
            if (!image) {
                image = document.createElement('img');
                image.alt = '';
                image.referrerPolicy = 'no-referrer';
                container.prepend(image);
            }
            image.src = avatarUrl;
            if (fallback) fallback.hidden = true;
            return;
        }

        image?.remove();
        if (!fallback) {
            fallback = document.createElement('span');
            container.appendChild(fallback);
        }
        fallback.hidden = false;
        fallback.textContent = initials(displayName);
    }

    function rememberGuestPublicId(player) {
        const accountType = String(player?.accountType || 'guest');
        if (accountType !== 'guest' && player?.isPersistentGuest !== true) return;
        const publicId = String(player?.id || '');
        if (!publicId) return;

        // This is only a non-secret same-origin hint for tabs/device recovery.
        // The server never accepts it as authentication.
        try {
            window.localStorage.setItem(guestPublicIdStorageKey, publicId);
        } catch (error) {
            // Storage may be unavailable in private mode or an Android WebView.
        }
    }

    function renderPlayer(player) {
        currentPlayer = player;
        rememberGuestPublicId(player);
        const profile = document.querySelector('.profile-orb');
        const displayName = String(player?.displayName || 'Guest Player');
        const rating = Number(player?.rating) || 1200;
        const title = String(player?.title || 'Rookie');
        const accountType = String(player?.accountType || 'guest');

        if (profile) {
            profile.setAttribute('aria-label', 'Open account for ' + displayName + ', rating ' + rating);
            profile.title = displayName + ' · ' + title + ' · Rating ' + rating;
            profile.dataset.playerId = String(player?.id || '');
            renderAvatar(profile, player);
        }

        const challengerName = document.querySelector('.challenger-card strong');
        const challengerRating = document.querySelector('.challenger-card small');
        if (challengerName) challengerName.textContent = displayName;
        if (challengerRating) challengerRating.textContent = 'Rating ' + rating;

        const accountName = document.getElementById('accountPlayerName');
        const accountMeta = document.getElementById('accountPlayerMeta');
        const accountCopy = document.getElementById('accountCopy');
        const accountAvatar = document.getElementById('accountAvatar');
        const accountTitle = document.getElementById('accountTitle');
        const socialLoginActions = document.querySelector('#accountModal .social-login-actions');
        const accountSecurityNote = document.querySelector('#accountModal .account-security-note');
        const isGuest = accountType === 'guest';
        if (accountName) accountName.textContent = displayName;
        if (accountMeta) accountMeta.textContent = title + ' · Rating ' + rating + ' · ' + Number(player?.coinBalance || 0).toLocaleString('en-IN') + ' coins';
        if (accountAvatar) renderAvatar(accountAvatar, player);
        if (accountTitle) accountTitle.textContent = isGuest ? 'Secure Your Chess Profile' : 'Player Profile';
        if (socialLoginActions) socialLoginActions.hidden = !isGuest;
        if (accountSecurityNote) accountSecurityNote.hidden = !isGuest;
        if (accountCopy) {
            accountCopy.textContent = isGuest
                ? 'Secure this temporary player permanently. Your coins, rating, settings and future match history will stay with the same account.'
                : 'Your progress is permanently connected with ' + accountType.charAt(0).toUpperCase() + accountType.slice(1) + '.';
        }

        publishState('authenticated', player);
    }

    function showLoginResult() {
        const params = new URLSearchParams(window.location.search);
        const result = params.get('login');
        if (!result) return;

        const provider = params.get('provider') === 'facebook' ? 'Facebook' : 'Google';
        const messages = {
            success: provider + ' connected. Your chess progress is now secure.',
            cancelled: provider + ' login was cancelled.',
            unavailable: provider + ' login is being configured. Please try again soon.',
            state_failed: 'The login session expired. Please start again.',
            failed: provider + ' login could not be completed. Please try again.'
        };
        const toast = document.createElement('div');
        toast.className = 'login-toast';
        toast.setAttribute('role', 'status');
        toast.textContent = messages[result] || 'Login status updated.';
        document.body.appendChild(toast);
        window.setTimeout(() => toast.classList.add('show'), 20);
        window.setTimeout(() => {
            toast.classList.remove('show');
            window.setTimeout(() => toast.remove(), 300);
        }, 4300);

        if (result !== 'success') {
            window.setTimeout(() => document.querySelector('[data-modal="accountModal"]')?.click(), 250);
        }
        params.delete('login');
        params.delete('provider');
        const clean = window.location.pathname + (params.toString() ? '?' + params : '') + window.location.hash;
        window.history.replaceState({}, '', clean);
    }

    async function request(method, body = null) {
        const headers = { Accept: 'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfToken;
        }

        const response = await fetch(endpoint, {
            method,
            credentials: 'same-origin',
            cache: 'no-store',
            headers,
            body: body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            throw new Error(payload?.error?.code || 'player_session_unavailable');
        }
        return payload.data || {};
    }

    function wait(milliseconds) {
        return new Promise(resolve => window.setTimeout(resolve, milliseconds));
    }

    function localOwnerId() {
        try {
            if (window.crypto?.randomUUID) return window.crypto.randomUUID();
            if (window.crypto?.getRandomValues) {
                const bytes = new Uint8Array(16);
                window.crypto.getRandomValues(bytes);
                return [...bytes].map(value => value.toString(16).padStart(2, '0')).join('');
            }
        } catch (error) {}
        return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
    }

    async function createGuestOrRestore(payload) {
        let storage;
        try {
            storage = window.localStorage;
            storage.getItem(guestCreationLockStorageKey);
        } catch (error) {
            return request('POST', payload);
        }

        const owner = localOwnerId();
        const deadline = Date.now() + 35000;
        while (Date.now() < deadline) {
            const now = Date.now();
            let lock = null;
            try {
                lock = JSON.parse(storage.getItem(guestCreationLockStorageKey) || 'null');
            } catch (error) {
                lock = null;
            }

            if (!lock || Number(lock.expiresAt || 0) <= now) {
                const candidate = { owner, expiresAt: now + 30000 };
                try {
                    storage.setItem(guestCreationLockStorageKey, JSON.stringify(candidate));
                    const confirmed = JSON.parse(storage.getItem(guestCreationLockStorageKey) || 'null');
                    if (confirmed?.owner === owner) {
                        const heartbeat = window.setInterval(() => {
                            try {
                                const current = JSON.parse(storage.getItem(guestCreationLockStorageKey) || 'null');
                                if (current?.owner === owner) {
                                    storage.setItem(guestCreationLockStorageKey, JSON.stringify({
                                        owner,
                                        expiresAt: Date.now() + 30000
                                    }));
                                }
                            } catch (error) {}
                        }, 5000);
                        try {
                            return await request('POST', payload);
                        } finally {
                            window.clearInterval(heartbeat);
                            try {
                                const current = JSON.parse(storage.getItem(guestCreationLockStorageKey) || 'null');
                                if (current?.owner === owner) storage.removeItem(guestCreationLockStorageKey);
                            } catch (error) {}
                        }
                    }
                } catch (error) {
                    return request('POST', payload);
                }
            }

            await wait(250);
            try {
                const session = await request('GET');
                if (session.authenticated && session.player) return session;
            } catch (error) {
                // Keep waiting while the first tab completes its bootstrap.
            }
        }

        return request('POST', payload);
    }

    async function runRefresh() {
        publishState('loading');
        const session = await request('GET');
        csrfToken = String(session.csrfToken || '');
        loginProviders = { ...loginProviders, ...(session.loginProviders || {}) };

        if (session.authenticated && session.player) {
            renderPlayer(session.player);
            showLoginResult();
            return session.player;
        }

        const created = await createGuestOrRestore({ action: 'create_guest' });
        csrfToken = String(created.csrfToken || csrfToken);
        loginProviders = { ...loginProviders, ...(created.loginProviders || {}) };
        if (!created.authenticated || !created.player) {
            throw new Error('guest_session_not_created');
        }
        renderPlayer(created.player);
        showLoginResult();
        return created.player;
    }

    function refresh() {
        if (refreshPromise) return refreshPromise;
        refreshPromise = runRefresh().finally(() => {
            refreshPromise = null;
        });
        return refreshPromise;
    }

    async function logout() {
        if (!csrfToken) await refresh();
        const session = await request('DELETE', {});
        csrfToken = '';
        currentPlayer = null;
        publishState('anonymous');
        return session;
    }

    window.NNChessSession = Object.freeze({
        refresh,
        logout,
        getPlayer: () => currentPlayer,
        getCsrfToken: () => csrfToken
    });
    window.__NNChessSessionBoot = 'ready';

    void loadQuickPlay();

    // Controls may retain this legacy marker, but a valid guest session is
    // already an authenticated chess identity. Recover the session silently
    // instead of opening the social-login gate.
    document.addEventListener('click', event => {
        const action = event.target.closest('[data-account-required]');
        if (!action || currentPlayer) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        refresh().then(() => {
            if (action.isConnected && currentPlayer) action.click();
        }).catch(() => {});
    }, true);

    // The Play With Friend workflow is available to guests as well as
    // registered players.
    document.addEventListener('click', event => {
        const action = event.target.closest('[data-table-mode="friend"]');
        if (!action) return;
        if (!currentPlayer) {
            event.preventDefault();
            event.stopImmediatePropagation();
            refresh().then(() => {
                if (currentPlayer) window.location.href = 'play-friend.php';
            }).catch(() => {});
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        window.location.href = 'play-friend.php';
    }, true);

    window.addEventListener('storage', event => {
        if (event.key !== guestPublicIdStorageKey || !event.newValue || !currentPlayer) return;
        const accountType = String(currentPlayer.accountType || 'guest');
        if (accountType !== 'guest' && currentPlayer.isPersistentGuest !== true) return;
        if (String(event.newValue) === String(currentPlayer.id || '')) return;
        // The cookie/session remains authoritative; this only asks the tab to
        // reconcile with the server if another same-origin tab changed state.
        refresh().catch(() => {});
    });

    function bootstrapSession(attempt = 0) {
        refresh().catch(() => {
            if (attempt < 3) {
                bootstrapRetryTimer = window.setTimeout(() => bootstrapSession(attempt + 1), 700 * (attempt + 1));
                return;
            }
            const profile = document.querySelector('.profile-orb');
            if (profile) profile.title = 'Player service temporarily unavailable';
            publishState('offline');
            showLoginResult();
        });
    }

    bootstrapSession();
})();

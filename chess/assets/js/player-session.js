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
    let retryTimer = 0;

    let quickPlayLoadPromise = null;
    let publicChatLoadPromise = null;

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
            src:'assets/js/piece-assets.js?v=20260804-3',
            selector:'script[data-nn-piece-assets]',
            datasetKey:'nnPieceAssets',
            pathname:'/chess/assets/js/piece-assets.js',
            ready:() => Boolean(window.NNChessPieces)
        }).then(() => ensureScript({
            src:'assets/js/quick-play.js?v=20260808-4',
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

    function loadPublicChat() {
        if (window.NNPublicChat) return Promise.resolve(window.NNPublicChat);
        if (publicChatLoadPromise) return publicChatLoadPromise;
        publicChatLoadPromise = ensureScript({
            src:'assets/js/public-chat.js?v=20260808-8',
            selector:'script[data-nn-public-chat]',
            datasetKey:'nnPublicChat',
            pathname:'/chess/assets/js/public-chat.js',
            ready:() => Boolean(window.NNPublicChat)
        }).catch(error => {
            publicChatLoadPromise = null;
            throw error;
        });
        return publicChatLoadPromise;
    }

    void loadPullToRefresh();
    void loadPublicChat();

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

    function renderPlayer(player) {
        const rawAccountType = String(player?.accountType || 'guest');
        const isGuest = rawAccountType === 'guest';
        if (isGuest && player && typeof player === 'object') {
            player.accountType = 'persistent_guest';
            player.isPersistentGuest = true;
        }
        currentPlayer = player;
        const profile = document.querySelector('.profile-orb');
        const displayName = String(player?.displayName || 'Guest Player');
        const rating = Number(player?.rating) || 1200;
        const title = String(player?.title || 'Rookie');
        const accountType = rawAccountType;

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
        if (accountName) accountName.textContent = displayName;
        if (accountMeta) accountMeta.textContent = title + ' · Rating ' + rating + ' · ' + Number(player?.coinBalance || 0).toLocaleString('en-IN') + ' coins';
        if (accountAvatar) renderAvatar(accountAvatar, player);
        if (accountTitle) accountTitle.textContent = isGuest ? 'Secure Your Chess Profile' : 'Player Profile';
        if (socialLoginActions) socialLoginActions.hidden = !isGuest;
        if (accountSecurityNote) accountSecurityNote.hidden = !isGuest;
        if (accountCopy) {
            accountCopy.textContent = isGuest
                ? 'Secure this persistent guest profile for cross-device recovery. Your coins, rating, settings and match history already stay with this guest on this browser.'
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

        const created = await request('POST', { action: 'create_guest' });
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

    // Legacy social-account gates are intentionally bypassed for remembered
    // persistent guest profiles. Gmail/Facebook remain optional recovery links.
    document.addEventListener('click', event => {
        const action = event.target.closest('[data-account-required]');
        const socialLoginReady = loginProviders.google === true || loginProviders.facebook === true;
        if (!action || !socialLoginReady || String(currentPlayer?.accountType || 'guest') !== 'guest') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        document.querySelector('[data-modal="accountModal"]')?.click();
    }, true);

    // Recover a missing player session before Quick Play or Public Chat decide
    // that the visitor is anonymous. This also covers restored mobile tabs.
    document.addEventListener('click', event => {
        if (currentPlayer) return;
        const quick = event.target.closest('[data-table-mode="quick"]');
        const messages = event.target.closest('[data-feature-label="Messages"], [aria-label="Messages"]');
        if (!quick && !messages) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        refresh().then(() => {
            if (!currentPlayer) return;
            if (quick) {
                loadQuickPlay().then(() => window.NNQuickPlay?.start?.()).catch(() => {});
            } else {
                loadPublicChat().then(() => window.NNPublicChat?.open?.()).catch(() => {});
            }
        }).catch(() => {
            publishState('offline');
        });
    }, true);

    document.addEventListener('click', event => {
        const action = event.target.closest('[data-table-mode="friend"]');
        if (!action || !currentPlayer) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        window.location.href = 'play-friend.php';
    }, true);

    function scheduleBootstrapRetry(attempt) {
        window.clearTimeout(retryTimer);
        if (currentPlayer || attempt > 4) return;
        retryTimer = window.setTimeout(() => {
            refresh().then(() => {
                if (!currentPlayer) scheduleBootstrapRetry(attempt + 1);
            }).catch(() => {
                publishState('offline');
                scheduleBootstrapRetry(attempt + 1);
            });
        }, Math.min(5000, 700 * attempt));
    }

    refresh().catch(() => {
        const profile = document.querySelector('.profile-orb');
        if (profile) profile.title = 'Player service temporarily unavailable';
        publishState('offline');
        showLoginResult();
        scheduleBootstrapRetry(1);
    });
})();

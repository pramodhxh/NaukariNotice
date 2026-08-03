(() => {
    'use strict';

    const endpoint = 'api/v1/session.php';
    let csrfToken = '';
    let currentPlayer = null;
    let loginProviders = { google: false, facebook: false };

    function loadPullToRefresh() {
        if (!('ontouchstart' in window) || document.querySelector('script[data-nn-pull-refresh]')) return;
        const script = document.createElement('script');
        script.src = 'assets/js/pull-to-refresh.js?v=20260803-1';
        script.async = true;
        script.dataset.nnPullRefresh = '1';
        document.head.appendChild(script);
    }

    function loadQuickPlay() {
        if (document.querySelector('script[data-nn-quick-play]')) return;
        const appendQuickPlay = () => {
            if (document.querySelector('script[data-nn-quick-play]')) return;
            const script = document.createElement('script');
            script.src = 'assets/js/quick-play.js?v=20260804-5';
            script.async = false;
            script.dataset.nnQuickPlay = '1';
            document.body.appendChild(script);
        };
        if (window.NNChessPieces) {
            appendQuickPlay();
            return;
        }
        const existing = document.querySelector('script[data-nn-piece-assets]');
        if (existing) {
            existing.addEventListener('load', appendQuickPlay, { once:true });
            return;
        }
        const assets = document.createElement('script');
        assets.src = 'assets/js/piece-assets.js?v=20260804-2';
        assets.async = false;
        assets.dataset.nnPieceAssets = '1';
        assets.addEventListener('load', appendQuickPlay, { once:true });
        document.body.appendChild(assets);
    }

    loadPullToRefresh();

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
        currentPlayer = player;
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

    async function refresh() {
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

    loadQuickPlay();

    // Public lobby/chat can be viewed as a guest, but starting a match or
    // sending a message requires a permanent social account.
    document.addEventListener('click', event => {
        const action = event.target.closest('[data-account-required]');
        const socialLoginReady = loginProviders.google === true || loginProviders.facebook === true;
        if (!action || !socialLoginReady || String(currentPlayer?.accountType || 'guest') !== 'guest') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        document.querySelector('[data-modal="accountModal"]')?.click();
    }, true);

    // The approved Play With Friend workflow lives on its own responsive screen.
    // Guest clicks are handled by the account-required listener above.
    document.addEventListener('click', event => {
        const action = event.target.closest('[data-table-mode="friend"]');
        if (!action || String(currentPlayer?.accountType || 'guest') === 'guest') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        window.location.href = 'play-friend.php';
    }, true);

    refresh().catch(() => {
        const profile = document.querySelector('.profile-orb');
        if (profile) profile.title = 'Player service temporarily unavailable';
        publishState('offline');
        showLoginResult();
    });
})();

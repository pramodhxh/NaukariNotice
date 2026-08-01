(() => {
    'use strict';

    const endpoint = 'api/v1/session.php';
    let csrfToken = '';
    let currentPlayer = null;

    function publishState(state, player = null) {
        document.documentElement.dataset.playerSession = state;
        window.dispatchEvent(new CustomEvent('nn:player-session', {
            detail: { state, player }
        }));
    }

    function renderPlayer(player) {
        currentPlayer = player;
        const profile = document.querySelector('.profile-orb');
        const profileIcon = profile?.querySelector('span');
        const displayName = String(player?.displayName || 'Guest Player');
        const rating = Number(player?.rating) || 1200;

        if (profile) {
            profile.setAttribute('role', 'img');
            profile.setAttribute('aria-label', displayName + ', rating ' + rating);
            profile.title = displayName + ' · Rating ' + rating;
            profile.dataset.playerId = String(player?.id || '');
        }
        if (profileIcon) profileIcon.textContent = displayName.charAt(0).toUpperCase() || '♞';

        const challengerName = document.querySelector('.challenger-card strong');
        const challengerRating = document.querySelector('.challenger-card small');
        if (challengerName) challengerName.textContent = displayName;
        if (challengerRating) challengerRating.textContent = 'Rating ' + rating;

        publishState('authenticated', player);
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

        if (session.authenticated && session.player) {
            renderPlayer(session.player);
            return session.player;
        }

        const created = await request('POST', { action: 'create_guest' });
        csrfToken = String(created.csrfToken || csrfToken);
        if (!created.authenticated || !created.player) {
            throw new Error('guest_session_not_created');
        }
        renderPlayer(created.player);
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
        getPlayer: () => currentPlayer
    });

    refresh().catch(() => {
        const profile = document.querySelector('.profile-orb');
        if (profile) profile.title = 'Player service temporarily unavailable';
        publishState('offline');
    });
})();

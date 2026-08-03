(() => {
    'use strict';

    if (window.NNQuickPlay) return;

    const endpoint = 'api/v1/quick-play.php';
    const state = {
        active: false,
        busy: false,
        requestId: '',
        roomId: '',
        createdRoom: false,
        skippedRooms: new Set(),
        pollTimer: null,
        countdownTimer: null,
        data: null
    };

    const stylesheet = document.createElement('link');
    stylesheet.rel = 'stylesheet';
    stylesheet.href = 'assets/css/quick-play.css?v=20260803-1';
    stylesheet.dataset.nnQuickPlayStyle = '1';
    document.head.appendChild(stylesheet);

    const overlay = document.createElement('div');
    overlay.className = 'quick-play-overlay';
    overlay.id = 'quickPlayOverlay';
    overlay.hidden = true;
    overlay.innerHTML = `
        <section class="quick-play-dialog" role="dialog" aria-modal="true" aria-labelledby="quickPlayTitle">
            <div class="quick-play-emblem" aria-hidden="true">♞</div>
            <p class="quick-play-kicker">NN CHESS ARENA</p>
            <h2 id="quickPlayTitle">Finding an opponent</h2>
            <div class="quick-play-versus" id="quickPlayVersus" hidden>
                <div class="quick-play-player"><span id="quickPlayMeAvatar">YOU</span><strong id="quickPlayMeName">You</strong></div>
                <div class="quick-play-countdown" id="quickPlayCountdown">5</div>
                <div class="quick-play-player"><span id="quickPlayOpponentAvatar">OPP</span><strong id="quickPlayOpponentName">Opponent</strong></div>
            </div>
            <div class="quick-play-spinner" id="quickPlaySpinner" aria-hidden="true"><i></i><i></i><i></i></div>
            <p class="quick-play-message" id="quickPlayMessage">Checking active public tables…</p>
            <div class="quick-play-settings" id="quickPlaySettings" hidden></div>
            <p class="quick-play-note" id="quickPlayNote"></p>
            <div class="quick-play-actions">
                <button class="quick-play-reject" id="quickPlayReject" type="button" hidden>Reject</button>
                <button class="quick-play-cancel" id="quickPlayCancel" type="button">Cancel Quick Play</button>
            </div>
        </section>`;
    document.body.appendChild(overlay);

    const byId = id => document.getElementById(id);
    const title = byId('quickPlayTitle');
    const message = byId('quickPlayMessage');
    const note = byId('quickPlayNote');
    const spinner = byId('quickPlaySpinner');
    const versus = byId('quickPlayVersus');
    const countdown = byId('quickPlayCountdown');
    const settings = byId('quickPlaySettings');
    const rejectButton = byId('quickPlayReject');
    const cancelButton = byId('quickPlayCancel');

    function csrfToken() {
        return String(window.NNChessSession?.getCsrfToken?.() || '');
    }

    function currentPlayer() {
        return window.NNChessSession?.getPlayer?.() || null;
    }

    function errorMessage(payload, fallback = 'Quick Play could not continue. Please try again.') {
        return String(payload?.error?.message || fallback);
    }

    async function api(method = 'GET', body = null, query = '') {
        const headers = { Accept: 'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfToken();
        }
        const response = await fetch(endpoint + query, {
            method,
            credentials: 'same-origin',
            cache: 'no-store',
            headers,
            body: body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const error = new Error(errorMessage(payload));
            error.code = String(payload?.error?.code || 'quick_play_failed');
            error.details = payload?.error?.details || {};
            throw error;
        }
        return payload.data || {};
    }

    function initials(name) {
        const parts = String(name || 'Player').trim().split(/\s+/).filter(Boolean);
        return (parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : parts[0]?.[0] || 'P').toUpperCase();
    }

    function renderAvatar(element, player, fallback) {
        element.replaceChildren();
        const avatarUrl = String(player?.avatarUrl || '');
        if (avatarUrl) {
            const image = document.createElement('img');
            image.src = avatarUrl;
            image.alt = '';
            image.referrerPolicy = 'no-referrer';
            element.appendChild(image);
            return;
        }
        element.textContent = player ? initials(player.displayName) : fallback;
    }

    function openOverlay() {
        overlay.hidden = false;
        document.body.classList.add('quick-play-open');
    }

    function hideOverlay() {
        overlay.hidden = true;
        document.body.classList.remove('quick-play-open');
    }

    function clearTimers() {
        window.clearTimeout(state.pollTimer);
        window.clearInterval(state.countdownTimer);
        state.pollTimer = null;
        state.countdownTimer = null;
    }

    function schedulePoll(delay) {
        window.clearTimeout(state.pollTimer);
        if (!state.active) return;
        state.pollTimer = window.setTimeout(poll, delay);
    }

    function parseUtc(value) {
        const normalized = String(value || '').trim().replace(' ', 'T');
        if (!normalized) return NaN;
        return Date.parse(normalized.endsWith('Z') ? normalized : normalized + 'Z');
    }

    function renderSettings(source) {
        const bet = Number(source?.entryCoins || 0).toLocaleString('en-IN');
        const duration = Number(source?.baseMinutes || 10);
        const move = Number(source?.moveTimeSeconds || 0);
        const increment = Number(source?.incrementSeconds || 0);
        settings.textContent = bet + ' coins · ' + duration + ' min · '
            + (move > 0 ? move + 's move' : 'move timer off') + ' · +' + increment + 's';
        settings.hidden = false;
    }

    function showSearching(text = 'Checking active public tables…') {
        title.textContent = 'Finding an opponent';
        message.textContent = text;
        note.textContent = 'Any active public table whose bet is within your coin balance can be matched.';
        spinner.hidden = false;
        versus.hidden = true;
        settings.hidden = true;
        rejectButton.hidden = true;
        cancelButton.textContent = 'Cancel Quick Play';
    }

    function showWaiting(room) {
        title.textContent = 'Public table is open';
        message.textContent = 'No compatible opponent was available, so you are now waiting as the table owner.';
        note.textContent = (room?.lobby?.icon || '♟️') + ' ' + (room?.lobby?.name || 'Public lobby')
            + ' · The next eligible Quick Player can challenge this table.';
        spinner.hidden = false;
        versus.hidden = true;
        rejectButton.hidden = true;
        cancelButton.textContent = state.createdRoom ? 'Close Table' : 'Stop Quick Play';
        renderSettings(room);
    }

    function updateCountdown() {
        const request = state.data?.joinRequest;
        if (!request || request.status !== 'countdown') return;
        const endsAt = parseUtc(request.countdownEndsAt);
        const remaining = Number.isFinite(endsAt) ? Math.max(0, endsAt - Date.now()) : 0;
        countdown.textContent = String(Math.max(0, Math.ceil(remaining / 1000)));
    }

    function showCountdown(request) {
        const me = currentPlayer() || {};
        const opponent = request.opponent || {};
        title.textContent = request.role === 'owner' ? 'Quick opponent found' : 'Opponent found';
        message.textContent = request.role === 'owner'
            ? 'Reject before the timer ends, otherwise the game starts automatically.'
            : 'The table owner has 5 seconds to reject. Otherwise the game starts automatically.';
        note.textContent = request.role === 'owner'
            ? 'No action means automatic acceptance.'
            : 'Your coins are verified again when the match starts.';
        spinner.hidden = true;
        versus.hidden = false;
        renderAvatar(byId('quickPlayMeAvatar'), me, 'YOU');
        renderAvatar(byId('quickPlayOpponentAvatar'), opponent, 'OPP');
        byId('quickPlayMeName').textContent = me.displayName || 'You';
        byId('quickPlayOpponentName').textContent = opponent.displayName || 'Opponent';
        rejectButton.hidden = request.role !== 'owner';
        cancelButton.textContent = request.role === 'owner' ? 'Reject & Keep Waiting' : 'Cancel Match';
        renderSettings(request);
        updateCountdown();
        window.clearInterval(state.countdownTimer);
        state.countdownTimer = window.setInterval(updateCountdown, 100);
    }

    function redirectToGame(gameId) {
        clearTimers();
        title.textContent = 'Match ready';
        message.textContent = 'Opening the chessboard…';
        countdown.textContent = 'GO';
        rejectButton.hidden = true;
        cancelButton.disabled = true;
        window.setTimeout(() => {
            window.location.href = 'play-online.php?game=' + encodeURIComponent(gameId);
        }, 180);
    }

    async function ensureSession() {
        if (currentPlayer() && csrfToken()) return;
        await window.NNChessSession?.refresh?.();
    }

    async function beginSearch() {
        if (!state.active || state.busy) return;
        state.busy = true;
        showSearching(state.skippedRooms.size ? 'Finding another compatible public table…' : undefined);
        try {
            await ensureSession();
            const data = await api('POST', {
                action: 'start',
                skipRoomIds: [...state.skippedRooms]
            });
            handleData(data);
        } catch (error) {
            if (error.code === 'quick_play_busy') {
                message.textContent = 'Matching players…';
                window.setTimeout(beginSearch, 700);
            } else {
                title.textContent = 'Quick Play unavailable';
                message.textContent = error.message;
                note.textContent = error.code === 'insufficient_coins'
                    ? 'Earn at least 50 coins before starting Quick Play.'
                    : 'Your existing table and coins were not changed.';
                spinner.hidden = true;
            }
        } finally {
            state.busy = false;
        }
    }

    function retryAfterTerminal(request) {
        state.requestId = '';
        window.clearInterval(state.countdownTimer);
        state.countdownTimer = null;
        if (request.roomId) state.skippedRooms.add(request.roomId);
        showSearching(request.status === 'rejected'
            ? 'Opponent rejected. Finding another player…'
            : 'That table became unavailable. Finding another player…');
        window.setTimeout(beginSearch, 350);
    }

    function handleData(data) {
        state.data = data;
        const request = data.joinRequest || null;
        const room = data.room || null;
        if (data.created === true) state.createdRoom = true;

        if (request) {
            state.requestId = String(request.id || '');
            state.roomId = String(request.roomId || state.roomId || '');
            if (request.status === 'started' && request.gameId) {
                redirectToGame(request.gameId);
                return;
            }
            if (request.status === 'countdown') {
                showCountdown(request);
                schedulePoll(350);
                return;
            }
            if (request.role === 'joiner' && ['rejected', 'expired', 'failed', 'cancelled'].includes(request.status)) {
                if (request.status === 'cancelled') {
                    stop(false);
                    return;
                }
                retryAfterTerminal(request);
                return;
            }
            state.requestId = '';
            showWaiting(room || { entryCoins: request.entryCoins, baseMinutes: request.baseMinutes,
                moveTimeSeconds: request.moveTimeSeconds, incrementSeconds: request.incrementSeconds });
            schedulePoll(650);
            return;
        }

        if (room) {
            state.roomId = String(room.id || '');
            showWaiting(room);
            schedulePoll(650);
            return;
        }

        showSearching();
        schedulePoll(800);
    }

    async function poll() {
        if (!state.active || state.busy) return;
        state.busy = true;
        try {
            const query = state.requestId ? '?requestId=' + encodeURIComponent(state.requestId) : '';
            const data = await api('GET', null, query);
            handleData(data);
        } catch (error) {
            if (error.code === 'quick_request_not_found') {
                state.requestId = '';
                schedulePoll(350);
            } else {
                message.textContent = 'Connection interrupted. Reconnecting…';
                schedulePoll(1200);
            }
        } finally {
            state.busy = false;
        }
    }

    async function rejectOpponent() {
        if (!state.requestId || state.busy) return;
        state.busy = true;
        rejectButton.disabled = true;
        try {
            const data = await api('POST', { action: 'reject', requestId: state.requestId });
            handleData(data);
        } catch (error) {
            message.textContent = error.message;
            schedulePoll(500);
        } finally {
            state.busy = false;
            rejectButton.disabled = false;
        }
    }

    async function stop(closeCreatedRoom = true) {
        if (!state.active) return;
        const request = state.data?.joinRequest || null;
        const requestId = state.requestId;
        const roomId = state.roomId;
        const createdRoom = state.createdRoom;
        state.active = false;
        clearTimers();
        hideOverlay();
        state.requestId = '';
        state.roomId = '';
        state.createdRoom = false;
        state.data = null;
        state.skippedRooms.clear();
        cancelButton.disabled = false;

        try {
            if (requestId && request?.status === 'countdown') {
                const data = await api('POST', {
                    action: request.role === 'owner' ? 'reject' : 'cancel_request',
                    requestId
                });
                if (data.joinRequest?.status === 'started' && data.joinRequest.gameId) {
                    window.location.href = 'play-online.php?game=' + encodeURIComponent(data.joinRequest.gameId);
                }
            } else if (closeCreatedRoom && createdRoom && roomId) {
                await api('POST', { action: 'close_room', roomId });
            }
        } catch (error) {
            // Heartbeat expiry safely removes a room if the final close request is interrupted.
        }
    }

    async function start() {
        const player = currentPlayer();
        if (!player || String(player.accountType || 'guest') === 'guest') return;
        if (state.active) {
            openOverlay();
            return;
        }
        state.active = true;
        state.requestId = '';
        state.roomId = '';
        state.createdRoom = false;
        state.skippedRooms.clear();
        openOverlay();
        showSearching();
        await beginSearch();
    }

    document.addEventListener('click', event => {
        const action = event.target.closest('[data-table-mode="quick"]');
        const player = currentPlayer();
        if (!action || !player || String(player.accountType || 'guest') === 'guest') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        start();
    }, true);

    rejectButton.addEventListener('click', rejectOpponent);
    cancelButton.addEventListener('click', () => {
        const request = state.data?.joinRequest;
        if (request?.status === 'countdown' && request.role === 'owner') {
            rejectOpponent();
            return;
        }
        stop(true);
    });

    window.addEventListener('pagehide', () => {
        if (!state.active || !state.createdRoom || !state.roomId || !csrfToken()) return;
        fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken()
            },
            body: JSON.stringify({ action: 'close_room', roomId: state.roomId })
        }).catch(() => {});
    });

    window.NNQuickPlay = Object.freeze({ start, stop: () => stop(true) });

    function startFromUrlWhenReady() {
        const url = new URL(window.location.href);
        if (url.searchParams.get('quick') !== '1') return;
        url.searchParams.delete('quick');
        window.history.replaceState({}, '', url.pathname + (url.search ? url.search : '') + url.hash);

        const tryStart = () => {
            const player = currentPlayer();
            if (player && String(player.accountType || 'guest') !== 'guest') {
                start();
                return true;
            }
            return false;
        };
        if (tryStart()) return;
        const onSession = () => {
            if (tryStart()) window.removeEventListener('nn:player-session', onSession);
        };
        window.addEventListener('nn:player-session', onSession);
        window.setTimeout(() => window.removeEventListener('nn:player-session', onSession), 12000);
    }

    startFromUrlWhenReady();
})();

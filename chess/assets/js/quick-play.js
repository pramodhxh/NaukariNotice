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
        data: null,
        announcedRequestId: '',
        renderedBoardTheme: ''
    };

    const stylesheet = document.createElement('link');
    stylesheet.rel = 'stylesheet';
    stylesheet.href = 'assets/css/quick-play.css?v=20260804-3';
    stylesheet.dataset.nnQuickPlayStyle = '1';
    document.head.appendChild(stylesheet);

    const overlay = document.createElement('div');
    overlay.className = 'quick-play-overlay';
    overlay.id = 'quickPlayOverlay';
    overlay.hidden = true;
    overlay.innerHTML = `
        <section class="quick-play-screen" role="dialog" aria-modal="true" aria-labelledby="quickPlayTitle">
            <header class="quick-play-topbar">
                <button id="quickPlayBack" type="button" aria-label="Close Quick Play">←</button>
                <div class="quick-play-heading">
                    <strong>QUICK PLAY</strong>
                    <small id="quickPlayConnection">Public lobby</small>
                </div>
                <div class="quick-play-top-actions">
                    <span class="quick-play-viewers" aria-label="Spectators">◉ <b>0</b></span>
                    <button id="quickPlayBoardSettings" type="button" aria-label="Board settings">⚙</button>
                </div>
            </header>

            <main class="quick-play-main">
                <section class="quick-play-player-strip">
                    <div class="quick-play-player-card quick-play-me">
                        <span class="quick-play-online-dot"></span>
                        <div class="quick-play-avatar" id="quickPlayMeAvatar">YOU</div>
                        <div class="quick-play-player-copy">
                            <strong id="quickPlayMeName">You</strong>
                            <small id="quickPlayMeRating">Rating —</small>
                        </div>
                    </div>

                    <div class="quick-play-stake">
                        <strong id="quickPlayStake">100 coins</strong>
                        <b>VS</b>
                        <small id="quickPlayTime">10+0</small>
                    </div>

                    <div class="quick-play-player-card quick-play-opponent" id="quickPlayOpponentCard">
                        <span class="quick-play-online-dot" id="quickPlayOpponentDot"></span>
                        <div class="quick-play-avatar" id="quickPlayOpponentAvatar">?</div>
                        <div class="quick-play-player-copy">
                            <strong id="quickPlayOpponentName">Waiting…</strong>
                            <small id="quickPlayOpponentRating">Public table</small>
                        </div>
                    </div>
                </section>

                <div class="quick-play-toast" id="quickPlayToast" role="status" aria-live="polite" hidden></div>

                <div class="quick-play-captured quick-play-captured-top" aria-hidden="true"></div>

                <section class="royal-board-frame quick-play-board-frame">
                    <div class="board-coins"><span>♜</span><b>NN</b><span>♖</span></div>
                    <div class="chessboard quick-play-board" id="quickPlayBoard" role="grid" aria-label="Quick Play waiting board"></div>
                    <div class="quick-play-center-status" id="quickPlayCenterStatus">
                        <div class="quick-play-spinner" id="quickPlaySpinner" aria-hidden="true"><i></i><i></i><i></i></div>
                        <strong id="quickPlayTitle">Searching…</strong>
                        <small id="quickPlayMessage">Checking public tables</small>
                        <b class="quick-play-countdown" id="quickPlayCountdown" hidden>5</b>
                        <button class="quick-play-reject" id="quickPlayReject" type="button" hidden>Reject</button>
                    </div>
                </section>

                <div class="quick-play-captured quick-play-captured-bottom" aria-hidden="true"></div>

                <footer class="quick-play-footer">
                    <button class="quick-play-cancel" id="quickPlayCancel" type="button">Cancel</button>
                </footer>
            </main>
        </section>`;
    document.body.appendChild(overlay);

    const byId = id => document.getElementById(id);
    const title = byId('quickPlayTitle');
    const message = byId('quickPlayMessage');
    const spinner = byId('quickPlaySpinner');
    const countdown = byId('quickPlayCountdown');
    const rejectButton = byId('quickPlayReject');
    const cancelButton = byId('quickPlayCancel');
    const backButton = byId('quickPlayBack');
    const boardSettingsButton = byId('quickPlayBoardSettings');
    const toast = byId('quickPlayToast');
    const opponentCard = byId('quickPlayOpponentCard');
    const opponentDot = byId('quickPlayOpponentDot');

    const files = ['a','b','c','d','e','f','g','h'];
    const glyphs = {
        P:'♙', N:'♘', B:'♗', R:'♖', Q:'♕', K:'♔',
        p:'♟', n:'♞', b:'♝', r:'♜', q:'♛', k:'♚'
    };
    const startingRanks = ['rnbqkbnr','pppppppp','8','8','8','8','PPPPPPPP','RNBQKBNR'];
    const pieceRenderer = window.NNChessPieces || null;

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

    function renderWaitingBoard(force = false) {
        const board = byId('quickPlayBoard');
        const theme = String(document.body.dataset.boardTheme || 'royal-wooden-3d');
        if (!board || (!force && board.childElementCount === 64 && state.renderedBoardTheme === theme)) return;
        state.renderedBoardTheme = theme;
        board.replaceChildren();

        const expanded = startingRanks.map(rankText => {
            const pieces = [];
            for (const token of rankText) {
                if (/\d/.test(token)) {
                    for (let count = 0; count < Number(token); count += 1) pieces.push('');
                } else {
                    pieces.push(token);
                }
            }
            return pieces;
        });

        expanded.forEach((rankPieces, rankIndex) => {
            const rank = 8 - rankIndex;
            rankPieces.forEach((token, fileIndex) => {
                const squareName = files[fileIndex] + rank;
                const square = document.createElement('div');
                square.className = 'square ' + ((fileIndex + rank) % 2 === 0 ? 'dark' : 'light');
                square.dataset.square = squareName;
                square.setAttribute('role', 'gridcell');

                if (token) {
                    const visual = pieceRenderer?.create
                        ? pieceRenderer.create(token, { extraClass:'quick-play-piece' })
                        : (() => {
                            const piece = document.createElement('span');
                            const color = token === token.toUpperCase() ? 'white' : 'black';
                            piece.className = 'quick-play-piece ' + color;
                            piece.textContent = glyphs[token];
                            piece.setAttribute('aria-hidden', 'true');
                            return piece;
                        })();
                    square.appendChild(visual);
                }

                if (fileIndex === 0) {
                    const rankLabel = document.createElement('span');
                    rankLabel.className = 'coord rank';
                    rankLabel.textContent = String(rank);
                    square.appendChild(rankLabel);
                }
                if (rankIndex === 7) {
                    const fileLabel = document.createElement('span');
                    fileLabel.className = 'coord file';
                    fileLabel.textContent = files[fileIndex];
                    square.appendChild(fileLabel);
                }
                board.appendChild(square);
            });
        });
    }

    function renderMe() {
        const me = currentPlayer() || {};
        renderAvatar(byId('quickPlayMeAvatar'), me, 'YOU');
        byId('quickPlayMeName').textContent = me.displayName || 'You';
        byId('quickPlayMeRating').textContent = 'Rating ' + Number(me.rating || 1200);
    }

    function resetOpponent() {
        renderAvatar(byId('quickPlayOpponentAvatar'), null, '?');
        byId('quickPlayOpponentName').textContent = 'Waiting…';
        byId('quickPlayOpponentRating').textContent = 'Public table';
        opponentCard.classList.remove('has-opponent');
        opponentDot.classList.remove('online');
    }

    function renderOpponent(player) {
        renderAvatar(byId('quickPlayOpponentAvatar'), player, 'OPP');
        byId('quickPlayOpponentName').textContent = player?.displayName || 'Opponent';
        byId('quickPlayOpponentRating').textContent = 'Rating ' + Number(player?.rating || 1200);
        opponentCard.classList.add('has-opponent');
        opponentDot.classList.add('online');
    }

    function renderSettings(source) {
        const bet = Number(source?.entryCoins || 100);
        const duration = Number(source?.baseMinutes || 10);
        const increment = Number(source?.incrementSeconds || 0);
        byId('quickPlayStake').textContent = bet.toLocaleString('en-IN') + ' coins';
        byId('quickPlayTime').textContent = duration + '+' + increment;
    }

    function showToast(text) {
        if (!text) return;
        toast.textContent = text;
        toast.hidden = false;
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => {
            toast.hidden = true;
        }, 1800);
    }

    function setCenterStatus(label, detail = '', mode = 'searching') {
        title.textContent = label;
        message.textContent = detail;
        message.hidden = !detail;
        spinner.hidden = mode !== 'searching' && mode !== 'waiting';
        countdown.hidden = mode !== 'countdown' && mode !== 'starting';
        rejectButton.hidden = mode !== 'countdown' || state.data?.joinRequest?.role !== 'owner';
    }

    function openOverlay() {
        overlay.hidden = false;
        document.body.classList.add('quick-play-open');
        window.NNBoardPreference?.apply?.(window.NNBoardPreference?.get?.());
        const quickPlayThemeObserver = new MutationObserver(mutations => {
        if (!mutations.some(mutation => mutation.attributeName === 'data-board-theme')) return;
        renderWaitingBoard(true);
    });
    quickPlayThemeObserver.observe(document.body, { attributes:true, attributeFilter:['data-board-theme'] });

    renderWaitingBoard();
        renderMe();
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

    function showSearching(text = 'Checking public tables') {
        resetOpponent();
        setCenterStatus(state.skippedRooms.size ? 'Searching next player…' : 'Searching…', text, 'searching');
        cancelButton.textContent = 'Cancel';
        byId('quickPlayConnection').textContent = 'Public lobby';
    }

    function showWaiting(room) {
        resetOpponent();
        renderSettings(room);
        setCenterStatus('Waiting for opponent…', 'Public table open', 'waiting');
        cancelButton.textContent = state.createdRoom ? 'Close Table' : 'Stop';
        byId('quickPlayConnection').textContent = room?.lobby?.name || 'Public lobby';
    }

    function updateCountdown() {
        const request = state.data?.joinRequest;
        if (!request || request.status !== 'countdown') return;
        const endsAt = parseUtc(request.countdownEndsAt);
        const remaining = Number.isFinite(endsAt) ? Math.max(0, endsAt - Date.now()) : 0;
        const seconds = Math.max(0, Math.ceil(remaining / 1000));
        countdown.textContent = String(seconds);
        title.textContent = seconds > 0 ? `Match starts in ${seconds}` : 'Starting match…';
    }

    function showCountdown(request) {
        const opponent = request.opponent || {};
        renderOpponent(opponent);
        renderSettings(request);
        setCenterStatus('Match starts in 5', request.role === 'owner' ? 'Reject to skip' : 'Automatic accept', 'countdown');
        cancelButton.textContent = request.role === 'owner' ? 'Reject & Wait' : 'Cancel Match';
        byId('quickPlayConnection').textContent = 'Opponent found';

        const requestId = String(request.id || '');
        if (requestId && state.announcedRequestId !== requestId) {
            state.announcedRequestId = requestId;
            showToast((opponent.displayName || 'Opponent') + ' entered');
        }

        updateCountdown();
        window.clearInterval(state.countdownTimer);
        state.countdownTimer = window.setInterval(updateCountdown, 100);
    }

    function redirectToGame(gameId) {
        clearTimers();
        setCenterStatus('Starting match…', '', 'starting');
        countdown.textContent = 'GO';
        rejectButton.hidden = true;
        cancelButton.disabled = true;
        const boardTheme = String(
            window.NNBoardPreference?.get?.()
            || document.body.dataset.boardTheme
            || 'current-default'
        );
        const target = new URL('play-online.php', window.location.href);
        target.searchParams.set('game', String(gameId));
        target.searchParams.set('theme', boardTheme);
        window.setTimeout(() => {
            window.location.assign(target.href);
        }, 120);
    }

    async function ensureSession() {
        if (currentPlayer() && csrfToken()) return;
        await window.NNChessSession?.refresh?.();
    }

    async function beginSearch() {
        if (!state.active || state.busy) return;
        state.busy = true;
        showSearching(state.skippedRooms.size ? 'Finding another public table' : 'Checking public tables');
        try {
            await ensureSession();
            const data = await api('POST', {
                action: 'start',
                skipRoomIds: [...state.skippedRooms]
            });
            handleData(data);
        } catch (error) {
            if (error.code === 'quick_play_busy') {
                setCenterStatus('Matching players…', '', 'searching');
                window.setTimeout(beginSearch, 700);
            } else {
                setCenterStatus('Quick Play unavailable', error.message, 'error');
                spinner.hidden = true;
            }
        } finally {
            state.busy = false;
        }
    }

    function retryAfterTerminal(request) {
        state.requestId = '';
        state.announcedRequestId = '';
        window.clearInterval(state.countdownTimer);
        state.countdownTimer = null;
        if (request.roomId) state.skippedRooms.add(request.roomId);
        showSearching(request.status === 'rejected' ? 'Opponent rejected' : 'Table unavailable');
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
                schedulePoll(300);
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
            showWaiting(room || {
                entryCoins: request.entryCoins,
                baseMinutes: request.baseMinutes,
                incrementSeconds: request.incrementSeconds
            });
            schedulePoll(550);
            return;
        }

        if (room) {
            state.roomId = String(room.id || '');
            showWaiting(room);
            schedulePoll(550);
            return;
        }

        showSearching();
        schedulePoll(700);
    }

    async function poll() {
        if (!state.active || state.busy || document.visibilityState !== 'visible') return;
        state.busy = true;
        try {
            const query = state.requestId ? '?requestId=' + encodeURIComponent(state.requestId) : '';
            const data = await api('GET', null, query);
            handleData(data);
        } catch (error) {
            if (error.code === 'quick_request_not_found') {
                state.requestId = '';
                schedulePoll(300);
            } else {
                setCenterStatus('Reconnecting…', '', 'searching');
                schedulePoll(900);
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
            state.announcedRequestId = '';
            handleData(data);
        } catch (error) {
            setCenterStatus('Could not reject', error.message, 'error');
            schedulePoll(400);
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
        state.announcedRequestId = '';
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
            // Heartbeat expiry safely removes the room if the final close request is interrupted.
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
        state.announcedRequestId = '';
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
    backButton.addEventListener('click', () => stop(true));
    boardSettingsButton.addEventListener('click', () => {
        const existing = [...document.querySelectorAll('[data-board-settings]')]
            .find(button => button !== boardSettingsButton);
        existing?.click();
    });

    document.addEventListener('visibilitychange', () => {
        if (!state.active) return;
        window.clearTimeout(state.pollTimer);
        if (document.visibilityState === 'visible') schedulePoll(50);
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
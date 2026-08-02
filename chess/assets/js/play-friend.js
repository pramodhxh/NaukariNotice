(() => {
    'use strict';

    const endpoints = {
        tables: 'api/v1/friend-tables.php',
        table: 'api/v1/friend-table.php',
        invites: 'api/v1/friend-table-invites.php'
    };

    const options = {
        entryCoins: [0, 50, 100, 250, 500, 1000, 2500, 5000, 10000, 25000, 50000, 100000, 250000, 500000, 1000000, 2500000, 5000000, 10000000, 25000000, 50000000, 100000000, 250000000, 500000000, 1000000000],
        baseMinutes: [1, 3, 5, 10, 15, 30, 60],
        moveTimeSeconds: [0, 30, 60, 90, 120],
        incrementSeconds: [0, 1, 2, 3, 5, 10]
    };

    const state = {
        player: null,
        visibility: 'public',
        settings: {
            entryCoins: 250,
            baseMinutes: 10,
            moveTimeSeconds: 90,
            incrementSeconds: 0,
            allowChat: true,
            allowVisitors: true
        },
        lobbies: [],
        activeLobby: '',
        rooms: [],
        ownRoom: null,
        selectedPrivateRoomId: '',
        joinRequest: null,
        countdownTimer: null,
        countdownPoll: null,
        ownerPoll: null,
        lobbyPoll: null,
        invitePoll: null,
        busy: false
    };

    const byId = id => document.getElementById(id);
    const builder = byId('friendBuilder');
    const lobbyPicker = byId('lobbyPicker');
    const activeLobby = byId('activeLobby');
    const toast = byId('friendToast');

    function csrfToken() {
        return String(window.NNChessSession?.getCsrfToken?.() || '');
    }

    function errorMessage(payload, fallback = 'Something went wrong. Please try again.') {
        return String(payload?.error?.message || fallback);
    }

    async function api(url, method = 'GET', body = null) {
        const headers = { Accept: 'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfToken();
        }
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            cache: 'no-store',
            headers,
            body: body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const error = new Error(errorMessage(payload));
            error.code = String(payload?.error?.code || 'request_failed');
            error.details = payload?.error?.details || {};
            throw error;
        }
        return payload.data || {};
    }

    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('show');
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => toast.classList.remove('show'), 2600);
    }

    function setBusy(button, busy, label = '') {
        if (!button) return;
        if (busy) {
            button.dataset.originalLabel = button.textContent;
            button.textContent = label || 'Please wait…';
            button.disabled = true;
        } else {
            button.textContent = button.dataset.originalLabel || button.textContent;
            button.disabled = false;
        }
    }

    function initials(name) {
        const pieces = String(name || 'Player').trim().split(/\s+/).filter(Boolean);
        if (!pieces.length) return 'P';
        return (pieces.length > 1 ? pieces[0][0] + pieces[pieces.length - 1][0] : pieces[0][0]).toUpperCase();
    }

    function renderAvatar(container, player, fallback = 'P') {
        if (!container) return;
        container.replaceChildren();
        const avatarUrl = String(player?.avatarUrl || '');
        if (avatarUrl) {
            const image = document.createElement('img');
            image.src = avatarUrl;
            image.alt = '';
            image.referrerPolicy = 'no-referrer';
            container.appendChild(image);
            return;
        }
        const span = document.createElement('span');
        span.textContent = player ? initials(player.displayName) : fallback;
        container.appendChild(span);
    }

    function updatePlayer(player) {
        state.player = player;
        byId('friendCoinBalance').textContent = Number(player?.coinBalance || 0).toLocaleString('en-IN');
    }

    function selectTab(tabName) {
        document.querySelectorAll('[data-tab]').forEach(button => {
            const active = button.dataset.tab === tabName;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        byId('createPanel').hidden = tabName !== 'create';
        byId('enterPanel').hidden = tabName !== 'enter';
    }

    function selectVisibility(visibility) {
        state.visibility = visibility === 'private' ? 'private' : 'public';
        document.querySelectorAll('[data-visibility]').forEach(button => {
            button.classList.toggle('active', button.dataset.visibility === state.visibility);
        });
    }

    function settingLabel(key, value) {
        if (key === 'entryCoins') return Number(value).toLocaleString('en-IN');
        if (key === 'baseMinutes') return value + ' min';
        if (key === 'moveTimeSeconds') return value === 0 ? 'Off' : value + ' sec';
        return value + ' sec';
    }

    function renderSettings() {
        Object.keys(options).forEach(key => {
            const output = byId(key + 'Value');
            if (output) output.textContent = settingLabel(key, state.settings[key]);
        });
    }

    function stepSetting(key, direction) {
        const values = options[key];
        if (!values) return;
        const currentIndex = Math.max(0, values.indexOf(state.settings[key]));
        const nextIndex = Math.max(0, Math.min(values.length - 1, currentIndex + direction));
        state.settings[key] = values[nextIndex];
        renderSettings();
    }

    function showView(name) {
        builder.hidden = name !== 'builder';
        lobbyPicker.hidden = name !== 'picker';
        activeLobby.hidden = name !== 'lobby';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function openModal(id) {
        const modal = byId(id);
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeModal(id) {
        const modal = byId(id);
        if (!modal) return;
        modal.hidden = true;
        if (![...document.querySelectorAll('.friend-modal')].some(item => !item.hidden)) {
            document.body.style.overflow = '';
        }
    }

    async function loadLobbies() {
        const data = await api(endpoints.tables);
        state.lobbies = Array.isArray(data.lobbies) ? data.lobbies : [];
        renderLobbies();
        return state.lobbies;
    }

    function renderLobbies() {
        const grid = byId('lobbyGrid');
        if (!grid) return;
        grid.replaceChildren();
        state.lobbies.forEach(lobby => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'lobby-button';
            button.dataset.lobby = lobby.key;
            button.innerHTML = '<span></span><strong></strong><small></small>';
            button.querySelector('span').textContent = lobby.icon || '♟️';
            button.querySelector('strong').textContent = lobby.name;
            button.querySelector('small').textContent = Number(lobby.openTables || 0)
                + ' open tables · ' + Number(lobby.waitingPlayers || 0) + ' waiting';
            button.addEventListener('click', () => createTable(lobby.key));
            grid.appendChild(button);
        });
    }

    async function chooseLobby() {
        state.settings.allowChat = byId('allowChat').checked;
        state.settings.allowVisitors = byId('allowVisitors').checked;
        showView('picker');
        try {
            await loadLobbies();
        } catch (error) {
            showToast(error.message);
            showView('builder');
        }
    }

    async function createTable(lobbyKey) {
        if (state.busy) return;
        state.busy = true;
        const lobbyButton = document.querySelector('[data-lobby="' + CSS.escape(lobbyKey) + '"]');
        setBusy(lobbyButton, true, 'Creating…');
        try {
            const data = await api(endpoints.tables, 'POST', {
                visibility: state.visibility,
                lobby: lobbyKey,
                ...state.settings
            });
            state.ownRoom = data.room || null;
            state.activeLobby = lobbyKey;
            showView('lobby');
            await loadLobby();
            startLobbyPolling();
            showToast(state.visibility === 'private'
                ? 'Private table created. Share the 6-digit code.'
                : 'Public table created. Anyone in this lobby can join.');
        } catch (error) {
            if (error.code === 'waiting_table_exists' && error.details?.roomId) {
                state.activeLobby = lobbyKey;
                showView('lobby');
                await loadLobby().catch(() => {});
                showToast('Your existing waiting table is open.');
            } else {
                showToast(error.message);
            }
        } finally {
            state.busy = false;
            setBusy(lobbyButton, false);
        }
    }

    async function loadLobby() {
        if (!state.activeLobby) return;
        const data = await api(endpoints.tables + '?lobby=' + encodeURIComponent(state.activeLobby) + '&limit=100');
        state.lobbies = Array.isArray(data.lobbies) ? data.lobbies : state.lobbies;
        state.rooms = Array.isArray(data.rooms) ? data.rooms : [];
        state.ownRoom = state.rooms.find(room => room.isMine) || state.ownRoom;
        renderActiveLobby();
    }

    function roomSettings(room) {
        const move = Number(room.moveTimeSeconds) === 0 ? 'Move off' : Number(room.moveTimeSeconds) + 's move';
        return Number(room.entryCoins).toLocaleString('en-IN') + ' coins · '
            + room.baseMinutes + ' min · ' + move + ' · +' + room.incrementSeconds + 's';
    }

    function renderActiveLobby() {
        const lobby = state.lobbies.find(item => item.key === state.activeLobby);
        byId('activeLobbyName').textContent = (lobby?.icon || '♟️') + ' ' + (lobby?.name || 'Lobby');
        byId('activeLobbyMeta').textContent = Number(lobby?.openTables || state.rooms.length) + ' open tables';
        renderOwnerTable();
        renderTableList();
    }

    function renderOwnerTable() {
        const card = byId('ownerTableCard');
        const room = state.ownRoom;
        if (!card || !room || room.status !== 'waiting') {
            if (card) card.hidden = true;
            return;
        }
        card.hidden = false;
        const badge = byId('ownerVisibilityBadge');
        badge.textContent = room.isPrivate ? 'PRIVATE' : 'PUBLIC';
        badge.classList.toggle('private', room.isPrivate);
        byId('ownerTableTitle').textContent = room.name || 'Your table';
        byId('ownerTableSettings').textContent = roomSettings(room)
            + ' · Chat ' + (room.allowChat ? 'on' : 'off')
            + ' · Visitors ' + (room.allowVisitors ? 'on' : 'off');

        const privateBox = byId('privateCodeBox');
        const copyButton = byId('copyTableCode');
        if (room.isPrivate) {
            privateBox.hidden = false;
            copyButton.hidden = false;
            byId('ownerTableCode').textContent = room.tableCode || '------';
        } else {
            privateBox.hidden = true;
            copyButton.hidden = true;
        }
    }

    function createTableCard(room) {
        const card = document.createElement('article');
        card.className = 'table-card';
        card.dataset.visibility = room.visibility;

        const owner = document.createElement('div');
        owner.className = 'table-card-owner';
        const avatar = document.createElement('div');
        avatar.className = 'table-avatar';
        renderAvatar(avatar, room.owner);
        const copy = document.createElement('div');
        const name = document.createElement('h3');
        name.textContent = room.owner?.displayName || 'Player';
        const rating = document.createElement('p');
        rating.textContent = 'Rating ' + Number(room.owner?.rating || 1200);
        const meta = document.createElement('div');
        meta.className = 'table-card-meta';
        [
            room.isPrivate ? '🔒 Private' : '🌐 Public',
            Number(room.entryCoins).toLocaleString('en-IN') + ' coins',
            room.baseMinutes + ' min',
            room.allowChat ? 'Chat on' : 'Chat off',
            room.allowVisitors ? 'Visitors on' : 'Visitors off'
        ].forEach(value => {
            const chip = document.createElement('span');
            chip.textContent = value;
            meta.appendChild(chip);
        });
        copy.append(name, rating, meta);
        owner.append(avatar, copy);

        const join = document.createElement('button');
        join.type = 'button';
        join.textContent = room.isPrivate ? 'Enter code' : 'Join';
        join.addEventListener('click', () => {
            if (room.isPrivate) {
                state.selectedPrivateRoomId = room.id;
                byId('privateJoinCode').value = '';
                openModal('privateJoinModal');
                byId('privateJoinCode').focus();
            } else {
                joinTable(room.id, '');
            }
        });
        card.append(owner, join);
        return card;
    }

    function renderTableList() {
        const list = byId('tableList');
        if (!list) return;
        list.replaceChildren();
        const filter = byId('tableFilter').value;
        const rooms = state.rooms.filter(room => !room.isMine && (filter === 'all' || room.visibility === filter));
        byId('openTableCount').textContent = rooms.length + ' waiting';
        if (!rooms.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            empty.textContent = 'No other waiting tables match this filter yet.';
            list.appendChild(empty);
            return;
        }
        rooms.forEach(room => list.appendChild(createTableCard(room)));
    }

    async function joinTable(roomId = '', tableCode = '') {
        if (state.busy || state.joinRequest) return;
        state.busy = true;
        closeModal('privateJoinModal');
        try {
            const data = await api(endpoints.table, 'POST', {
                action: 'join',
                roomId,
                tableCode
            });
            if (data.room?.lobby?.key) {
                state.activeLobby = data.room.lobby.key;
            }
            beginCountdown(data.joinRequest);
        } catch (error) {
            showToast(error.message);
            if (state.activeLobby) loadLobby().catch(() => {});
        } finally {
            state.busy = false;
        }
    }

    function parseUtc(value) {
        const normalized = String(value || '').trim().replace(' ', 'T');
        if (!normalized) return NaN;
        return Date.parse(normalized.endsWith('Z') ? normalized : normalized + 'Z');
    }

    function beginCountdown(joinRequest) {
        if (!joinRequest?.id) return;
        state.joinRequest = joinRequest;
        const opponent = joinRequest.opponent || {};
        byId('countdownOpponent').textContent = (opponent.displayName || 'Opponent')
            + ' · Rating ' + Number(opponent.rating || 1200);
        renderAvatar(byId('countdownMeAvatar'), state.player, 'YOU');
        renderAvatar(byId('countdownOpponentAvatar'), opponent, 'OPP');
        openModal('countdownModal');
        updateCountdownNumber();
        window.clearInterval(state.countdownTimer);
        state.countdownTimer = window.setInterval(updateCountdownNumber, 100);
        window.clearInterval(state.countdownPoll);
        state.countdownPoll = window.setInterval(pollCountdown, 450);
    }

    function updateCountdownNumber() {
        if (!state.joinRequest) return;
        const end = parseUtc(state.joinRequest.countdownEndsAt);
        const remaining = Number.isFinite(end) ? Math.max(0, end - Date.now()) : 0;
        byId('countdownNumber').textContent = String(Math.max(0, Math.ceil(remaining / 1000)));
    }

    async function pollCountdown() {
        const requestId = state.joinRequest?.id;
        if (!requestId || pollCountdown.busy) return;
        pollCountdown.busy = true;
        try {
            const data = await api(endpoints.table + '?requestId=' + encodeURIComponent(requestId));
            const request = data.joinRequest;
            if (!request) {
                finishCountdown('The countdown was cancelled.');
                return;
            }
            state.joinRequest = request;
            if (request.status === 'started' && request.gameId) {
                stopCountdownTimers();
                byId('countdownNumber').textContent = 'GO';
                window.setTimeout(() => {
                    window.location.href = 'play-online.php?game=' + encodeURIComponent(request.gameId);
                }, 280);
                return;
            }
            if (['cancelled', 'rejected', 'expired', 'failed'].includes(request.status)) {
                const message = request.status === 'rejected'
                    ? 'The table owner rejected this match.'
                    : request.status === 'cancelled'
                        ? 'The joining player went back.'
                        : request.status === 'failed'
                            ? 'The match could not start. The table is waiting again.'
                            : 'The match countdown expired.';
                finishCountdown(message);
            }
        } catch (error) {
            if (error.code !== 'rate_limited') {
                finishCountdown(error.message);
            }
        } finally {
            pollCountdown.busy = false;
        }
    }

    function stopCountdownTimers() {
        window.clearInterval(state.countdownTimer);
        window.clearInterval(state.countdownPoll);
        state.countdownTimer = null;
        state.countdownPoll = null;
    }

    function finishCountdown(message) {
        stopCountdownTimers();
        state.joinRequest = null;
        closeModal('countdownModal');
        if (message) showToast(message);
        if (state.activeLobby) loadLobby().catch(() => {});
    }

    async function cancelCountdown(action) {
        const requestId = state.joinRequest?.id;
        if (!requestId || cancelCountdown.busy) return;
        cancelCountdown.busy = true;
        try {
            await api(endpoints.table, 'POST', { action, requestId });
            finishCountdown(action === 'reject' ? 'Match rejected.' : 'You went back to the lobby.');
        } catch (error) {
            showToast(error.message);
        } finally {
            cancelCountdown.busy = false;
        }
    }

    async function pollOwnerTable() {
        if (!state.ownRoom?.id || state.joinRequest || pollOwnerTable.busy) return;
        pollOwnerTable.busy = true;
        try {
            const data = await api(endpoints.table + '?roomId=' + encodeURIComponent(state.ownRoom.id));
            if (data.room) state.ownRoom = data.room;
            if (data.joinRequest?.status === 'countdown') {
                beginCountdown(data.joinRequest);
            } else if (data.joinRequest?.status === 'started' && data.joinRequest.gameId) {
                window.location.href = 'play-online.php?game=' + encodeURIComponent(data.joinRequest.gameId);
            }
        } catch (error) {
            if (error.code === 'room_not_found') {
                state.ownRoom = null;
            }
        } finally {
            pollOwnerTable.busy = false;
        }
    }

    function startLobbyPolling() {
        window.clearInterval(state.ownerPoll);
        window.clearInterval(state.lobbyPoll);
        state.ownerPoll = window.setInterval(pollOwnerTable, 650);
        state.lobbyPoll = window.setInterval(() => {
            if (!state.joinRequest && state.activeLobby) loadLobby().catch(() => {});
        }, 4000);
    }

    async function closeOwnTable() {
        if (!state.ownRoom?.id || state.busy) return;
        if (!window.confirm('Close this table? Players will no longer be able to join it.')) return;
        state.busy = true;
        try {
            await api(endpoints.table, 'POST', { action: 'close', roomId: state.ownRoom.id });
            state.ownRoom = null;
            state.activeLobby = '';
            window.clearInterval(state.ownerPoll);
            window.clearInterval(state.lobbyPoll);
            showView('builder');
            showToast('Table closed.');
        } catch (error) {
            showToast(error.message);
        } finally {
            state.busy = false;
        }
    }

    async function copyTableCode() {
        const code = String(state.ownRoom?.tableCode || '');
        if (!code) return;
        try {
            await navigator.clipboard.writeText(code);
            showToast('Table code ' + code + ' copied.');
        } catch (error) {
            showToast('Table code: ' + code);
        }
    }

    async function loadFriendInvites(openFriendModal = false) {
        try {
            const data = await api(endpoints.invites);
            renderIncomingInvites(Array.isArray(data.invites) ? data.invites : []);
            if (openFriendModal) {
                renderFriends(Array.isArray(data.friends) ? data.friends : []);
                openModal('friendInviteModal');
            }
        } catch (error) {
            if (openFriendModal) showToast(error.message);
        }
    }

    function renderFriends(friends) {
        const list = byId('friendList');
        list.replaceChildren();
        if (!friends.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            empty.textContent = 'No accepted in-game friends yet. Add friends first, then invite them directly from here.';
            list.appendChild(empty);
            return;
        }
        friends.forEach(friend => {
            const row = document.createElement('div');
            row.className = 'friend-row';
            const avatar = document.createElement('div');
            avatar.className = 'table-avatar';
            renderAvatar(avatar, friend);
            const copy = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = friend.displayName;
            const meta = document.createElement('small');
            meta.innerHTML = '<span class="' + (friend.isOnline ? 'online-dot' : '') + '">'
                + (friend.isOnline ? '● Online' : '○ Offline') + '</span> · Rating ' + Number(friend.rating || 1200);
            copy.append(name, meta);
            const invite = document.createElement('button');
            invite.type = 'button';
            invite.textContent = 'Invite';
            invite.addEventListener('click', () => sendFriendInvite(friend.id, invite));
            row.append(avatar, copy, invite);
            list.appendChild(row);
        });
    }

    async function sendFriendInvite(friendId, button) {
        if (!state.ownRoom?.id) {
            showToast('Create a table before inviting a friend.');
            return;
        }
        setBusy(button, true, 'Sending…');
        try {
            await api(endpoints.invites, 'POST', { roomId: state.ownRoom.id, friendId });
            button.textContent = 'Sent';
            showToast('Table invitation sent inside the game.');
        } catch (error) {
            showToast(error.message);
            setBusy(button, false);
        }
    }

    function renderIncomingInvites(invites) {
        const container = byId('incomingInvites');
        container.replaceChildren();
        if (!invites.length) {
            container.hidden = true;
            return;
        }
        container.hidden = false;
        invites.slice(0, 3).forEach(invite => {
            const notice = document.createElement('article');
            notice.className = 'invite-notice';
            const room = invite.room || {};
            const title = document.createElement('strong');
            title.textContent = (room.owner?.displayName || 'A friend') + ' invited you';
            const detail = document.createElement('small');
            detail.textContent = (room.lobby?.name || 'Lobby') + ' · ' + roomSettings(room);
            const open = document.createElement('button');
            open.type = 'button';
            open.textContent = room.isPrivate ? 'Enter private table' : 'Join public table';
            open.addEventListener('click', () => joinTable(room.id, room.tableCode || ''));
            notice.append(title, detail, open);
            container.appendChild(notice);
        });
    }

    async function bootstrap() {
        if (!state.player) return;
        if (String(state.player.accountType || 'guest') === 'guest') {
            showToast('Connect Google or Facebook from the main lobby before playing with a friend.');
            window.setTimeout(() => { window.location.href = 'index.php'; }, 1700);
            return;
        }
        renderSettings();
        await Promise.allSettled([loadLobbies(), loadFriendInvites(false)]);
        window.clearInterval(state.invitePoll);
        state.invitePoll = window.setInterval(() => loadFriendInvites(false), 7000);
    }

    document.querySelectorAll('[data-tab]').forEach(button => {
        button.addEventListener('click', () => selectTab(button.dataset.tab));
    });
    document.querySelectorAll('[data-visibility]').forEach(button => {
        button.addEventListener('click', () => selectVisibility(button.dataset.visibility));
    });
    document.querySelectorAll('[data-setting]').forEach(stepper => {
        stepper.querySelectorAll('[data-direction]').forEach(button => {
            button.addEventListener('click', () => stepSetting(stepper.dataset.setting, Number(button.dataset.direction)));
        });
    });
    document.querySelectorAll('[data-dismiss]').forEach(control => {
        control.addEventListener('click', () => closeModal(control.dataset.dismiss));
    });

    byId('chooseLobbyButton').addEventListener('click', chooseLobby);
    byId('backToSettings').addEventListener('click', () => showView('builder'));
    byId('leaveLobbyView').addEventListener('click', () => {
        if (state.ownRoom?.status === 'waiting') {
            showToast('Close your waiting table before leaving this lobby.');
            return;
        }
        showView('builder');
    });
    byId('refreshLobbyButton').addEventListener('click', () => loadLobby().catch(error => showToast(error.message)));
    byId('tableFilter').addEventListener('change', renderTableList);
    byId('closeTableButton').addEventListener('click', closeOwnTable);
    byId('copyTableCode').addEventListener('click', copyTableCode);
    byId('inviteFriendButton').addEventListener('click', () => loadFriendInvites(true));

    byId('privateJoinButton').addEventListener('click', () => {
        const code = byId('privateJoinCode').value.replace(/\D/g, '').slice(0, 6);
        if (code.length !== 6) {
            showToast('Enter the complete 6-digit table code.');
            return;
        }
        joinTable(state.selectedPrivateRoomId, code);
    });
    byId('enterTableButton').addEventListener('click', () => {
        const code = byId('globalTableCode').value.replace(/\D/g, '').slice(0, 6);
        if (code.length !== 6) {
            showToast('Enter the complete 6-digit table code.');
            return;
        }
        joinTable('', code);
    });
    ['privateJoinCode', 'globalTableCode'].forEach(id => {
        byId(id).addEventListener('input', event => {
            event.target.value = event.target.value.replace(/\D/g, '').slice(0, 6);
        });
    });
    byId('countdownBackButton').addEventListener('click', () => cancelCountdown('back'));
    byId('countdownRejectButton').addEventListener('click', () => cancelCountdown('reject'));

    window.addEventListener('nn:player-session', event => {
        if (event.detail?.player) {
            updatePlayer(event.detail.player);
            bootstrap().catch(error => showToast(error.message));
        }
    });

    if (window.NNChessSession?.getPlayer?.()) {
        updatePlayer(window.NNChessSession.getPlayer());
        bootstrap().catch(error => showToast(error.message));
    }
})();

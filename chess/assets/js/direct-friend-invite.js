(() => {
    'use strict';
    if (window.NNDirectFriendInvite) return;

    const tablesEndpoint = 'api/v1/friend-tables.php';
    const tableEndpoint = 'api/v1/friend-table.php';
    const invitesEndpoint = 'api/v1/friend-table-invites.php';
    const params = new URLSearchParams(window.location.search);
    let targetId = String(params.get('friend') || '').trim();
    const joinRoomId = String(params.get('joinRoom') || '').trim();
    const joinCode = String(params.get('code') || '').replace(/\D/g,'').slice(0,6);
    try { targetId = targetId || String(sessionStorage.getItem('nn_friend_invite_target') || '').trim(); } catch (e) {}
    let busy = false;
    let sent = false;
    let joined = false;
    let timer = 0;

    function csrf() { return String(window.NNChessSession?.getCsrfToken?.() || ''); }
    async function ensureSession() {
        if (csrf() && window.NNChessSession?.getPlayer?.()) return;
        await window.NNChessSession?.refresh?.().catch(() => {});
    }
    async function api(url, method = 'GET', body = null) {
        if (body !== null) await ensureSession();
        const headers = { Accept:'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrf();
        }
        const response = await fetch(url, {
            method, credentials:'same-origin', cache:'no-store', headers,
            body: body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const error = new Error(payload?.error?.message || 'Friend invitation is unavailable.');
            error.code = String(payload?.error?.code || 'request_failed');
            throw error;
        }
        return payload.data || {};
    }

    function toast(message) {
        const box = document.getElementById('friendToast');
        if (!box) return;
        box.textContent = message;
        box.classList.add('show');
        window.clearTimeout(toast.timer);
        toast.timer = window.setTimeout(() => box.classList.remove('show'), 3200);
    }

    function addTargetNotice() {
        if (!targetId || document.getElementById('nn-direct-friend-note')) return;
        const host = document.getElementById('friendBuilder') || document.querySelector('main') || document.body;
        const note = document.createElement('div');
        note.id = 'nn-direct-friend-note';
        note.setAttribute('role','status');
        note.style.cssText = 'margin:8px auto;padding:9px 12px;max-width:520px;border:1px solid #8a6738;border-radius:6px;background:#30271d;color:#e5c38a;text-align:center;font-size:13px';
        note.textContent = 'Friend selected. Choose your match settings and lobby; the invitation will be sent automatically after your table is created.';
        host.prepend(note);
    }

    async function findOwnWaitingRoom() {
        const summary = await api(tablesEndpoint);
        const lobbies = Array.isArray(summary.lobbies) ? summary.lobbies : [];
        for (const lobby of lobbies) {
            const key = String(lobby?.key || '');
            if (!key) continue;
            const data = await api(tablesEndpoint + '?lobby=' + encodeURIComponent(key) + '&limit=100');
            const own = (Array.isArray(data.rooms) ? data.rooms : []).find(room => room?.isMine && room?.status === 'waiting');
            if (own?.id) return own;
        }
        return null;
    }

    async function trySend() {
        if (!targetId || sent || busy || document.visibilityState === 'hidden') return;
        busy = true;
        try {
            const room = await findOwnWaitingRoom();
            if (!room?.id) return;
            await api(invitesEndpoint, 'POST', { roomId:String(room.id), friendId:targetId });
            sent = true;
            try { sessionStorage.removeItem('nn_friend_invite_target'); } catch (e) {}
            params.delete('friend');
            const clean = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
            window.history.replaceState({}, '', clean);
            document.getElementById('nn-direct-friend-note')?.remove();
            toast('Friend invitation sent. Waiting for your friend to join.');
            window.dispatchEvent(new CustomEvent('nn:direct-friend-invite-sent', { detail:{ friendId:targetId, roomId:String(room.id) } }));
        } catch (error) {
            if (!['rate_limited','table_not_waiting'].includes(error.code)) toast(error.message);
        } finally {
            busy = false;
        }
    }

    async function tryJoin() {
        if (!joinRoomId || joined || busy || document.visibilityState === 'hidden') return;
        busy = true;
        try {
            const data = await api(tableEndpoint, 'POST', { action:'join', roomId:joinRoomId, tableCode:joinCode });
            joined = true;
            params.delete('joinRoom'); params.delete('code');
            const clean = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
            window.history.replaceState({}, '', clean);
            const request = data.joinRequest || {};
            if (request.id) {
                toast('Invite accepted. Starting match countdown…');
                window.setTimeout(() => {
                    const modal = document.getElementById('countdownModal');
                    if (!modal || modal.hidden) window.location.reload();
                }, 700);
            }
        } catch (error) {
            if (!['rate_limited'].includes(error.code)) toast(error.message);
        } finally {
            busy = false;
        }
    }

    function start() {
        if (targetId) addTargetNotice();
        window.clearInterval(timer);
        timer = window.setInterval(() => {
            if (joinRoomId && !joined) void tryJoin();
            else if (targetId && !sent) void trySend();
        }, 1200);
        if (joinRoomId) void tryJoin();
        else if (targetId) void trySend();
    }

    window.addEventListener('nn:player-session', event => { if (event.detail?.player) start(); });
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') start(); });
    start();

    window.NNDirectFriendInvite = Object.freeze({ trySend, tryJoin, getTarget:() => targetId });
})();

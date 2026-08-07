(() => {
    'use strict';
    if (window.NNFriendInviteNotifier) return;

    const endpoint = 'api/v1/friend-table-invites.php';
    let lastInviteId = '';
    let timer = 0;
    let card = null;

    async function load() {
        if (document.visibilityState === 'hidden') return;
        try {
            const response = await fetch(endpoint + '?_notify=' + Date.now(), {
                credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload?.ok) return;
            const invites = Array.isArray(payload.data?.invites) ? payload.data.invites : [];
            const invite = invites[0];
            if (!invite?.id || String(invite.id) === lastInviteId) return;
            lastInviteId = String(invite.id);
            show(invite);
        } catch (e) {}
    }

    function show(invite) {
        card?.remove();
        const room = invite.room || {};
        card = document.createElement('div');
        card.setAttribute('role','alert');
        card.style.cssText = 'position:fixed;z-index:10160;right:10px;top:68px;width:min(340px,calc(100vw - 20px));padding:11px;border:1px solid #8a6738;border-radius:8px;background:#29231c;color:#ead7b5;box-shadow:0 12px 32px rgba(0,0,0,.55);font-family:inherit';
        const title = document.createElement('strong');
        title.style.cssText = 'display:block;color:#e6b65f;margin-bottom:4px';
        title.textContent = (room.owner?.displayName || 'A friend') + ' invited you to play';
        const detail = document.createElement('small');
        detail.style.cssText = 'display:block;color:#bda98a;margin-bottom:9px';
        detail.textContent = (room.lobby?.name || 'Chess lobby') + ' · ' + Number(room.entryCoins || 0).toLocaleString('en-IN') + ' coins · ' + Number(room.baseMinutes || 10) + ' min';
        const actions = document.createElement('div'); actions.style.cssText='display:flex;gap:7px;justify-content:flex-end';
        const later = document.createElement('button'); later.type='button'; later.textContent='Later';
        const join = document.createElement('button'); join.type='button'; join.textContent='Join';
        [later,join].forEach(b => { b.style.cssText='min-height:31px;padding:0 12px;border:1px solid #76582f;border-radius:5px;background:#332b22;color:#e5cfaa'; });
        join.style.background='#9b682f'; join.style.color='#21160d';
        later.addEventListener('click',()=>card?.remove());
        join.addEventListener('click',()=>{
            const p = new URLSearchParams({ joinRoom:String(room.id || '') });
            if (room.tableCode) p.set('code', String(room.tableCode));
            window.location.href = 'play-friend.php?' + p.toString();
        });
        actions.append(later,join); card.append(title,detail,actions); document.body.appendChild(card);
    }

    window.addEventListener('nn:player-session', event => { if (event.detail?.player) void load(); });
    document.addEventListener('visibilitychange',()=>{ if(document.visibilityState==='visible') void load(); });
    timer = window.setInterval(load, 7000);
    window.setTimeout(load, 900);

    window.NNFriendInviteNotifier = Object.freeze({ refresh:load });
})();

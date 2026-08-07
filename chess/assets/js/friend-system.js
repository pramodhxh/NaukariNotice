(() => {
    'use strict';
    if (window.NNFriendSystem) return;

    const endpoint = 'api/v1/friends.php';
    let overlay = null;
    let data = { friends:[], incoming:[], outgoing:[], pendingCount:0 };
    let pollTimer = 0;

    const esc = value => String(value ?? '');
    const initials = name => {
        const parts = String(name || 'Player').trim().split(/\s+/).filter(Boolean);
        return (parts.length > 1 ? parts[0][0] + parts.at(-1)[0] : parts[0]?.[0] || 'P').toUpperCase();
    };

    function ensureButton() {
        let button = document.querySelector('[data-nn-friends-button]');
        if (button) return button;
        const host = document.querySelector('.top-actions') || document.querySelector('.kingdom-topbar') || document.body;
        button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', 'Friends');
        button.dataset.nnFriendsButton = '1';
        button.innerHTML = '<span aria-hidden="true">👥</span><b data-nn-friends-badge hidden>0</b>';
        host.appendChild(button);
        return button;
    }

    function styles() {
        if (document.getElementById('nnFriendSystemStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnFriendSystemStyles';
        style.textContent = `
            [data-nn-friends-button]{position:relative}[data-nn-friends-badge]{position:absolute;right:-5px;top:-5px;min-width:17px;height:17px;padding:0 4px;border-radius:10px;background:#c62828;color:white;font:700 10px/17px sans-serif;text-align:center}
            .nn-friends-overlay{position:fixed;inset:0;z-index:10140;display:grid;place-items:center;padding:8px;background:rgba(0,0,0,.48)}.nn-friends-overlay[hidden]{display:none!important}
            .nn-friends-panel{width:min(390px,calc(100vw - 12px));max-height:calc(100dvh - 16px);overflow:hidden;display:flex;flex-direction:column;border:2px solid #62513a;border-radius:8px;background:linear-gradient(180deg,#39332b,#211e1a);color:#ead8ba;box-shadow:0 22px 60px rgba(0,0,0,.72)}
            .nn-friends-head{display:flex;align-items:center;padding:10px 11px;border-bottom:1px solid #594b39}.nn-friends-head strong{flex:1;color:#e3b45c}.nn-friends-head button{width:34px;height:34px;border-radius:50%;border:1px solid #715c3e;background:#29231d;color:#dbc39f;font-size:20px}
            .nn-friends-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;padding:8px}.nn-friends-tabs button{min-height:34px;border:1px solid #69543a;background:#2d2721;color:#cdb58f;border-radius:5px}.nn-friends-tabs button.active{background:#8b5a27;color:#21160d;font-weight:800}
            .nn-friends-list{overflow:auto;padding:3px 8px 10px}.nn-friends-empty{padding:28px 12px;text-align:center;color:#a99679}
            .nn-friend-row{display:grid;grid-template-columns:44px minmax(0,1fr) auto;gap:8px;align-items:center;padding:8px 4px;border-bottom:1px solid rgba(109,92,67,.34)}
            .nn-friend-avatar{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;object-fit:cover;border:2px solid #956f39;background:#251f1a;color:#e4b35e;font-weight:900}.nn-friend-copy{min-width:0}.nn-friend-copy strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.nn-friend-copy small{color:#aa9576}.nn-friend-online{color:#73d17d}.nn-friend-offline{color:#897c6d}
            .nn-friend-actions{display:flex;gap:4px;flex-wrap:wrap;justify-content:flex-end}.nn-friend-actions button{min-height:29px;padding:0 8px;border:1px solid #745730;border-radius:4px;background:#9c682f;color:#21160d;font-size:11px}.nn-friend-actions button.secondary{background:#2c2721;color:#d7c09c}.nn-friend-actions button.danger{background:#5b3028;color:#f0c4b8}
            @media(max-width:380px){.nn-friend-row{grid-template-columns:40px minmax(0,1fr)}.nn-friend-actions{grid-column:1/-1;justify-content:flex-end}}
        `;
        document.head.appendChild(style);
    }

    function build() {
        if (overlay) return;
        styles();
        overlay = document.createElement('div');
        overlay.className = 'nn-friends-overlay';
        overlay.hidden = true;
        overlay.innerHTML = `<section class="nn-friends-panel" role="dialog" aria-modal="true" aria-label="Friends">
            <div class="nn-friends-head"><strong>Friends</strong><button type="button" data-nn-friends-close aria-label="Close">×</button></div>
            <div class="nn-friends-tabs"><button class="active" data-tab="friends">Friends</button><button data-tab="requests">Requests</button><button data-tab="sent">Sent</button></div>
            <div class="nn-friends-list" data-nn-friends-list></div>
        </section>`;
        document.body.appendChild(overlay);
        overlay.querySelector('[data-nn-friends-close]')?.addEventListener('click', close);
        overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
        overlay.querySelectorAll('[data-tab]').forEach(btn => btn.addEventListener('click', () => selectTab(btn.dataset.tab)));
    }

    async function api(method='GET', body=null) {
        const headers = { Accept:'application/json' };
        if (body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = String(window.NNChessSession?.getCsrfToken?.() || '');
        }
        const response = await fetch(endpoint + (method === 'GET' ? '?_=' + Date.now() : ''), {
            method, credentials:'same-origin', cache:'no-store', headers,
            body: body ? JSON.stringify(body) : null
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) throw new Error(payload?.error?.message || 'Friends are unavailable.');
        return payload.data || {};
    }

    function updateBadge() {
        const badge = ensureButton().querySelector('[data-nn-friends-badge]');
        const count = Number(data.pendingCount || 0);
        badge.textContent = String(Math.min(99, count));
        badge.hidden = count < 1;
    }

    function avatar(player) {
        if (player.avatarUrl) {
            const img = document.createElement('img'); img.className='nn-friend-avatar'; img.src=player.avatarUrl; img.alt=''; img.referrerPolicy='no-referrer'; return img;
        }
        const div=document.createElement('div'); div.className='nn-friend-avatar'; div.textContent=initials(player.displayName); return div;
    }

    function row(player, kind) {
        const el=document.createElement('div'); el.className='nn-friend-row'; el.appendChild(avatar(player));
        const copy=document.createElement('div'); copy.className='nn-friend-copy';
        const name=document.createElement('strong'); name.textContent=esc(player.displayName || 'Player');
        const meta=document.createElement('small');
        if (kind === 'friend') {
            meta.className = player.isOnline ? 'nn-friend-online' : 'nn-friend-offline';
            meta.textContent=(player.isOnline?'● Online':'○ Offline')+' · Rating '+Number(player.rating||1200);
        } else meta.textContent=(player.title||'Player')+' · Rating '+Number(player.rating||1200);
        copy.append(name,meta); el.appendChild(copy);
        const actions=document.createElement('div'); actions.className='nn-friend-actions';
        const addAction=(label, action, cls='')=>{const b=document.createElement('button');b.type='button';b.textContent=label;b.className=cls;b.addEventListener('click',()=>runAction(action,player.id,b));actions.appendChild(b);};
        if(kind==='incoming'){addAction('Accept','accept');addAction('Reject','reject','danger');}
        else if(kind==='outgoing'){addAction('Cancel','cancel','danger');}
        else {
            const view=document.createElement('button');view.type='button';view.textContent='Profile';view.className='secondary';view.addEventListener('click',()=>window.NNOtherProfileCard?.open?.(player.id));actions.appendChild(view);
            const invite=document.createElement('button');invite.type='button';invite.textContent='Invite';invite.disabled=!player.isOnline;invite.addEventListener('click',()=>inviteFriend(player.id));actions.appendChild(invite);
            addAction('Remove','remove','danger');
        }
        el.appendChild(actions); return el;
    }

    function selectTab(tab='friends') {
        build();
        overlay.querySelectorAll('[data-tab]').forEach(b=>b.classList.toggle('active',b.dataset.tab===tab));
        const list=overlay.querySelector('[data-nn-friends-list]'); list.replaceChildren();
        const rows=tab==='requests'?data.incoming:tab==='sent'?data.outgoing:data.friends;
        if(!rows?.length){const empty=document.createElement('div');empty.className='nn-friends-empty';empty.textContent=tab==='friends'?'No friends yet. Open a player profile and tap Add friend.':tab==='requests'?'No pending friend requests.':'No sent requests.';list.appendChild(empty);return;}
        rows.forEach(p=>list.appendChild(row(p,tab==='requests'?'incoming':tab==='sent'?'outgoing':'friend')));
    }

    async function refresh(render=false) {
        try { data = await api('GET'); updateBadge(); if(render && overlay && !overlay.hidden){const active=overlay.querySelector('[data-tab].active')?.dataset.tab || 'friends';selectTab(active);} }
        catch(e) { /* keep lobby usable */ }
    }

    async function runAction(action, playerId, button) {
        button.disabled=true;
        try { await api('POST',{action,playerId}); await refresh(true); window.dispatchEvent(new CustomEvent('nn:friends-changed')); }
        catch(e){ button.disabled=false; }
    }

    function inviteFriend(playerId) {
        try { sessionStorage.setItem('nn_friend_invite_target', String(playerId)); } catch(e) {}
        window.location.href='play-friend.php?friend=' + encodeURIComponent(playerId);
    }

    function open() { build(); overlay.hidden=false; refresh(true); }
    function close() { if(overlay) overlay.hidden=true; }

    const button=ensureButton(); button.addEventListener('click',open);
    window.addEventListener('nn:player-session', e => { if(e.detail?.state==='authenticated') refresh(false); });
    window.addEventListener('nn:friends-changed',()=>refresh(false));
    pollTimer=window.setInterval(()=>{ if(document.visibilityState==='visible') refresh(false); },15000);
    document.addEventListener('visibilitychange',()=>{ if(document.visibilityState==='visible') refresh(false); });
    refresh(false);

    window.NNFriendSystem=Object.freeze({open,close,refresh,inviteFriend});
})();

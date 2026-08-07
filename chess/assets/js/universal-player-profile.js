(() => {
    'use strict';

    if (window.NNPlayerCard) return;

    const endpoint = 'api/v1/player-card.php';
    let overlay = null;
    let card = null;
    let activePlayerId = '';
    let csrfToken = '';
    let loading = false;

    function addStyles() {
        if (document.getElementById('nnPlayerCardStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnPlayerCardStyles';
        style.textContent = `
        .nn-player-card-overlay{position:fixed;inset:0;z-index:10120;display:grid;place-items:center;padding:12px;background:rgba(0,0,0,.42)}
        .nn-player-card-overlay[hidden]{display:none!important}
        .nn-player-card{position:relative;width:min(360px,calc(100vw - 20px));max-height:min(650px,calc(100dvh - 24px));overflow:auto;border:2px solid #66533d;border-radius:9px;background:linear-gradient(180deg,#463e33,#2d2923);box-shadow:0 14px 45px rgba(0,0,0,.72),inset 0 0 0 2px rgba(210,188,151,.12);color:#e9d7b8;font-family:inherit}
        .nn-player-card__top{position:sticky;top:0;z-index:2;display:flex;align-items:center;gap:9px;padding:7px 9px;background:linear-gradient(180deg,#5b5042,#383129);border-bottom:1px solid #6e5b42}
        .nn-player-card__title{flex:1;text-align:center;background:#25221f;border:2px solid #6f5d49;border-radius:5px;padding:7px;color:#aa9b88;font-size:13px;text-transform:uppercase;letter-spacing:.04em}
        .nn-player-card__close{width:34px;height:34px;border:2px solid #79674f;border-radius:50%;background:#3a342d;color:#d8c6a8;font-size:24px;line-height:28px;cursor:pointer}
        .nn-player-card__identity{display:grid;grid-template-columns:72px minmax(0,1fr);gap:10px;padding:10px 12px 5px}
        .nn-player-card__avatar{width:70px;height:70px;border-radius:50%;border:3px solid #b78c43;background:#27221d;object-fit:cover;display:grid;place-items:center;font-size:24px;font-weight:800;color:#f5c560}
        .nn-player-card__name{font-size:18px;color:#f0c064;font-weight:900;overflow-wrap:anywhere}.nn-player-card__tier{margin-top:3px;color:#e0a94c;font-size:13px}.nn-player-card__status{margin-top:5px;color:#e2c7a1;font-size:12px;line-height:1.35}
        .nn-player-card__details{display:grid;gap:4px;padding:2px 12px 8px;font-size:12px}.nn-player-card__detail{display:flex;gap:7px;align-items:flex-start}.nn-player-card__detail b{color:#e8aa45;font-weight:700}
        .nn-player-card__rating{margin:0 12px 8px;padding:7px 9px;background:#373129;border:1px solid #5f503d;border-radius:4px;display:flex;justify-content:space-between;font-size:12px}.nn-player-card__rating strong{color:#f2c15f}
        .nn-player-card__stats{display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid #5a4c3b;border-bottom:1px solid #5a4c3b;background:#332e27}.nn-player-card__stat{padding:8px 4px;text-align:center;border-right:1px solid #514536}.nn-player-card__stat:last-child{border-right:0}.nn-player-card__stat strong{display:block;color:#ffc34f;font-size:16px}.nn-player-card__stat span{font-size:11px}
        .nn-player-card__actions{display:flex;justify-content:center;gap:7px;flex-wrap:wrap;padding:11px 10px}.nn-player-card__button{min-width:91px;border:1px solid #76552f;border-radius:3px;padding:8px 10px;background:linear-gradient(180deg,#b1793d,#80501f);box-shadow:inset 0 1px rgba(255,255,255,.17);color:#21170e;font-weight:800;font-size:12px;cursor:pointer}.nn-player-card__button:disabled{opacity:.52;cursor:default}
        .nn-player-card__notice{min-height:18px;padding:0 12px 7px;text-align:center;color:#d9bd8d;font-size:11px}.nn-player-card__notice.error{color:#ff9d8f}
        .nn-player-card__pm,.nn-player-card__history{margin:0 10px 10px;padding:9px;border:1px solid #574a3a;background:rgba(24,21,18,.72);border-radius:4px}.nn-player-card__pm[hidden],.nn-player-card__history[hidden]{display:none!important}
        .nn-player-card__pm textarea{display:block;width:100%;min-height:74px;resize:vertical;border:1px solid #6f5a41;border-radius:4px;background:#1e1b18;color:#f3e4cc;padding:8px;font:inherit;font-size:12px;outline:none}.nn-player-card__pm-foot{display:flex;justify-content:flex-end;gap:6px;margin-top:7px}
        .nn-player-card__history h4{margin:0 0 7px;color:#e7b45d;font-size:12px}.nn-player-card__match{display:grid;grid-template-columns:55px 1fr auto;gap:7px;align-items:center;padding:7px 0;border-top:1px solid rgba(139,113,77,.32);font-size:11px}.nn-player-card__match:first-of-type{border-top:0}.nn-player-card__outcome{text-transform:uppercase;font-weight:900}.nn-player-card__outcome.win{color:#8ee07d}.nn-player-card__outcome.draw{color:#f0cf70}.nn-player-card__outcome.loss{color:#ef897d}.nn-player-card__opponent{color:#ead7b8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.nn-player-card__date{color:#9f907b;font-size:10px}
        .nn-player-clickable{cursor:pointer}.nn-player-clickable:hover{filter:brightness(1.08)}
        @media(max-width:480px){.nn-player-card-overlay{padding:6px}.nn-player-card{width:min(330px,calc(100vw - 12px));max-height:calc(100dvh - 12px)}.nn-player-card__identity{grid-template-columns:62px 1fr}.nn-player-card__avatar{width:60px;height:60px}}
        `;
        document.head.appendChild(style);
    }

    function initials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        return (parts.length > 1 ? parts[0][0] + parts.at(-1)[0] : parts[0]?.[0] || 'P').toUpperCase();
    }

    function escText(value) { return String(value ?? ''); }

    function build() {
        if (overlay) return;
        addStyles();
        overlay = document.createElement('div');
        overlay.className = 'nn-player-card-overlay';
        overlay.hidden = true;
        overlay.innerHTML = `<section class="nn-player-card" role="dialog" aria-modal="true" aria-labelledby="nnPlayerCardTitle">
            <div class="nn-player-card__top"><div class="nn-player-card__title" id="nnPlayerCardTitle">Player profile</div><button class="nn-player-card__close" type="button" aria-label="Close player profile">×</button></div>
            <div data-player-card-body></div>
        </section>`;
        document.body.appendChild(overlay);
        card = overlay.querySelector('.nn-player-card');
        overlay.querySelector('.nn-player-card__close')?.addEventListener('click', close);
        overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !overlay.hidden) close(); });
    }

    async function api(method, playerId, body = null, history = false) {
        const headers = { Accept:'application/json' };
        let url = endpoint + '?player=' + encodeURIComponent(playerId) + (history ? '&history=1' : '');
        if (body !== null) {
            url = endpoint;
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = String(window.NNChessSession?.getCsrfToken?.() || csrfToken || '');
        }
        const response = await fetch(url, { method, credentials:'same-origin', cache:'no-store', headers, body:body === null ? null : JSON.stringify(body) });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const err = new Error(payload?.error?.message || 'Player profile is unavailable.');
            err.code = payload?.error?.code || 'player_profile_unavailable';
            throw err;
        }
        if (payload.data?.csrfToken) csrfToken = String(payload.data.csrfToken);
        return payload.data || {};
    }

    function formatDate(value) {
        if (!value) return '';
        const d = new Date(String(value).includes('T') ? value : String(value).replace(' ', 'T') + 'Z');
        if (Number.isNaN(d.getTime())) return String(value);
        return new Intl.DateTimeFormat(undefined,{day:'2-digit',month:'short',year:'numeric'}).format(d);
    }

    function relationLabel(relation) {
        return ({friends:'Friends',request_sent:'Request sent',request_received:'Accept friend',self:'My profile'})[relation] || 'Add friend';
    }

    function render(data) {
        const p = data.player || {};
        const body = overlay.querySelector('[data-player-card-body]');
        body.replaceChildren();

        const identity = document.createElement('div'); identity.className='nn-player-card__identity';
        const avatar = p.avatarUrl ? document.createElement('img') : document.createElement('div');
        avatar.className='nn-player-card__avatar';
        if (p.avatarUrl) { avatar.src=p.avatarUrl; avatar.alt=''; avatar.referrerPolicy='no-referrer'; } else avatar.textContent=initials(p.displayName);
        const copy=document.createElement('div');
        const name=document.createElement('div'); name.className='nn-player-card__name'; name.textContent=escText(p.displayName || 'Player');
        const tier=document.createElement('div'); tier.className='nn-player-card__tier'; tier.textContent='⭐ ' + escText(p.tier || p.title || 'Player') + ' · ' + escText(p.title || 'Rookie');
        const stat=document.createElement('div'); stat.className='nn-player-card__status'; stat.textContent=escText(p.status || 'Ready to play chess');
        copy.append(name,tier,stat); identity.append(avatar,copy); body.append(identity);

        const details=document.createElement('div'); details.className='nn-player-card__details';
        const rows=[];
        if (p.countryCode) rows.push(['🌍',String(p.countryCode).toUpperCase()]);
        if (p.birthDate) rows.push(['🎂',formatDate(p.birthDate)]);
        rows.push(['🪙',Number(p.coinBalance || 0).toLocaleString('en-IN') + ' coins']);
        rows.forEach(([icon,text])=>{const row=document.createElement('div');row.className='nn-player-card__detail';row.innerHTML='<b>'+icon+'</b>';row.append(document.createTextNode(text));details.append(row);});
        body.append(details);

        const rating=document.createElement('div'); rating.className='nn-player-card__rating'; rating.innerHTML='<span>🛡 Rating</span><strong></strong><span>🏆 Games</span><strong></strong>'; rating.children[1].textContent=String(p.rating || 1200); rating.children[3].textContent=String(p.gamesPlayed || 0); body.append(rating);
        const stats=document.createElement('div');stats.className='nn-player-card__stats';
        [['wins','Win'],['draws','Draw'],['losses','Lose']].forEach(([key,label])=>{const d=document.createElement('div');d.className='nn-player-card__stat';const s=document.createElement('strong');s.textContent=Number(p[key]||0).toLocaleString();const l=document.createElement('span');l.textContent=label;d.append(s,l);stats.append(d);}); body.append(stats);

        const actions=document.createElement('div');actions.className='nn-player-card__actions';
        const friend=document.createElement('button');friend.className='nn-player-card__button';friend.type='button';friend.textContent=relationLabel(data.relationship);friend.dataset.action='friend';
        if (['friends','request_sent','self'].includes(data.relationship)) friend.disabled=true;
        const pm=document.createElement('button');pm.className='nn-player-card__button';pm.type='button';pm.textContent='Send PM';pm.dataset.action='pm';pm.disabled=data.relationship==='self';
        const history=document.createElement('button');history.className='nn-player-card__button';history.type='button';history.textContent='History';history.dataset.action='history';
        actions.append(friend,pm,history);body.append(actions);
        const notice=document.createElement('div');notice.className='nn-player-card__notice';body.append(notice);

        const pmBox=document.createElement('div');pmBox.className='nn-player-card__pm';pmBox.hidden=true;pmBox.innerHTML='<textarea maxlength="500" placeholder="Write a private message…"></textarea><div class="nn-player-card__pm-foot"><button class="nn-player-card__button" type="button" data-pm-cancel>Cancel</button><button class="nn-player-card__button" type="button" data-pm-send>Send</button></div>';body.append(pmBox);
        const histBox=document.createElement('div');histBox.className='nn-player-card__history';histBox.hidden=true;body.append(histBox);

        friend.addEventListener('click', async()=>{
            notice.className='nn-player-card__notice'; notice.textContent='Sending friend request…'; friend.disabled=true;
            try { const r=await api('POST',p.id,{action:'add_friend',playerId:p.id}); notice.textContent=r.message||'Friend request sent.'; friend.textContent=relationLabel(r.relationship); friend.disabled=true; }
            catch(e){notice.classList.add('error');notice.textContent=e.message;friend.disabled=false;}
        });
        pm.addEventListener('click',()=>{pmBox.hidden=!pmBox.hidden;if(!pmBox.hidden)pmBox.querySelector('textarea')?.focus();});
        pmBox.querySelector('[data-pm-cancel]')?.addEventListener('click',()=>{pmBox.hidden=true;});
        pmBox.querySelector('[data-pm-send]')?.addEventListener('click',async e=>{
            const text=String(pmBox.querySelector('textarea')?.value||'').trim();if(!text)return;
            e.currentTarget.disabled=true;notice.className='nn-player-card__notice';notice.textContent='Sending private message…';
            try{const r=await api('POST',p.id,{action:'send_pm',playerId:p.id,message:text});notice.textContent=r.message||'Private message sent.';pmBox.querySelector('textarea').value='';pmBox.hidden=true;}
            catch(err){notice.classList.add('error');notice.textContent=err.message;}finally{e.currentTarget.disabled=false;}
        });
        history.addEventListener('click',async()=>{
            if(!histBox.hidden){histBox.hidden=true;return;} histBox.hidden=false;histBox.innerHTML='<h4>Recent match history</h4><div>Loading…</div>';
            try{const r=await api('GET',p.id,null,true);renderHistory(histBox,r.history||[]);}catch(e){histBox.innerHTML='<h4>Recent match history</h4><div>'+escText(e.message)+'</div>';}
        });
    }

    function renderHistory(box, matches) {
        box.replaceChildren(); const h=document.createElement('h4');h.textContent='Recent match history';box.append(h);
        if(!matches.length){const empty=document.createElement('div');empty.textContent='No completed matches yet.';box.append(empty);return;}
        matches.forEach(m=>{const row=document.createElement('div');row.className='nn-player-card__match';const out=document.createElement('span');out.className='nn-player-card__outcome '+m.outcome;out.textContent=m.outcome;const opp=document.createElement('span');opp.className='nn-player-card__opponent nn-player-clickable';opp.textContent=m.opponent?.displayName||'Opponent';opp.dataset.playerId=m.opponent?.id||'';const date=document.createElement('span');date.className='nn-player-card__date';date.textContent=formatDate(m.playedAt);row.append(out,opp,date);box.append(row);});
    }

    async function open(playerId) {
        const id=String(playerId||'').trim();if(!id||loading)return;
        const me=String(window.NNChessSession?.getPlayer?.()?.id||'');
        if(me && id===me){document.querySelector('[data-modal="accountModal"]')?.click();return;}
        build();activePlayerId=id;overlay.hidden=false;loading=true;overlay.querySelector('[data-player-card-body]').innerHTML='<div style="padding:40px 16px;text-align:center">Loading player profile…</div>';
        try{const data=await api('GET',id);if(activePlayerId===id)render(data);}catch(e){overlay.querySelector('[data-player-card-body]').innerHTML='<div style="padding:40px 16px;text-align:center">'+escText(e.message)+'</div>';}finally{loading=false;}
    }

    function close(){if(!overlay)return;overlay.hidden=true;activePlayerId='';}

    async function resolveChatPlayer(target) {
        const line=target.closest('.nn-public-chat__message');
        const name=String(target.textContent||'').trim();
        const message=String(line?.querySelector('.nn-public-chat__text')?.textContent||'').trim();
        try{
            const response=await fetch('api/v1/public-chat.php?_=' + Date.now(),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
            const payload=await response.json(); const rows=payload?.data?.messages||[];
            const match=[...rows].reverse().find(r=>String(r?.player?.displayName||'').trim()===name && (!message || String(r?.message||'').trim()===message));
            if(match?.player?.id) open(match.player.id);
        }catch(e){}
    }

    document.addEventListener('click',event=>{
        const direct=event.target.closest('[data-player-id]');
        if(direct?.dataset.playerId){event.preventDefault();event.stopPropagation();open(direct.dataset.playerId);return;}
        const chatName=event.target.closest('.nn-public-chat__name');
        if(chatName){event.preventDefault();event.stopPropagation();void resolveChatPlayer(chatName);}
    },true);

    async function bindOnlinePlayers() {
        const gameId=String(window.NNOnlineGameConfig?.gameId||'');if(!gameId)return;
        try{
            const r=await fetch('api/v1/game.php?game='+encodeURIComponent(gameId)+'&_profile='+Date.now(),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
            const p=await r.json(); const players=p?.data?.players||{};
            for(const color of ['white','black']){
                const id=String(players?.[color]?.id||'');if(!id)continue;
                for(const suffix of ['Fighter','Avatar','Name']){const el=document.getElementById(color+suffix);if(el){el.dataset.playerId=id;el.classList.add('nn-player-clickable');}}
            }
        }catch(e){}
    }

    build();
    void bindOnlinePlayers();
    window.addEventListener('pageshow',()=>void bindOnlinePlayers());
    window.NNPlayerCard=Object.freeze({open,close});
})();

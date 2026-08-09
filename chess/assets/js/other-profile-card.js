(() => {
    'use strict';

    if (window.NNOtherProfileCard?.__version === '20260809-spectator-chat-2') return;

    const profileEndpoint = 'api/v1/player-card.php';
    const selfEndpoint = 'api/v1/profile.php';
    let overlay = null;
    let activePlayerId = '';
    let csrfToken = '';
    let selfPlayerId = String(window.NNChessSession?.getPlayer?.()?.id || '');
    let selfPromise = null;

    function initials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        return (parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : parts[0]?.[0] || 'P').toUpperCase();
    }

    function formatNumber(value) {
        return Math.max(0, Number(value) || 0).toLocaleString('en-IN');
    }

    function formatDate(value) {
        const text = String(value || '').trim();
        if (!text) return '';
        const date = new Date(text.includes('T') ? text : text + 'T00:00:00Z');
        if (Number.isNaN(date.getTime())) return text;
        return date.toLocaleDateString('en-GB', { day:'2-digit', month:'2-digit', year:'numeric' });
    }

    function levelData(gamesPlayed) {
        const played = Math.max(0, Number(gamesPlayed) || 0);
        const level = Math.floor(Math.sqrt(played / 4)) + 1;
        const start = 4 * Math.pow(level - 1, 2);
        const next = 4 * Math.pow(level, 2);
        return {
            level,
            progress: Math.min(100, Math.round(((played - start) / Math.max(1, next - start)) * 100)),
            remaining: Math.max(0, next - played)
        };
    }

    async function getSelfId() {
        const sessionId = String(window.NNChessSession?.getPlayer?.()?.id || '');
        if (sessionId) {
            selfPlayerId = sessionId;
            return sessionId;
        }
        if (selfPlayerId) return selfPlayerId;
        if (selfPromise) return selfPromise;
        selfPromise = fetch(selfEndpoint + '?_other_profile_self=' + Date.now(), {
            credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}
        }).then(async response => {
            const payload = await response.json().catch(() => null);
            const id = String(payload?.data?.player?.id || '');
            if (id) selfPlayerId = id;
            return id;
        }).catch(() => '').finally(() => { selfPromise = null; });
        return selfPromise;
    }

    function addStyles() {
        if (document.getElementById('nnOtherProfileCardStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnOtherProfileCardStyles';
        style.textContent = `
            .nn-other-card-overlay{position:fixed;inset:0;z-index:10125;display:grid;place-items:center;padding:8px;background:rgba(0,0,0,.43)}
            .nn-other-card-overlay[hidden]{display:none!important}
            .nn-other-card{width:min(318px,calc(100vw - 10px));max-height:calc(100dvh - 12px);overflow:auto;border:2px solid #514a3f;border-radius:4px;background:linear-gradient(180deg,#4a453c,#302c27);box-shadow:0 18px 44px rgba(0,0,0,.8),inset 0 0 0 2px rgba(190,177,154,.08);color:#d4c0a0;font-family:inherit}
            .nn-other-card__top{display:flex;align-items:center;gap:7px;padding:7px 7px 2px}.nn-other-card__title{flex:1;text-align:center;border:2px solid #5d5549;border-radius:5px;background:#25221f;padding:7px;color:#81796e;font-size:13px}.nn-other-card__close{width:34px;height:34px;border:3px solid #665d50;border-radius:50%;background:#332f29;color:#bfb09b;font-size:22px;font-weight:900;line-height:26px;cursor:pointer}
            .nn-other-card__identity{display:grid;grid-template-columns:68px minmax(0,1fr);gap:9px;padding:10px 13px 5px}.nn-other-card__avatar{width:62px;height:62px;border-radius:50%;object-fit:cover;display:grid;place-items:center;background:#26211c;border:3px solid #b48c47;box-shadow:0 0 0 2px #3a3128;color:#e0ae55;font-size:21px;font-weight:900}.nn-other-card__details{min-width:0;font-size:12px;line-height:1.45}.nn-other-card__line{display:flex;align-items:center;gap:6px;min-width:0;color:#d69b48}.nn-other-card__line strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.nn-other-card__rank{font-size:14px;color:#d8a24a}.nn-other-card__status{max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.nn-other-card__icon{width:16px;text-align:center;color:#e0ae34}.nn-other-card__coins{font-weight:800}
            .nn-other-card__rating{display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:8px;padding:2px 13px 7px;color:#dda74c;font-size:12px}.nn-other-card__bar{height:10px;background:#2a251f;border:1px solid #5c4b37;border-radius:8px;overflow:hidden}.nn-other-card__bar span{display:block;height:100%;background:linear-gradient(90deg,#f5a918,#be6338);border-radius:8px}.nn-other-card__rating b{color:#e0aa43}
            .nn-other-card__stats{display:grid;grid-template-columns:repeat(3,1fr);margin:0 8px;border-top:1px solid #4c4439;border-bottom:1px solid #4c4439;background:#332f29}.nn-other-card__stat{padding:7px 3px;text-align:center;border-right:1px solid #4d453b}.nn-other-card__stat:last-child{border-right:0}.nn-other-card__stat strong{display:block;color:#d9a34e;font-size:14px}.nn-other-card__stat span{font-size:12px;color:#d1b893}
            .nn-other-card__blank{height:86px;margin:8px 13px;border:1px solid rgba(93,83,69,.36);border-radius:2px;background:rgba(32,29,25,.28)}
            .nn-other-card__live-match{display:flex;align-items:center;gap:8px;margin:7px 13px;padding:8px 9px;border:1px solid #8c6533;border-radius:3px;background:linear-gradient(180deg,#3b3022,#28221b);color:#e7c891;font-size:11px}.nn-other-card__live-match strong{display:block;color:#ffd66b;font-size:12px}.nn-other-card__live-match span{display:block;color:#bda77e}.nn-other-card__live-match button{margin-left:auto;white-space:nowrap;min-height:28px;padding:4px 8px;border:1px solid #c28a42;border-radius:3px;background:#a9662d;color:#fff1d0;font:inherit;font-size:11px;font-weight:800;cursor:pointer}
            .nn-other-card__actions{display:grid;grid-template-columns:1fr 1fr;gap:7px;padding:4px 14px 0}.nn-other-card__actions-bottom{display:flex;justify-content:center;padding:8px 14px 10px}.nn-other-card__button{min-height:32px;border:1px solid #7a5931;border-radius:2px;background:linear-gradient(180deg,#b27c3d,#7c4c20);box-shadow:inset 0 1px rgba(255,255,255,.16);color:#2b1d12;font:inherit;font-size:12px;cursor:pointer}.nn-other-card__actions-bottom .nn-other-card__button{min-width:84px}.nn-other-card__button:disabled{opacity:.5;cursor:default}
            .nn-other-card__notice{min-height:16px;padding:5px 12px 0;text-align:center;font-size:10px;color:#dbc193}.nn-other-card__notice.error{color:#ff9d8c}
            .nn-other-card__pm,.nn-other-card__history{margin:7px 12px 10px;padding:8px;border:1px solid #51483c;background:#24211d;border-radius:3px}.nn-other-card__pm[hidden],.nn-other-card__history[hidden]{display:none!important}.nn-other-card__pm textarea{width:100%;min-height:68px;border:1px solid #5f5240;background:#171512;color:#ead8bc;padding:7px;resize:vertical;font:inherit;font-size:12px}.nn-other-card__pm-foot{display:flex;justify-content:flex-end;gap:6px;margin-top:6px}.nn-other-card__pm-foot button{min-width:66px}
            .nn-other-card__history h4{margin:0 0 6px;color:#d7a34d;font-size:11px}.nn-other-card__match{display:grid;grid-template-columns:44px 1fr auto;gap:6px;padding:6px 0;border-top:1px solid rgba(100,88,70,.35);font-size:10px}.nn-other-card__match:first-of-type{border-top:0}.nn-other-card__outcome{font-weight:900;text-transform:uppercase}.nn-other-card__outcome.win{color:#8edb7b}.nn-other-card__outcome.draw{color:#e7c66d}.nn-other-card__outcome.loss{color:#e48778}.nn-other-card__date{color:#998a75}
            .nn-other-player-target{cursor:pointer}
            @media(max-width:340px){.nn-other-card{width:calc(100vw - 6px)}}
        `;
        document.head.appendChild(style);
    }

    function build() {
        if (overlay) return;
        addStyles();
        overlay = document.createElement('div');
        overlay.className = 'nn-other-card-overlay';
        overlay.hidden = true;
        overlay.innerHTML = `<section class="nn-other-card" role="dialog" aria-modal="true" aria-label="Player profile">
            <div class="nn-other-card__top"><div class="nn-other-card__title">Player profile</div><button class="nn-other-card__close" type="button" aria-label="Close player profile">×</button></div>
            <div data-nn-other-card-body></div>
        </section>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.nn-other-card__close')?.addEventListener('click', close);
        overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !overlay.hidden) close(); });
    }

    async function api(method, playerId, body = null, history = false) {
        const headers = { Accept:'application/json' };
        let url = profileEndpoint + '?player=' + encodeURIComponent(playerId) + (history ? '&history=1' : '') + '&_=' + Date.now();
        if (body !== null) {
            url = profileEndpoint;
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = String(window.NNChessSession?.getCsrfToken?.() || csrfToken || '');
        }
        const response = await fetch(url, {
            method, credentials:'same-origin', cache:'no-store', headers,
            body:body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) throw new Error(payload?.error?.message || 'Player profile is unavailable.');
        if (payload.data?.csrfToken) csrfToken = String(payload.data.csrfToken);
        return payload.data || {};
    }

    function relationLabel(relation) {
        if (relation === 'friends') return 'Friends';
        if (relation === 'request_sent') return 'Request sent';
        if (relation === 'request_received') return 'Accept friend';
        return 'Add friend';
    }

    function renderHistory(box, matches) {
        box.replaceChildren();
        const title = document.createElement('h4'); title.textContent = 'Recent match history'; box.append(title);
        if (!Array.isArray(matches) || !matches.length) {
            const empty = document.createElement('div'); empty.textContent = 'No completed matches yet.'; box.append(empty); return;
        }
        matches.forEach(match => {
            const row = document.createElement('div'); row.className = 'nn-other-card__match';
            const outcome = document.createElement('span'); outcome.className = 'nn-other-card__outcome ' + String(match.outcome || ''); outcome.textContent = String(match.outcome || '').toUpperCase();
            const opponent = document.createElement('span'); opponent.textContent = String(match.opponent?.displayName || 'Opponent');
            const date = document.createElement('span'); date.className = 'nn-other-card__date'; date.textContent = formatDate(match.playedAt);
            row.append(outcome, opponent, date); box.append(row);
        });
    }

    function render(data) {
        const p = data.player || {};
        const total = Number(p.gamesPlayed || 0);
        const level = levelData(total);
        const body = overlay.querySelector('[data-nn-other-card-body]');
        body.replaceChildren();

        const identity = document.createElement('div'); identity.className = 'nn-other-card__identity';
        const avatar = p.avatarUrl ? document.createElement('img') : document.createElement('div'); avatar.className = 'nn-other-card__avatar';
        if (p.avatarUrl) { avatar.src = p.avatarUrl; avatar.alt = ''; avatar.referrerPolicy = 'no-referrer'; } else avatar.textContent = initials(p.displayName);
        const details = document.createElement('div'); details.className = 'nn-other-card__details';
        const lines = [
            ['⭐', (p.tier || p.title || 'Player') + ' · Level ' + level.level, 'nn-other-card__rank'],
            ['⚑', p.status || 'Ready for a royal match', 'nn-other-card__status'],
            ['🌍', p.countryCode ? String(p.countryCode).toUpperCase() : 'Chess player', ''],
            ['🎂', p.birthDate ? formatDate(p.birthDate) : '—', ''],
            ['🪙', formatNumber(p.coinBalance), 'nn-other-card__coins']
        ];
        lines.forEach(([icon, text, cls]) => {
            const row = document.createElement('div'); row.className = 'nn-other-card__line ' + cls;
            const i = document.createElement('span'); i.className = 'nn-other-card__icon'; i.textContent = icon;
            const value = document.createElement('strong'); value.textContent = String(text);
            row.append(i, value); details.append(row);
        });
        identity.append(avatar, details); body.append(identity);

        const activeMatch = data.activeMatch || null;
        if (activeMatch && activeMatch.gameId && activeMatch.allowSpectators !== false) {
            const live = document.createElement('div');
            live.className = 'nn-other-card__live-match';
            const copy = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = 'Currently Playing';
            const subtitle = document.createElement('span');
            subtitle.textContent = 'Live match in progress';
            copy.append(title, subtitle);
            const go = document.createElement('button');
            go.type = 'button';
            go.textContent = 'Watch Live Match';
            go.addEventListener('click', async () => {
                go.disabled = true;
                go.textContent = 'Checking…';
                try {
                    const latest = await api('GET', p.id);
                    const current = latest.activeMatch || null;
                    if (!current?.gameId) {
                        title.textContent = 'Match ended';
                        subtitle.textContent = 'This match has already ended.';
                        go.remove();
                        return;
                    }
                    if (current.allowSpectators === false) {
                        title.textContent = 'Currently Playing';
                        subtitle.textContent = 'Spectator viewing is not available for this match.';
                        go.remove();
                        return;
                    }
                    const tableUrl = new URL(
                        'play-online.php?game=' + encodeURIComponent(String(current.gameId)),
                        window.location.href
                    );
                    window.location.assign(tableUrl.href);
                } catch (error) {
                    subtitle.textContent = 'Could not verify the live match. Try again.';
                    go.disabled = false;
                    go.textContent = 'Watch Live Match';
                }
            });
            live.append(copy, go);
            body.append(live);
        }

        const rating = document.createElement('div'); rating.className = 'nn-other-card__rating';
        const shield = document.createElement('b'); shield.textContent = '🛡 ' + formatNumber(p.rating || 1200);
        const bar = document.createElement('div'); bar.className = 'nn-other-card__bar';
        const fill = document.createElement('span'); fill.style.width = Math.max(4, level.progress) + '%'; bar.append(fill);
        const games = document.createElement('b'); games.textContent = '🏆 ' + formatNumber(total);
        rating.append(shield, bar, games); body.append(rating);

        const stats = document.createElement('div'); stats.className = 'nn-other-card__stats';
        [['Win', p.wins], ['Draw', p.draws], ['Lose', p.losses]].forEach(([label, value]) => {
            const item = document.createElement('div'); item.className = 'nn-other-card__stat';
            const strong = document.createElement('strong'); strong.textContent = formatNumber(value);
            const span = document.createElement('span'); span.textContent = label;
            item.append(strong, span); stats.append(item);
        });
        body.append(stats);

        const blank = document.createElement('div'); blank.className = 'nn-other-card__blank'; body.append(blank);
        const notice = document.createElement('div'); notice.className = 'nn-other-card__notice'; body.append(notice);

        const actions = document.createElement('div'); actions.className = 'nn-other-card__actions';
        const friend = document.createElement('button'); friend.type = 'button'; friend.className = 'nn-other-card__button'; friend.textContent = relationLabel(data.relationship);
        const pm = document.createElement('button'); pm.type = 'button'; pm.className = 'nn-other-card__button'; pm.textContent = 'Send PM';
        if (data.relationship === 'friends' || data.relationship === 'request_sent') friend.disabled = true;
        actions.append(friend, pm); body.append(actions);
        const bottom = document.createElement('div'); bottom.className = 'nn-other-card__actions-bottom';
        const history = document.createElement('button'); history.type = 'button'; history.className = 'nn-other-card__button'; history.textContent = 'History'; bottom.append(history); body.append(bottom);

        const pmBox = document.createElement('div'); pmBox.className = 'nn-other-card__pm'; pmBox.hidden = true;
        pmBox.innerHTML = '<textarea maxlength="500" placeholder="Write a private message…"></textarea><div class="nn-other-card__pm-foot"><button class="nn-other-card__button" type="button" data-pm-cancel>Cancel</button><button class="nn-other-card__button" type="button" data-pm-send>Send</button></div>';
        body.append(pmBox);
        const historyBox = document.createElement('div'); historyBox.className = 'nn-other-card__history'; historyBox.hidden = true; body.append(historyBox);

        friend.addEventListener('click', async () => {
            notice.className = 'nn-other-card__notice'; notice.textContent = data.relationship === 'request_received' ? 'Accepting friend request…' : 'Sending friend request…'; friend.disabled = true;
            try {
                const result = await api('POST', p.id, { action:'add_friend', playerId:p.id });
                notice.textContent = result.message || 'Friend request updated.';
                friend.textContent = relationLabel(result.relationship);
                friend.disabled = result.relationship === 'friends' || result.relationship === 'request_sent';
            } catch (error) {
                notice.classList.add('error'); notice.textContent = error.message; friend.disabled = false;
            }
        });

        pm.addEventListener('click', () => {
            pmBox.hidden = !pmBox.hidden;
            if (!pmBox.hidden) pmBox.querySelector('textarea')?.focus();
        });
        pmBox.querySelector('[data-pm-cancel]')?.addEventListener('click', () => { pmBox.hidden = true; });
        pmBox.querySelector('[data-pm-send]')?.addEventListener('click', async event => {
            const text = String(pmBox.querySelector('textarea')?.value || '').trim();
            if (!text) return;
            event.currentTarget.disabled = true; notice.className = 'nn-other-card__notice'; notice.textContent = 'Sending private message…';
            try {
                const result = await api('POST', p.id, { action:'send_pm', playerId:p.id, message:text });
                notice.textContent = result.message || 'Private message sent.'; pmBox.querySelector('textarea').value = ''; pmBox.hidden = true;
            } catch (error) {
                notice.classList.add('error'); notice.textContent = error.message;
            } finally { event.currentTarget.disabled = false; }
        });

        history.addEventListener('click', async () => {
            if (!historyBox.hidden) { historyBox.hidden = true; return; }
            historyBox.hidden = false; historyBox.innerHTML = '<h4>Recent match history</h4><div>Loading…</div>';
            try {
                const result = await api('GET', p.id, null, true);
                renderHistory(historyBox, result.history || []);
            } catch (error) {
                historyBox.innerHTML = '<h4>Recent match history</h4><div>' + String(error.message || 'History unavailable.') + '</div>';
            }
        });
    }

    async function open(playerId) {
        const id = String(playerId || '').trim();
        if (!id) return;
        const me = await getSelfId();
        if (me && id === me) return;
        build();
        activePlayerId = id;
        overlay.hidden = false;
        overlay.querySelector('[data-nn-other-card-body]').innerHTML = '<div style="padding:45px 15px;text-align:center">Loading player profile…</div>';
        try {
            const data = await api('GET', id);
            if (activePlayerId === id && data.relationship !== 'self') render(data);
            else if (data.relationship === 'self') close();
        } catch (error) {
            if (activePlayerId === id) overlay.querySelector('[data-nn-other-card-body]').textContent = error.message || 'Player profile is unavailable.';
        }
    }

    function close() {
        if (!overlay) return;
        overlay.hidden = true;
        activePlayerId = '';
    }

    async function resolveChatPlayer(target) {
        const line = target.closest('.nn-public-chat__message');
        if (!line) return '';
        const name = String(line.querySelector('.nn-public-chat__name')?.textContent || '').trim();
        const message = String(line.querySelector('.nn-public-chat__text')?.textContent || '').trim();
        if (!name) return '';
        try {
            const response = await fetch('api/v1/public-chat.php?_other_profile=' + Date.now(), { credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'} });
            const payload = await response.json().catch(() => null);
            const rows = payload?.data?.messages || [];
            const match = [...rows].reverse().find(row => String(row?.player?.displayName || '').trim() === name && (!message || String(row?.message || '').trim() === message));
            return String(match?.player?.id || '');
        } catch (error) { return ''; }
    }

    async function resolveOnlineOpponent() {
        const gameId = String(window.NNOnlineGameConfig?.gameId || document.body?.dataset?.gameId || '');
        const viewerColor = String(window.NNOnlineGameConfig?.viewerColor || document.body?.dataset?.viewerColor || '').toLowerCase();
        if (!gameId || !['white','black'].includes(viewerColor)) return '';
        const opponentColor = viewerColor === 'white' ? 'black' : 'white';
        try {
            const response = await fetch('api/v1/game.php?game=' + encodeURIComponent(gameId) + '&_other_profile=' + Date.now(), { credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'} });
            const payload = await response.json().catch(() => null);
            return String(payload?.data?.players?.[opponentColor]?.id || '');
        } catch (error) { return ''; }
    }

    function markOnlineOpponentTargets() {
        const viewerColor = String(window.NNOnlineGameConfig?.viewerColor || document.body?.dataset?.viewerColor || '').toLowerCase();
        if (!['white','black'].includes(viewerColor)) return;
        const opponentColor = viewerColor === 'white' ? 'black' : 'white';
        ['Fighter','Avatar','Name'].forEach(suffix => {
            const element = document.getElementById(opponentColor + suffix);
            if (!element) return;
            element.dataset.nnOtherProfile = '1';
            element.classList.add('nn-other-player-target');
        });
    }

    document.addEventListener('click', event => {
        const opponentTarget = event.target.closest('[data-nn-other-profile="1"]');
        const chatIdentity = event.target.closest('.nn-public-chat__name,.nn-public-chat__avatar');
        if (!opponentTarget && !chatIdentity) return;
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        if (opponentTarget) {
            void resolveOnlineOpponent().then(id => { if (id) void open(id); });
            return;
        }

        void resolveChatPlayer(chatIdentity).then(async id => {
            if (!id) return;
            const me = await getSelfId();
            if (me && id === me) return;
            void open(id);
        });
    }, true);

    window.addEventListener('nn:player-session', event => {
        const id = String(event.detail?.player?.id || '');
        if (id) selfPlayerId = id;
    });

    window.addEventListener('pageshow', markOnlineOpponentTargets);
    document.addEventListener('DOMContentLoaded', markOnlineOpponentTargets, { once:true });
    window.setTimeout(markOnlineOpponentTargets, 250);
    window.setTimeout(markOnlineOpponentTargets, 900);

    window.NNOtherProfileCard = Object.freeze({ open, close, __version:'20260809-spectator-chat-2' });
})();

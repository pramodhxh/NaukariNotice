(() => {
    'use strict';

    if (window.NNSelfProfileCard) return;

    const profileEndpoint = 'api/v1/profile.php';
    let overlay = null;
    let currentPlayer = null;
    let loadingPromise = null;

    function initials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        return (parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : parts[0]?.[0] || 'P').toUpperCase();
    }

    function formatNumber(value) {
        return Math.max(0, Number(value) || 0).toLocaleString('en-IN');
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

    function normalizePlayer(player) {
        if (!player) return null;
        const wins = Number(player.gamesWon ?? player.wins ?? 0) || 0;
        const draws = Number(player.gamesDrawn ?? player.draws ?? 0) || 0;
        const losses = Number(player.gamesLost ?? player.losses ?? 0) || 0;
        return {
            ...player,
            id: String(player.id || ''),
            displayName: String(player.displayName || 'Player'),
            avatarUrl: String(player.avatarUrl || ''),
            title: String(player.title || 'Rookie'),
            profileStatus: String(player.profileStatus || ''),
            accountType: String(player.accountType || 'guest'),
            rating: Number(player.rating || 1200),
            coinBalance: Number(player.coinBalance || 0),
            gamesWon: wins,
            gamesDrawn: draws,
            gamesLost: losses,
            gamesPlayed: Number(player.gamesPlayed || (wins + draws + losses)) || 0
        };
    }

    async function getPlayer(force = false) {
        const sessionPlayer = normalizePlayer(window.NNChessSession?.getPlayer?.());
        if (sessionPlayer?.id && !force) {
            currentPlayer = sessionPlayer;
            return currentPlayer;
        }
        if (currentPlayer?.id && !force) return currentPlayer;
        if (loadingPromise) return loadingPromise;

        loadingPromise = fetch(profileEndpoint + '?_self_card=' + Date.now(), {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' }
        }).then(async response => {
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload?.ok || !payload?.data?.player) return null;
            currentPlayer = normalizePlayer(payload.data.player);
            return currentPlayer;
        }).catch(() => null).finally(() => {
            loadingPromise = null;
        });

        return loadingPromise;
    }

    function addStyles() {
        if (document.getElementById('nnSelfProfileCardStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnSelfProfileCardStyles';
        style.textContent = `
            .nn-self-card-overlay{position:fixed;inset:0;z-index:10130;display:grid;place-items:center;padding:10px;background:rgba(0,0,0,.46)}
            .nn-self-card-overlay[hidden]{display:none!important}
            .nn-self-card{width:min(352px,calc(100vw - 12px));max-height:calc(100dvh - 16px);overflow:auto;border:2px solid #6d5940;border-radius:7px;background:linear-gradient(180deg,#40372d,#26221d);box-shadow:0 15px 45px rgba(0,0,0,.78),inset 0 0 0 2px rgba(210,185,145,.11);color:#ead8ba;font-family:inherit}
            .nn-self-card__top{display:flex;align-items:center;gap:7px;padding:7px 8px 2px}.nn-self-card__title{flex:1;text-align:center;border:1px solid #786247;border-radius:4px;background:#25211f;padding:7px 8px;color:#ead7b7;font-weight:900;font-size:14px}.nn-self-card__close{width:32px;height:32px;border:2px solid #887052;border-radius:50%;background:#3b342c;color:#dac8aa;font-size:22px;line-height:25px;cursor:pointer}
            .nn-self-card__hero{margin:0 14px 10px;padding:10px;border:1px solid #926c2b;border-radius:12px;background:rgba(58,37,23,.78);display:grid;grid-template-columns:64px minmax(0,1fr);gap:10px;align-items:center}.nn-self-card__avatar{width:62px;height:62px;border-radius:50%;border:3px solid #d29d26;background:#211d18;object-fit:cover;display:grid;place-items:center;color:#f3c55f;font-size:22px;font-weight:900}.nn-self-card__rank{font-size:10px;color:#f2c45b;font-weight:800}.nn-self-card__name{font-size:18px;color:#fff0c9;font-weight:900;line-height:1.08;margin-top:2px}.nn-self-card__status{font-size:10px;color:#dfccb0;margin-top:5px;overflow-wrap:anywhere}.nn-self-card__pills{display:flex;gap:6px;flex-wrap:wrap;margin-top:7px}.nn-self-card__pill{border:1px solid #74531f;border-radius:11px;background:#2b2118;padding:3px 7px;color:#f0c25a;font-size:10px;font-weight:800}
            .nn-self-card__level{padding:0 16px 9px}.nn-self-card__level-copy{display:flex;justify-content:space-between;gap:8px;font-size:9px;color:#ead7b5;margin-bottom:4px}.nn-self-card__track{height:7px;border:1px solid #765025;border-radius:9px;background:#211b17;overflow:hidden}.nn-self-card__track span{display:block;height:100%;background:linear-gradient(90deg,#f5ad22,#b96538);border-radius:8px}
            .nn-self-card__stats{margin:0 14px 10px;display:grid;grid-template-columns:repeat(4,1fr);border:1px solid #725536;border-radius:9px;overflow:hidden;background:#28221e}.nn-self-card__stat{padding:9px 3px;text-align:center;border-right:1px solid #594535}.nn-self-card__stat:last-child{border-right:0}.nn-self-card__stat strong{display:block;color:#ffc64d;font-size:14px}.nn-self-card__stat small{display:block;margin-top:2px;color:#bba98f;font-size:8px;text-transform:uppercase}
            .nn-self-card__connected{text-align:center;padding:1px 12px 10px;color:#e2d2b9;font-size:9px}.nn-self-card__actions{display:grid;grid-template-columns:1fr 1fr;gap:7px;padding:0 14px 13px}.nn-self-card__action{min-height:38px;border:1px solid #a26b2c;border-radius:5px;background:linear-gradient(180deg,#e1a252,#9a5a23);box-shadow:inset 0 1px rgba(255,255,255,.25);color:#362113;font-weight:900;font-size:12px;cursor:pointer}.nn-self-card__action.secondary{background:linear-gradient(180deg,#786044,#4b3b2d);color:#f1dfbf}.nn-self-card__action:disabled{opacity:.5;cursor:default}
            .nn-self-profile-target{cursor:pointer}
            @media(max-width:380px){.nn-self-card{width:calc(100vw - 8px)}.nn-self-card__hero,.nn-self-card__stats{margin-left:9px;margin-right:9px}.nn-self-card__actions{padding-left:9px;padding-right:9px}}
        `;
        document.head.appendChild(style);
    }

    function build() {
        if (overlay) return;
        addStyles();
        overlay = document.createElement('div');
        overlay.className = 'nn-self-card-overlay';
        overlay.hidden = true;
        overlay.innerHTML = `<section class="nn-self-card" role="dialog" aria-modal="true" aria-label="Player Profile">
            <div class="nn-self-card__top"><div class="nn-self-card__title">Player Profile</div><button class="nn-self-card__close" type="button" aria-label="Close profile">×</button></div>
            <div data-nn-self-card-body></div>
        </section>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.nn-self-card__close')?.addEventListener('click', close);
        overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !overlay.hidden) close(); });
    }

    function render(player) {
        build();
        const p = normalizePlayer(player);
        if (!p) return;
        const wins = p.gamesWon;
        const draws = p.gamesDrawn;
        const losses = p.gamesLost;
        const total = p.gamesPlayed || wins + draws + losses;
        const winRate = total > 0 ? Math.round((wins / total) * 100) : 0;
        const level = levelData(total);
        const body = overlay.querySelector('[data-nn-self-card-body]');
        body.replaceChildren();

        const hero = document.createElement('div');
        hero.className = 'nn-self-card__hero';
        const avatar = p.avatarUrl ? document.createElement('img') : document.createElement('div');
        avatar.className = 'nn-self-card__avatar';
        if (p.avatarUrl) {
            avatar.src = p.avatarUrl;
            avatar.alt = '';
            avatar.referrerPolicy = 'no-referrer';
        } else {
            avatar.textContent = initials(p.displayName);
        }
        const copy = document.createElement('div');
        const rank = document.createElement('div'); rank.className = 'nn-self-card__rank'; rank.textContent = '⚑ ' + p.title + ' · Level ' + level.level;
        const name = document.createElement('div'); name.className = 'nn-self-card__name'; name.textContent = p.displayName;
        const status = document.createElement('div'); status.className = 'nn-self-card__status'; status.textContent = p.profileStatus || 'Ready for a royal match';
        const pills = document.createElement('div'); pills.className = 'nn-self-card__pills';
        const rating = document.createElement('span'); rating.className = 'nn-self-card__pill'; rating.textContent = '🛡 ' + formatNumber(p.rating);
        const coins = document.createElement('span'); coins.className = 'nn-self-card__pill'; coins.textContent = '🪙 ' + formatNumber(p.coinBalance);
        pills.append(rating, coins); copy.append(rank, name, status, pills); hero.append(avatar, copy); body.append(hero);

        const levelBox = document.createElement('div'); levelBox.className = 'nn-self-card__level';
        const levelCopy = document.createElement('div'); levelCopy.className = 'nn-self-card__level-copy';
        const levelLabel = document.createElement('strong'); levelLabel.textContent = 'Level ' + level.level;
        const levelNext = document.createElement('span'); levelNext.textContent = level.remaining + ' matches to next level';
        const track = document.createElement('div'); track.className = 'nn-self-card__track';
        const fill = document.createElement('span'); fill.style.width = level.progress + '%'; track.appendChild(fill);
        levelCopy.append(levelLabel, levelNext); levelBox.append(levelCopy, track); body.append(levelBox);

        const stats = document.createElement('div'); stats.className = 'nn-self-card__stats';
        [['WINS', wins], ['DRAWS', draws], ['LOSSES', losses], ['WIN RATE', winRate + '%']].forEach(([label, value]) => {
            const item = document.createElement('div'); item.className = 'nn-self-card__stat';
            const strong = document.createElement('strong'); strong.textContent = String(value);
            const small = document.createElement('small'); small.textContent = label;
            item.append(strong, small); stats.appendChild(item);
        });
        body.append(stats);

        const connected = document.createElement('div'); connected.className = 'nn-self-card__connected';
        connected.textContent = p.accountType === 'guest'
            ? 'Temporary guest profile.'
            : 'Permanently connected with ' + p.accountType.replace(/^./, char => char.toUpperCase()) + '.';
        body.append(connected);

        const actions = document.createElement('div'); actions.className = 'nn-self-card__actions';
        const update = document.createElement('button'); update.type = 'button'; update.className = 'nn-self-card__action'; update.textContent = '✦ Update Profile';
        const history = document.createElement('button'); history.type = 'button'; history.className = 'nn-self-card__action secondary'; history.textContent = '♟ Match History';
        actions.append(update, history); body.append(actions);

        const editTrigger = document.getElementById('openProfileEdit');
        const historyTrigger = document.getElementById('openProfileHistory');
        update.disabled = !editTrigger;
        history.disabled = !historyTrigger;
        update.addEventListener('click', () => { if (editTrigger) { close(); editTrigger.click(); } });
        history.addEventListener('click', () => { if (historyTrigger) { close(); historyTrigger.click(); } });

        overlay.hidden = false;
    }

    async function open() {
        const player = await getPlayer(true);
        if (player) render(player);
    }

    function close() {
        if (overlay) overlay.hidden = true;
    }

    function markOnlineSelfTargets() {
        const color = String(window.NNOnlineGameConfig?.viewerColor || document.body?.dataset?.viewerColor || '').toLowerCase();
        if (!['white', 'black'].includes(color)) return;
        ['Fighter', 'Avatar', 'Name'].forEach(suffix => {
            const element = document.getElementById(color + suffix);
            if (!element) return;
            element.dataset.nnSelfProfile = '1';
            element.classList.add('nn-self-profile-target');
        });
    }

    async function isSelfChatTarget(target) {
        const message = target.closest('.nn-public-chat__message');
        if (!message) return false;
        const player = await getPlayer(false);
        if (!player) return false;
        const name = String(message.querySelector('.nn-public-chat__name')?.textContent || '').trim();
        return name !== '' && name === player.displayName;
    }

    document.addEventListener('click', event => {
        const direct = event.target.closest('[data-nn-self-profile="1"]');
        if (direct) {
            event.preventDefault();
            event.stopPropagation();
            void open();
            return;
        }

        const chatIdentity = event.target.closest('.nn-public-chat__name,.nn-public-chat__avatar');
        if (!chatIdentity) return;
        void isSelfChatTarget(chatIdentity).then(isSelf => {
            if (!isSelf) return;
            void open();
        });
    }, false);

    window.addEventListener('nn:player-session', event => {
        if (event.detail?.player) currentPlayer = normalizePlayer(event.detail.player);
    });

    window.addEventListener('pageshow', markOnlineSelfTargets);
    document.addEventListener('DOMContentLoaded', markOnlineSelfTargets, { once:true });
    window.setTimeout(markOnlineSelfTargets, 250);
    window.setTimeout(markOnlineSelfTargets, 900);

    void getPlayer(false);
    window.NNSelfProfileCard = Object.freeze({ open, close });
})();
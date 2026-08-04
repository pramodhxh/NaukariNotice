(() => {
    'use strict';

    if (window.NNQuickPlayTurnRingV2?.version === '20260805-2') return;

    const state = {
        timer:0,
        activeKey:'',
        turnStartSeconds:null
    };

    function normalize(value) {
        return String(value || '').trim().toLowerCase().replace(/\s+/g,' ');
    }

    function parseSeconds(value) {
        const text = String(value || '').trim();
        const match = text.match(/(\d+):(\d{1,2})(?::(\d{1,2}))?/);
        if (!match) return null;
        if (match[3] !== undefined) {
            return Number(match[1]) * 3600 + Number(match[2]) * 60 + Number(match[3]);
        }
        return Number(match[1]) * 60 + Number(match[2]);
    }

    function playedMoveCount() {
        const direct = Number.parseInt(String(document.getElementById('moveCount')?.textContent || ''),10);
        if (Number.isFinite(direct)) return direct;
        return document.querySelectorAll('#moveHistory [data-ply],#moveHistory li,#moveHistory .move-row').length;
    }

    function ensureRing(avatar) {
        if (!avatar) return null;
        let svg = avatar.querySelector(':scope > .nn-turn-ring');
        if (svg) return svg;

        svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
        svg.setAttribute('viewBox','0 0 40 40');
        svg.setAttribute('aria-hidden','true');
        svg.classList.add('nn-turn-ring');

        const track = document.createElementNS('http://www.w3.org/2000/svg','circle');
        track.setAttribute('cx','20');
        track.setAttribute('cy','20');
        track.setAttribute('r','15.9155');
        track.setAttribute('pathLength','100');
        track.classList.add('nn-turn-ring-track');

        const progress = document.createElementNS('http://www.w3.org/2000/svg','circle');
        progress.setAttribute('cx','20');
        progress.setAttribute('cy','20');
        progress.setAttribute('r','15.9155');
        progress.setAttribute('pathLength','100');
        progress.classList.add('nn-turn-ring-progress');

        svg.append(track,progress);
        avatar.appendChild(svg);
        return svg;
    }

    function livePlayers() {
        const viewerColor = normalize(window.NNOnlineGameConfig?.viewerColor);
        const white = {
            key:'white',
            card:document.getElementById('whiteFighter'),
            avatar:document.getElementById('whiteAvatar'),
            name:document.getElementById('whiteName')?.textContent || 'White'
        };
        const black = {
            key:'black',
            card:document.getElementById('blackFighter'),
            avatar:document.getElementById('blackAvatar'),
            name:document.getElementById('blackName')?.textContent || 'Black'
        };
        return [white,black].filter(player => player.card && player.avatar).map(player => ({
            ...player,
            self:player.key === viewerColor
        }));
    }

    function activeLivePlayer(players) {
        const status = normalize(document.getElementById('gameStatus')?.textContent);
        if (!status || !status.includes('to move')) return null;
        for (const player of players) {
            const name = normalize(player.name);
            if (name && (status === `${name} to move` || status.startsWith(`${name} `))) return player;
        }
        if (status.startsWith('white ')) return players.find(player => player.key === 'white') || null;
        if (status.startsWith('black ')) return players.find(player => player.key === 'black') || null;
        return null;
    }

    function currentMoveSeconds() {
        const moveClock = document.getElementById('moveClock');
        if (!moveClock || moveClock.hidden) return null;
        return parseSeconds(moveClock.textContent);
    }

    function hidePlayerRing(player) {
        player.card.classList.remove('nn-ring-self','nn-ring-opponent','nn-turn-active');
        const svg = player.avatar.querySelector(':scope > .nn-turn-ring');
        if (svg) svg.hidden = true;
    }

    function showActiveRing(player,percent) {
        const svg = ensureRing(player.avatar);
        if (!svg) return;
        svg.hidden = false;
        player.card.classList.toggle('nn-ring-self',player.self);
        player.card.classList.toggle('nn-ring-opponent',!player.self);
        player.card.classList.add('nn-turn-active');
        const progress = svg.querySelector('.nn-turn-ring-progress');
        if (progress) progress.style.strokeDashoffset = String(Math.max(0,Math.min(100,100 - percent)));
    }

    function hideAll(players) {
        state.activeKey = '';
        state.turnStartSeconds = null;
        players.forEach(hidePlayerRing);
    }

    function updateLive() {
        const players = livePlayers();
        if (players.length !== 2) return false;

        // No circular timer before the first completed move.
        if (playedMoveCount() < 1) {
            hideAll(players);
            return true;
        }

        const active = activeLivePlayer(players);
        const seconds = currentMoveSeconds();
        if (!active) {
            hideAll(players);
            return true;
        }

        if (state.activeKey !== active.key) {
            state.activeKey = active.key;
            state.turnStartSeconds = Number.isFinite(seconds) ? Math.max(1,seconds) : null;
        } else if (Number.isFinite(seconds) && (!Number.isFinite(state.turnStartSeconds) || seconds > state.turnStartSeconds)) {
            state.turnStartSeconds = Math.max(1,seconds);
        }

        const percent = Number.isFinite(seconds) && Number.isFinite(state.turnStartSeconds)
            ? Math.max(0,Math.min(100,(seconds / state.turnStartSeconds) * 100))
            : 100;

        players.forEach(player => {
            if (player.key === active.key) showActiveRing(player,percent);
            else hidePlayerRing(player);
        });
        return true;
    }

    function hideWaitingRings() {
        document.querySelectorAll('.quick-play-player-card').forEach(card => {
            card.classList.remove('nn-ring-self','nn-ring-opponent','nn-turn-active');
            const svg = card.querySelector('.quick-play-avatar > .nn-turn-ring');
            if (svg) svg.hidden = true;
        });
    }

    function tick() {
        if (!updateLive()) hideWaitingRings();
    }

    function start() {
        tick();
        state.timer = window.setInterval(tick,250);
        window.addEventListener('pagehide',() => window.clearInterval(state.timer),{once:true});
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true});
    else start();

    window.NNQuickPlayTurnRingV2 = Object.freeze({version:'20260805-2',refresh:tick});
})();

(() => {
    'use strict';

    if (window.NNQuickPlayTurnRingV2) return;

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

    function waitingPlayers() {
        return [...document.querySelectorAll('.quick-play-player-card')].map((card,index) => ({
            key:index === 0 ? 'self' : 'opponent',
            card,
            avatar:card.querySelector('.quick-play-avatar'),
            self:index === 0
        })).filter(player => player.avatar);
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

    function setProgress(player, percent, active) {
        ensureRing(player.avatar);
        player.card.classList.toggle('nn-ring-self',player.self);
        player.card.classList.toggle('nn-ring-opponent',!player.self);
        player.card.classList.toggle('nn-turn-active',active);
        const progress = player.avatar.querySelector('.nn-turn-ring-progress');
        if (progress) progress.style.strokeDashoffset = String(Math.max(0,Math.min(100,100 - percent)));
    }

    function updateWaiting() {
        const players = waitingPlayers();
        if (!players.length) return false;
        players.forEach(player => setProgress(player,100,false));
        return true;
    }

    function updateLive() {
        const players = livePlayers();
        if (players.length !== 2) return false;
        const active = activeLivePlayer(players);
        const seconds = currentMoveSeconds();

        if (!active) {
            state.activeKey = '';
            state.turnStartSeconds = null;
            players.forEach(player => setProgress(player,100,false));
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

        players.forEach(player => setProgress(player,player.key === active.key ? percent : 100,player.key === active.key));
        return true;
    }

    function tick() {
        if (!updateLive()) updateWaiting();
    }

    function start() {
        tick();
        state.timer = window.setInterval(tick,250);
        window.addEventListener('pagehide',() => window.clearInterval(state.timer),{once:true});
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true});
    else start();

    window.NNQuickPlayTurnRingV2 = Object.freeze({version:'20260805-1',refresh:tick});
})();

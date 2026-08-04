(() => {
    'use strict';

    if (window.NNQuickPlayTurnRing?.version === '20260805-2') return;

    const state = {
        activeKey:'',
        turnStartSeconds:0,
        lastMoveSeconds:null,
        timer:null
    };

    function normalize(value) {
        return String(value || '').trim().toLowerCase().replace(/\s+/g,' ');
    }

    function parseClock(value) {
        const match = String(value || '').match(/(?:(\d+):)?(\d{1,2})(?::(\d{1,2}))?/);
        if (!match) return null;
        if (match[3] !== undefined) {
            return Number(match[1] || 0) * 3600 + Number(match[2] || 0) * 60 + Number(match[3] || 0);
        }
        if (match[1] !== undefined) return Number(match[1] || 0) * 60 + Number(match[2] || 0);
        return Number(match[2] || 0);
    }

    function clearTurnClasses() {
        document.querySelectorAll('.quick-play-player-card,.fighter').forEach(card => {
            card.classList.remove('turn-active','turn-self','turn-opponent');
            card.classList.add('turn-ring-visible','turn-idle');
            const avatar = card.querySelector('.quick-play-avatar,.fighter-avatar');
            avatar?.style.setProperty('--turn-progress','360deg');
        });
    }

    function onlinePlayers() {
        const whiteCard = document.getElementById('whiteFighter');
        const blackCard = document.getElementById('blackFighter');
        if (!whiteCard || !blackCard) return [];
        return [
            {
                key:'white',
                card:whiteCard,
                avatar:document.getElementById('whiteAvatar'),
                name:document.getElementById('whiteName')?.textContent || 'White',
                clock:document.getElementById('whiteClock')
            },
            {
                key:'black',
                card:blackCard,
                avatar:document.getElementById('blackAvatar'),
                name:document.getElementById('blackName')?.textContent || 'Black',
                clock:document.getElementById('blackClock')
            }
        ];
    }

    function activeOnlinePlayer(players) {
        const status = normalize(document.getElementById('gameStatus')?.textContent);
        if (!status || !status.includes('to move')) return null;

        const byName = players.find(player => {
            const name = normalize(player.name);
            return name && (status.startsWith(name + ' ') || status === name + ' to move');
        });
        if (byName) return byName;

        if (status.startsWith('white ')) return players.find(player => player.key === 'white') || null;
        if (status.startsWith('black ')) return players.find(player => player.key === 'black') || null;
        return null;
    }

    function moveSeconds(active) {
        const moveClock = document.getElementById('moveClock');
        const moveValue = moveClock && !moveClock.hidden ? parseClock(moveClock.textContent) : null;
        if (Number.isFinite(moveValue)) return moveValue;
        const playerValue = parseClock(active?.clock?.textContent);
        return Number.isFinite(playerValue) ? playerValue : null;
    }

    function updateOnlineRing() {
        const players = onlinePlayers();
        if (!players.length) return false;

        players.forEach(player => {
            player.card.classList.add('turn-ring-visible');
            player.avatar?.style.setProperty('--turn-progress','360deg');
        });

        const active = activeOnlinePlayer(players);
        if (!active || !active.avatar) {
            clearTurnClasses();
            state.activeKey = '';
            return true;
        }

        const seconds = moveSeconds(active);
        if (state.activeKey !== active.key) {
            state.activeKey = active.key;
            state.turnStartSeconds = Math.max(1, Number(seconds || 60));
            state.lastMoveSeconds = seconds;
        } else if (Number.isFinite(seconds)) {
            if (seconds > state.turnStartSeconds + 1) state.turnStartSeconds = seconds;
            state.lastMoveSeconds = seconds;
        }

        const current = Number.isFinite(seconds) ? seconds : state.lastMoveSeconds;
        const fraction = Number.isFinite(current)
            ? Math.max(0,Math.min(1,current / Math.max(1,state.turnStartSeconds)))
            : 1;
        const degrees = Math.round(fraction * 360);
        const viewerColor = String(window.NNOnlineGameConfig?.viewerColor || '').toLowerCase();

        players.forEach(player => {
            const isActive = player.key === active.key;
            player.card.classList.toggle('turn-active',isActive);
            player.card.classList.toggle('turn-idle',!isActive);
            player.card.classList.toggle('turn-self',player.key === viewerColor);
            player.card.classList.toggle('turn-opponent',player.key !== viewerColor);
            player.avatar?.style.setProperty('--turn-progress',(isActive ? degrees : 360) + 'deg');
        });
        return true;
    }

    function tick() {
        if (!updateOnlineRing()) clearTurnClasses();
    }

    function start() {
        tick();
        state.timer = window.setInterval(tick,250);
        const observer = new MutationObserver(tick);
        observer.observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['hidden','class']});
        window.addEventListener('pagehide',() => {
            window.clearInterval(state.timer);
            observer.disconnect();
        },{once:true});
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true});
    else start();

    window.NNQuickPlayTurnRing = Object.freeze({version:'20260805-2',refresh:tick});
})();

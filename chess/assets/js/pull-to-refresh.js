(() => {
    'use strict';

    const isAndroidShell = /NNChessArenaAndroid\/0\.3/i.test(navigator.userAgent);
    const isBrowserLanding = document.body?.classList.contains('kingdom-body') && !isAndroidShell;
    const isLanding = document.body?.classList.contains('kingdom-body');

    function initLiveArenaStats() {
        if (!isLanding || window.__NN_LIVE_ARENA_STATS__) return;
        const sideActions = document.querySelector('.lobby-controls .side-actions');
        if (!sideActions) return;

        window.__NN_LIVE_ARENA_STATS__ = true;
        let liveData = null;
        let activeMode = 'online';

        const style = document.createElement('style');
        style.textContent = `
            .nn-live-arena-stats{display:flex;align-items:center;justify-content:center;gap:14px;width:min(360px,calc(100% - 42px));margin:8px auto 0;padding:6px 12px;border:1px solid rgba(236,181,82,.42);border-radius:999px;background:rgba(52,27,14,.52);box-shadow:inset 0 1px 0 rgba(255,231,170,.12),0 3px 10px rgba(32,14,7,.18);color:#ffe4a3;font:800 13px/1.2 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;letter-spacing:.1px;white-space:nowrap}
            .nn-live-arena-stats span{display:inline-flex;align-items:center;gap:4px;cursor:pointer;padding:2px 1px}
            .nn-live-arena-stats b{color:#fff0c3;font:inherit}
            .nn-online-sheet{position:fixed;inset:0;z-index:2147483000;display:grid;place-items:end center;background:rgba(12,6,3,.62)}
            .nn-online-sheet[hidden]{display:none}
            .nn-online-panel{width:min(430px,100%);max-height:72vh;overflow:hidden;border:1px solid rgba(236,181,82,.58);border-radius:20px 20px 0 0;background:#2d180f;color:#ffe8b5;box-shadow:0 -12px 42px rgba(0,0,0,.42)}
            .nn-online-head{display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-bottom:1px solid rgba(236,181,82,.22);font:800 14px/1.2 system-ui,sans-serif}
            .nn-online-close{border:0;background:transparent;color:#ffe8b5;font-size:22px;line-height:1;cursor:pointer}
            .nn-online-list{max-height:calc(72vh - 50px);overflow:auto;padding:7px 10px 12px}
            .nn-online-row{display:flex;align-items:center;gap:10px;padding:9px 4px;border-bottom:1px solid rgba(255,226,164,.09);cursor:pointer}
            .nn-online-row:focus-visible{outline:1px solid rgba(255,220,145,.8);outline-offset:-1px;border-radius:6px}
            .nn-online-avatar{width:34px;height:34px;flex:0 0 34px;border-radius:50%;object-fit:cover;background:#5a321b;border:1px solid rgba(236,181,82,.42);display:grid;place-items:center;font-size:16px;overflow:hidden}
            .nn-online-avatar img{width:100%;height:100%;object-fit:cover}
            .nn-online-copy{min-width:0;flex:1;display:grid;gap:2px}
            .nn-online-copy strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font:800 13px/1.2 system-ui,sans-serif;color:#fff0c7}
            .nn-online-copy small{font:700 11px/1.2 system-ui,sans-serif;color:#c9a56f}
            .nn-online-state{font-size:15px}
            .nn-online-empty{padding:22px 8px;text-align:center;color:#c9a56f;font:700 12px/1.3 system-ui,sans-serif}
            .nn-table-row{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:8px;padding:11px 4px;border-bottom:1px solid rgba(255,226,164,.09);font:800 12px/1.2 system-ui,sans-serif;cursor:pointer;border-radius:6px}
            .nn-table-row:active{background:rgba(255,224,160,.07)}
            .nn-table-row:focus-visible{outline:1px solid rgba(255,220,145,.8)}
            .nn-table-player{min-width:0;display:grid;gap:2px}.nn-table-player:last-child{text-align:right}.nn-table-player strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#fff0c7}.nn-table-player small{color:#c9a56f}.nn-table-vs{color:#d4a85d;font-size:11px}
            @media(max-width:360px){.nn-live-arena-stats{gap:9px;width:calc(100% - 28px);font-size:12px;padding-inline:9px}}
        `;
        document.head.appendChild(style);

        const bar = document.createElement('div');
        bar.className = 'nn-live-arena-stats';
        bar.setAttribute('aria-label', 'Live arena statistics');
        bar.innerHTML = '<span data-nn-open="online" role="button" tabindex="0" aria-label="Show online players">🟢 <b data-nn-stat="online">–</b></span>'
            + '<span data-nn-open="playing" role="button" tabindex="0" aria-label="Show playing tables">⚔ <b data-nn-stat="playing">–</b></span>'
            + '<span data-nn-open="waiting" role="button" tabindex="0" aria-label="Show waiting players">⏳ <b data-nn-stat="waiting">–</b></span>'
            + '<span data-nn-open="tables" role="button" tabindex="0" aria-label="Show live tables">♟ <b data-nn-stat="tables">–</b></span>';
        sideActions.insertAdjacentElement('afterend', bar);

        const sheet = document.createElement('div');
        sheet.className = 'nn-online-sheet';
        sheet.hidden = true;
        sheet.innerHTML = '<section class="nn-online-panel" role="dialog" aria-modal="true">'
            + '<div class="nn-online-head"><span data-nn-sheet-title></span><button class="nn-online-close" type="button" aria-label="Close">×</button></div>'
            + '<div class="nn-online-list"></div></section>';
        document.body.appendChild(sheet);

        const list = sheet.querySelector('.nn-online-list');
        const title = sheet.querySelector('[data-nn-sheet-title]');
        const labels = {
            online: ['🟢', 'Online Players', 'online'],
            playing: ['⚔', 'Playing Now', 'tables'],
            waiting: ['⏳', 'Waiting', 'waiting'],
            tables: ['♟', 'Live Tables', 'tables']
        };

        function openPlayerProfile(playerId) {
            const id = String(playerId || '').trim();
            if (!id || typeof window.NNOtherProfileCard?.open !== 'function') return;
            sheet.hidden = true;
            void window.NNOtherProfileCard.open(id);
        }

        function openLiveTable(gameId) {
            const id = String(gameId || '').trim();
            if (!id) return;
            sheet.hidden = true;
            const target = new URL('play-online.php', window.location.href);
            target.searchParams.set('game', id);
            window.location.assign(target.href);
        }

        function playerRow(player) {
            const row = document.createElement('div');
            row.className = 'nn-online-row';
            row.dataset.nnPlayerId = String(player.id || '');
            row.tabIndex = 0;
            row.setAttribute('role', 'button');
            row.setAttribute('aria-label', 'Open ' + String(player.name || 'player') + ' profile');
            const avatar = document.createElement('span');
            avatar.className = 'nn-online-avatar';
            if (player.avatar) {
                const img = document.createElement('img');
                img.src = player.avatar;
                img.alt = '';
                avatar.appendChild(img);
            } else avatar.textContent = '♟';

            const copy = document.createElement('span');
            copy.className = 'nn-online-copy';
            const name = document.createElement('strong');
            name.textContent = player.name || 'Player';
            const meta = document.createElement('small');
            meta.textContent = `★ ${Number(player.rating) || 1200}`;
            copy.append(name, meta);

            const state = document.createElement('span');
            state.className = 'nn-online-state';
            state.textContent = player.state === 'playing' ? '⚔' : (player.state === 'waiting' ? '⏳' : '🟢');
            row.append(avatar, copy, state);
            row.addEventListener('click', () => openPlayerProfile(player.id));
            row.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openPlayerProfile(player.id);
                }
            });
            return row;
        }

        function tableRow(table) {
            const row = document.createElement('div');
            row.className = 'nn-table-row';
            row.tabIndex = 0;
            row.setAttribute('role', 'button');
            row.setAttribute('aria-label', 'Watch ' + String(table.white?.name || 'White') + ' versus ' + String(table.black?.name || 'Black'));

            const white = document.createElement('span');
            white.className = 'nn-table-player';
            const whiteName = document.createElement('strong');
            whiteName.textContent = '♙ ' + String(table.white?.name || 'White');
            const whiteRating = document.createElement('small');
            whiteRating.textContent = '★ ' + String(Number(table.white?.rating) || 1200);
            white.append(whiteName, whiteRating);

            const vs = document.createElement('span');
            vs.className = 'nn-table-vs';
            vs.textContent = '👁';

            const black = document.createElement('span');
            black.className = 'nn-table-player';
            const blackName = document.createElement('strong');
            blackName.textContent = String(table.black?.name || 'Black') + ' ♟';
            const blackRating = document.createElement('small');
            blackRating.textContent = '★ ' + String(Number(table.black?.rating) || 1200);
            black.append(blackName, blackRating);

            row.append(white, vs, black);
            row.addEventListener('click', () => openLiveTable(table.id));
            row.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openLiveTable(table.id);
                }
            });
            return row;
        }

        function renderSheet() {
            const info = labels[activeMode] || labels.online;
            const tables = Array.isArray(liveData?.liveTables) ? liveData.liveTables : [];
            const count = (activeMode === 'playing' || activeMode === 'tables') ? tables.length : (Number(liveData?.[info[2]]) || 0);
            title.textContent = `${info[0]} ${info[1]} (${count})`;
            list.replaceChildren();

            if (activeMode === 'playing' || activeMode === 'tables') {
                if (!tables.length) {
                    const empty = document.createElement('div');
                    empty.className = 'nn-online-empty';
                    empty.textContent = 'No live tables';
                    list.appendChild(empty);
                    return;
                }
                tables.forEach(table => list.appendChild(tableRow(table)));
                return;
            }

            let players = Array.isArray(liveData?.players) ? liveData.players : [];
            if (activeMode === 'waiting') players = players.filter(player => player.state === 'waiting');
            if (!players.length) {
                const empty = document.createElement('div');
                empty.className = 'nn-online-empty';
                empty.textContent = activeMode === 'waiting' ? 'No players waiting' : 'No players online';
                list.appendChild(empty);
                return;
            }
            players.forEach(player => list.appendChild(playerRow(player)));
        }

        function openSheet(mode) {
            activeMode = mode;
            renderSheet();
            sheet.hidden = false;
        }
        function closeSheet() { sheet.hidden = true; }

        bar.querySelectorAll('[data-nn-open]').forEach(item => {
            const open = () => openSheet(item.dataset.nnOpen || 'online');
            item.addEventListener('click', open);
            item.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); open(); }
            });
        });
        sheet.querySelector('.nn-online-close')?.addEventListener('click', closeSheet);
        sheet.addEventListener('click', event => { if (event.target === sheet) closeSheet(); });

        async function refreshStats() {
            try {
                const response = await fetch('api/v1/arena-stats.php', {
                    method:'GET', credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}
                });
                if (!response.ok) return;
                const payload = await response.json();
                liveData = payload?.data || payload;
                ['online','playing','waiting','tables'].forEach(key => {
                    const node = bar.querySelector(`[data-nn-stat="${key}"]`);
                    const value = Number(liveData?.[key]);
                    if (node && Number.isFinite(value)) node.textContent = String(Math.max(0,Math.trunc(value)));
                });
                if (!sheet.hidden) renderSheet();
            } catch (error) {}
        }

        refreshStats();
        window.setInterval(refreshStats, 15000);
    }

    initLiveArenaStats();

    if (isAndroidShell) return;

    if (isBrowserLanding) {
        document.documentElement.style.overscrollBehaviorY = 'auto';
        document.body.style.overscrollBehaviorY = 'auto';
        const nativeScrollShim = document.createElement('span');
        nativeScrollShim.setAttribute('aria-hidden','true');
        nativeScrollShim.style.cssText = ['display:block','width:1px','height:2px','margin:0','padding:0','border:0','opacity:0','pointer-events:none'].join(';');
        document.body.appendChild(nativeScrollShim);
        return;
    }

    if (!('ontouchstart' in window) || window.__NN_CHESS_PULL_REFRESH__) return;
    window.__NN_CHESS_PULL_REFRESH__ = true;

    const TRIGGER_DISTANCE = 64;
    const MAX_DISTANCE = 112;
    const START_TOLERANCE = 3;
    let tracking = false;
    let refreshing = false;
    let startX = 0;
    let startY = 0;
    let distance = 0;

    const style = document.createElement('style');
    style.textContent = `
        html.nn-pull-refresh-enabled,html.nn-pull-refresh-enabled body{overscroll-behavior-y:contain}
        .nn-pull-refresh-scroll-shim{display:block;width:1px;height:3px;margin:0;padding:0;border:0;opacity:0;pointer-events:none}
        .nn-pull-refresh{position:fixed;top:max(10px,env(safe-area-inset-top));left:50%;z-index:2147483646;display:flex;align-items:center;gap:8px;min-height:38px;padding:8px 13px;border:1px solid rgba(255,214,132,.5);border-radius:999px;background:rgba(35,16,10,.96);color:#ffe0a3;box-shadow:0 10px 30px rgba(0,0,0,.36);font:700 12px/1.2 system-ui,sans-serif;pointer-events:none;opacity:0;transform:translate(-50%,-64px) scale(.92);transition:transform 160ms ease,opacity 160ms ease;will-change:transform,opacity}
        .nn-pull-refresh.visible{opacity:1}.nn-pull-refresh-icon{display:grid;place-items:center;width:22px;height:22px;border:2px solid rgba(255,224,163,.34);border-top-color:#ffe0a3;border-radius:50%;font-size:0;transform:rotate(var(--nn-pull-rotation,0deg))}.nn-pull-refresh.ready .nn-pull-refresh-icon{border-top-color:#7ef3a5}.nn-pull-refresh.refreshing .nn-pull-refresh-icon{animation:nn-pull-spin .72s linear infinite}@keyframes nn-pull-spin{to{transform:rotate(360deg)}}
    `;
    document.head.appendChild(style);
    document.documentElement.classList.add('nn-pull-refresh-enabled');

    const scrollShim = document.createElement('span');
    scrollShim.className = 'nn-pull-refresh-scroll-shim';
    scrollShim.setAttribute('aria-hidden','true');
    document.body.appendChild(scrollShim);

    const indicator = document.createElement('div');
    indicator.className = 'nn-pull-refresh';
    indicator.setAttribute('role','status');
    indicator.setAttribute('aria-live','polite');
    const icon = document.createElement('span');
    icon.className = 'nn-pull-refresh-icon';
    const label = document.createElement('span');
    label.textContent = 'Pull to refresh';
    indicator.append(icon,label);
    document.body.appendChild(indicator);

    function pageAtTop() {
        return Math.max(window.scrollY || 0,document.documentElement?.scrollTop || 0,document.body?.scrollTop || 0) <= START_TOLERANCE;
    }
    function interactionBlocked(target) {
        if (!(target instanceof Element)) return false;
        if (target.closest('input, textarea, select, [contenteditable="true"]')) return true;
        return Boolean(document.querySelector('.arena-modal:not([hidden]), .friend-modal:not([hidden]), .modal.show, dialog[open], [aria-modal="true"]:not([hidden])'));
    }
    function resetIndicator() {
        tracking = false;distance = 0;indicator.classList.remove('visible','ready');indicator.style.transform = 'translate(-50%, -64px) scale(.92)';indicator.style.removeProperty('--nn-pull-rotation');label.textContent = 'Pull to refresh';
    }

    window.addEventListener('touchstart',event => {
        if (refreshing || event.touches.length !== 1 || !pageAtTop() || interactionBlocked(event.target)) { tracking = false; return; }
        const touch = event.touches[0];startX = touch.clientX;startY = touch.clientY;distance = 0;tracking = true;
    },{passive:true,capture:true});

    window.addEventListener('touchmove',event => {
        if (!tracking || refreshing || event.touches.length !== 1) return;
        const touch = event.touches[0];
        const deltaX = touch.clientX - startX;
        const deltaY = touch.clientY - startY;
        if (deltaY <= 0 || Math.abs(deltaX) > deltaY * .8 || !pageAtTop()) { if (deltaY < -8 || Math.abs(deltaX) > 24) resetIndicator(); return; }
        distance = Math.min(MAX_DISTANCE,deltaY * .72);
        if (distance < 5) return;
        if (event.cancelable) event.preventDefault();
        const progress = Math.min(1,distance / TRIGGER_DISTANCE);
        const y = -52 + distance * .72;
        indicator.classList.add('visible');indicator.classList.toggle('ready',progress >= 1);indicator.style.transform = `translate(-50%, ${y}px) scale(${.92 + progress * .08})`;indicator.style.setProperty('--nn-pull-rotation',`${Math.round(progress * 300)}deg`);label.textContent = progress >= 1 ? 'Release to refresh' : 'Pull to refresh';
    },{passive:false,capture:true});

    window.addEventListener('touchend',() => {
        if (!tracking || refreshing) return;
        const shouldRefresh = distance >= TRIGGER_DISTANCE;tracking = false;
        if (!shouldRefresh) { resetIndicator(); return; }
        refreshing = true;indicator.classList.add('visible','refreshing');indicator.classList.remove('ready');indicator.style.transform = 'translate(-50%, 0) scale(1)';label.textContent = 'Refreshing…';window.setTimeout(() => window.location.reload(),120);
    },{passive:true,capture:true});

    window.addEventListener('touchcancel',resetIndicator,{passive:true,capture:true});
})();
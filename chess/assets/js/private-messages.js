(() => {
    'use strict';

    if (window.NNPrivateMessages) return;

    const endpoint = 'api/v1/private-messages.php';
    const edgeGap = 6;
    let overlay = null;
    let card = null;
    let dragHandle = null;
    let list = null;
    let status = null;
    let older = null;
    let csrfToken = '';
    let nextBefore = 0;
    let loading = false;
    let dragState = null;
    let userPositioned = false;
    let touchDragState = null;

    function addStyles() {
        if (document.getElementById('nnPrivateMessagesStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnPrivateMessagesStyles';
        style.textContent = `
        .nn-pm-overlay{position:fixed;inset:0;z-index:10135;display:block;padding:0;background:rgba(0,0,0,.40)}
        .nn-pm-overlay[hidden]{display:none!important}
        .nn-pm-card{position:absolute;left:50%;top:20px;transform:translateX(-50%);width:min(286px,calc(100vw - 14px));max-height:calc(100dvh - 24px);display:flex;flex-direction:column;border:2px solid #5a4c3e;border-radius:7px;background:linear-gradient(180deg,#5a5045,#3a342d);box-shadow:0 14px 42px rgba(0,0,0,.7),inset 0 0 0 1px rgba(221,200,169,.12);color:#f1e6d7;font-family:inherit;overflow:hidden;will-change:left,top;touch-action:auto}
        .nn-pm-card.dragging{box-shadow:0 18px 54px rgba(0,0,0,.78),0 0 0 2px rgba(220,185,122,.16);transition:none!important}
        .nn-pm-top{position:relative;display:flex;align-items:center;padding:7px 10px 5px;cursor:grab;touch-action:none;overscroll-behavior:none;user-select:none;-webkit-user-select:none;-webkit-touch-callout:none}.nn-pm-card.dragging .nn-pm-top{cursor:grabbing}.nn-pm-title{flex:1;height:34px;display:grid;place-items:center;border:2px solid #6c5c4a;border-radius:4px;background:#2b2825;color:#a99b8c;font-size:13px;pointer-events:none}.nn-pm-close{position:absolute;right:-1px;top:-1px;width:34px;height:34px;border:3px solid #7b6a55;border-radius:50%;background:#4d4439;color:#dfccb1;font-size:23px;line-height:26px;font-weight:900;cursor:pointer;touch-action:manipulation}
        .nn-pm-toolbar{display:flex;justify-content:space-between;padding:3px 9px 5px}.nn-pm-tool{width:30px;height:30px;border:1px solid #8b755b;border-radius:3px;background:linear-gradient(180deg,#77695a,#55493d);color:#eee4d6;font-size:17px;cursor:pointer}.nn-pm-tool:disabled{opacity:.45;cursor:default}
        .nn-pm-list{flex:1;min-height:190px;max-height:310px;overflow:auto;border-top:1px solid #38312b;border-bottom:1px solid #38312b;background:rgba(43,38,33,.62);scrollbar-width:thin;-webkit-overflow-scrolling:touch}
        .nn-pm-empty{padding:28px 14px;text-align:center;color:#c7b8a5;font-size:11px}
        .nn-pm-row{position:relative;padding:7px 34px 7px 7px;border-bottom:1px solid #403832;background:linear-gradient(180deg,rgba(112,102,91,.45),rgba(80,72,64,.45));cursor:pointer}.nn-pm-row:last-child{border-bottom:0}.nn-pm-row:hover{background:linear-gradient(180deg,rgba(126,113,99,.55),rgba(88,79,69,.55))}.nn-pm-meta{display:flex;gap:8px;align-items:center}.nn-pm-name{min-width:0;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#ece2d2;font-size:12px;font-style:italic}.nn-pm-row.unread .nn-pm-name{color:#ffe665;font-weight:800}.nn-pm-time{color:#e1d8ca;font-size:10px;white-space:nowrap}.nn-pm-text{margin-top:3px;color:#f1e8dc;font-size:12px;line-height:1.3;white-space:pre-wrap;overflow-wrap:anywhere}.nn-pm-row.unread .nn-pm-text{color:#fff477}.nn-pm-select{position:absolute;right:8px;top:9px;width:15px;height:15px;accent-color:#d3ad69;cursor:pointer}
        .nn-pm-status{min-height:0;padding:0 8px;color:#e3c890;font-size:10px;text-align:center}.nn-pm-status:not(:empty){padding-top:6px}.nn-pm-status.error{color:#ffad9d}
        .nn-pm-older{border:0;background:none;color:#ffe55d;text-decoration:underline;text-align:left;padding:5px 8px 7px;font:inherit;font-size:11px;cursor:pointer}.nn-pm-older[hidden]{display:none!important}
        @media(max-width:380px){.nn-pm-card{width:min(286px,calc(100vw - 8px));max-height:calc(100dvh - 10px)}.nn-pm-list{max-height:calc(100dvh - 150px)}}
        `;
        document.head.appendChild(style);
    }

    function viewportBounds() {
        const viewport = window.visualViewport;
        return {
            left: viewport ? viewport.offsetLeft : 0,
            top: viewport ? viewport.offsetTop : 0,
            width: viewport ? viewport.width : window.innerWidth,
            height: viewport ? viewport.height : window.innerHeight
        };
    }

    function clampPosition(left, top) {
        if (!card) return { left, top };
        const bounds = viewportBounds();
        const width = card.offsetWidth;
        const height = card.offsetHeight;
        const minLeft = bounds.left + edgeGap;
        const minTop = bounds.top + edgeGap;
        const maxLeft = Math.max(minLeft, bounds.left + bounds.width - width - edgeGap);
        const maxTop = Math.max(minTop, bounds.top + bounds.height - height - edgeGap);
        return {
            left: Math.min(maxLeft, Math.max(minLeft, left)),
            top: Math.min(maxTop, Math.max(minTop, top))
        };
    }

    function setPosition(left, top, markUser = true) {
        if (!card) return;
        const next = clampPosition(left, top);
        card.style.transform = 'none';
        card.style.left = Math.round(next.left) + 'px';
        card.style.top = Math.round(next.top) + 'px';
        if (markUser) userPositioned = true;
    }

    function centerCard() {
        if (!card) return;
        const bounds = viewportBounds();
        const left = bounds.left + Math.max(edgeGap, (bounds.width - card.offsetWidth) / 2);
        const top = bounds.top + Math.max(edgeGap, Math.min(20, (bounds.height - card.offsetHeight) / 2));
        setPosition(left, top, false);
        userPositioned = false;
    }

    function keepVisible() {
        if (!card || overlay?.hidden) return;
        if (!userPositioned) {
            centerCard();
            return;
        }
        const rect = card.getBoundingClientRect();
        setPosition(rect.left, rect.top, true);
    }

    function beginDrag(event) {
        if (!card || (event.pointerType === 'mouse' && event.button !== 0)) return;
        if (event.target.closest('button,input,a')) return;
        if (event.pointerType === 'touch') return;
        const rect = card.getBoundingClientRect();
        setPosition(rect.left, rect.top, true);
        dragState = {
            pointerId: event.pointerId,
            offsetX: event.clientX - rect.left,
            offsetY: event.clientY - rect.top
        };
        card.classList.add('dragging');
        dragHandle?.setPointerCapture?.(event.pointerId);
        event.preventDefault();
    }

    function moveDrag(event) {
        if (!dragState || event.pointerId !== dragState.pointerId) return;
        setPosition(event.clientX - dragState.offsetX, event.clientY - dragState.offsetY, true);
        event.preventDefault();
    }

    function endDrag(event) {
        if (!dragState || event.pointerId !== dragState.pointerId) return;
        try { dragHandle?.releasePointerCapture?.(event.pointerId); } catch (error) {}
        dragState = null;
        card?.classList.remove('dragging');
    }

    function beginTouchDrag(event) {
        if (!card || !event.touches || event.touches.length !== 1) return;
        if (event.target.closest('button,input,a')) return;
        const touch = event.touches[0];
        const rect = card.getBoundingClientRect();
        setPosition(rect.left, rect.top, true);
        touchDragState = {
            identifier: touch.identifier,
            offsetX: touch.clientX - rect.left,
            offsetY: touch.clientY - rect.top
        };
        card.classList.add('dragging');
        event.preventDefault();
    }

    function moveTouchDrag(event) {
        if (!touchDragState || !event.touches) return;
        const touch = [...event.touches].find(item => item.identifier === touchDragState.identifier);
        if (!touch) return;
        setPosition(touch.clientX - touchDragState.offsetX, touch.clientY - touchDragState.offsetY, true);
        event.preventDefault();
    }

    function endTouchDrag(event) {
        if (!touchDragState) return;
        const stillActive = event.touches && [...event.touches].some(item => item.identifier === touchDragState.identifier);
        if (stillActive) return;
        touchDragState = null;
        card?.classList.remove('dragging');
        if (event.cancelable) event.preventDefault();
    }

    function build() {
        if (overlay) return;
        addStyles();
        overlay = document.createElement('div');
        overlay.className = 'nn-pm-overlay';
        overlay.hidden = true;
        overlay.innerHTML = `
        <section class="nn-pm-card" role="dialog" aria-modal="true" aria-label="Recent private messages">
            <div class="nn-pm-top" title="Drag to move"><div class="nn-pm-title">Recent private message</div><button class="nn-pm-close" type="button" aria-label="Close private messages">×</button></div>
            <div class="nn-pm-toolbar"><button class="nn-pm-tool" type="button" data-pm-compose aria-label="New private message">♙+</button><button class="nn-pm-tool" type="button" data-pm-delete aria-label="Delete selected messages">▱</button></div>
            <div class="nn-pm-list"></div>
            <div class="nn-pm-status" role="status" aria-live="polite"></div>
            <button class="nn-pm-older" type="button" hidden>View older message</button>
        </section>`;
        document.body.appendChild(overlay);
        card = overlay.querySelector('.nn-pm-card');
        dragHandle = overlay.querySelector('.nn-pm-top');
        list = overlay.querySelector('.nn-pm-list');
        status = overlay.querySelector('.nn-pm-status');
        older = overlay.querySelector('.nn-pm-older');
        overlay.querySelector('.nn-pm-close')?.addEventListener('click', close);
        overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
        overlay.querySelector('[data-pm-compose]')?.addEventListener('click', () => setStatus('Open a player profile and tap Send PM to start a new conversation.'));
        overlay.querySelector('[data-pm-delete]')?.addEventListener('click', deleteSelected);
        older?.addEventListener('click', () => load(false));
        dragHandle?.addEventListener('pointerdown', beginDrag);
        dragHandle?.addEventListener('pointermove', moveDrag);
        dragHandle?.addEventListener('pointerup', endDrag);
        dragHandle?.addEventListener('pointercancel', endDrag);
        dragHandle?.addEventListener('touchstart', beginTouchDrag, { passive:false });
        window.addEventListener('touchmove', moveTouchDrag, { passive:false });
        window.addEventListener('touchend', endTouchDrag, { passive:false });
        window.addEventListener('touchcancel', endTouchDrag, { passive:false });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !overlay.hidden) close(); });
        window.addEventListener('resize', keepVisible, { passive:true });
        window.visualViewport?.addEventListener('resize', keepVisible, { passive:true });
        window.visualViewport?.addEventListener('scroll', keepVisible, { passive:true });
    }

    function setStatus(text, error = false) {
        if (!status) return;
        status.textContent = String(text || '');
        status.classList.toggle('error', error);
    }

    function formatTime(value) {
        const date = new Date(String(value || '').replace(' ', 'T') + 'Z');
        if (Number.isNaN(date.getTime())) return '';
        const now = new Date();
        const sameDay = date.toDateString() === now.toDateString();
        return sameDay
            ? date.toLocaleTimeString([], { hour:'2-digit', minute:'2-digit' })
            : date.toLocaleDateString([], { day:'2-digit', month:'2-digit' }) + ' ' + date.toLocaleTimeString([], { hour:'2-digit', minute:'2-digit' });
    }

    function render(messages, append = false) {
        if (!list) return;
        if (!append) list.replaceChildren();
        if (!messages.length && !append) {
            const empty = document.createElement('div');
            empty.className = 'nn-pm-empty';
            empty.textContent = 'No private messages yet.';
            list.appendChild(empty);
            return;
        }
        messages.forEach(message => {
            const row = document.createElement('article');
            row.className = 'nn-pm-row' + (!message.read && message.direction === 'incoming' ? ' unread' : '');
            row.dataset.messageId = String(message.id || '');
            row.dataset.playerId = String(message.player?.id || '');
            const meta = document.createElement('div'); meta.className = 'nn-pm-meta';
            const name = document.createElement('span'); name.className = 'nn-pm-name'; name.textContent = String(message.player?.displayName || 'Player');
            const time = document.createElement('time'); time.className = 'nn-pm-time'; time.textContent = formatTime(message.createdAt);
            const text = document.createElement('div'); text.className = 'nn-pm-text'; text.textContent = String(message.message || '');
            const checkbox = document.createElement('input'); checkbox.type = 'checkbox'; checkbox.className = 'nn-pm-select'; checkbox.setAttribute('aria-label','Select message');
            checkbox.addEventListener('click', event => event.stopPropagation());
            meta.append(name,time); row.append(meta,text,checkbox);
            row.addEventListener('click', () => {
                const playerId = String(row.dataset.playerId || '');
                if (playerId && window.NNOtherProfileCard?.open) { close(); window.NNOtherProfileCard.open(playerId); }
            });
            list.appendChild(row);
        });
    }

    async function request(method = 'GET', body = null, before = 0) {
        const headers = { Accept:'application/json' };
        let url = endpoint;
        if (method === 'GET' && before > 0) url += '?before=' + encodeURIComponent(before);
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = String(window.NNChessSession?.getCsrfToken?.() || csrfToken || '');
        }
        const response = await fetch(url, { method, credentials:'same-origin', cache:'no-store', headers, body:body === null ? null : JSON.stringify(body) });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) throw new Error(payload?.error?.message || 'Private messages are unavailable.');
        if (payload.data?.csrfToken) csrfToken = String(payload.data.csrfToken);
        return payload.data || {};
    }

    async function load(reset = true) {
        if (loading) return;
        loading = true;
        setStatus(reset ? 'Loading messages…' : 'Loading older messages…');
        try {
            const before = reset ? 0 : nextBefore;
            const data = await request('GET', null, before);
            const messages = Array.isArray(data.messages) ? data.messages : [];
            render(messages, !reset);
            nextBefore = Number(data.nextBefore || 0);
            if (older) older.hidden = data.hasMore !== true;
            setStatus('');
            requestAnimationFrame(keepVisible);
        } catch (error) {
            setStatus(error.message || 'Private messages are unavailable.', true);
        } finally {
            loading = false;
        }
    }

    async function deleteSelected() {
        const ids = [...(list?.querySelectorAll('.nn-pm-select:checked') || [])].map(box => Number(box.closest('.nn-pm-row')?.dataset.messageId || 0)).filter(Boolean);
        if (!ids.length) { setStatus('Select at least one message.'); return; }
        setStatus('Deleting selected messages…');
        try {
            await request('POST', { action:'delete', ids });
            await load(true);
        } catch (error) {
            setStatus(error.message || 'Messages could not be deleted.', true);
        }
    }

    function open() {
        build();
        overlay.hidden = false;
        nextBefore = 0;
        requestAnimationFrame(keepVisible);
        void load(true);
    }

    function close() {
        if (overlay) overlay.hidden = true;
        dragState = null;
        touchDragState = null;
        card?.classList.remove('dragging');
    }

    build();
    window.NNPrivateMessages = Object.freeze({ open, close, refresh:() => load(true) });
})();
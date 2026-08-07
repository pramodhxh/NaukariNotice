(() => {
    'use strict';

    if (window.NNPublicChat) return;

    const endpoint = 'api/v1/public-chat.php';
    const pollIntervalMs = 3000;
    const edgeGap = 6;
    let panel = null;
    let chatWindow = null;
    let dragHandle = null;
    let list = null;
    let form = null;
    let input = null;
    let status = null;
    let sendButton = null;
    let canSend = false;
    let isOpen = false;
    let isLoading = false;
    let lastMessageId = 0;
    let pollTimer = 0;
    let dragState = null;
    let userPositioned = false;
    let keyboardOpen = false;
    const seenIds = new Set();

    function addStyles() {
        if (document.getElementById('nnPublicChatStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnPublicChatStyles';
        style.textContent = `
            .nn-public-chat{position:fixed;inset:0;z-index:10040;pointer-events:none;background:transparent;color:#fff7df}
            .nn-public-chat[hidden]{display:none!important}
            .nn-public-chat__panel{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);pointer-events:auto;width:min(460px,calc(100vw - 24px));height:min(620px,calc(100dvh - 96px));max-height:calc(100dvh - 12px);min-width:min(300px,calc(100vw - 24px));min-height:260px;display:flex;flex-direction:column;overflow:hidden;border:1px solid rgba(255,219,132,.4);border-radius:22px;background:linear-gradient(180deg,#21180f 0%,#120d09 100%);box-shadow:0 18px 55px rgba(0,0,0,.58),inset 0 1px 0 rgba(255,255,255,.08);will-change:left,top,height,max-height;contain:layout paint}
            .nn-public-chat__panel.dragging{box-shadow:0 24px 70px rgba(0,0,0,.68),0 0 0 2px rgba(255,205,91,.16);transition:none!important}
            .nn-public-chat__head{display:flex;align-items:center;gap:10px;flex:0 0 auto;padding:12px 12px 10px;border-bottom:1px solid rgba(255,219,132,.16);background:linear-gradient(180deg,rgba(119,67,25,.55),rgba(40,25,14,.42));cursor:grab;touch-action:none;user-select:none;-webkit-user-select:none}
            .nn-public-chat__panel.dragging .nn-public-chat__head{cursor:grabbing}
            .nn-public-chat__head-icon{display:grid;place-items:center;width:38px;height:38px;flex:0 0 38px;border-radius:12px;background:rgba(255,198,70,.14);font-size:21px;pointer-events:none}
            .nn-public-chat__head-copy{min-width:0;flex:1;pointer-events:none}.nn-public-chat__head-copy strong{display:block;font-size:15px}.nn-public-chat__head-copy small{display:block;margin-top:2px;color:#d3c3a3;font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .nn-public-chat__close{width:36px;height:36px;flex:0 0 36px;border:0;border-radius:11px;background:rgba(255,255,255,.08);color:#fff;font-size:23px;cursor:pointer;touch-action:manipulation}
            .nn-public-chat__list{flex:1 1 auto;min-height:0;overflow:auto;padding:12px;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;scrollbar-width:thin}
            .nn-public-chat__empty{display:grid;place-items:center;min-height:100%;padding:30px 16px;text-align:center;color:#c8b99b}.nn-public-chat__empty b{display:block;margin-bottom:5px;color:#ffe2a0}
            .nn-public-chat__message{display:grid;grid-template-columns:36px minmax(0,1fr);gap:8px;margin:0 0 11px}
            .nn-public-chat__avatar{width:36px;height:36px;border-radius:50%;object-fit:cover;background:#5d4225;border:1px solid rgba(255,219,132,.35);display:grid;place-items:center;font-weight:800;color:#ffe4a7}
            .nn-public-chat__bubble{min-width:0;padding:8px 10px;border-radius:4px 13px 13px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.06)}
            .nn-public-chat__meta{display:flex;align-items:baseline;gap:7px;min-width:0;margin-bottom:3px}.nn-public-chat__name{max-width:70%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#ffd979;font-size:12px;font-weight:800}.nn-public-chat__time{margin-left:auto;color:#9f927d;font-size:10px;white-space:nowrap}
            .nn-public-chat__text{white-space:pre-wrap;overflow-wrap:anywhere;color:#f5ebd5;font-size:13px;line-height:1.36}
            .nn-public-chat__status{flex:0 0 auto;min-height:25px;padding:5px 12px 0;color:#c7b793;font-size:11px}.nn-public-chat__status.error{color:#ffad9d}
            .nn-public-chat__form{position:relative;z-index:2;flex:0 0 auto;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:7px;padding:7px 10px max(10px,env(safe-area-inset-bottom));background:#120d09}
            .nn-public-chat__input{width:100%;min-width:0;height:42px;border:1px solid rgba(255,219,132,.22);border-radius:12px;background:#0e0a07;color:#fff7e7;padding:0 12px;font-size:16px;outline:none}.nn-public-chat__input:focus{border-color:#d6a640;box-shadow:0 0 0 3px rgba(214,166,64,.12)}
            .nn-public-chat__send{min-width:66px;height:42px;border:0;border-radius:12px;padding:0 13px;background:linear-gradient(180deg,#d9ab43,#9b691c);color:#1a1005;font-weight:900;cursor:pointer;touch-action:manipulation}.nn-public-chat__send:disabled{opacity:.5;cursor:not-allowed}
            .nn-public-chat__login{flex:0 0 auto;margin:0 10px max(10px,env(safe-area-inset-bottom));padding:9px 10px;border:1px solid rgba(255,219,132,.18);border-radius:11px;background:rgba(255,199,70,.07);color:#d7c5a4;font-size:11px;text-align:center}.nn-public-chat__login button{border:0;background:none;color:#ffd66d;font:inherit;font-weight:800;text-decoration:underline;cursor:pointer}
            @media (max-width:699.98px){
                .nn-public-chat__panel{width:min(430px,calc(100vw - 12px));height:min(560px,calc(100dvh - 74px));max-height:calc(100dvh - 12px);min-width:min(280px,calc(100vw - 12px));min-height:240px;border-radius:17px}
                .nn-public-chat__head{padding:9px 9px 8px}.nn-public-chat__head-icon{width:34px;height:34px;flex-basis:34px;font-size:19px}.nn-public-chat__close{width:34px;height:34px;flex-basis:34px}
                .nn-public-chat__list{padding:9px}.nn-public-chat__message{grid-template-columns:32px minmax(0,1fr);gap:7px;margin-bottom:9px}.nn-public-chat__avatar{width:32px;height:32px}.nn-public-chat__bubble{padding:7px 9px}.nn-public-chat__form{padding:6px 8px max(8px,env(safe-area-inset-bottom))}
                .nn-public-chat__panel.keyboard-open{border-radius:14px}
            }
            @media (max-height:520px){.nn-public-chat__panel{height:calc(100dvh - 12px);min-height:220px}.nn-public-chat__head-copy small{display:none}.nn-public-chat__list{padding:7px}.nn-public-chat__form{padding-top:5px}}
        `;
        document.head.appendChild(style);
    }

    function initials(name) {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return 'P';
        return (parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : parts[0][0]).toUpperCase();
    }

    function formatTime(value) {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return '';
        return new Intl.DateTimeFormat(undefined, { hour:'numeric', minute:'2-digit' }).format(date);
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

    function syncVisibleViewport() {
        if (!chatWindow || !isOpen) return;
        const bounds = viewportBounds();
        const layoutHeight = Math.max(window.innerHeight || 0, document.documentElement.clientHeight || 0);
        keyboardOpen = Boolean(window.visualViewport && bounds.height < layoutHeight - 120);
        chatWindow.classList.toggle('keyboard-open', keyboardOpen);

        const availableHeight = Math.max(220, Math.floor(bounds.height - (edgeGap * 2)));
        chatWindow.style.maxHeight = availableHeight + 'px';
        if (chatWindow.offsetHeight > availableHeight) {
            chatWindow.style.height = availableHeight + 'px';
        } else if (!keyboardOpen) {
            chatWindow.style.height = '';
        }

        if (keyboardOpen && input && document.activeElement === input) {
            const rect = chatWindow.getBoundingClientRect();
            const targetTop = bounds.top + bounds.height - chatWindow.offsetHeight - edgeGap;
            setWindowPosition(rect.left, targetTop, true);
            requestAnimationFrame(() => {
                if (list) list.scrollTop = list.scrollHeight;
            });
            return;
        }

        keepWindowVisible();
    }

    function clampPosition(left, top) {
        if (!chatWindow) return { left, top };
        const bounds = viewportBounds();
        const width = chatWindow.offsetWidth;
        const height = chatWindow.offsetHeight;
        const minLeft = bounds.left + edgeGap;
        const minTop = bounds.top + edgeGap;
        const maxLeft = Math.max(minLeft, bounds.left + bounds.width - width - edgeGap);
        const maxTop = Math.max(minTop, bounds.top + bounds.height - height - edgeGap);
        return {
            left: Math.min(maxLeft, Math.max(minLeft, left)),
            top: Math.min(maxTop, Math.max(minTop, top))
        };
    }

    function setWindowPosition(left, top, markUser = true) {
        if (!chatWindow) return;
        const next = clampPosition(left, top);
        chatWindow.style.transform = 'none';
        chatWindow.style.left = Math.round(next.left) + 'px';
        chatWindow.style.top = Math.round(next.top) + 'px';
        if (markUser) userPositioned = true;
    }

    function centerWindow() {
        if (!chatWindow) return;
        const bounds = viewportBounds();
        const left = bounds.left + Math.max(edgeGap, (bounds.width - chatWindow.offsetWidth) / 2);
        const top = bounds.top + Math.max(edgeGap, (bounds.height - chatWindow.offsetHeight) / 2);
        setWindowPosition(left, top, false);
        userPositioned = false;
    }

    function keepWindowVisible() {
        if (!chatWindow || !isOpen) return;
        if (!userPositioned) {
            centerWindow();
            return;
        }
        const rect = chatWindow.getBoundingClientRect();
        setWindowPosition(rect.left, rect.top, true);
    }

    function beginDrag(event) {
        if (!chatWindow || event.button > 0) return;
        if (event.target.closest('button,input,a')) return;
        const rect = chatWindow.getBoundingClientRect();
        setWindowPosition(rect.left, rect.top, true);
        dragState = {
            pointerId: event.pointerId,
            offsetX: event.clientX - rect.left,
            offsetY: event.clientY - rect.top
        };
        chatWindow.classList.add('dragging');
        dragHandle?.setPointerCapture?.(event.pointerId);
        event.preventDefault();
    }

    function moveDrag(event) {
        if (!dragState || event.pointerId !== dragState.pointerId) return;
        setWindowPosition(event.clientX - dragState.offsetX, event.clientY - dragState.offsetY, true);
        event.preventDefault();
    }

    function endDrag(event) {
        if (!dragState || event.pointerId !== dragState.pointerId) return;
        try { dragHandle?.releasePointerCapture?.(event.pointerId); } catch (error) {}
        dragState = null;
        chatWindow?.classList.remove('dragging');
    }

    function buildPanel() {
        if (panel) return;
        addStyles();
        panel = document.createElement('div');
        panel.className = 'nn-public-chat';
        panel.hidden = true;
        panel.innerHTML = `
            <section class="nn-public-chat__panel" role="dialog" aria-modal="false" aria-labelledby="nnPublicChatTitle">
                <header class="nn-public-chat__head" title="Drag to move chat">
                    <span class="nn-public-chat__head-icon" aria-hidden="true">💬</span>
                    <div class="nn-public-chat__head-copy"><strong id="nnPublicChatTitle">Public Chat</strong><small>Drag this bar to move · Talk with lobby players</small></div>
                    <button class="nn-public-chat__close" type="button" aria-label="Close public chat">×</button>
                </header>
                <div class="nn-public-chat__list" aria-live="polite"><div class="nn-public-chat__empty"><div><b>Welcome to Public Chat</b>Messages from online players will appear here.</div></div></div>
                <div class="nn-public-chat__status" role="status" aria-live="polite"></div>
                <form class="nn-public-chat__form" autocomplete="off">
                    <input class="nn-public-chat__input" type="text" maxlength="300" placeholder="Type a message…" aria-label="Public chat message">
                    <button class="nn-public-chat__send" type="submit">Send</button>
                </form>
                <div class="nn-public-chat__login" hidden>Connect Google or Facebook to send messages. <button type="button">Open account</button></div>
            </section>`;
        document.body.appendChild(panel);
        chatWindow = panel.querySelector('.nn-public-chat__panel');
        dragHandle = panel.querySelector('.nn-public-chat__head');
        list = panel.querySelector('.nn-public-chat__list');
        form = panel.querySelector('.nn-public-chat__form');
        input = panel.querySelector('.nn-public-chat__input');
        status = panel.querySelector('.nn-public-chat__status');
        sendButton = panel.querySelector('.nn-public-chat__send');

        panel.querySelector('.nn-public-chat__close')?.addEventListener('click', close);
        panel.querySelector('.nn-public-chat__login button')?.addEventListener('click', () => {
            close();
            document.querySelector('[data-modal="accountModal"]')?.click();
        });
        form?.addEventListener('submit', sendMessage);
        dragHandle?.addEventListener('pointerdown', beginDrag);
        dragHandle?.addEventListener('pointermove', moveDrag);
        dragHandle?.addEventListener('pointerup', endDrag);
        dragHandle?.addEventListener('pointercancel', endDrag);
        input?.addEventListener('focus', () => {
            window.setTimeout(syncVisibleViewport, 40);
            window.setTimeout(syncVisibleViewport, 180);
            window.setTimeout(syncVisibleViewport, 360);
        });
        input?.addEventListener('blur', () => {
            window.setTimeout(syncVisibleViewport, 80);
            window.setTimeout(syncVisibleViewport, 260);
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && isOpen) close();
        });

        window.addEventListener('resize', syncVisibleViewport, { passive:true });
        window.visualViewport?.addEventListener('resize', syncVisibleViewport, { passive:true });
        window.visualViewport?.addEventListener('scroll', syncVisibleViewport, { passive:true });
    }

    function renderPermission() {
        if (!panel) return;
        const login = panel.querySelector('.nn-public-chat__login');
        const player = window.NNChessSession?.getPlayer?.();
        const permanent = player && String(player.accountType || 'guest') !== 'guest';
        canSend = Boolean(permanent && canSend);
        if (form) form.hidden = !permanent;
        if (login) login.hidden = Boolean(permanent);
        if (input) input.disabled = !permanent;
        if (sendButton) sendButton.disabled = !permanent;
        requestAnimationFrame(syncVisibleViewport);
    }

    function appendMessages(messages, forceScroll = false) {
        if (!list || !Array.isArray(messages) || !messages.length) return;
        const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 90;
        list.querySelector('.nn-public-chat__empty')?.remove();

        messages.forEach(message => {
            const id = Number(message?.id || 0);
            if (!id || seenIds.has(id)) return;
            seenIds.add(id);
            lastMessageId = Math.max(lastMessageId, id);

            const item = document.createElement('article');
            item.className = 'nn-public-chat__message';
            const avatarUrl = String(message?.player?.avatarUrl || '');
            const avatar = avatarUrl ? document.createElement('img') : document.createElement('div');
            avatar.className = 'nn-public-chat__avatar';
            if (avatarUrl) {
                avatar.src = avatarUrl;
                avatar.alt = '';
                avatar.referrerPolicy = 'no-referrer';
            } else {
                avatar.textContent = initials(message?.player?.displayName);
            }

            const bubble = document.createElement('div');
            bubble.className = 'nn-public-chat__bubble';
            const meta = document.createElement('div');
            meta.className = 'nn-public-chat__meta';
            const name = document.createElement('span');
            name.className = 'nn-public-chat__name';
            name.textContent = String(message?.player?.displayName || 'Player');
            const time = document.createElement('time');
            time.className = 'nn-public-chat__time';
            time.textContent = formatTime(message?.createdAt);
            const text = document.createElement('div');
            text.className = 'nn-public-chat__text';
            text.textContent = String(message?.message || '');
            meta.append(name, time);
            bubble.append(meta, text);
            item.append(avatar, bubble);
            list.appendChild(item);
        });

        if (forceScroll || nearBottom) list.scrollTop = list.scrollHeight;
    }

    async function request(method, body = null, after = 0) {
        const url = method === 'GET' && after > 0 ? endpoint + '?after=' + encodeURIComponent(after) : endpoint;
        const headers = { Accept:'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = String(window.NNChessSession?.getCsrfToken?.() || '');
        }
        const response = await fetch(url, {
            method,
            credentials:'same-origin',
            cache:'no-store',
            headers,
            body:body === null ? null : JSON.stringify(body)
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const error = new Error(payload?.error?.message || 'Public chat is unavailable.');
            error.code = payload?.error?.code || 'public_chat_unavailable';
            throw error;
        }
        return payload.data || {};
    }

    async function loadMessages(initial = false) {
        if (!isOpen || isLoading) return;
        isLoading = true;
        if (status && initial) {
            status.classList.remove('error');
            status.textContent = 'Loading messages…';
        }
        try {
            const data = await request('GET', null, initial ? 0 : lastMessageId);
            canSend = data.canSend === true;
            renderPermission();
            appendMessages(data.messages || [], initial);
            if (status) status.textContent = '';
        } catch (error) {
            if (status) {
                status.classList.add('error');
                status.textContent = error.message || 'Could not load public chat.';
            }
        } finally {
            isLoading = false;
        }
    }

    function schedulePoll() {
        window.clearTimeout(pollTimer);
        if (!isOpen) return;
        pollTimer = window.setTimeout(async () => {
            await loadMessages(false);
            schedulePoll();
        }, pollIntervalMs);
    }

    async function sendMessage(event) {
        event.preventDefault();
        const message = String(input?.value || '').trim();
        if (!message || !canSend) return;
        sendButton.disabled = true;
        if (status) {
            status.classList.remove('error');
            status.textContent = 'Sending…';
        }
        try {
            const data = await request('POST', { message });
            if (input) input.value = '';
            appendMessages(data.message ? [data.message] : [], true);
            if (status) status.textContent = '';
        } catch (error) {
            if (status) {
                status.classList.add('error');
                status.textContent = error.message || 'Message could not be sent.';
            }
        } finally {
            sendButton.disabled = !canSend;
            input?.focus();
            window.setTimeout(syncVisibleViewport, 30);
        }
    }

    async function open() {
        buildPanel();
        if (!panel || isOpen) return;
        isOpen = true;
        panel.hidden = false;
        seenIds.clear();
        lastMessageId = 0;
        if (list) list.innerHTML = '<div class="nn-public-chat__empty"><div><b>Welcome to Public Chat</b>Loading recent messages…</div></div>';
        requestAnimationFrame(() => {
            syncVisibleViewport();
            if (!userPositioned) centerWindow();
            else keepWindowVisible();
        });
        renderPermission();
        await loadMessages(true);
        schedulePoll();
        if (!form?.hidden && window.matchMedia('(pointer:fine)').matches) input?.focus();
    }

    function close() {
        if (!panel) return;
        isOpen = false;
        panel.hidden = true;
        window.clearTimeout(pollTimer);
        dragState = null;
        keyboardOpen = false;
        if (chatWindow) {
            chatWindow.classList.remove('dragging','keyboard-open');
            chatWindow.style.maxHeight = '';
            chatWindow.style.height = '';
        }
    }

    function toggle() {
        if (isOpen) close();
        else void open();
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-feature-label="Messages"], [aria-label="Messages"]');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
        toggle();
    }, true);

    window.addEventListener('nn:player-session', () => {
        if (isOpen) void loadMessages(false);
    });

    window.NNPublicChat = Object.freeze({
        open,
        close,
        toggle,
        refresh:() => loadMessages(false),
        center:() => {
            buildPanel();
            centerWindow();
        }
    });
})();

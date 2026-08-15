(() => {
    'use strict';

    const version = '20260815-chat-unread-1';
    if (window.NNPublicChat?.__version === version) return;

    const endpoint = 'api/v1/public-chat.php';
    const pollIntervalMs = 3000;
    const triggerSelector = '[data-feature-label="Messages"], [aria-label="Messages"], [data-nn-public-chat-trigger]';
    let panel = null;
    let list = null;
    let form = null;
    let input = null;
    let status = null;
    let sendButton = null;
    let canSend = false;
    let isOpen = false;
    let isLoading = false;
    let lastMessageId = 0;
    let oldestMessageId = 0;
    let hasOlderMessages = true;
    let isLoadingOlder = false;
    let pollTimer = 0;
    let notificationTimer = 0;
    let notificationBusy = false;
    let notificationReady = false;
    let notificationCursor = 0;
    let unreadCount = 0;
    const messagePageSize = 10;
    const seenIds = new Set();
    const notificationSeenIds = new Set();

    function addStyles() {
        if (document.getElementById('nnPublicChatStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnPublicChatStyles';
        style.textContent = `
            .nn-public-chat{position:fixed;inset:0;z-index:10040;display:grid;place-items:end center;padding:72px 12px 12px;background:rgba(8,7,5,.5);backdrop-filter:blur(3px)}
            .nn-public-chat[hidden]{display:none!important}
            .nn-public-chat__panel{width:min(460px,100%);height:min(680px,calc(100dvh - 90px));display:flex;flex-direction:column;overflow:hidden;border:1px solid rgba(255,219,132,.4);border-radius:22px;background:linear-gradient(180deg,#21180f 0%,#120d09 100%);box-shadow:0 24px 70px rgba(0,0,0,.58),inset 0 1px 0 rgba(255,255,255,.08);color:#fff7df}
            .nn-public-chat__head{display:flex;align-items:center;gap:10px;padding:14px 14px 12px;border-bottom:1px solid rgba(255,219,132,.16);background:linear-gradient(180deg,rgba(119,67,25,.55),rgba(40,25,14,.42))}
            .nn-public-chat__head-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:13px;background:rgba(255,198,70,.14);font-size:22px}
            .nn-public-chat__head-copy{min-width:0;flex:1}.nn-public-chat__head-copy strong{display:block;font-size:16px}.nn-public-chat__head-copy small{display:block;margin-top:2px;color:#d3c3a3;font-size:11px}
            .nn-public-chat__list{flex:1;min-height:0;overflow:auto;padding:14px;overscroll-behavior:contain;scrollbar-width:thin}
            .nn-public-chat__empty{display:grid;place-items:center;min-height:100%;padding:36px 18px;text-align:center;color:#c8b99b}.nn-public-chat__empty b{display:block;margin-bottom:5px;color:#ffe2a0}
            .nn-public-chat__message{display:grid;grid-template-columns:38px minmax(0,1fr);gap:9px;margin:0 0 13px}
            .nn-public-chat__avatar{width:38px;height:38px;border-radius:50%;object-fit:cover;background:#5d4225;border:1px solid rgba(255,219,132,.35);display:grid;place-items:center;font-weight:800;color:#ffe4a7}
            .nn-public-chat__bubble{min-width:0;padding:9px 11px;border-radius:4px 14px 14px;background:rgba(255,255,255,.075);border:1px solid rgba(255,255,255,.06)}
            .nn-public-chat__meta{display:flex;align-items:baseline;gap:7px;min-width:0;margin-bottom:4px}.nn-public-chat__name{max-width:70%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#ffd979;font-size:12px;font-weight:800}.nn-public-chat__time{margin-left:auto;color:#9f927d;font-size:10px;white-space:nowrap}
            .nn-public-chat__text{white-space:pre-wrap;overflow-wrap:anywhere;color:#f5ebd5;font-size:13px;line-height:1.38}
            .nn-public-chat__status{min-height:28px;padding:6px 13px 0;color:#c7b793;font-size:11px}.nn-public-chat__status.error{color:#ffad9d}
            .nn-public-chat__form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;padding:8px 12px 12px}
            .nn-public-chat__input{width:100%;min-width:0;height:44px;border:1px solid rgba(255,219,132,.22);border-radius:13px;background:#0e0a07;color:#fff7e7;padding:0 13px;outline:none}.nn-public-chat__input:focus{border-color:#d6a640;box-shadow:0 0 0 3px rgba(214,166,64,.12)}
            .nn-public-chat__send{min-width:70px;border:0;border-radius:13px;padding:0 15px;background:linear-gradient(180deg,#d9ab43,#9b691c);color:#1a1005;font-weight:900;cursor:pointer}.nn-public-chat__send:disabled{opacity:.5;cursor:not-allowed}
            .nn-public-chat__login{margin:0 12px 12px;padding:10px 12px;border:1px solid rgba(255,219,132,.18);border-radius:12px;background:rgba(255,199,70,.07);color:#d7c5a4;font-size:11px;text-align:center}.nn-public-chat__login button{border:0;background:none;color:#ffd66d;font:inherit;font-weight:800;text-decoration:underline;cursor:pointer}
            .nn-public-chat-trigger{position:relative!important;overflow:visible!important}
            .nn-public-chat-trigger--unread{border-color:#ff5b5b!important;color:#fff!important;box-shadow:0 0 0 2px rgba(255,54,54,.3),0 0 18px rgba(255,38,38,.75)!important;animation:nn-public-chat-alert 1.15s ease-in-out infinite}
            .nn-public-chat-unread{position:absolute;top:-7px;right:-7px;z-index:4;display:grid;min-width:19px;height:19px;padding:0 5px;place-items:center;border:2px solid #fff2e3;border-radius:999px;background:#d51f2b;color:#fff;font:800 10px/1 Arial,sans-serif;box-shadow:0 2px 7px rgba(0,0,0,.55);pointer-events:none}
            .nn-public-chat-unread[hidden]{display:none!important}
            @keyframes nn-public-chat-alert{0%,100%{transform:scale(1)}50%{transform:scale(1.08)}}
            @media (prefers-reduced-motion:reduce){.nn-public-chat-trigger--unread{animation:none}}
            @media (min-width:700px){.nn-public-chat{place-items:center;padding:24px}.nn-public-chat__panel{height:min(680px,82vh)}}
            @media (max-width:699.98px){.nn-public-chat{place-items:start center;padding:8px 0 12px;background:rgba(8,7,5,.38);backdrop-filter:blur(1px)}.nn-public-chat__panel{width:92vw;max-width:460px;height:min(48dvh,520px);max-height:48dvh;border-radius:18px;border-left:1px solid rgba(255,219,132,.4);border-right:1px solid rgba(255,219,132,.4);border-bottom:1px solid rgba(255,219,132,.4)}.nn-public-chat__head{gap:8px;padding:10px 12px 8px}.nn-public-chat__head-icon{width:34px;height:34px;border-radius:10px;font-size:18px}.nn-public-chat__head-copy strong{font-size:15px}.nn-public-chat__list{padding:8px 10px}.nn-public-chat__message{grid-template-columns:32px minmax(0,1fr);gap:7px;margin-bottom:8px}.nn-public-chat__avatar{width:32px;height:32px}.nn-public-chat__bubble{padding:7px 9px}.nn-public-chat__meta{gap:5px;margin-bottom:3px}.nn-public-chat__status{min-height:20px;padding:4px 10px 0}.nn-public-chat__form{gap:6px;padding:6px 8px max(8px,env(safe-area-inset-bottom))}.nn-public-chat__input{height:38px;padding:0 10px}.nn-public-chat__send{min-width:62px;padding:0 11px}}
        `;
        document.head.appendChild(style);
    }

    function chatTriggers() {
        return [...document.querySelectorAll(triggerSelector)].filter(button => {
            if (!(button instanceof HTMLElement)) return false;
            if (button.hasAttribute('data-nn-public-chat-trigger')) return true;
            return button.dataset.featureLabel === 'Messages' || button.getAttribute('aria-label') === 'Messages';
        });
    }

    function renderUnread() {
        addStyles();
        chatTriggers().forEach(button => {
            button.setAttribute('data-nn-public-chat-trigger', 'true');
            button.classList.add('nn-public-chat-trigger');
            if (!button.dataset.nnPublicChatLabel) {
                button.dataset.nnPublicChatLabel = button.getAttribute('aria-label') || 'Messages';
            }
            let badge = button.querySelector(':scope > .nn-public-chat-unread');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'nn-public-chat-unread';
                badge.setAttribute('aria-hidden', 'true');
                button.appendChild(badge);
            }
            const hasUnread = unreadCount > 0;
            badge.hidden = !hasUnread;
            badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
            button.classList.toggle('nn-public-chat-trigger--unread', hasUnread);
            const baseLabel = button.dataset.nnPublicChatLabel || 'Messages';
            button.setAttribute('aria-label', hasUnread
                ? `${baseLabel}, ${unreadCount} unread public chat ${unreadCount === 1 ? 'message' : 'messages'}`
                : baseLabel);
        });
    }

    function setUnread(count) {
        unreadCount = Math.max(0, Number(count) || 0);
        renderUnread();
    }

    function syncNotificationMessages(messages) {
        if (!Array.isArray(messages)) return [];
        const fresh = [];
        messages.forEach(message => {
            const id = Number(message?.id || 0);
            if (!id) return;
            notificationCursor = Math.max(notificationCursor, id);
            if (notificationSeenIds.has(id)) return;
            notificationSeenIds.add(id);
            fresh.push(message);
        });
        return fresh;
    }

    function isOwnMessage(message) {
        const playerId = String(window.NNChessSession?.getPlayer?.()?.id || '');
        return Boolean(playerId && String(message?.player?.id || '') === playerId);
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

    function buildPanel() {
        if (panel) return;
        addStyles();
        panel = document.createElement('div');
        panel.className = 'nn-public-chat';
        panel.hidden = true;
        panel.innerHTML = `
            <section class="nn-public-chat__panel" role="dialog" aria-modal="true" aria-labelledby="nnPublicChatTitle">
                <header class="nn-public-chat__head">
                    <span class="nn-public-chat__head-icon" aria-hidden="true">💬</span>
                    <div class="nn-public-chat__head-copy"><strong id="nnPublicChatTitle">Public Chat</strong><small>Talk with players in the chess lobby</small></div>
                </header>
                <div class="nn-public-chat__list" aria-live="polite"><div class="nn-public-chat__empty"><div><b>Welcome to Public Chat</b>Messages from online players will appear here.</div></div></div>
                <div class="nn-public-chat__status" role="status" aria-live="polite"></div>
                <form class="nn-public-chat__form" autocomplete="off">
                    <input class="nn-public-chat__input" type="text" maxlength="300" placeholder="Type a message…" aria-label="Public chat message">
                    <button class="nn-public-chat__send" type="submit">Send</button>
                </form>
                <div class="nn-public-chat__login" hidden>Open a player session to send messages. <button type="button">Open account</button></div>
            </section>`;
        document.body.appendChild(panel);
        list = panel.querySelector('.nn-public-chat__list');
        form = panel.querySelector('.nn-public-chat__form');
        input = panel.querySelector('.nn-public-chat__input');
        status = panel.querySelector('.nn-public-chat__status');
        sendButton = panel.querySelector('.nn-public-chat__send');

        list?.addEventListener('scroll', () => {
            if (list.scrollTop <= 12) void loadOlderMessages();
        }, { passive:true });

        panel.addEventListener('click', event => { if (event.target === panel) close(); });
        panel.querySelector('.nn-public-chat__login button')?.addEventListener('click', () => {
            close();
            document.querySelector('[data-modal="accountModal"]')?.click();
        });
        form?.addEventListener('submit', sendMessage);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && isOpen) close();
        });
    }

    function renderPermission() {
        if (!panel) return;
        const login = panel.querySelector('.nn-public-chat__login');
        const player = window.NNChessSession?.getPlayer?.();
        const hasPlayer = Boolean(player);
        canSend = Boolean(hasPlayer && canSend);
        if (form) form.hidden = !hasPlayer;
        if (login) login.hidden = hasPlayer;
        if (input) input.disabled = !hasPlayer;
        if (sendButton) sendButton.disabled = !canSend;
    }

    function appendMessages(messages, forceScroll = false, prepend = false) {
        if (!list || !Array.isArray(messages) || !messages.length) return;
        const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 90;
        const previousHeight = list.scrollHeight;
        const previousTop = list.scrollTop;
        list.querySelector('.nn-public-chat__empty')?.remove();

        messages.forEach(message => {
            const id = Number(message?.id || 0);
            if (!id || seenIds.has(id)) return;
            seenIds.add(id);
            lastMessageId = Math.max(lastMessageId, id);
            oldestMessageId = oldestMessageId ? Math.min(oldestMessageId, id) : id;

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
            if (prepend) list.insertBefore(item, list.firstChild);
            else list.appendChild(item);
        });

        if (prepend) {
            list.scrollTop = list.scrollHeight - previousHeight + previousTop;
        } else if (forceScroll || nearBottom) {
            list.scrollTop = list.scrollHeight;
        }
    }

    async function request(method, body = null, after = 0, before = 0) {
        let url = endpoint;
        if (method === 'GET') {
            const query = after > 0
                ? '?after=' + encodeURIComponent(after)
                : before > 0 ? '?before=' + encodeURIComponent(before) : '';
            url += query;
        }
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

    async function pollNotifications() {
        if (isOpen || notificationBusy || document.visibilityState === 'hidden' || !navigator.onLine) return;
        notificationBusy = true;
        try {
            const data = await request('GET', null, notificationReady ? notificationCursor : 0);
            const messages = Array.isArray(data.messages) ? data.messages : [];
            const fresh = syncNotificationMessages(messages);
            if (!notificationReady) {
                // Existing messages form the landing-page baseline and are not unread.
                notificationReady = true;
                return;
            }
            if (isOpen) return;
            const incoming = fresh.filter(message => !isOwnMessage(message)).length;
            if (incoming > 0) setUnread(unreadCount + incoming);
        } catch (_) {
            // Keep the lobby usable if chat is temporarily unavailable.
        } finally {
            notificationBusy = false;
        }
    }

    function scheduleNotifications(delay = pollIntervalMs) {
        window.clearTimeout(notificationTimer);
        if (isOpen) return;
        notificationTimer = window.setTimeout(async () => {
            await pollNotifications();
            scheduleNotifications();
        }, delay);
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
            const messages = Array.isArray(data.messages) ? data.messages : [];
            syncNotificationMessages(messages);
            notificationReady = true;
            if (initial) hasOlderMessages = messages.length >= messagePageSize;
            appendMessages(messages, initial);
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

    async function loadOlderMessages() {
        if (!isOpen || isLoading || isLoadingOlder || !hasOlderMessages || !oldestMessageId) return;
        isLoadingOlder = true;
        try {
            const data = await request('GET', null, 0, oldestMessageId);
            const messages = Array.isArray(data.messages) ? data.messages : [];
            appendMessages(messages, false, true);
            hasOlderMessages = messages.length >= messagePageSize;
        } catch (error) {
            if (status) {
                status.classList.add('error');
                status.textContent = error.message || 'Could not load older messages.';
            }
        } finally {
            isLoadingOlder = false;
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
            const createdMessages = data.message ? [data.message] : [];
            syncNotificationMessages(createdMessages);
            notificationReady = true;
            appendMessages(createdMessages, true);
            if (status) status.textContent = '';
        } catch (error) {
            if (status) {
                status.classList.add('error');
                status.textContent = error.message || 'Message could not be sent.';
            }
        } finally {
            sendButton.disabled = !canSend;
            input?.focus();
        }
    }

    async function open() {
        buildPanel();
        if (!panel) return;
        isOpen = true;
        window.clearTimeout(notificationTimer);
        setUnread(0);
        panel.hidden = false;
        document.body.style.overflow = 'hidden';
        seenIds.clear();
        lastMessageId = 0;
        oldestMessageId = 0;
        hasOlderMessages = true;
        isLoadingOlder = false;
        if (list) list.innerHTML = '<div class="nn-public-chat__empty"><div><b>Welcome to Public Chat</b>Loading recent messages…</div></div>';
        renderPermission();
        await loadMessages(true);
        schedulePoll();
        if (!form?.hidden) input?.focus();
    }

    function close() {
        if (!panel) return;
        isOpen = false;
        panel.hidden = true;
        window.clearTimeout(pollTimer);
        document.body.style.overflow = '';
        scheduleNotifications(0);
    }

    document.addEventListener('click', event => {
        const button = event.target.closest(triggerSelector);
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
        void open();
    }, true);

    window.addEventListener('nn:player-session', () => {
        if (isOpen) void loadMessages(false);
    });

    window.addEventListener('focus', () => {
        if (!isOpen) {
            void pollNotifications();
            scheduleNotifications();
        }
    }, { passive:true });

    window.addEventListener('online', () => {
        if (!isOpen) {
            void pollNotifications();
            scheduleNotifications();
        }
    }, { passive:true });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && !isOpen) {
            void pollNotifications();
            scheduleNotifications();
        }
    });

    addStyles();
    renderUnread();
    void pollNotifications();
    scheduleNotifications();

    window.NNPublicChat = Object.freeze({
        open,
        close,
        refresh:() => isOpen ? loadMessages(false) : pollNotifications(),
        getUnreadCount:() => unreadCount,
        __version:version
    });
})();

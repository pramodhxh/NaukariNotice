(() => {
    'use strict';

    if (/NNChessArenaAndroid\//i.test(navigator.userAgent)) return;

    const byId = id => document.getElementById(id);
    const friendApp = byId('friendApp');
    const ownerCard = byId('ownerTableCard');
    const ownerBadge = byId('ownerVisibilityBadge');
    const privateCodeBox = byId('privateCodeBox');
    const ownerCode = byId('ownerTableCode');
    const ownerSettings = byId('ownerTableSettings');
    const activeLobbyName = byId('activeLobbyName');

    if (!friendApp || !ownerCard || !ownerBadge || !ownerCode) return;

    const overlay = document.createElement('section');
    overlay.className = 'nn-private-waiting-overlay';
    overlay.id = 'nnPrivateWaitingOverlay';
    overlay.hidden = true;
    overlay.setAttribute('aria-label', 'Private table waiting room');
    overlay.innerHTML = `
        <div class="nn-waiting-screen">
            <header class="nn-waiting-toolbar">
                <button class="nn-waiting-back" type="button" data-nn-waiting-exit aria-label="Exit waiting room">←</button>
                <div class="nn-waiting-toolbar-actions">
                    <span class="nn-waiting-toolbar-coin">🪙 <strong data-nn-waiting-wallet>0</strong></span>
                    <button type="button" aria-label="Messages" disabled>💬</button>
                    <button type="button" aria-label="Settings" disabled>⚙</button>
                </div>
            </header>

            <article class="nn-waiting-player">
                <div class="nn-waiting-avatar" data-nn-waiting-avatar><span>P</span></div>
                <div class="nn-waiting-player-copy">
                    <strong data-nn-waiting-name>Player</strong>
                    <small>⚔ <span data-nn-waiting-rating>1200</span></small>
                </div>
                <div class="nn-waiting-stake"><strong data-nn-waiting-stake>250</strong><small>coin</small></div>
                <div class="nn-waiting-colours" aria-hidden="true"><span>♟</span><span>♙</span></div>
                <button class="nn-waiting-add" type="button" data-nn-waiting-invite aria-label="Invite a friend">♙<b>+</b></button>
            </article>

            <div class="nn-waiting-board-frame" data-nn-waiting-board>
                <div class="nn-waiting-board" aria-hidden="true">
                    <span class="nn-board-piece a">♞</span>
                    <span class="nn-board-piece b">♟</span>
                    <span class="nn-board-piece c">♙</span>
                    <span class="nn-board-piece d">♘</span>
                </div>
                <div class="nn-file-labels" aria-hidden="true"><span>A</span><span>B</span><span>C</span><span>D</span><span>E</span><span>F</span><span>G</span><span>H</span></div>
                <div class="nn-rank-labels" aria-hidden="true"><span>8</span><span>7</span><span>6</span><span>5</span><span>4</span><span>3</span><span>2</span><span>1</span></div>

                <section class="nn-waiting-code-card" aria-labelledby="nnWaitingCodeTitle">
                    <div class="nn-waiting-code-title" id="nnWaitingCodeTitle">Table code</div>
                    <div class="nn-waiting-code-row">
                        <strong data-nn-waiting-code>000000</strong>
                        <button type="button" data-nn-waiting-copy>Copy</button>
                    </div>
                    <div class="nn-waiting-code-actions">
                        <button type="button" data-nn-waiting-invite>Invite</button>
                        <button type="button" data-nn-waiting-exit>Exit</button>
                    </div>
                    <p class="nn-waiting-status">Waiting for players...</p>
                </section>
            </div>

            <div class="nn-waiting-trays" aria-hidden="true">
                <div>♟ ♟ ♟ ♟ ♟ ♟ ♟ ♟<br>♜ ♞ ♝ ♛ ♚ ♝ ♞ ♜</div>
                <div>♖ ♘ ♗ ♕ ♔ ♗ ♘ ♖<br>♙ ♙ ♙ ♙ ♙ ♙ ♙ ♙</div>
            </div>
            <p class="nn-waiting-meta"><span data-nn-waiting-lobby>Lobby</span> · <span data-nn-waiting-settings>Private table</span></p>
        </div>`;
    document.body.appendChild(overlay);

    const ui = {
        wallet: overlay.querySelector('[data-nn-waiting-wallet]'),
        avatar: overlay.querySelector('[data-nn-waiting-avatar]'),
        name: overlay.querySelector('[data-nn-waiting-name]'),
        rating: overlay.querySelector('[data-nn-waiting-rating]'),
        stake: overlay.querySelector('[data-nn-waiting-stake]'),
        code: overlay.querySelector('[data-nn-waiting-code]'),
        lobby: overlay.querySelector('[data-nn-waiting-lobby]'),
        settings: overlay.querySelector('[data-nn-waiting-settings]'),
        board: overlay.querySelector('[data-nn-waiting-board]')
    };

    let lastAvatarSignature = '';

    function initials(name) {
        const pieces = String(name || 'Player').trim().split(/\s+/).filter(Boolean);
        if (!pieces.length) return 'P';
        return (pieces.length > 1 ? pieces[0][0] + pieces[pieces.length - 1][0] : pieces[0][0]).toUpperCase();
    }

    function renderAvatar(player) {
        const signature = String(player?.avatarUrl || '') + '|' + String(player?.displayName || 'Player');
        if (signature === lastAvatarSignature) return;
        lastAvatarSignature = signature;
        ui.avatar.replaceChildren();
        if (player?.avatarUrl) {
            const image = document.createElement('img');
            image.src = String(player.avatarUrl);
            image.alt = '';
            image.referrerPolicy = 'no-referrer';
            ui.avatar.appendChild(image);
            return;
        }
        const fallback = document.createElement('span');
        fallback.textContent = initials(player?.displayName);
        ui.avatar.appendChild(fallback);
    }

    function text(element, fallback = '') {
        return String(element?.textContent || fallback).trim();
    }

    function isVisible(element) {
        return Boolean(element && !element.hidden && element.getClientRects().length);
    }

    function isPrivateWaiting() {
        const code = text(ownerCode).replace(/\D/g, '').slice(0, 6);
        return isVisible(ownerCard)
            && text(ownerBadge).toUpperCase() === 'PRIVATE'
            && (!privateCodeBox || !privateCodeBox.hidden)
            && code.length === 6;
    }

    function lobbyKey(label) {
        const value = String(label || '').toLowerCase();
        return ['awadh', 'kashmir', 'bengal', 'jaipur', 'delhi', 'lucknow', 'goa', 'london']
            .find(key => value.includes(key)) || 'awadh';
    }

    function normalizeSettings(value) {
        return String(value || 'Private table')
            .replace(/\s*·\s*Chat\s+(?:on|off)/i, '')
            .replace(/\s*·\s*Visitors\s+(?:on|off)/i, '')
            .trim();
    }

    function syncPickerCopy() {
        const pickerCopy = document.querySelector('#lobbyPicker .section-heading p');
        const privateSelected = document.querySelector('[data-visibility="private"]')?.classList.contains('active');
        if (pickerCopy && privateSelected) {
            pickerCopy.textContent = 'Your private table will be created inside this lobby.';
        }
    }

    function sync() {
        syncPickerCopy();
        const active = isPrivateWaiting();
        overlay.hidden = !active;
        document.body.classList.toggle('nn-private-waiting-open', active);
        if (!active) return;

        const player = window.NNChessSession?.getPlayer?.() || {};
        const code = text(ownerCode).replace(/\D/g, '').slice(0, 6);
        const settings = text(ownerSettings, 'Private table');
        const stake = settings.match(/^([\d,]+)\s+coins?/i)?.[1] || '0';
        const lobby = text(activeLobbyName, 'Lobby');
        const walletText = text(byId('friendCoinBalance'), '0').replace(/\D/g, '');

        ui.wallet.textContent = Number(player.coinBalance || walletText || 0).toLocaleString('en-IN');
        ui.name.textContent = player.displayName || 'Player';
        ui.rating.textContent = Number(player.rating || 1200).toLocaleString('en-IN');
        ui.stake.textContent = stake;
        ui.code.textContent = code || '------';
        ui.lobby.textContent = lobby;
        ui.settings.textContent = normalizeSettings(settings);
        ui.board.dataset.lobby = lobbyKey(lobby);
        renderAvatar(player);
    }

    function proxyClick(id) {
        byId(id)?.click();
    }

    overlay.querySelectorAll('[data-nn-waiting-copy]').forEach(button => {
        button.addEventListener('click', () => proxyClick('copyTableCode'));
    });
    overlay.querySelectorAll('[data-nn-waiting-invite]').forEach(button => {
        button.addEventListener('click', () => proxyClick('inviteFriendButton'));
    });
    overlay.querySelectorAll('[data-nn-waiting-exit]').forEach(button => {
        button.addEventListener('click', () => proxyClick('closeTableButton'));
    });

    const observer = new MutationObserver(sync);
    observer.observe(friendApp, {
        subtree: true,
        childList: true,
        characterData: true,
        attributes: true,
        attributeFilter: ['hidden', 'class']
    });

    document.addEventListener('click', event => {
        if (event.target.closest('[data-visibility], #chooseLobbyButton, .lobby-button')) {
            window.setTimeout(sync, 0);
            window.setTimeout(sync, 350);
        }
    }, true);

    window.addEventListener('nn:player-session', sync);
    window.setInterval(sync, 650);
    sync();
})();

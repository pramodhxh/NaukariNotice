(() => {
    'use strict';

    const avatarBase = 'assets/avatars/';
    let player = null;
    let selectedAvatar = '';
    let selectedFile = null;
    let historyPage = 1;
    let historyHasMore = false;
    let historyMatches = [];

    const byId = id => document.getElementById(id);
    const accountModal = byId('accountModal');
    const editModal = byId('profileEditModal');
    const historyModal = byId('profileHistoryModal');

    function initials(name) {
        const words = String(name || '').trim().split(/\s+/).filter(Boolean);
        return (words.length > 1 ? words[0][0] + words.at(-1)[0] : words[0]?.[0] || 'P').toUpperCase();
    }

    function setAvatar(container, url, name) {
        if (!container) return;
        container.replaceChildren();
        if (url) {
            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.referrerPolicy = 'no-referrer';
            image.draggable = false;
            container.appendChild(image);
        } else {
            container.textContent = initials(name);
        }
    }

    function levelData(gamesPlayed) {
        const played = Math.max(0, Number(gamesPlayed) || 0);
        const level = Math.floor(Math.sqrt(played / 4)) + 1;
        const start = 4 * Math.pow(level - 1, 2);
        const next = 4 * Math.pow(level, 2);
        return { level, progress: Math.min(100, Math.round(((played - start) / Math.max(1, next - start)) * 100)), remaining: Math.max(0, next - played) };
    }

    function formatNumber(value) {
        return Math.max(0, Number(value) || 0).toLocaleString('en-IN');
    }

    function renderProfile(nextPlayer) {
        if (!nextPlayer) return;
        player = nextPlayer;
        const isGuest = String(player.accountType || 'guest') === 'guest';
        const wins = Number(player.gamesWon) || 0;
        const draws = Number(player.gamesDrawn) || 0;
        const losses = Number(player.gamesLost) || 0;
        const total = Number(player.gamesPlayed) || wins + draws + losses;
        const winRate = total > 0 ? Math.round((wins / total) * 100) : 0;
        const level = levelData(total);

        setAvatar(byId('profileMainAvatar'), player.avatarUrl, player.displayName);
        byId('profileTitle').textContent = String(player.title || 'Rookie') + ' · Level ' + level.level;
        byId('profileDisplayName').textContent = String(player.displayName || 'Player');
        byId('profileStatusLine').textContent = String(player.profileStatus || (isGuest ? 'Temporary guest profile' : 'Ready for a royal match'));
        byId('profileRating').textContent = formatNumber(player.rating || 1200);
        byId('profileCoins').textContent = formatNumber(player.coinBalance);
        byId('profileLevelLabel').textContent = 'Level ' + level.level;
        byId('profileLevelNext').textContent = level.remaining + ' matches to next level';
        byId('profileLevelBar').style.width = level.progress + '%';
        byId('profileWins').textContent = formatNumber(wins);
        byId('profileDraws').textContent = formatNumber(draws);
        byId('profileLosses').textContent = formatNumber(losses);
        byId('profileWinRate').textContent = winRate + '%';

        const activeMatch = player.activeMatch || null;
        const activeMatchBox = byId('profileActiveMatch');
        const activeMatchLink = byId('profileActiveMatchLink');
        if (activeMatchBox) {
            const hasActiveMatch = Boolean(activeMatch?.gameId);
            activeMatchBox.hidden = !hasActiveMatch;
            if (hasActiveMatch && activeMatchLink) {
                activeMatchLink.href = 'play-online.php?game=' + encodeURIComponent(String(activeMatch.gameId));
            }
        }

        const advancedActions = byId('profileAdvancedActions');
        if (advancedActions) advancedActions.hidden = isGuest;
        const connectedCopy = byId('profileConnectedCopy');
        if (connectedCopy) {
            connectedCopy.hidden = isGuest;
            connectedCopy.textContent = 'Permanently connected with ' + String(player.accountType || '').replace(/^./, letter => letter.toUpperCase()) + '.';
        }
    }

    function openEditProfile() {
        if (!player) return;
        selectedAvatar = '';
        selectedFile = null;
        byId('profileNameInput').value = String(player.displayName || '');
        byId('profileGenderInput').value = String(player.gender || '');
        byId('profileBirthInput').value = String(player.birthDate || '');
        byId('profileStatusInput').value = String(player.profileStatus || '');
        byId('profileStatusCount').textContent = String(byId('profileStatusInput').value.length) + '/160';
        setAvatar(byId('profileEditAvatar'), player.avatarUrl, player.displayName);
        document.querySelectorAll('.avatar-choice').forEach(button => button.classList.remove('selected'));
        setFormStatus('');
    }

    function setFormStatus(message, type = '') {
        const status = byId('profileFormStatus');
        if (!status) return;
        status.textContent = message;
        status.className = 'profile-form-status' + (type ? ' ' + type : '');
    }

    async function apiJson(url, options = {}) {
        const { headers: suppliedHeaders = {}, ...requestOptions } = options;
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...requestOptions,
            headers: {
                Accept: 'application/json',
                ...(requestOptions.body ? { 'Content-Type': 'application/json' } : {}),
                ...suppliedHeaders
            }
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) throw new Error(payload?.error?.message || 'Request could not be completed.');
        return payload.data || {};
    }

    async function saveProfile(event) {
        event.preventDefault();
        const saveButton = byId('profileSaveButton');
        saveButton.disabled = true;
        setFormStatus('Saving your royal profile…');
        try {
            const csrfToken = window.NNChessSession?.getCsrfToken?.() || '';
            if (selectedFile) {
                const formData = new FormData();
                formData.append('avatar', selectedFile);
                const response = await fetch('api/v1/avatar-upload.php', {
                    method: 'POST', credentials: 'same-origin', cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-CSRF-Token': csrfToken }, body: formData
                });
                const uploadPayload = await response.json().catch(() => null);
                if (!response.ok || !uploadPayload?.ok) throw new Error(uploadPayload?.error?.message || 'Profile picture upload failed.');
            }

            const body = {
                displayName: byId('profileNameInput').value,
                gender: byId('profileGenderInput').value,
                birthDate: byId('profileBirthInput').value,
                profileStatus: byId('profileStatusInput').value,
                avatarChoice: selectedFile ? '' : selectedAvatar
            };
            await apiJson('api/v1/profile.php', {
                method: 'PATCH',
                headers: { 'X-CSRF-Token': csrfToken },
                body: JSON.stringify(body)
            });
            await window.NNChessSession?.refresh?.();
            setFormStatus('Profile updated successfully.', 'success');
            window.setTimeout(() => editModal?.querySelector('[data-close]')?.click(), 650);
        } catch (error) {
            setFormStatus(error.message || 'Profile could not be updated.', 'error');
        } finally {
            saveButton.disabled = false;
        }
    }

    function chooseAvatar(button) {
        selectedFile = null;
        byId('profilePhotoInput').value = '';
        selectedAvatar = button.dataset.avatarChoice || '';
        document.querySelectorAll('.avatar-choice').forEach(item => item.classList.toggle('selected', item === button));
        setAvatar(byId('profileEditAvatar'), button.querySelector('img')?.src || '', player?.displayName);
    }

    function chooseProviderAvatar() {
        selectedFile = null;
        selectedAvatar = 'provider';
        byId('profilePhotoInput').value = '';
        document.querySelectorAll('.avatar-choice').forEach(item => item.classList.remove('selected'));
        setAvatar(byId('profileEditAvatar'), player?.avatarUrl, player?.displayName);
        setFormStatus('Social profile picture selected. Save to apply.');
    }

    function chooseUploadedFile(event) {
        const file = event.target.files?.[0] || null;
        if (!file) return;
        if (file.size > 2 * 1024 * 1024 || !/^image\/(jpeg|png|webp)$/i.test(file.type)) {
            event.target.value = '';
            setFormStatus('Choose a JPG, PNG or WebP image smaller than 2 MB.', 'error');
            return;
        }
        selectedFile = file;
        selectedAvatar = '';
        document.querySelectorAll('.avatar-choice').forEach(item => item.classList.remove('selected'));
        const previewUrl = URL.createObjectURL(file);
        setAvatar(byId('profileEditAvatar'), previewUrl, player?.displayName);
        window.setTimeout(() => URL.revokeObjectURL(previewUrl), 30000);
        setFormStatus('Photo ready. It will be cropped and optimized when saved.');
    }

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(String(value).replace(' ', 'T') + 'Z');
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
    }

    function formatDuration(seconds) {
        const total = Math.max(0, Number(seconds) || 0);
        const minutes = Math.floor(total / 60);
        return minutes + 'm ' + String(total % 60).padStart(2, '0') + 's';
    }

    function renderHistory(matches) {
        const list = byId('profileHistoryList');
        list.replaceChildren();
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'history-empty';
            empty.textContent = 'No matches found for these filters. Your completed online games will appear here.';
            list.appendChild(empty);
        }
        matches.forEach((match, index) => {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'history-card ' + match.outcome;
            card.dataset.historyIndex = String(index);
            const avatar = document.createElement('span');
            avatar.className = 'history-avatar';
            setAvatar(avatar, match.opponentAvatarUrl, match.opponentName);
            const opponent = document.createElement('span');
            opponent.className = 'history-opponent';
            const name = document.createElement('strong');
            name.textContent = match.opponentName || 'Opponent';
            const meta = document.createElement('small');
            meta.textContent = formatDate(match.playedAt) + ' · ' + formatDuration(match.durationSeconds);
            opponent.append(name, meta);
            const result = document.createElement('span');
            result.className = 'history-result';
            const outcome = document.createElement('strong');
            outcome.textContent = match.outcome;
            const moves = document.createElement('small');
            moves.textContent = formatNumber(match.moveCount) + ' moves ›';
            result.append(outcome, moves);
            card.append(avatar, opponent, result);
            list.appendChild(card);
        });
        byId('historyPrevious').disabled = historyPage <= 1;
        byId('historyNext').disabled = !historyHasMore;
        byId('historyPageLabel').textContent = 'Page ' + historyPage;
    }

    async function loadHistory(page = 1) {
        historyPage = page;
        const status = byId('historyStatus');
        status.textContent = 'Loading royal records…';
        status.className = 'history-status';
        byId('historyDetail').hidden = true;
        const params = new URLSearchParams({
            page: String(page),
            from: byId('historyFrom').value,
            to: byId('historyTo').value,
            result: byId('historyResultFilter').value,
            opponent: byId('historyOpponent').value
        });
        try {
            const data = await apiJson('api/v1/history.php?' + params.toString());
            historyMatches = Array.isArray(data.matches) ? data.matches : [];
            historyHasMore = data.hasMore === true;
            renderHistory(historyMatches);
            status.textContent = historyMatches.length ? historyMatches.length + ' match records shown' : '';
        } catch (error) {
            historyMatches = [];
            historyHasMore = false;
            renderHistory([]);
            status.textContent = error.message || 'Match history could not be loaded.';
            status.className = 'history-status error';
        }
    }

    function showHistoryDetail(match) {
        if (!match) return;
        const detail = byId('historyDetail');
        byId('historyDetailTitle').textContent = String(match.opponentName || 'Opponent') + ' · ' + String(match.outcome || '').toUpperCase();
        byId('historyDetailDate').textContent = 'Date: ' + formatDate(match.playedAt);
        byId('historyDetailDuration').textContent = 'Duration: ' + formatDuration(match.durationSeconds);
        byId('historyDetailMoves').textContent = 'Moves: ' + formatNumber(match.moveCount);
        byId('historyDetailStake').textContent = 'Bet: ' + formatNumber(match.coinStake) + ' coins';
        byId('historyDetailReason').textContent = 'Finished by: ' + (match.termination || 'Game result');
        byId('historyDetailTime').textContent = 'Clock: ' + match.baseMinutes + '+' + match.incrementSeconds;
        const pgn = byId('historyPgn');
        pgn.textContent = match.pgn || 'Move replay data is not available for this match.';
        detail.hidden = false;
        detail.scrollIntoView({ behavior:'smooth', block:'nearest' });
    }

    function makeProfileDialogMovable(modal) {
        const dialog = modal?.querySelector('.stone-dialog');
        const handle = dialog?.querySelector('.dialog-title');
        if (!dialog || !handle) return;

        let offsetX = 0;
        let offsetY = 0;
        let drag = null;

        const applyPosition = () => {
            dialog.style.setProperty('--profile-drag-x', offsetX + 'px');
            dialog.style.setProperty('--profile-drag-y', offsetY + 'px');
        };

        const resetPosition = () => {
            offsetX = 0;
            offsetY = 0;
            applyPosition();
        };

        handle.addEventListener('pointerdown', event => {
            if (event.pointerType === 'mouse' && event.button !== 0) return;
            const rect = dialog.getBoundingClientRect();
            drag = {
                pointerId: event.pointerId,
                startClientX: event.clientX,
                startClientY: event.clientY,
                startOffsetX: offsetX,
                startOffsetY: offsetY,
                rect
            };
            handle.setPointerCapture?.(event.pointerId);
            handle.classList.add('dragging');
            event.preventDefault();
        });

        handle.addEventListener('pointermove', event => {
            if (!drag || drag.pointerId !== event.pointerId) return;
            const viewportWidth = document.documentElement.clientWidth;
            const viewportHeight = document.documentElement.clientHeight;
            const deltaX = event.clientX - drag.startClientX;
            const deltaY = event.clientY - drag.startClientY;
            const minimumDeltaX = 8 - drag.rect.left;
            const maximumDeltaX = viewportWidth - 8 - drag.rect.right;
            const minimumDeltaY = 8 - drag.rect.top;
            const maximumDeltaY = viewportHeight - 8 - drag.rect.bottom;
            offsetX = drag.startOffsetX + Math.max(minimumDeltaX, Math.min(maximumDeltaX, deltaX));
            offsetY = drag.startOffsetY + Math.max(minimumDeltaY, Math.min(maximumDeltaY, deltaY));
            applyPosition();
        });

        const finishDrag = event => {
            if (!drag || drag.pointerId !== event.pointerId) return;
            handle.releasePointerCapture?.(event.pointerId);
            handle.classList.remove('dragging');
            drag = null;
        };
        handle.addEventListener('pointerup', finishDrag);
        handle.addEventListener('pointercancel', finishDrag);
        handle.addEventListener('dblclick', resetPosition);
        window.addEventListener('resize', resetPosition);
        window.addEventListener('orientationchange', resetPosition);
        applyPosition();
    }

    window.addEventListener('nn:player-session', event => {
        if (event.detail?.player) renderProfile(event.detail.player);
    });
    const initialPlayer = window.NNChessSession?.getPlayer?.();
    if (initialPlayer) renderProfile(initialPlayer);

    byId('openProfileEdit')?.addEventListener('click', openEditProfile);
    byId('profileEditForm')?.addEventListener('submit', saveProfile);
    byId('profilePhotoInput')?.addEventListener('change', chooseUploadedFile);
    byId('profileProviderAvatar')?.addEventListener('click', chooseProviderAvatar);
    byId('profileStatusInput')?.addEventListener('input', event => {
        byId('profileStatusCount').textContent = String(event.target.value.length) + '/160';
    });
    document.querySelectorAll('.avatar-choice').forEach(button => button.addEventListener('click', () => chooseAvatar(button)));
    byId('openProfileHistory')?.addEventListener('click', () => loadHistory(1));
    byId('historyFilterForm')?.addEventListener('submit', event => { event.preventDefault(); loadHistory(1); });
    byId('historyPrevious')?.addEventListener('click', () => loadHistory(Math.max(1, historyPage - 1)));
    byId('historyNext')?.addEventListener('click', () => loadHistory(historyPage + 1));
    byId('profileHistoryList')?.addEventListener('click', event => {
        const card = event.target.closest('[data-history-index]');
        if (card) showHistoryDetail(historyMatches[Number(card.dataset.historyIndex)]);
    });
    byId('historyDetailClose')?.addEventListener('click', () => { byId('historyDetail').hidden = true; });

    makeProfileDialogMovable(accountModal);
    makeProfileDialogMovable(editModal);

    // Keep the generated avatar asset path explicit for cache discovery tools.
    document.documentElement.dataset.avatarAssetBase = avatarBase;
})();

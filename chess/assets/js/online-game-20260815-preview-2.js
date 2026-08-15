(() => {
    'use strict';

    const config = window.NNOnlineGameConfig || {};
    const gameId = String(config.gameId || '');
    const endpoint = 'api/v1/game.php';
    const boardElement = document.getElementById('chessboard');
    if (!gameId || !boardElement) return;

    const files = ['a','b','c','d','e','f','g','h'];
    const glyphs = {
        P:'♙', N:'♘', B:'♗', R:'♖', Q:'♕', K:'♔',
        p:'♟', n:'♞', b:'♝', r:'♜', q:'♛', k:'♚'
    };
    const initialCounts = { P:8,N:2,B:2,R:2,Q:1,K:1,p:8,n:2,b:2,r:2,q:1,k:1 };
    const pieceNames = { p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king' };
    const pieceRenderer = window.NNChessPieces || null;
    const elements = Object.fromEntries([
        'whiteFighter','blackFighter','whitePresence','blackPresence','whiteAvatar','blackAvatar',
        'whiteName','blackName','whiteMeta','blackMeta','whiteClock','blackClock','onlineStake',
        'onlineTimeControl','moveClock','onlineConnectionLabel','onlineTurnBadge','onlineStatusKicker',
        'gameStatus','gameMessage','onlineSyncBadge','opponentAlert','opponentAlertTitle',
        'opponentAlertMessage','claimDisconnect','boardLock','flipBoard','showMoves','offerDraw',
        'resignGame','historyPanel','moveCount','moveHistory','whiteCaptured','blackCaptured',
        'connectionRecovery','connectionRecoveryTitle','connectionRecoveryMessage','retryConnection',
        'onlineRefresh','onlinePresence','onlinePresenceCount','onlineChatToggle','tableChatUnread','presencePanel','closePresence','presenceList','tableChatPanel','closeTableChat','tableChatMessages','tableChatForm','tableChatInput','tableChatSend','tableChatStatus','spectatorQuickPlayModal','spectatorQuickPlayButton','onlineBackButton','promotionModal','resignModal','confirmResign','leaveModal','confirmLeave','cancelLeave','drawResponseModal',
        'drawResponseMessage','acceptDraw','declineDraw','onlineNoticeModal','onlineNoticeIcon',
        'onlineNoticeTitle','onlineNoticeMessage','resultModal','resultLabel','resultTitle',
        'resultMessage','resultCoins','resultIcon'
    ].map(id => [id, document.getElementById(id)]));

    const runtime = {
        data: null,
        csrfToken: String(config.csrfToken || ''),
        connected: false,
        busy: false,
        selected: '',
        flipped: String(config.viewerColor || '') === 'black',
        pollTimer: null,
        clockTimer: null,
        snapshotAt: performance.now(),
        snapshotWhiteMs: 0,
        snapshotBlackMs: 0,
        snapshotMoveMs: null,
        pendingPromotion: null,
        lastRenderedPly: 0,
        resultShown: false,
        drawVersionShown: 0,
        consecutiveErrors: 0,
        syncInFlight: false,
        syncController: null,
        requestSerial: 0,
        appliedSerial: 0,
        appliedServerTime: 0,
        optimisticBoard: null,
        optimisticMove: null,
        opponentOfflineSamples: 0,
        orientationInitialized: false,
        allowNavigation: false,
        leavePending: false,
        leaveNavigationUrl: './',
        historyGuardArmed: false,
        viewerRole: String(config.viewerRole || document.body?.dataset?.viewerRole || 'player'),
        spectatorPromptShown: false,
        presenceOpen: false,
        chatOpen: false,
        chatBusy: false,
        viewerId: String(config.viewerId || ''),
        chatUnread: 0,
        chatSeenIds: new Set(),
        chatHistoryPrimed: false,
        chatRenderInitialized: false,
        chatScrollToBottom: false,
        presenceLeavePromise: null
    };

    function setHidden(element, hidden) {
        if (element) element.hidden = Boolean(hidden);
    }

    function initials(name) {
        const parts = String(name || 'Player').trim().split(/\s+/).filter(Boolean);
        return (parts.length > 1 ? parts[0][0] + parts.at(-1)[0] : parts[0]?.[0] || 'P').toUpperCase();
    }

    function renderAvatar(element, player, fallback) {
        if (!element) return;
        element.replaceChildren();
        const url = String(player?.avatarUrl || '');
        if (url) {
            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.referrerPolicy = 'no-referrer';
            element.appendChild(image);
        } else {
            element.textContent = initials(player?.displayName || fallback);
        }
    }

    function showModal(modal) {
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => modal.classList.add('action-active','notice-active'));
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('action-active','notice-active');
        modal.hidden = true;
        if (!document.querySelector('.arena-modal:not([hidden])')) document.body.style.overflow = '';
    }

    function showNotice(icon, title, message) {
        elements.onlineNoticeIcon.textContent = icon;
        elements.onlineNoticeTitle.textContent = title;
        elements.onlineNoticeMessage.textContent = message;
        showModal(elements.onlineNoticeModal);
    }

    function apiErrorMessage(payload, fallback = 'The match could not be updated.') {
        return String(payload?.error?.message || fallback);
    }

    async function api(method = 'GET', body = null, options = {}) {
    const headers = { Accept:'application/json' };
    const serial = Number(options.serial || 0);
    let url = endpoint + '?game=' + encodeURIComponent(gameId) + '&_=' + Date.now();
    if (body !== null) {
        url = endpoint;
        headers['Content-Type'] = 'application/json';
        headers['X-CSRF-Token'] = runtime.csrfToken;
    }

    const controller = new AbortController();
    const externalSignal = options.signal || null;
    let timedOut = false;
    const timeoutMs = Math.max(3000, Number(options.timeoutMs || (body?.action === 'move' ? 12000 : 9000)));
    const timeoutId = window.setTimeout(() => {
        timedOut = true;
        controller.abort();
    }, timeoutMs);
    if (externalSignal) {
        if (externalSignal.aborted) controller.abort();
        else externalSignal.addEventListener('abort', () => controller.abort(), { once:true });
    }

    try {
        const response = await fetch(url, {
            method,
            credentials:'same-origin',
            cache:'no-store',
            headers,
            signal:controller.signal,
            body:body === null ? null : JSON.stringify({ gameId, ...body })
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok || !payload?.ok) {
            const error = new Error(apiErrorMessage(payload));
            error.code = String(payload?.error?.code || 'game_request_failed');
            error.details = payload?.error?.details || {};
            error.serial = serial;
            throw error;
        }
        const data = payload.data || {};
        if (data.csrfToken) runtime.csrfToken = String(data.csrfToken);
        return data;
    } catch (error) {
        if (timedOut && error?.name === 'AbortError') {
            const timeoutError = new Error('The server response took too long. Restoring the latest board…');
            timeoutError.code = 'request_timeout';
            timeoutError.serial = serial;
            throw timeoutError;
        }
        throw error;
    } finally {
        window.clearTimeout(timeoutId);
    }
}

function serverTimeMilliseconds(value) {
    const valueText = String(value || '').trim();
    if (!valueText) return 0;
    const normalized = /Z$|[+-]\d\d:\d\d$/.test(valueText)
        ? valueText
        : valueText.replace(' ', 'T') + 'Z';
    const parsed = Date.parse(normalized);
    return Number.isFinite(parsed) ? parsed : 0;
}

function shouldApplyData(data, serial) {
    const nextVersion = Number(data?.version || 0);
    const currentVersion = Number(runtime.data?.version || 0);
    const nextPly = Number(data?.moves?.length || 0);
    const currentPly = Number(runtime.data?.moves?.length || 0);
    const nextServerTime = serverTimeMilliseconds(data?.serverTime);
    if (serial && serial < runtime.appliedSerial) return false;
    if (runtime.data && nextVersion < currentVersion) return false;
    if (runtime.data && nextVersion === currentVersion && nextPly < currentPly) return false;
    if (runtime.data && nextVersion === currentVersion && nextPly === currentPly
        && nextServerTime && runtime.appliedServerTime && nextServerTime < runtime.appliedServerTime) {
        return false;
    }
    runtime.appliedSerial = Math.max(runtime.appliedSerial, Number(serial || 0));
    runtime.appliedServerTime = Math.max(runtime.appliedServerTime, nextServerTime);
    return true;
}

function abortSyncRequest() {
    if (runtime.syncController) runtime.syncController.abort();
    runtime.syncController = null;
    runtime.syncInFlight = false;
}

    function parseFen(fen) {
        const placement = String(fen || '').trim().split(/\s+/)[0] || '';
        const board = new Map();
        const ranks = placement.split('/');
        ranks.forEach((rankText, rankIndex) => {
            let fileIndex = 0;
            for (const token of rankText) {
                if (/\d/.test(token)) {
                    fileIndex += Number(token);
                    continue;
                }
                if (fileIndex < 8) {
                    const square = files[fileIndex] + String(8 - rankIndex);
                    board.set(square, token);
                }
                fileIndex += 1;
            }
        });
        return board;
    }

    function pieceColor(piece) {
        return piece && piece === piece.toUpperCase() ? 'white' : 'black';
    }


    function opponentAppearsOnline(data = runtime.data) {
        if (!data || data.status !== 'active') return true;
        return Boolean(data.opponentOnline) || runtime.opponentOfflineSamples < 2;
    }

    function updateOpponentPresenceSample(data) {
        if (!data || data.status !== 'active' || data.opponentOnline) {
            runtime.opponentOfflineSamples = 0;
            return;
        }
        runtime.opponentOfflineSamples = Math.min(3, runtime.opponentOfflineSamples + 1);
    }

    function selectionIsLegal(selection, data) {
        if (!selection || !data || data.status !== 'active') return false;
        return previewMoves(data).some(move => move.from === selection);
    }

    function positionChanged(previous, next) {
        if (!previous) return true;
        return String(previous.fen || '') !== String(next?.fen || '')
            || String(previous.turn || '') !== String(next?.turn || '')
            || String(previous.status || '') !== String(next?.status || '')
            || Number(previous.moves?.length || 0) !== Number(next?.moves?.length || 0);
    }

    function optimisticBoardForMove(from, to, promotion = null) {
        const board = parseFen(runtime.data?.fen || '');
        const piece = board.get(from);
        if (!piece) return null;
        const legalMove = (runtime.data?.legalMoves || []).find(move =>
            move.from === from && move.to === to
            && String(move.promotion || '') === String(promotion || '')
        ) || (runtime.data?.legalMoves || []).find(move => move.from === from && move.to === to);
        if (!legalMove) return null;

        const destinationPiece = board.get(to);
        board.delete(from);
        if (legalMove.capture && !destinationPiece && piece.toLowerCase() === 'p' && from[0] !== to[0]) {
            board.delete(to[0] + from[1]);
        }
        let movedPiece = piece;
        if (promotion) movedPiece = piece === piece.toUpperCase() ? promotion.toUpperCase() : promotion.toLowerCase();
        board.set(to, movedPiece);

        if (legalMove.castle) {
            const rank = from[1];
            if (to[0] === 'g') {
                const rook = board.get('h' + rank);
                board.delete('h' + rank);
                if (rook) board.set('f' + rank, rook);
            } else if (to[0] === 'c') {
                const rook = board.get('a' + rank);
                board.delete('a' + rank);
                if (rook) board.set('d' + rank, rook);
            }
        }
        return board;
    }

    function displaySquares() {
        const ranks = runtime.flipped ? [1,2,3,4,5,6,7,8] : [8,7,6,5,4,3,2,1];
        const displayFiles = runtime.flipped ? [...files].reverse() : files;
        return ranks.flatMap(rank => displayFiles.map(file => file + rank));
    }

    function previewMoves(data = runtime.data) {
        const grouped = data?.previewMoves;
        if (Array.isArray(grouped)) return grouped;
        if (grouped && typeof grouped === 'object') {
            return ['white','black'].flatMap(color => Array.isArray(grouped[color]) ? grouped[color] : []);
        }
        return Array.isArray(data?.legalMoves) ? data.legalMoves : [];
    }

    function movesByFrom(moves) {
        const map = new Map();
        for (const move of moves || []) {
            const list = map.get(move.from) || [];
            list.push(move);
            map.set(move.from, list);
        }
        return map;
    }

    function previewByFrom() {
        return movesByFrom(previewMoves());
    }

    function legalByFrom() {
        return movesByFrom(runtime.data?.legalMoves || []);
    }

    function viewerCanSubmitMove(data = runtime.data) {
        return Boolean(data
            && data.viewerRole !== 'spectator'
            && data.canMove === true
            && data.viewerColor === data.turn);
    }

    function findKingSquare(board, color) {
        const target = color === 'white' ? 'K' : 'k';
        for (const [square, piece] of board.entries()) if (piece === target) return square;
        return '';
    }

    function fitBoard() {
    const main = document.querySelector('.online-main');
    const frame = document.querySelector('.online-board-frame');
    if (!main || !frame) return;
    const mainStyle = getComputedStyle(main);
    const horizontalPadding = parseFloat(mainStyle.paddingLeft || '0') + parseFloat(mainStyle.paddingRight || '0');
    const verticalPadding = parseFloat(mainStyle.paddingTop || '0') + parseFloat(mainStyle.paddingBottom || '0');
    let occupied = verticalPadding;
    for (const child of main.children) {
        if (child === frame || child.hidden) continue;
        const style = getComputedStyle(child);
        if (style.position === 'absolute' || style.position === 'fixed' || style.display === 'none') continue;
        occupied += child.getBoundingClientRect().height
            + parseFloat(style.marginTop || '0')
            + parseFloat(style.marginBottom || '0');
    }
    const availableWidth = Math.max(0, main.clientWidth - horizontalPadding);
    const availableHeight = Math.max(0, main.clientHeight - occupied - 8);
    const size = Math.max(160, Math.floor(Math.min(availableWidth, availableHeight)));
    frame.style.setProperty('--online-board-size', size + 'px');
}

function renderBoard() {
        const data = runtime.data;
        if (!data) return;
        const board = runtime.optimisticBoard || parseFen(data.fen);
        const previewMap = previewByFrom();
        const legalMap = legalByFrom();
        const selectedMoves = runtime.selected ? previewMap.get(runtime.selected) || [] : [];
        const legalTargets = new Set(selectedMoves.map(move => move.to));
        const captureTargets = new Set(selectedMoves.filter(move => move.capture).map(move => move.to));
        // Last-move state is server-authoritative. Optimistic board movement may render
        // while a request is pending, but highlights only follow committed move history.
        const lastFrom = data.lastMove?.from || '';
        const lastTo = data.lastMove?.to || '';
        const checkedKing = data.inCheck ? findKingSquare(board, data.turn) : '';
        const canPreview = data.status === 'active' && runtime.connected && !runtime.busy
            && previewMoves(data).length > 0;

        boardElement.replaceChildren();
        displaySquares().forEach((squareName, index) => {
            const fileIndex = files.indexOf(squareName[0]);
            const rank = Number(squareName[1]);
            const square = document.createElement('button');
            square.type = 'button';
            square.className = 'square ' + ((fileIndex + rank) % 2 === 0 ? 'dark' : 'light');
            square.dataset.square = squareName;
            square.setAttribute('role', 'gridcell');
            square.setAttribute('aria-label', squareName);
            if (runtime.selected === squareName) square.classList.add('selected');
            if (legalTargets.has(squareName)) square.classList.add('legal');
            if (captureTargets.has(squareName)) square.classList.add('capture');
            if (squareName === lastFrom) square.classList.add('last-move', 'last-move-from');
            if (squareName === lastTo) square.classList.add('last-move', 'last-move-to');
            if (squareName === checkedKing) square.classList.add('king-in-check');

            const piece = board.get(squareName);
            if (piece) {
                const visual = pieceRenderer?.create
                    ? pieceRenderer.create(piece, { extraClass:'online-piece' })
                    : (() => {
                        const glyph = document.createElement('span');
                        const glyphText = glyphs[piece] || '';
                        glyph.className = `piece-glyph ${pieceColor(piece)} piece-${pieceNames[piece.toLowerCase()] || 'piece'}`;
                        glyph.textContent = glyphText;
                        glyph.dataset.glyph = glyphText;
                        glyph.setAttribute('aria-hidden', 'true');
                        return glyph;
                    })();
                square.appendChild(visual);
                square.setAttribute('aria-label', `${squareName}, ${pieceColor(piece)} piece`);
            }
            const displayFileIndex = index % 8;
            const displayRankIndex = Math.floor(index / 8);
            if (displayFileIndex === 0) {
                const label = document.createElement('span');
                label.className = 'coord rank';
                label.textContent = squareName[1];
                square.appendChild(label);
            }
            if (displayRankIndex === 7) {
                const label = document.createElement('span');
                label.className = 'coord file';
                label.textContent = squareName[0];
                square.appendChild(label);
            }
            square.disabled = !canPreview;
            square.addEventListener('click', () => handleSquare(squareName, piece, previewMap, legalMap));
            boardElement.appendChild(square);
        });
    }

    function handleSquare(squareName, piece, previewMap, legalMap) {
        const data = runtime.data;
        if (!data || runtime.busy || !runtime.connected || data.status !== 'active') return;
        const selectedLegalMoves = viewerCanSubmitMove(data) && runtime.selected
            ? legalMap.get(runtime.selected) || []
            : [];
        const destinationMoves = selectedLegalMoves.filter(move => move.to === squareName);
        if (destinationMoves.length) {
            const promotions = destinationMoves.filter(move => move.promotion);
            if (promotions.length > 1) {
                runtime.pendingPromotion = { from:runtime.selected, to:squareName };
                showModal(elements.promotionModal);
                return;
            }
            submitMove(runtime.selected, squareName, destinationMoves[0].promotion || null);
            return;
        }
        if (piece && previewMap.has(squareName)) {
            runtime.selected = squareName;
            renderBoard();
            window.NNSound?.play?.('click');
            return;
        }
        const selectedPreviewMoves = runtime.selected ? previewMap.get(runtime.selected) || [] : [];
        if (selectedPreviewMoves.some(move => move.to === squareName)) return;
        runtime.selected = '';
        renderBoard();
    }

    function formatClock(milliseconds) {
        const safe = Math.max(0, Math.ceil(Number(milliseconds || 0) / 1000));
        const minutes = Math.floor(safe / 60);
        const seconds = String(safe % 60).padStart(2, '0');
        return `${minutes}:${seconds}`;
    }

    function currentClockValues() {
        const data = runtime.data;
        if (!data) return { white:0, black:0, move:null };
        let white = runtime.snapshotWhiteMs;
        let black = runtime.snapshotBlackMs;
        let move = runtime.snapshotMoveMs;
        if (data.status === 'active' && data.clockRunning !== false && runtime.connected) {
            const elapsed = Math.max(0, performance.now() - runtime.snapshotAt);
            if (data.turn === 'white') white = Math.max(0, white - elapsed);
            else black = Math.max(0, black - elapsed);
            if (move !== null) move = Math.max(0, move - elapsed);
        }
        return { white, black, move };
    }

    function renderClockTick() {
        if (!runtime.data) return;
        const clocks = currentClockValues();
        elements.whiteClock.textContent = formatClock(clocks.white);
        elements.blackClock.textContent = formatClock(clocks.black);
        elements.whiteClock.classList.toggle('clock-low', clocks.white <= 60000);
        elements.blackClock.classList.toggle('clock-low', clocks.black <= 60000);
        if (clocks.move === null || runtime.data.status !== 'active') {
            setHidden(elements.moveClock, true);
        } else {
            setHidden(elements.moveClock, false);
            elements.moveClock.textContent = 'Move ' + formatClock(clocks.move);
        }
        renderOpponentCountdown();
    }

    function playerName(color) {
        return String(runtime.data?.players?.[color]?.displayName || (color === 'white' ? 'White' : 'Black'));
    }

    function opponentColor() {
        if (runtime.data?.viewerRole === 'spectator') return null;
        return runtime.data?.viewerColor === 'white' ? 'black' : 'white';
    }

    function renderPlayers() {
        const data = runtime.data;
        if (!data) return;
        for (const color of ['white','black']) {
            const player = data.players[color] || {};
            const prefix = color === 'white' ? 'white' : 'black';
            renderAvatar(elements[prefix + 'Avatar'], player, color[0].toUpperCase());
            elements[prefix + 'Name'].textContent = player.displayName || color;
            elements[prefix + 'Meta'].textContent = `${color[0].toUpperCase() + color.slice(1)} · Rating ${Number(player.rating || 1200)}`;
            elements[prefix + 'Fighter'].classList.toggle('is-viewer', data.viewerColor === color);
            elements[prefix + 'Fighter'].classList.toggle('is-turn', data.status === 'active' && data.turn === color);
        }
        if (data.viewerRole === 'spectator') {
            const presenceRows = Array.isArray(data.presence) ? data.presence : [];
            const onlineIds = new Set(presenceRows
                .filter(entry => !entry.isSpectator)
                .map(entry => String(entry.id || '')));
            const hasPresenceSnapshot = presenceRows.length > 0;
            ['white','black'].forEach(color => {
                const id = String(data.players?.[color]?.id || '');
                const online = hasPresenceSnapshot ? onlineIds.has(id) : true;
                elements[color + 'Presence'].className = 'online-presence-dot ' + (online ? 'online' : 'offline');
            });
        } else {
            const viewerDot = data.viewerColor === 'white' ? elements.whitePresence : elements.blackPresence;
            const opponentDot = data.viewerColor === 'white' ? elements.blackPresence : elements.whitePresence;
            viewerDot.className = 'online-presence-dot online';
            opponentDot.className = 'online-presence-dot ' + (opponentAppearsOnline(data) ? 'online' : 'offline');
        }
        elements.onlineStake.textContent = Number(data.coinStake || 0).toLocaleString('en-IN') + ' coins';
        elements.onlineTimeControl.textContent = `${data.baseMinutes}+${data.incrementSeconds} online`;
    }

    function resultDescription(termination) {
        const reasons = {
            checkmate:'Checkmate decided the battle.',
            stalemate:'The board reached stalemate.',
            fifty_move:'Draw by the fifty-move rule.',
            insufficient_material:'Neither side had enough material to checkmate.',
            threefold_repetition:'The same position appeared three times.',
            timeout:'The game clock expired.',
            timeout_insufficient_material:'The clock expired, but checkmate was impossible with the remaining material.',
            move_timeout:'The per-move timer expired.',
            resignation:'A player resigned the match.',
            draw_agreement:'Both players agreed to a draw.',
            disconnect:'The opponent did not reconnect within the grace period.',
            disconnect_before_first_move:'The match was cancelled before the first move.',
            unplayed_cancelled:'The untouched match was cancelled.',
            forfeit:'Leaving the active game counted as a loss.',
        };
        return reasons[String(termination || '')] || 'The online match has ended.';
    }

    function renderStatus() {
        const data = runtime.data;
        if (!data) return;
        elements.onlineStatusKicker.textContent = data.status === 'active' ? 'MATCH STATUS' : 'FINAL RESULT';
        elements.onlineTurnBadge.textContent = data.turn === 'white' ? '♙' : '♟';
        if (data.viewerRole === 'spectator') {
            elements.onlineStatusKicker.textContent = data.status === 'active' ? 'SPECTATING' : 'MATCH COMPLETE';
            elements.gameStatus.textContent = data.status === 'active'
                ? playerName(data.turn) + ' to move'
                : 'Match complete';
            elements.gameMessage.textContent = data.status === 'active'
                ? 'Live board updates automatically. You are watching this table.'
                : resultDescription(data.termination);
            return;
        }
        if (data.status === 'active') {
            const yourTurn = data.turn === data.viewerColor;
            const turnName = playerName(data.turn);
            if (data.inCheck) {
                elements.gameStatus.textContent = yourTurn ? 'Check — Your move' : `${turnName} is in check`;
            } else {
                elements.gameStatus.textContent = yourTurn ? 'Your move' : `${turnName} to move`;
            }
            elements.gameMessage.textContent = yourTurn
                ? 'Choose a highlighted legal move. The server validates every move.'
                : 'The board will update automatically when your opponent moves.';
        } else {
            const labels = { win:'You won', loss:'You lost', draw:'Match drawn', cancelled:'Match cancelled' };
            elements.gameStatus.textContent = labels[data.outcome] || 'Match complete';
            elements.gameMessage.textContent = resultDescription(data.termination);
        }
    }

    function renderCaptured() {
        const captured = runtime.data?.capturedPieces;
        let whitePieces = Array.isArray(captured?.white) ? captured.white : null;
        let blackPieces = Array.isArray(captured?.black) ? captured.black : null;

        // Older API responses may not contain capturedPieces. Keep a visual
        // fallback for those responses, but never use it for current state.
        if (!whitePieces || !blackPieces) {
            const board = parseFen(runtime.data?.fen || '');
            const counts = {};
            for (const piece of board.values()) counts[piece] = (counts[piece] || 0) + 1;
            const missing = {};
            for (const [piece, total] of Object.entries(initialCounts)) {
                missing[piece] = Math.max(0, total - (counts[piece] || 0));
            }
            whitePieces = [];
            blackPieces = [];
            for (const piece of ['q','r','b','n','p']) {
                for (let i = 0; i < (missing[piece] || 0); i += 1) whitePieces.push(piece);
                for (let i = 0; i < (missing[piece.toUpperCase()] || 0); i += 1) blackPieces.push(piece.toUpperCase());
            }
        }

        const renderList = (element, pieces) => {
            element.replaceChildren();
            for (const piece of pieces) {
                if (!/^[pnbrqPNBRQ]$/.test(String(piece))) continue;
                const visual = pieceRenderer?.create
                    ? pieceRenderer.create(piece, { captured:true, extraClass:'online-captured-piece' })
                    : (() => {
                        const span = document.createElement('span');
                        const glyphText = glyphs[piece] || '';
                        span.className = `captured-piece-glyph ${pieceColor(piece)} piece-${pieceNames[piece.toLowerCase()] || 'piece'}`;
                        span.textContent = glyphText;
                        span.dataset.glyph = glyphText;
                        return span;
                    })();
                element.appendChild(visual);
            }
        };
        renderList(elements.whiteCaptured, whitePieces);
        renderList(elements.blackCaptured, blackPieces);
    }

    function renderHistory() {
        const moves = runtime.data?.moves || [];
        elements.moveCount.textContent = String(moves.length);
        elements.moveHistory.replaceChildren();
        if (!moves.length) {
            const empty = document.createElement('li');
            empty.className = 'empty-history';
            empty.textContent = 'No moves yet';
            elements.moveHistory.appendChild(empty);
            return;
        }
        for (let index = 0; index < moves.length; index += 2) {
            const item = document.createElement('li');
            const white = moves[index];
            const black = moves[index + 1];
            item.textContent = `${Math.floor(index / 2) + 1}. ${white?.san || ''}${black ? '  ' + black.san : ''}`;
            if (index + 2 >= moves.length) item.classList.add('current-move');
            elements.moveHistory.appendChild(item);
        }
    }

    function renderDrawOffer() {
        if (runtime.data?.viewerRole === 'spectator') {
            closeModal(elements.drawResponseModal);
            return;
        }
        const offer = runtime.data?.drawOffer;
        if (!offer) {
            elements.offerDraw.textContent = '🤝';
            elements.offerDraw.title = 'Offer draw';
            closeModal(elements.drawResponseModal);
            return;
        }
        if (offer.status === 'offered') {
            elements.offerDraw.textContent = '✕';
            elements.offerDraw.title = 'Cancel draw offer';
            return;
        }
        elements.offerDraw.textContent = '🤝';
        elements.drawResponseMessage.textContent = `${playerName(opponentColor())} offered a draw. Accepting returns both stakes.`;
        if (runtime.drawVersionShown !== runtime.data.version) {
            runtime.drawVersionShown = runtime.data.version;
            showModal(elements.drawResponseModal);
            window.NNSound?.play?.('check');
        }
    }

    function renderOpponentCountdown() {
        const data = runtime.data;
        if (!data || data.viewerRole === 'spectator' || data.status !== 'active' || opponentAppearsOnline(data)) {
            setHidden(elements.opponentAlert, true);
            return;
        }
        setHidden(elements.opponentAlert, false);
        const elapsedLocal = Math.floor(Math.max(0, performance.now() - runtime.snapshotAt) / 1000);
        const age = Number(data.opponentPresenceAgeSeconds || 0) + elapsedLocal;
        const remaining = Math.max(0, Number(data.disconnectGraceSeconds || 60) - age);
        if (remaining > 0) {
            elements.opponentAlertTitle.textContent = `${playerName(opponentColor())} disconnected`;
            elements.opponentAlertMessage.textContent = `Reconnect grace: ${remaining}s. The match stays safe.`;
            setHidden(elements.claimDisconnect, true);
        } else {
            elements.opponentAlertTitle.textContent = 'Opponent did not reconnect';
            elements.opponentAlertMessage.textContent = (data.moves || []).length
                ? 'You may claim the match result.'
                : 'You may cancel this unplayed match and recover the stake.';
            setHidden(elements.claimDisconnect, false);
            elements.claimDisconnect.textContent = (data.moves || []).length ? 'Claim Win' : 'Cancel & Refund';
        }
    }

    function showResult() {
        const data = runtime.data;
        if (!data || data.status === 'active' || runtime.resultShown) return;
        runtime.resultShown = true;
        if (data.viewerRole === 'spectator') {
            if (!runtime.spectatorPromptShown) {
                runtime.spectatorPromptShown = true;
                showModal(elements.spectatorQuickPlayModal);
            }
            return;
        }
        const labels = {
            win:['VICTORY','You Won!','🏆'],
            loss:['DEFEAT','Opponent Won','⚔️'],
            draw:['HONOURABLE DRAW','Match Drawn','🤝'],
            cancelled:['MATCH CANCELLED','Stake Protected','🛡️']
        };
        const [label, title, icon] = labels[data.outcome] || ['MATCH COMPLETE','Result','♟'];
        elements.resultLabel.textContent = label;
        elements.resultTitle.textContent = title;
        elements.resultMessage.textContent = resultDescription(data.termination);
        elements.resultCoins.textContent = data.coinMessage || '';
        elements.resultIcon.querySelector('.trophy-cup').textContent = icon;
        showModal(elements.resultModal);
        window.NNSound?.play?.(data.outcome === 'win' ? 'reward' : 'gameover');
    }

    function renderConnection() {
        elements.onlineSyncBadge.className = 'online-sync-badge ' + (runtime.connected ? 'live' : 'error');
        elements.onlineSyncBadge.textContent = runtime.connected ? 'LIVE' : 'RETRY';
        elements.onlineConnectionLabel.textContent = runtime.connected
            ? (runtime.data?.viewerRole === 'spectator' ? 'Watching live table' : `Live with ${playerName(opponentColor())}`)
            : 'Reconnecting to server…';
        setHidden(elements.connectionRecovery, runtime.connected);
        if (!runtime.connected) {
            elements.connectionRecoveryTitle.textContent = 'Connection interrupted';
            elements.connectionRecoveryMessage.textContent = 'Moves are paused until the server position is restored.';
        }
    }

    function renderActions() {
        const active = runtime.data?.status === 'active';
        const spectator = runtime.data?.viewerRole === 'spectator';
        setHidden(elements.offerDraw, spectator);
        setHidden(elements.resignGame, spectator);
        setHidden(elements.claimDisconnect, spectator);
        elements.offerDraw.disabled = spectator || !active || runtime.busy || !runtime.connected;
        elements.resignGame.disabled = spectator || !active || runtime.busy || !runtime.connected;
        if (elements.onlineBackButton) elements.onlineBackButton.disabled = runtime.leavePending;
        elements.flipBoard.disabled = !runtime.data;
    }


    function presenceEntries(data) {
        const entries = Array.isArray(data?.presence) ? data.presence.slice() : [];
        if (!entries.length && !data?.chatEnabled) {
            ['white','black'].forEach(color => {
                const player = data?.players?.[color];
                if (!player?.id) return;
                entries.push({
                    id: String(player.id),
                    displayName: String(player.displayName || color),
                    avatarUrl: String(player.avatarUrl || ''),
                    title: String(player.title || 'Player'),
                    role: 'player',
                    isSpectator: false
                });
            });
        }
        return entries;
    }

    function openProfileFromTable(playerId) {
        const id = String(playerId || '');
        if (id && window.NNOtherProfileCard?.open) {
            void window.NNOtherProfileCard.open(id);
        }
    }

    function renderPresence() {
        const data = runtime.data;
        if (!data || !elements.presenceList) return;
        const entries = presenceEntries(data);
        if (elements.onlinePresenceCount) elements.onlinePresenceCount.textContent = String(entries.length);
        elements.presenceList.replaceChildren();
        if (!entries.length) {
            const empty = document.createElement('div');
            empty.className = 'online-presence-row';
            empty.textContent = 'No active participants';
            elements.presenceList.append(empty);
            return;
        }
        entries.forEach(entry => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'online-presence-row';
            row.title = 'Open player profile';
            const avatar = entry.avatarUrl ? document.createElement('img') : document.createElement('span');
            avatar.className = 'online-presence-avatar';
            if (entry.avatarUrl) {
                avatar.src = String(entry.avatarUrl);
                avatar.alt = '';
                avatar.referrerPolicy = 'no-referrer';
            } else {
                avatar.textContent = initials(entry.displayName);
            }
            const copy = document.createElement('span');
            const name = document.createElement('strong');
            name.textContent = String(entry.displayName || 'Player');
            const role = document.createElement('small');
            role.textContent = entry.role === 'spectator' ? 'Spectator' : 'Player';
            copy.append(name, role);
            row.append(avatar, copy);
            row.addEventListener('click', () => openProfileFromTable(entry.id));
            elements.presenceList.append(row);
        });
        elements.presencePanel?.classList.toggle('has-spectators', entries.some(entry => entry.role === 'spectator'));
    }

    function tableChatTime(value) {
        const text = String(value || '').trim();
        if (!text) return '';
        const parsed = new Date(text.includes('T') ? text : text.replace(' ', 'T') + 'Z');
        return Number.isNaN(parsed.getTime())
            ? ''
            : parsed.toLocaleTimeString([], { hour:'2-digit', minute:'2-digit' });
    }

    function updateTableChatUnreadBadge() {
        if (!elements.tableChatUnread) return;
        const unread = Math.max(0, Number(runtime.chatUnread || 0));
        elements.tableChatUnread.textContent = unread > 99 ? '99+' : String(unread);
        setHidden(elements.tableChatUnread, runtime.chatOpen || unread < 1);
    }

    function rememberTableChatMessage(id) {
        const safeId = Number(id || 0);
        if (!safeId) return false;
        if (runtime.chatSeenIds.has(safeId)) return false;
        runtime.chatSeenIds.add(safeId);
        while (runtime.chatSeenIds.size > 300) {
            const oldest = runtime.chatSeenIds.values().next().value;
            runtime.chatSeenIds.delete(oldest);
        }
        return true;
    }

    function syncTableChatUnread(data, suppressUnread = false) {
        const messages = Array.isArray(data?.chat) ? data.chat : [];
        if (!runtime.chatHistoryPrimed || suppressUnread) {
            messages.forEach(message => rememberTableChatMessage(message?.id));
            runtime.chatHistoryPrimed = true;
            updateTableChatUnreadBadge();
            return;
        }
        messages.forEach(message => {
            if (!rememberTableChatMessage(message?.id)
                || message?.isSystem
                || runtime.chatOpen
                || !runtime.viewerId
                || String(message?.player?.id || '') === runtime.viewerId) {
                return;
            }
            runtime.chatUnread += 1;
        });
        updateTableChatUnreadBadge();
    }

    function renderTableChat() {
        const data = runtime.data;
        if (!data || !elements.tableChatMessages) return;
        const box = elements.tableChatMessages;
        const previousTop = box.scrollTop;
        const wasAtBottom = runtime.chatScrollToBottom
            || !runtime.chatRenderInitialized
            || box.scrollTop + box.clientHeight >= box.scrollHeight - 30;
        box.replaceChildren();
        if (!data.chatEnabled) {
            const disabled = document.createElement('div');
            disabled.className = 'online-table-chat-message is-system';
            disabled.textContent = 'Table chat is unavailable for this match.';
            box.append(disabled);
        } else if (!Array.isArray(data.chat) || !data.chat.length) {
            const empty = document.createElement('div');
            empty.className = 'online-table-chat-message is-system';
            empty.textContent = 'No messages yet.';
            box.append(empty);
        } else {
            data.chat.forEach(message => {
                const row = document.createElement('div');
                row.className = 'online-table-chat-message' + (message.isSystem ? ' is-system' : '');
                if (message.isSystem) {
                    row.textContent = String(message.message || '');
                } else {
                    const author = document.createElement('strong');
                    author.textContent = String(message.player?.displayName || 'Player');
                    author.className = 'nn-other-player-target';
                    author.addEventListener('click', () => openProfileFromTable(message.player?.id));
                    const time = document.createElement('small');
                    time.textContent = tableChatTime(message.createdAt);
                    const text = document.createElement('span');
                    text.textContent = String(message.message || '');
                    row.append(author, time, document.createElement('br'), text);
                }
                box.append(row);
            });
        }
        setHidden(elements.tableChatForm, !data.chatEnabled);
        if (wasAtBottom) box.scrollTop = box.scrollHeight;
        else box.scrollTop = Math.min(previousTop, Math.max(0, box.scrollHeight - box.clientHeight));
        runtime.chatScrollToBottom = false;
        runtime.chatRenderInitialized = true;
    }

    async function submitTableChat(event) {
        event.preventDefault();
        const data = runtime.data;
        const message = String(elements.tableChatInput?.value || '').trim();
        if (!data || !data.chatEnabled || !message || runtime.chatBusy) return;
        runtime.chatBusy = true;
        elements.tableChatSend.disabled = true;
        elements.tableChatStatus.className = 'online-table-chat-status';
        elements.tableChatStatus.textContent = 'Sending…';
        const serial = ++runtime.requestSerial;
        try {
            const nextData = await api('POST', {
                action:'chat',
                message,
                version:Number(data.version || 0)
            }, { serial });
            applyData(nextData, false, serial);
            elements.tableChatInput.value = '';
            elements.tableChatStatus.textContent = '';
        } catch (error) {
            elements.tableChatStatus.className = 'online-table-chat-status error';
            elements.tableChatStatus.textContent = error.message || 'Message could not be sent.';
        } finally {
            runtime.chatBusy = false;
            elements.tableChatSend.disabled = false;
        }
    }

    function leavePresence() {
        if (runtime.viewerRole !== 'spectator' || runtime.presenceLeavePromise || !runtime.data) {
            return runtime.presenceLeavePromise || Promise.resolve();
        }
        runtime.presenceLeavePromise = fetch(endpoint, {
            method:'POST',
            credentials:'same-origin',
            cache:'no-store',
            keepalive:true,
            headers:{
                Accept:'application/json',
                'Content-Type':'application/json',
                'X-CSRF-Token':runtime.csrfToken
            },
            body:JSON.stringify({ gameId, action:'presence_leave' })
        }).catch(() => null);
        return runtime.presenceLeavePromise;
    }

    function setBoardLock(message = '') {
        if (!message) {
            setHidden(elements.boardLock, true);
            return;
        }
        elements.boardLock.querySelector('strong').textContent = message;
        setHidden(elements.boardLock, false);
    }

    function playMoveSound(previousPly, data) {
        const moves = data.moves || [];
        if (moves.length <= previousPly) return;
        const san = String(moves.at(-1)?.san || '');
        if (san.includes('#') || san.includes('+')) window.NNSound?.play?.('check');
        else if (/O-O/.test(san)) window.NNSound?.play?.('castle');
        else if (san.includes('=')) window.NNSound?.play?.('promotion');
        else if (san.includes('x')) window.NNSound?.play?.('capture');
        else window.NNSound?.play?.('move');
    }

    function applyData(data, playSound = true, serial = 0) {
        if (!shouldApplyData(data, serial)) return false;
        const wasConnected = runtime.connected;
        const previousData = runtime.data;
        const previousPly = previousData?.moves?.length || 0;
        const boardChanged = positionChanged(previousData, data);
        const previousSelection = runtime.selected;
        runtime.viewerRole = String(data.viewerRole || runtime.viewerRole || 'player');
        const viewerColor = String(data.viewerColor || '').toLowerCase();
        const orientationChanged = !runtime.orientationInitialized
            && (viewerColor === 'white' || viewerColor === 'black');
        if (orientationChanged) {
            runtime.flipped = viewerColor === 'black';
            runtime.orientationInitialized = true;
        }
        runtime.data = data;
        syncTableChatUnread(data, !wasConnected);
        runtime.optimisticBoard = null;
        runtime.optimisticMove = null;
        runtime.connected = true;
        runtime.consecutiveErrors = 0;
        runtime.snapshotAt = performance.now();
        runtime.snapshotWhiteMs = Number(data.whiteTimeMs || 0);
        runtime.snapshotBlackMs = Number(data.blackTimeMs || 0);
        runtime.snapshotMoveMs = data.moveTimeRemainingMs === null ? null : Number(data.moveTimeRemainingMs);
        updateOpponentPresenceSample(data);
        runtime.selected = selectionIsLegal(previousSelection, data) && !boardChanged ? previousSelection : '';
        document.querySelector('.online-main')?.setAttribute('aria-busy', 'false');
        boardElement.classList.remove('is-submitting');
        setBoardLock('');
        renderPlayers();
        renderStatus();
        renderCaptured();
        renderHistory();
        renderDrawOffer();
        renderPresence();
        renderTableChat();
        renderConnection();
        renderActions();
        if (boardChanged || orientationChanged || boardElement.childElementCount !== 64 || runtime.selected !== previousSelection) renderBoard();
        renderClockTick();
        fitBoard();
        showResult();
        if (playSound) playMoveSound(previousPly, data);
        runtime.lastRenderedPly = data.moves?.length || 0;
        return true;
    }

    function handleRequestError(error) {
        if (error?.name === 'AbortError') return;
        runtime.consecutiveErrors += 1;
        const softConflict = error.code === 'game_finished'
            || error.code === 'stale_game_state'
            || error.code === 'not_your_turn';
        if (softConflict) {
            schedulePoll(100);
            return;
        }

        // Keep the last confirmed board usable through one transient sync failure.
        // A second consecutive failure or an unavailable initial state shows recovery UI.
        if (!runtime.data || runtime.consecutiveErrors >= 2) {
            runtime.connected = false;
            renderConnection();
            renderActions();
        }
        if (!runtime.data) setBoardLock('Waiting for server…');
        if (runtime.consecutiveErrors === 1 && error.code !== 'game_request_failed') {
            showNotice('⚠️', 'Match Update', error.message);
        }
    }
    function nextPollDelay(data = runtime.data) {
        // Android WebViews can incorrectly expose visibilityState='hidden' while the
        // match is on screen. Keep a low-frequency heartbeat alive in that mode.
        if (document.visibilityState === 'hidden') return 5000;
        if (!data || data.status !== 'active') return 1200;
        if (data.viewerRole === 'spectator') return 1200;
        return data.turn === data.viewerColor ? 1600 : 650;
    }

    function schedulePoll(delay = nextPollDelay()) {
        clearTimeout(runtime.pollTimer);
        const safeDelay = document.visibilityState === 'hidden'
            ? Math.max(5000, Number(delay || 0))
            : Math.max(100, Number(delay || 0));
        runtime.pollTimer = setTimeout(fetchState, safeDelay);
    }

    async function fetchState(force = false) {
        if ((!force && runtime.busy) || runtime.syncInFlight) return false;
        runtime.syncInFlight = true;
        const controller = new AbortController();
        runtime.syncController = controller;
        const serial = ++runtime.requestSerial;
        try {
            const data = await api('POST', {
                action:'sync', version:Number(runtime.data?.version || 0)
            }, { signal:controller.signal, serial });
            applyData(data, true, serial);
            if (data.status === 'active') schedulePoll(nextPollDelay(data));
            return true;
        } catch (error) {
            if (error?.name !== 'AbortError') {
                handleRequestError(error);
                schedulePoll(Math.min(4000, 800 + runtime.consecutiveErrors * 600));
            }
            return false;
        } finally {
            if (runtime.syncController === controller) runtime.syncController = null;
            runtime.syncInFlight = false;
        }
    }

    async function submitMove(from, to, promotion = null) {
        if (runtime.busy || !runtime.data) return;
        const legalMove = (runtime.data.legalMoves || []).find(move =>
            move.from === from
            && move.to === to
            && String(move.promotion || '') === String(promotion || '')
        );
        if (!viewerCanSubmitMove(runtime.data) || !legalMove) return;
        abortSyncRequest();
        runtime.busy = true;
        runtime.optimisticBoard = optimisticBoardForMove(from, to, promotion);
        runtime.optimisticMove = { from, to };
        runtime.selected = '';
        boardElement.classList.add('is-submitting');
        renderActions();
        renderBoard();
        elements.onlineSyncBadge.textContent = 'MOVE';
        const serial = ++runtime.requestSerial;
        let needsResync = false;
        try {
            const data = await api('POST', {
                action:'move', from, to, promotion, version:runtime.data.version
            }, { serial });
            applyData(data, true, serial);
            if (data.status === 'active') schedulePoll(nextPollDelay(data));
        } catch (error) {
            runtime.optimisticBoard = null;
            runtime.optimisticMove = null;
            window.NNSound?.play?.('invalid');
            handleRequestError(error);
            needsResync = true;
        } finally {
            runtime.busy = false;
            boardElement.classList.remove('is-submitting');
            renderBoard();
            renderActions();
            if (runtime.connected) setBoardLock('');
            if (needsResync) await fetchState(true);
        }
    }

    async function performAction(action, busyMessage = 'Updating match…') {
        if (runtime.busy || !runtime.data) return;
        abortSyncRequest();
        runtime.busy = true;
        renderActions();
        setBoardLock(busyMessage);
        const serial = ++runtime.requestSerial;
        try {
            const data = await api('POST', { action, version:runtime.data.version }, { serial });
            applyData(data, false, serial);
            if (data.status === 'active') schedulePoll(nextPollDelay(data));
        } catch (error) {
            handleRequestError(error);
            showNotice('⚠️', 'Action Not Completed', error.message);
            schedulePoll(100);
        } finally {
            runtime.busy = false;
            renderActions();
            if (runtime.connected) setBoardLock('');
        }
    }

    function requestLeave(destination = './') {
        runtime.leaveNavigationUrl = destination || './';
        if (runtime.data?.viewerRole === 'spectator') {
            runtime.allowNavigation = true;
            const target = runtime.leaveNavigationUrl;
            void leavePresence().finally(() => window.location.assign(target));
            return;
        }
        if (!runtime.data || runtime.data.status !== 'active' || runtime.allowNavigation) {
            runtime.allowNavigation = true;
            window.location.assign(runtime.leaveNavigationUrl);
            return;
        }
        if (!runtime.leavePending) showModal(elements.leaveModal);
    }

    async function forfeitAndLeave() {
        if (runtime.leavePending) return;
        const destination = runtime.leaveNavigationUrl || './';
        if (!runtime.data || runtime.data.status !== 'active') {
            runtime.allowNavigation = true;
            window.location.assign(destination);
            return;
        }

        closeModal(elements.leaveModal);
        abortSyncRequest();
        runtime.leavePending = true;
        runtime.busy = true;
        renderActions();
        setBoardLock('Recording forfeit…');
        const serial = ++runtime.requestSerial;
        let completed = false;
        try {
            const data = await api('POST', {
                action: 'forfeit',
                version: Number(runtime.data.version || 0)
            }, { serial });
            applyData(data, false, serial);
            completed = true;
            runtime.allowNavigation = true;
            window.location.assign(destination);
        } catch (error) {
            handleRequestError(error);
            showNotice('⚠️', 'Could Not Leave Safely', error.message);
            if (error.code === 'stale_game_state' || error.code === 'game_finished') {
                runtime.busy = false;
                runtime.leavePending = false;
                await fetchState(true);
            }
        } finally {
            if (!completed) {
                runtime.leavePending = false;
                runtime.busy = false;
                renderActions();
                if (runtime.connected) setBoardLock('');
            }
        }
    }

    elements.onlinePresence?.addEventListener('click', () => {
        runtime.presenceOpen = !runtime.presenceOpen;
        setHidden(elements.presencePanel, !runtime.presenceOpen);
    });
    elements.closePresence?.addEventListener('click', () => {
        runtime.presenceOpen = false;
        setHidden(elements.presencePanel, true);
    });
    elements.onlineChatToggle?.addEventListener('click', () => {
        runtime.chatOpen = !runtime.chatOpen;
        if (runtime.chatOpen) {
            runtime.chatUnread = 0;
            runtime.chatScrollToBottom = true;
            updateTableChatUnreadBadge();
            setHidden(elements.tableChatPanel, false);
            renderTableChat();
            elements.tableChatInput?.focus();
        } else {
            setHidden(elements.tableChatPanel, true);
            updateTableChatUnreadBadge();
        }
    });
    document.addEventListener('click', event => {
        if (!runtime.chatOpen || !elements.tableChatPanel) return;
        const target = event.target;
        if (target instanceof Node
            && (elements.tableChatPanel.contains(target) || elements.onlineChatToggle?.contains(target))) {
            return;
        }
        runtime.chatOpen = false;
        setHidden(elements.tableChatPanel, true);
        updateTableChatUnreadBadge();
    }, true);
    elements.tableChatForm?.addEventListener('submit', submitTableChat);
    document.querySelectorAll('[data-spectator-quick-close]').forEach(button => {
        button.addEventListener('click', () => closeModal(elements.spectatorQuickPlayModal));
    });
    elements.flipBoard?.addEventListener('click', () => {
        runtime.flipped = !runtime.flipped;
        runtime.selected = '';
        renderBoard();
    });
    elements.showMoves?.addEventListener('click', () => {
        elements.historyPanel.hidden = !elements.historyPanel.hidden;
        if (!elements.historyPanel.hidden) elements.historyPanel.scrollIntoView({ behavior:'smooth', block:'nearest' });
    });
    elements.offerDraw?.addEventListener('click', () => {
        const action = runtime.data?.drawOffer?.status === 'offered' ? 'cancel_draw' : 'offer_draw';
        performAction(action, action === 'offer_draw' ? 'Sending draw offer…' : 'Cancelling draw offer…');
    });
    elements.resignGame?.addEventListener('click', () => showModal(elements.resignModal));
    document.querySelectorAll('[data-resign-close]').forEach(button => button.addEventListener('click', () => closeModal(elements.resignModal)));
    elements.onlineBackButton?.addEventListener('click', event => {
        event.preventDefault();
        requestLeave(elements.onlineBackButton.getAttribute('href') || './');
    });
    elements.cancelLeave?.addEventListener('click', () => closeModal(elements.leaveModal));
    document.querySelectorAll('[data-leave-close]').forEach(button => button.addEventListener('click', () => closeModal(elements.leaveModal)));
    elements.confirmLeave?.addEventListener('click', forfeitAndLeave);
    elements.confirmResign?.addEventListener('click', () => {
        closeModal(elements.resignModal);
        performAction('resign', 'Resigning match…');
    });
    elements.acceptDraw?.addEventListener('click', () => {
        closeModal(elements.drawResponseModal);
        performAction('accept_draw', 'Accepting draw…');
    });
    elements.declineDraw?.addEventListener('click', () => {
        closeModal(elements.drawResponseModal);
        performAction('decline_draw', 'Declining draw…');
    });
    elements.claimDisconnect?.addEventListener('click', () => performAction('claim_disconnect', 'Resolving disconnect…'));
    elements.retryConnection?.addEventListener('click', fetchState);
    elements.onlineRefresh?.addEventListener('click', fetchState);
    document.querySelectorAll('[data-notice-close]').forEach(button => button.addEventListener('click', () => closeModal(elements.onlineNoticeModal)));
    document.querySelectorAll('[data-promotion]').forEach(button => button.addEventListener('click', () => {
        const pending = runtime.pendingPromotion;
        runtime.pendingPromotion = null;
        closeModal(elements.promotionModal);
        if (pending) submitMove(pending.from, pending.to, button.dataset.promotion || 'q');
    }));
    document.querySelector('[data-promotion-cancel]')?.addEventListener('click', () => {
        runtime.pendingPromotion = null;
        closeModal(elements.promotionModal);
        runtime.selected = '';
        renderBoard();
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        [elements.promotionModal,elements.resignModal,elements.leaveModal,elements.onlineNoticeModal,elements.spectatorQuickPlayModal]
            .find(modal => modal && !modal.hidden && modal !== elements.resultModal)
            ?.querySelector('[data-promotion-cancel],[data-resign-close],[data-leave-close],[data-notice-close]')?.click();
    });

    document.addEventListener('visibilitychange', () => {
        clearTimeout(runtime.pollTimer);
        if (document.visibilityState === 'visible') {
            fitBoard();
            fetchState(true);
        } else {
            // Do not abort presence completely: WebView shells may remain interactive
            // while reporting hidden. Background timer throttling still limits traffic.
            schedulePoll(5000);
        }
    });
    const boardThemeObserver = new MutationObserver(mutations => {
        if (!mutations.some(mutation => mutation.attributeName === 'data-board-theme')) return;
        renderBoard();
        renderCaptured();
        fitBoard();
    });
    boardThemeObserver.observe(document.body, { attributes:true, attributeFilter:['data-board-theme'] });

    window.addEventListener('resize', fitBoard, { passive:true });
    window.addEventListener('orientationchange', () => setTimeout(fitBoard, 120));
    window.addEventListener('popstate', () => {
        if (runtime.allowNavigation) return;
        if (!runtime.data || runtime.data.status !== 'active') {
            runtime.allowNavigation = true;
            window.history.back();
            return;
        }
        window.history.pushState({ nnChessGameGuard:true }, '', window.location.href);
        requestLeave('./');
    });
    window.addEventListener('pageshow', () => { fitBoard(); fetchState(); });
    // Presence expires server-side after the heartbeat TTL. Do not send a
    // shared-user leave on pagehide: another open tab may still be watching.
    window.addEventListener('online', fetchState);
    window.addEventListener('offline', () => {
        runtime.connected = false;
        renderConnection();
        renderActions();
        renderBoard();
    });

    // One guard history entry lets browser Back open the same explicit
    // confirmation as the in-game back control. Refresh, tab close and
    // network loss never submit a forfeit.
    window.history.pushState({ nnChessGameGuard:true }, '', window.location.href);
    runtime.historyGuardArmed = true;
    runtime.clockTimer = setInterval(renderClockTick, 200);
    setBoardLock('Synchronizing match…');
    fetchState();
})();

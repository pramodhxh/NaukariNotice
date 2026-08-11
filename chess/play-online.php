<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/includes/api.php';
header('Content-Type: text/html; charset=utf-8');

$allowedBoardThemes = [
    'current-default',
    'elegant-classic-2d',
    'royal-wooden-3d',
    'modern-glass-3d',
];
$requestedBoardTheme = strtolower(trim((string) ($_GET['theme'] ?? '')));
$initialBoardTheme = in_array($requestedBoardTheme, $allowedBoardThemes, true)
    ? $requestedBoardTheme
    : '';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require __DIR__ . '/includes/db.php';
    require_once __DIR__ . '/includes/auth.php';
    require_once __DIR__ . '/includes/gameplay.php';

    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($player === null || $userId < 1) {
        http_response_code(401);
        throw new RuntimeException('Open a chess player session to continue this online match.');
    }
    $gamePublicId = chessGameplayValidatePublicId($_GET['game'] ?? '');
    $game = chessGameplayLoadGame($chessDb, $gamePublicId, $userId, false, true);
    if ($game === null) {
        http_response_code(404);
        throw new RuntimeException('This online match does not exist.');
    }
    $isPlayer = chessGamePresenceIsPlayer($game, $userId);
    if (!$isPlayer && !chessGamePresenceCanSpectate($game)) {
        http_response_code(403);
        throw new RuntimeException('Spectators are not allowed at this table.');
    }
    $viewerRole = $isPlayer ? 'player' : 'spectator';
    $viewerColor = $isPlayer ? chessGameplayViewerColor($game, $userId) : null;
    $opponentName = $isPlayer
        ? ($viewerColor === 'white' ? (string) $game['black_name'] : (string) $game['white_name'])
        : '';
} catch (Throwable $error) {
    $pageError = $error->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="googlebot" content="noindex,nofollow,noarchive">
    <meta name="description" content="Play a live Quick Play match in NN Chess Arena.">
    <title>Online Match | NN Chess Arena</title>
    <link rel="stylesheet" href="assets/css/app.css?v=20260801-2">
    <link rel="stylesheet" href="assets/css/medieval-ui.css?v=20260802-1">
    <link rel="stylesheet" href="assets/css/board-themes.css?v=20260801-4">
    <link rel="stylesheet" href="assets/css/online-game.css?v=20260804-2">
    <link rel="stylesheet" href="assets/css/online-compact.css?v=20260811-captured-align-2">
    <style id="nnSpectatorTableStyles">
        .online-presence-panel,.online-table-chat{position:fixed;z-index:10200}
        .online-presence-panel{top:66px;right:12px;width:min(280px,calc(100vw - 24px))}
        .online-presence-card,.online-table-chat-card{overflow:hidden;border:1px solid rgba(255,219,132,.35);border-radius:12px;background:linear-gradient(180deg,#292019,#130f0b);color:#f5e5c3;box-shadow:0 18px 50px rgba(0,0,0,.55)}
        .online-presence-card header,.online-table-chat-card header{display:flex;align-items:center;gap:8px;padding:9px 11px;border-bottom:1px solid rgba(255,219,132,.18)}
        .online-presence-card header strong,.online-table-chat-card header strong{flex:1;color:#ffd879}
        .online-presence-card header button,.online-table-chat-card header button{width:28px;height:28px;border:0;border-radius:8px;background:rgba(255,255,255,.08);color:#fff;font-size:18px}
        .online-presence-list{max-height:300px;overflow:auto;padding:6px}
        .online-presence-row{display:grid;grid-template-columns:34px minmax(0,1fr);gap:8px;align-items:center;width:100%;padding:7px;border:0;border-bottom:1px solid rgba(255,219,132,.1);background:transparent;color:inherit;text-align:left;font:inherit;cursor:pointer}
        .online-presence-row:last-child{border-bottom:0}.online-presence-row img,.online-presence-avatar{width:32px;height:32px;border-radius:50%;object-fit:cover;display:grid;place-items:center;background:#5b3e24;color:#ffe0a0;font-weight:800}
        .online-presence-row strong{display:block;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.online-presence-row small{color:#bba783;font-size:10px}
        .online-table-chat{right:12px;bottom:12px;width:min(360px,calc(100vw - 24px))}
        #onlineChatToggle{position:relative}
        .online-chat-unread{position:absolute;top:-5px;right:-5px;min-width:17px;height:17px;padding:0 4px;border:2px solid #21180f;border-radius:999px;background:#d51f2f;color:#fff;font-size:10px;line-height:13px;font-weight:900;text-align:center;box-shadow:0 2px 5px rgba(0,0,0,.45)}
        .online-chat-unread[hidden]{display:none!important}
        .online-table-chat-messages{height:260px;overflow:auto;padding:9px}
        .online-table-chat-message{margin:0 0 8px;padding:7px 8px;border-radius:9px;background:rgba(255,255,255,.07);font-size:12px}
        .online-table-chat-message.is-system{color:#d8c49e;font-style:italic;text-align:center;background:rgba(255,200,70,.07)}
        .online-table-chat-message strong{color:#ffd36a;margin-right:5px}.online-table-chat-message small{float:right;color:#9b8d78;font-size:9px}
        .online-table-chat-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px;padding:8px}
        .online-table-chat-form input{min-width:0;height:36px;border:1px solid rgba(255,219,132,.2);border-radius:8px;background:#0d0a07;color:#fff;padding:0 9px}
        .online-table-chat-form button{border:0;border-radius:8px;background:#c58d32;color:#211305;padding:0 10px;font-weight:800}
        .online-table-chat-status{min-height:18px;padding:0 9px 6px;color:#d7bd91;font-size:10px}.online-table-chat-status.error{color:#ffad9d}
        @media(max-width:699px){.online-presence-panel{top:58px;right:8px}.online-table-chat{right:8px;top:8px;bottom:auto;width:92vw}.online-table-chat-card{display:flex;flex-direction:column;max-height:48dvh;border-radius:18px}.online-table-chat-card header{padding:8px 10px}.online-table-chat-messages{height:min(30dvh,260px);max-height:calc(48dvh - 100px);padding:7px}.online-table-chat-message{margin-bottom:6px;padding:6px 7px}.online-table-chat-form{gap:5px;padding:6px}.online-table-chat-form input{height:34px}.online-table-chat-status{min-height:14px;padding:0 7px 5px}}
    </style>
</head>
<body class="kingdom-body battle-body online-game-body"
    data-game-id="<?php echo isset($gamePublicId) ? htmlspecialchars($gamePublicId, ENT_QUOTES, 'UTF-8') : ''; ?>"
    data-viewer-color="<?php echo isset($viewerColor) ? htmlspecialchars((string) $viewerColor, ENT_QUOTES, 'UTF-8') : ''; ?>"
    data-viewer-role="<?php echo htmlspecialchars($viewerRole ?? '', ENT_QUOTES, 'UTF-8'); ?>"
    data-board-theme="<?php echo htmlspecialchars($initialBoardTheme, ENT_QUOTES, 'UTF-8'); ?>">
<?php if (isset($pageError)): ?>
<main class="online-error-shell">
    <section class="online-error-card">
        <div aria-hidden="true">⚠️</div>
        <h1>Match unavailable</h1>
        <p><?php echo htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8'); ?></p>
        <div><a href="./">Main lobby</a><a href="play-friend.php">Friend tables</a></div>
    </section>
</main>
<?php else: ?>
<div class="mobile-arena battle-arena online-arena">
    <header class="kingdom-topbar battle-topbar online-topbar">
        <a class="icon-button back-button" id="onlineBackButton" href="./" aria-label="Back to lobby">←</a>
        <div class="online-match-identity">
            <strong>QUICK PLAY</strong>
            <small id="onlineConnectionLabel">Connecting to match…</small>
        </div>
        <div class="top-actions">
            <button id="onlineRefresh" type="button" aria-label="Refresh match state" title="Refresh match">↻</button>
            <button id="onlinePresence" type="button" aria-label="Show table participants" title="At Table">👁 <span id="onlinePresenceCount">2</span></button>
            <button id="onlineChatToggle" type="button" aria-label="Open table chat" title="Table chat">💬 <span id="tableChatUnread" class="online-chat-unread" hidden aria-live="polite">0</span></button>
            <button type="button" aria-label="Open volume controls" data-modal="soundSettingsModal" data-volume-button>🔊</button>
            <button type="button" aria-label="Board appearance settings" data-board-settings>⚙</button>
        </div>
    </header>

    <main class="battle-main online-main online-main-compact" aria-busy="true">
        <section class="versus-card online-versus-card online-player-strip">
            <div class="fighter white-fighter" id="whiteFighter">
                <span class="online-presence-dot" id="whitePresence" aria-label="White presence"></span>
                <div class="fighter-avatar" id="whiteAvatar">W</div>
                <strong id="whiteName">White</strong>
                <small id="whiteMeta">Rating —</small>
                <b id="whiteClock">--:--</b>
            </div>
            <div class="stake-panel online-stake-panel">
                <span id="onlineStake">— coins</span>
                <strong>VS</strong>
                <small id="onlineTimeControl">—</small>
                <em id="moveClock" hidden>Move —</em>
            </div>
            <div class="fighter black-fighter" id="blackFighter">
                <span class="online-presence-dot" id="blackPresence" aria-label="Black presence"></span>
                <div class="fighter-avatar" id="blackAvatar">B</div>
                <strong id="blackName">Black</strong>
                <small id="blackMeta">Rating —</small>
                <b id="blackClock">--:--</b>
            </div>
        </section>

        <section class="battle-status online-status online-status-compact" aria-live="polite">
            <div id="onlineTurnBadge" class="online-turn-badge">♟</div>
            <div class="online-status-copy">
                <small id="onlineStatusKicker">MATCH STATUS</small>
                <h1 id="gameStatus">Loading board…</h1>
                <p id="gameMessage">Synchronizing</p>
            </div>
            <div id="onlineSyncBadge" class="online-sync-badge">SYNC</div>
        </section>

        <aside class="online-opponent-alert online-opponent-alert-compact" id="opponentAlert" hidden>
            <span aria-hidden="true">●</span>
            <div><strong id="opponentAlertTitle">Opponent reconnecting</strong><small id="opponentAlertMessage">Reconnect window active</small></div>
            <button id="claimDisconnect" type="button" hidden>Claim</button>
        </aside>

        <div id="whiteCaptured" class="captured-piece-tray online-captured-row online-captured-white" aria-label="Pieces captured by White"></div>
        <div id="blackCaptured" class="captured-piece-tray online-captured-row online-captured-black" aria-label="Pieces captured by Black"></div>

        <section class="royal-board-frame online-board-frame">
            <div class="board-coins"><span>♜</span><b>NN</b><span>♖</span></div>
            <div id="chessboard" class="chessboard online-chessboard" role="grid" aria-label="Live online chessboard"></div>
            <div class="online-board-lock" id="boardLock"><span class="online-loader"></span><strong>Synchronizing…</strong></div>
        </section>

        <section class="battle-tools online-tools">
            <button id="flipBoard" class="round-wood" type="button" title="Flip board">⟳</button>
            <button id="showMoves" class="round-wood" type="button" title="Move history">📜</button>
            <button id="offerDraw" class="round-wood draw-tool" type="button" title="Offer draw">🤝</button>
            <button id="resignGame" class="round-wood danger-tool" type="button" title="Resign">🏳</button>
        </section>

        <section class="battle-history online-history" id="historyPanel" hidden>
            <div class="panel-title"><h2>Move History</h2><span id="moveCount">0</span></div>
            <ol id="moveHistory" class="move-history"><li class="empty-history">No moves yet</li></ol>
        </section>
    </main>
</div>

<aside class="online-presence-panel" id="presencePanel" hidden>
    <section class="online-presence-card" role="dialog" aria-modal="false" aria-labelledby="presenceTitle">
        <header><strong id="presenceTitle">At Table</strong><button type="button" id="closePresence" aria-label="Close table participants">×</button></header>
        <div id="presenceList" class="online-presence-list"></div>
    </section>
</aside>

<aside class="online-table-chat" id="tableChatPanel" hidden>
    <section class="online-table-chat-card" role="dialog" aria-modal="false" aria-labelledby="tableChatTitle">
        <header><strong id="tableChatTitle">Table Chat</strong></header>
        <div id="tableChatMessages" class="online-table-chat-messages" aria-live="polite"></div>
        <form id="tableChatForm" class="online-table-chat-form" autocomplete="off">
            <input id="tableChatInput" type="text" maxlength="300" placeholder="Type a message…" aria-label="Table chat message">
            <button type="submit" id="tableChatSend">Send</button>
        </form>
        <div id="tableChatStatus" class="online-table-chat-status" role="status" aria-live="polite"></div>
    </section>
</aside>

<div class="arena-modal match-action-modal" id="spectatorQuickPlayModal" hidden>
    <div class="modal-backdrop" data-spectator-quick-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="spectatorQuickPlayTitle">
        <div class="match-notice-icon" aria-hidden="true">♟</div>
        <h2 id="spectatorQuickPlayTitle">Game Over</h2>
        <p>Want to play a match?</p>
        <div class="match-confirm-actions">
            <button class="match-confirm-button" type="button" data-spectator-quick-close>Not now</button>
            <a class="match-confirm-button confirm-draw" id="spectatorQuickPlayButton" href="./?quick=1">Quick Play</a>
        </div>
    </section>
</div>

<aside class="connection-recovery online-recovery" id="connectionRecovery" data-state="offline" role="status" aria-live="polite" hidden>
    <span class="connection-state-dot" aria-hidden="true"></span>
    <div class="connection-recovery-copy"><strong id="connectionRecoveryTitle">Connection interrupted</strong><small id="connectionRecoveryMessage">Trying to restore the server position.</small></div>
    <div class="connection-recovery-actions"><button id="retryConnection" type="button">Retry</button></div>
</aside>

<div class="arena-modal match-action-modal" id="promotionModal" hidden>
    <div class="modal-backdrop"></div>
    <section class="stone-dialog match-action-dialog promotion-dialog" role="dialog" aria-modal="true" aria-labelledby="promotionTitle">
        <div class="match-notice-icon" aria-hidden="true">♙</div>
        <h2 id="promotionTitle">Promote Pawn</h2>
        <p>Choose the piece for your promoted pawn.</p>
        <div class="promotion-options">
            <button type="button" data-promotion="q" aria-label="Promote to queen">♛<small>Queen</small></button>
            <button type="button" data-promotion="r" aria-label="Promote to rook">♜<small>Rook</small></button>
            <button type="button" data-promotion="b" aria-label="Promote to bishop">♝<small>Bishop</small></button>
            <button type="button" data-promotion="n" aria-label="Promote to knight">♞<small>Knight</small></button>
        </div>
        <button class="match-action-close" type="button" data-promotion-cancel>Cancel</button>
    </section>
</div>

<div class="arena-modal match-action-modal" id="resignModal" hidden>
    <div class="modal-backdrop" data-resign-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="resignTitle">
        <div class="match-notice-icon" aria-hidden="true">🏳️</div>
        <h2 id="resignTitle">Resign Match?</h2>
        <p>Your opponent will win the game and the match pot.</p>
        <div class="match-confirm-actions"><button class="match-confirm-button" type="button" data-resign-close>Keep Playing</button><button class="match-confirm-button confirm-danger" id="confirmResign" type="button">Resign</button></div>
    </section>
</div>

<div class="arena-modal match-action-modal" id="leaveModal" hidden>
    <div class="modal-backdrop" data-leave-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="leaveTitle">
        <div class="match-notice-icon" aria-hidden="true">🚪</div>
        <h2 id="leaveTitle">Leave Game?</h2>
        <p>Leaving an active game will count as a loss. Your opponent will be declared the winner.</p>
        <div class="match-confirm-actions">
            <button class="match-confirm-button" id="cancelLeave" type="button">Stay in Game</button>
            <button class="match-confirm-button confirm-danger" id="confirmLeave" type="button">Leave &amp; Forfeit</button>
        </div>
    </section>
</div>

<div class="arena-modal match-action-modal" id="drawResponseModal" hidden>
    <div class="modal-backdrop"></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="drawResponseTitle">
        <div class="match-notice-icon" aria-hidden="true">🤝</div>
        <h2 id="drawResponseTitle">Draw Offer</h2>
        <p id="drawResponseMessage"><?php echo htmlspecialchars($opponentName, ENT_QUOTES, 'UTF-8'); ?> offered a draw.</p>
        <div class="match-confirm-actions"><button class="match-confirm-button" id="declineDraw" type="button">Decline</button><button class="match-confirm-button confirm-draw" id="acceptDraw" type="button">Accept Draw</button></div>
    </section>
</div>

<div class="arena-modal match-action-modal match-notice-modal" id="onlineNoticeModal" hidden>
    <div class="modal-backdrop" data-notice-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="onlineNoticeTitle">
        <div class="match-notice-icon" id="onlineNoticeIcon" aria-hidden="true">♟</div>
        <h2 id="onlineNoticeTitle">Match Notice</h2>
        <p id="onlineNoticeMessage"></p>
        <button class="match-action-close" type="button" data-notice-close>Continue</button>
    </section>
</div>

<div class="arena-modal checkmate-modal online-result-modal" id="resultModal" hidden>
    <div class="modal-backdrop checkmate-backdrop"></div>
    <section class="stone-dialog checkmate-dialog" role="dialog" aria-modal="true" aria-labelledby="resultTitle">
        <div class="victory-rays" aria-hidden="true"></div>
        <p class="checkmate-label" id="resultLabel">MATCH COMPLETE</p>
        <div class="victory-trophy" id="resultIcon" aria-hidden="true"><span class="trophy-crown">♛</span><span class="trophy-cup">🏆</span><span class="trophy-glow"></span></div>
        <h2 id="resultTitle">Result</h2>
        <p id="resultMessage"></p>
        <p class="online-coin-result" id="resultCoins"></p>
        <div class="checkmate-actions"><a class="dialog-button play" href="./?quick=1">♟ Quick Play Again</a><a class="dialog-button checkmate-lobby-button" href="./">Back to Lobby</a></div>
    </section>
</div>

<?php require __DIR__ . '/includes/board-settings.php'; ?>
<?php require __DIR__ . '/includes/sound-settings.php'; ?>
<script>
window.NNOnlineGameConfig = Object.freeze({
    gameId: <?php echo json_encode($gamePublicId, JSON_UNESCAPED_SLASHES); ?>,
    csrfToken: <?php echo json_encode(chessApiCsrfToken(), JSON_UNESCAPED_SLASHES); ?>,
    viewerColor: <?php echo json_encode($viewerColor, JSON_UNESCAPED_SLASHES); ?>,
    viewerRole: <?php echo json_encode($viewerRole ?? 'player', JSON_UNESCAPED_SLASHES); ?>,
    viewerId: <?php echo json_encode($player['id'] ?? '', JSON_UNESCAPED_SLASHES); ?>
});
</script>
<script src="assets/js/board-preferences.js?v=20260804-1"></script>
<script src="assets/js/sound-manager.js?v=20260801-5"></script>
<script src="assets/js/piece-assets.js?v=20260804-3"></script>
<script src="assets/js/other-profile-card.js?v=20260809-spectator-chat-3"></script>
<script src="assets/js/online-game.js?v=20260809-spectator-chat-3"></script>
<?php endif; ?>
</body>
</html>
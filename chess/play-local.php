<?php
declare(strict_types=1);

function chess_int_setting(string $key, int $default, int $minimum, int $maximum): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    if ($value === false || $value === null) {
        return $default;
    }

    return max($minimum, min($maximum, $value));
}

$localBet = chess_int_setting('bet', 250, 50, 9007199254740991);
$localMinutes = chess_int_setting('time', 10, 1, 60);
$localIncrement = chess_int_setting('increment', 0, 0, 60);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="googlebot" content="noindex,nofollow,noarchive">
    <meta name="description" content="Play a local chess match in NN Chess Arena.">
    <title>Local Match | NN Chess Arena</title>
    <link rel="stylesheet" href="assets/css/app.css?v=20260801-2">
    <link rel="stylesheet" href="assets/css/medieval-ui.css?v=20260802-1">
    <link rel="stylesheet" href="assets/css/board-themes.css?v=20260801-4">
</head>
<body class="kingdom-body battle-body" data-base-minutes="<?php echo $localMinutes; ?>" data-increment-seconds="<?php echo $localIncrement; ?>" data-stake-coins="<?php echo $localBet; ?>">
<div class="mobile-arena battle-arena">
    <header class="kingdom-topbar battle-topbar">
        <a class="icon-button back-button" href="./" aria-label="Back to lobby">←</a>
        <div class="battle-spacer"></div>
        <strong class="match-label">LOCAL TABLE</strong>
        <div class="top-actions"><button type="button" aria-label="Messages" data-local-feature="Messages">💬</button><button id="safeRefreshTop" type="button" aria-label="Refresh and safely restore this match" title="Safe refresh">↻</button><button type="button" aria-label="Open volume controls" data-modal="soundSettingsModal" data-volume-button>🔊</button><button type="button" aria-label="Board appearance settings" data-board-settings>⚙</button></div>
    </header>

    <main class="battle-main">
        <section class="versus-card">
            <div class="fighter white-fighter">
                <button class="fighter-action-trigger" type="button" data-player-actions="w" aria-label="Player 1 match actions">⋮</button>
                <div class="fighter-avatar">♘</div>
                <strong>Player 1</strong>
                <small>White · 1200</small>
                <b id="whiteClock"><?php echo $localMinutes; ?>:00</b>
                <div class="fighter-capture-row" aria-live="polite">
                    <span>Captured</span>
                    <div id="whiteCaptured" class="captured-piece-tray" aria-label="White pieces lost by Player 1"></div>
                </div>
            </div>
            <div class="stake-panel"><span><?php echo number_format($localBet); ?> coins</span><strong>VS</strong><small><?php echo $localMinutes; ?>+<?php echo $localIncrement; ?> local</small></div>
            <div class="fighter black-fighter">
                <button class="fighter-action-trigger" type="button" data-player-actions="b" aria-label="Player 2 match actions">⋮</button>
                <div class="fighter-avatar">♞</div>
                <strong>Player 2</strong>
                <small>Black · 1200</small>
                <b id="blackClock"><?php echo $localMinutes; ?>:00</b>
                <div class="fighter-capture-row" aria-live="polite">
                    <span>Captured</span>
                    <div id="blackCaptured" class="captured-piece-tray" aria-label="Black pieces lost by Player 2"></div>
                </div>
            </div>
        </section>

        <section class="battle-status">
            <div id="whitePlayer" class="hidden-player current"><div class="player-avatar">W</div><strong>Player 1</strong></div>
            <div><small>MATCH STATUS</small><h1 id="gameStatus">White to move</h1><p id="gameMessage" hidden></p></div>
            <div id="blackPlayer" class="hidden-player"><div class="player-avatar">B</div><strong>Player 2</strong></div>
        </section>

        <section class="royal-board-frame">
            <div class="board-coins"><span>♜</span><b>NN</b><span>♖</span></div>
            <div id="chessboard" class="chessboard" role="grid" aria-label="Interactive chessboard"></div>
        </section>

        <section class="battle-tools">
            <button id="undoMove" class="round-wood" type="button" title="Undo">↶</button>
            <button id="flipBoard" class="round-wood" type="button" title="Flip board">⟳</button>
            <button id="showMoves" class="round-wood" type="button" title="Move history">📜</button>
            <button id="newGame" class="round-wood danger-tool" type="button" title="New game">⚔</button>
        </section>

        <section class="battle-history" id="historyPanel" hidden>
            <div class="panel-title"><h2>Move History</h2><span id="moveCount">0</span></div>
            <ol id="moveHistory" class="move-history"><li class="empty-history">No moves yet</li></ol>
        </section>
    </main>
</div>

<aside class="connection-recovery" id="connectionRecovery" data-state="offline" role="status" aria-live="polite" hidden>
    <span class="connection-state-dot" aria-hidden="true"></span>
    <div class="connection-recovery-copy">
        <strong id="connectionRecoveryTitle">Connection interrupted</strong>
        <small id="connectionRecoveryMessage">Your match is safely stored on this device.</small>
    </div>
    <div class="connection-recovery-actions">
        <button id="retryConnection" type="button">Retry Connection</button>
        <button id="safeRefresh" type="button">Refresh Safely</button>
    </div>
</aside>

<div class="arena-modal match-action-modal" id="playerActionModal" hidden>
    <div class="modal-backdrop" data-action-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="playerActionTitle">
        <h2 id="playerActionTitle">Player Actions</h2>
        <p id="playerActionMessage">Choose an action for this player.</p>
        <div class="match-action-list">
            <button class="match-action-option surrender-action" type="button" data-match-action="surrender"><span>🏳️</span><b>Surrender Match</b></button>
            <button class="match-action-option draw-action" type="button" data-match-action="draw"><span>🤝</span><b>Ask for Draw</b></button>
            <button class="match-action-option kick-action" type="button" data-match-action="kick"><span>🛡️</span><b>Kick Opponent</b></button>
        </div>
        <button class="match-action-close" type="button" data-action-close>Cancel</button>
    </section>
</div>

<div class="arena-modal match-action-modal" id="surrenderConfirmModal" hidden>
    <div class="modal-backdrop" data-action-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="surrenderConfirmTitle">
        <div class="match-notice-icon" aria-hidden="true">🏳️</div>
        <h2 id="surrenderConfirmTitle">Confirm Surrender</h2>
        <p id="surrenderConfirmMessage">Are you sure you want to surrender this match?</p>
        <div class="match-confirm-actions">
            <button class="match-confirm-button" type="button" data-action-close>Keep Playing</button>
            <button class="match-confirm-button confirm-danger" id="confirmSurrender" type="button">Surrender</button>
        </div>
    </section>
</div>

<div class="arena-modal match-action-modal" id="drawOfferModal" hidden>
    <div class="modal-backdrop"></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="drawOfferTitle">
        <div class="match-notice-icon" aria-hidden="true">🤝</div>
        <h2 id="drawOfferTitle">Draw Offer</h2>
        <p id="drawOfferMessage">A player has offered a draw.</p>
        <div class="match-confirm-actions">
            <button class="match-confirm-button" id="declineDrawOffer" type="button">Decline</button>
            <button class="match-confirm-button confirm-draw" id="acceptDrawOffer" type="button">Accept Draw</button>
        </div>
    </section>
</div>

<div class="arena-modal match-action-modal match-notice-modal" id="matchNoticeModal" hidden>
    <div class="modal-backdrop" data-notice-close></div>
    <section class="stone-dialog match-action-dialog" role="dialog" aria-modal="true" aria-labelledby="matchNoticeTitle">
        <div class="match-notice-icon" id="matchNoticeIcon" aria-hidden="true">🛡️</div>
        <h2 id="matchNoticeTitle">Action Protected</h2>
        <p id="matchNoticeMessage">This action is unavailable after the match starts.</p>
        <button class="match-action-close" type="button" data-notice-close>Continue Match</button>
    </section>
</div>

<div class="arena-modal checkmate-modal" id="checkmateModal" hidden>
    <div class="modal-backdrop checkmate-backdrop"></div>
    <section class="stone-dialog checkmate-dialog" role="dialog" aria-modal="true" aria-labelledby="checkmateWinner">
        <div class="victory-rays" aria-hidden="true"></div>
        <div class="victory-confetti" aria-hidden="true">
            <i></i><i></i><i></i><i></i><i></i><i></i>
            <i></i><i></i><i></i><i></i><i></i><i></i>
        </div>
        <p class="checkmate-label" id="matchResultLabel">CHECKMATE</p>
        <div class="victory-trophy" aria-hidden="true">
            <span class="trophy-crown">♛</span>
            <span class="trophy-cup">🏆</span>
            <span class="trophy-glow"></span>
        </div>
        <h2 id="checkmateWinner">White Wins!</h2>
        <p id="checkmateMessage">Player 1 conquered the board.</p>
        <div class="checkmate-actions">
            <button class="dialog-button play checkmate-play-again" id="playAgainAfterCheckmate" type="button">♟ Play Again</button>
            <a class="dialog-button checkmate-lobby-button" href="./">Back to Lobby</a>
        </div>
    </section>
</div>

<div class="arena-modal checkmate-modal draw-modal" id="drawModal" hidden>
    <div class="modal-backdrop checkmate-backdrop"></div>
    <section class="stone-dialog checkmate-dialog draw-dialog" role="dialog" aria-modal="true" aria-labelledby="drawResultTitle">
        <p class="checkmate-label">HONOURABLE DRAW</p>
        <div class="draw-handshake-stage" aria-hidden="true">
            <span class="draw-handshake-glow"></span>
            <span class="draw-handshake-icon">🤝</span>
            <i class="draw-spark draw-spark-one">✦</i>
            <i class="draw-spark draw-spark-two">✦</i>
            <i class="draw-spark draw-spark-three">✦</i>
        </div>
        <div class="draw-result-copy">
            <h2 id="drawResultTitle">Match Drawn</h2>
            <p id="drawResultMessage">Both players fought with honour.</p>
        </div>
        <div class="checkmate-actions draw-actions">
            <button class="dialog-button play checkmate-play-again" id="playAgainAfterDraw" type="button">♟ Play Again</button>
            <a class="dialog-button checkmate-lobby-button" href="./">Back to Lobby</a>
        </div>
    </section>
</div>

<?php require __DIR__ . '/includes/board-settings.php'; ?>
<?php require __DIR__ . '/includes/sound-settings.php'; ?>
<script src="assets/js/board-preferences.js?v=20260801-3"></script>
<script src="assets/js/sound-manager.js?v=20260801-5"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/chess.js/0.10.3/chess.min.js"></script>
<script src="assets/js/local-game.js?v=20260802-6"></script>
<script>
document.getElementById('showMoves').addEventListener('click', function () {
    const panel = document.getElementById('historyPanel');
    panel.hidden = !panel.hidden;
});
</script>
</body>
</html>

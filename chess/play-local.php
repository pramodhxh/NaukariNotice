<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">\n    <meta name="robots" content="noindex,nofollow,noarchive">\n    <meta name="googlebot" content="noindex,nofollow,noarchive">
    <meta name="description" content="Play a local two-player chess match in NN Chess Arena.">
    <title>Local Match | NN Chess Arena</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="arena-body game-page">
<nav class="arena-nav">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="arena-brand" href="./"><span class="brand-mark">NN</span><span><strong>NN Chess Arena</strong><small>Local Match</small></span></a>
        <a class="back-link" href="./">← Lobby</a>
    </div>
</nav>

<main class="game-shell container">
    <section class="game-stage">
        <div class="player-strip opponent" id="blackPlayer">
            <div class="player-avatar">B</div>
            <div><small>BLACK</small><strong>Player 2</strong></div>
            <div class="captured" id="blackCaptured" aria-label="Pieces captured by black"></div>
        </div>

        <div class="board-wrap">
            <div id="chessboard" class="chessboard" role="grid" aria-label="Interactive chessboard"></div>
        </div>

        <div class="player-strip current" id="whitePlayer">
            <div class="player-avatar">W</div>
            <div><small>WHITE</small><strong>Player 1</strong></div>
            <div class="captured" id="whiteCaptured" aria-label="Pieces captured by white"></div>
        </div>
    </section>

    <aside class="game-panel">
        <div class="status-card">
            <small>MATCH STATUS</small>
            <h1 id="gameStatus">White to move</h1>
            <p id="gameMessage">Select a piece, then choose a highlighted legal square.</p>
        </div>
        <div class="move-card">
            <div class="panel-title"><h2>Moves</h2><span id="moveCount">0</span></div>
            <ol id="moveHistory" class="move-history"><li class="empty-history">No moves yet</li></ol>
        </div>
        <div class="game-actions">
            <button id="undoMove" class="btn arena-secondary" type="button">Undo</button>
            <button id="flipBoard" class="btn arena-secondary" type="button">Flip Board</button>
            <button id="newGame" class="btn arena-danger" type="button">New Game</button>
        </div>
        <p class="keyboard-note">Promotion automatically selects a queen in this first playable build.</p>
    </aside>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/chess.js/0.10.3/chess.min.js"></script>
<script src="assets/js/local-game.js"></script>
</body>
</html>

<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="googlebot" content="noindex,nofollow,noarchive">
    <meta name="description" content="NN Chess Arena development lobby.">
    <title>NN Chess Arena</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="stylesheet" href="assets/css/medieval-ui.css">
</head>
<body class="kingdom-body">
<div class="mobile-arena">
    <header class="kingdom-topbar">
        <button class="icon-button back-button" type="button" aria-label="Back">←</button>
        <div class="profile-orb"><span>♞</span></div>
        <div class="coin-balance"><span class="coin">NN</span><strong>2,500</strong><button type="button">+</button></div>
        <div class="top-actions">
            <button type="button" aria-label="Messages">💬</button>
            <button type="button" aria-label="Settings">⚙</button>
        </div>
    </header>

    <main class="kingdom-lobby">
        <div class="sun-disc"></div>
        <div class="mountain mountain-left"></div>
        <div class="mountain mountain-right"></div>

        <section class="castle-scene" aria-label="NN Chess Kingdom">
            <div class="castle-emblem"><span>♞</span><b>♔</b><span>♞</span></div>
            <div class="tower tower-left"><i></i><strong>♞</strong></div>
            <div class="tower tower-mid-left"><i></i><strong>♟</strong></div>
            <div class="tower tower-center"><i></i><strong>♔</strong></div>
            <div class="tower tower-mid-right"><i></i><strong>♝</strong></div>
            <div class="tower tower-right"><i></i><strong>♜</strong></div>
            <div class="castle-base"></div>
        </section>

        <section class="lobby-controls">
            <button class="wood-button primary-action" type="button" data-action="quick">
                <span>▶</span> Quick Play
            </button>
            <button class="wood-button" type="button" data-modal="friendModal">
                <span>♟</span> Play with Friend
            </button>

            <div class="side-actions">
                <button class="round-wood" type="button" data-modal="rulesModal" aria-label="Rules">📜</button>
                <button class="wood-button find-table" type="button" data-modal="roomModal"><span>⌂</span> Find Table</button>
                <button class="round-wood" type="button" data-modal="createModal" aria-label="Create table">♟+</button>
            </div>
        </section>

        <section class="tournament-zone">
            <button class="tournament-cup" type="button" data-modal="tournamentModal">
                <span class="alert-badge">!</span>
                <span class="cup">🏆</span>
                <strong>Tournament</strong>
                <small>Coming soon</small>
            </button>
        </section>
    </main>

    <nav class="kingdom-bottom-nav" aria-label="Arena navigation">
        <button type="button"><span>🏆</span><small>Ranks</small></button>
        <button type="button"><span>📜</span><small>History</small></button>
        <button class="active" type="button"><span>♟</span><small>Lobby</small></button>
        <button type="button"><span>👥</span><small>Friends</small></button>
        <button type="button"><span>🎁</span><small>Rewards</small><b>1</b></button>
    </nav>
</div>

<div class="arena-modal" id="friendModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <section class="stone-dialog" role="dialog" aria-modal="true" aria-labelledby="friendTitle">
        <button class="dialog-close" type="button" data-close>×</button>
        <div class="dialog-title" id="friendTitle">Friend Invitation</div>
        <div class="invite-stats"><span>🪙 1,000</span><span>⏱ 10 min</span><span>+5 sec/move</span></div>
        <div class="challenger-card">
            <div class="challenger-avatar">♞</div>
            <strong>Guest Knight</strong>
            <small>Rating 1200</small>
        </div>
        <label class="invite-link-label">Challenge link</label>
        <div class="invite-link"><input value="Available after player login" readonly><button type="button">Copy</button></div>
        <div class="dialog-actions"><a class="dialog-button play" href="play-local.php">Play Local</a><button class="dialog-button" type="button" data-close>Close</button></div>
    </section>
</div>

<div class="arena-modal" id="createModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <section class="stone-dialog create-dialog" role="dialog" aria-modal="true" aria-labelledby="createTitle">
        <button class="dialog-close" type="button" data-close>×</button>
        <div class="dialog-title" id="createTitle">Create Table</div>
        <div class="setting-block">
            <h3>Choose Bet</h3>
            <div class="step-control"><button data-step="-50">−</button><div><small>BET</small><strong><span id="betValue">250</span> coins</strong><em>Winner gets <span id="winValue">500</span></em></div><button data-step="50">+</button></div>
        </div>
        <div class="setting-block">
            <h3>Duration</h3>
            <div class="duration-row"><button data-time="-5">−</button><strong><span id="timeValue">10</span> min / match</strong><button data-time="5">+</button></div>
            <div class="duration-row"><button data-increment="-1">−</button><strong><span id="incrementValue">5</span> sec / move</strong><button data-increment="1">+</button></div>
        </div>
        <a class="dialog-button play create-table-button" href="play-local.php">Create Local Table</a>
    </section>
</div>

<div class="arena-modal" id="roomModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <section class="stone-dialog room-dialog" role="dialog" aria-modal="true" aria-labelledby="roomTitle">
        <button class="dialog-close" type="button" data-close>×</button>
        <div class="dialog-title" id="roomTitle">Select Room</div>
        <div class="room-grid">
            <?php
            $rooms = [
                ['Awadh','🏰',70,141], ['Kashmir','🏔️',71,144], ['Bengal','⛺',65,132],
                ['Nepal','🛕',20,38], ['Jaipur','🏯',20,39], ['Goa','🏛️',19,37],
                ['Delhi','🏙️',20,39], ['Lucknow','🕌',18,27], ['London','🏰',20,40],
            ];
            foreach ($rooms as [$name,$icon,$tables,$players]):
            ?>
            <button class="room-card" type="button"><span><?php echo $icon; ?></span><strong><?php echo htmlspecialchars($name); ?></strong><small>▦ <?php echo $tables; ?> · 👤 <?php echo $players; ?></small></button>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<div class="arena-modal" id="rulesModal" hidden><div class="modal-backdrop" data-close></div><section class="stone-dialog"><button class="dialog-close" type="button" data-close>×</button><div class="dialog-title">Arena Rules</div><p class="dialog-copy">Virtual coins have no cash value. Fair play is required. Online rooms, ratings and moderation will be enabled in later development phases.</p></section></div>
<div class="arena-modal" id="tournamentModal" hidden><div class="modal-backdrop" data-close></div><section class="stone-dialog"><button class="dialog-close" type="button" data-close>×</button><div class="dialog-title">Tournaments</div><p class="dialog-copy">Knockout and league tournaments are planned after multiplayer rooms and anti-cheat validation are complete.</p></section></div>

<script src="assets/js/lobby.js"></script>
</body>
</html>

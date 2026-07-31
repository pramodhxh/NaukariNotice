<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">\n    <meta name="robots" content="noindex,nofollow,noarchive">\n    <meta name="googlebot" content="noindex,nofollow,noarchive">
    <meta name="description" content="Play chess, challenge friends and compete in the Naukari Notice chess community.">
    <title>NN Chess Arena</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="arena-body">
<nav class="arena-nav">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="arena-brand" href="./" aria-label="NN Chess Arena home">
            <span class="brand-mark">NN</span>
            <span><strong>NN Chess Arena</strong><small>Naukari Notice Gaming</small></span>
        </a>
        <div class="coin-pill" aria-label="Demo coin balance"><span>🪙</span> 2,500</div>
    </div>
</nav>

<main>
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="eyebrow">♞ Think. Challenge. Conquer.</span>
                    <h1>Enter the <span>NN Chess Arena</span></h1>
                    <p class="hero-copy">Play fast local matches today. Friend challenges, multiplayer rooms, coins, rewards and tournaments are coming next.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a class="btn arena-primary btn-lg" href="play-local.php">Play Local Match</a>
                        <button class="btn arena-secondary btn-lg" disabled>Quick Play — Coming Soon</button>
                    </div>
                    <div class="trust-row">
                        <span>✓ Virtual coins only</span>
                        <span>✓ No real-money betting</span>
                        <span>✓ Mobile-first</span>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="lobby-card">
                        <div class="lobby-card-head">
                            <div><small>PLAYER</small><strong>Guest Knight</strong></div>
                            <span class="online-dot">Online</span>
                        </div>
                        <div class="quick-grid">
                            <a href="play-local.php"><span>♟</span><strong>Local Match</strong><small>Two players, one device</small></a>
                            <div class="locked"><span>⚡</span><strong>Quick Play</strong><small>Online matchmaking</small></div>
                            <div class="locked"><span>👥</span><strong>Play a Friend</strong><small>Create an invitation</small></div>
                            <div class="locked"><span>🎡</span><strong>Daily Spin</strong><small>Win virtual coins</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="feature-section">
        <div class="container">
            <div class="section-heading"><small>DEVELOPMENT ROADMAP</small><h2>The arena is being built in stages</h2></div>
            <div class="row g-3">
                <div class="col-md-4"><article class="feature-card active"><span>01</span><h3>Local Chess</h3><p>Legal moves, check, checkmate, captured pieces and board rotation.</p></article></div>
                <div class="col-md-4"><article class="feature-card"><span>02</span><h3>Online Rooms</h3><p>Accounts, friend invitations, custom timers and live synchronization.</p></article></div>
                <div class="col-md-4"><article class="feature-card"><span>03</span><h3>Social Arena</h3><p>Spectators, coins, rewards, leaderboards and tournaments.</p></article></div>
            </div>
        </div>
    </section>
</main>

<footer class="arena-footer"><div class="container">© 2026 NN Chess Arena · A Naukari Notice project</div></footer>
</body>
</html>

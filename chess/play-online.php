<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/includes/api.php';

// The shared API bootstrap defaults responses to JSON. This endpoint renders
// a browser page, so explicitly replace that content type after loading it.
header('Content-Type: text/html; charset=utf-8');

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require __DIR__ . '/includes/db.php';
    require_once __DIR__ . '/includes/auth.php';

    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    $gamePublicId = strtolower(trim((string) ($_GET['game'] ?? '')));
    if ($player === null || $userId < 1) {
        http_response_code(401);
        throw new RuntimeException('Sign in to open this online match.');
    }
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $gamePublicId)) {
        http_response_code(404);
        throw new RuntimeException('The online match identifier is invalid.');
    }

    $statement = $chessDb->prepare(
        'SELECT g.*, '
        . 'w.display_name AS white_name, w.rating AS white_rating, w.avatar_url AS white_avatar, '
        . 'b.display_name AS black_name, b.rating AS black_rating, b.avatar_url AS black_avatar '
        . 'FROM chess_games g '
        . 'INNER JOIN chess_users w ON w.id = g.white_user_id '
        . 'INNER JOIN chess_users b ON b.id = g.black_user_id '
        . 'WHERE g.public_id = ? LIMIT 1'
    );
    $statement->bind_param('s', $gamePublicId);
    $statement->execute();
    $game = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (!$game) {
        http_response_code(404);
        throw new RuntimeException('This online match does not exist.');
    }
    if ($userId !== (int) $game['white_user_id'] && $userId !== (int) $game['black_user_id']) {
        http_response_code(403);
        throw new RuntimeException('You are not a player in this online match.');
    }

    $isWhite = $userId === (int) $game['white_user_id'];
    $opponentName = $isWhite ? (string) $game['black_name'] : (string) $game['white_name'];
    $opponentRating = $isWhite ? (int) $game['black_rating'] : (int) $game['white_rating'];
    $playerColor = $isWhite ? 'White' : 'Black';
    $stake = (int) $game['coin_stake'];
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
    <title>Online Match · NN Chess Arena</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:18px;background:radial-gradient(circle at 50% 0,#4a2115,#120806 55%);color:#fff7e9;font-family:Inter,system-ui,sans-serif}.handoff{width:min(520px,100%);padding:24px;border:1px solid rgba(255,211,126,.32);border-radius:24px;background:linear-gradient(180deg,#361a12,#170a07);box-shadow:0 25px 70px rgba(0,0,0,.5);text-align:center}.crest{font-size:58px}.handoff h1{margin:8px 0;color:#ffd47b;font-family:Georgia,serif}.handoff p{color:#ccbbaa;line-height:1.55}.match-card{margin:20px 0;padding:16px;border:1px solid rgba(255,211,126,.2);border-radius:18px;background:#24110c}.versus{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:10px}.player{padding:12px;border-radius:14px;background:#351b12}.player strong,.player small{display:block}.player small{margin-top:4px;color:#c9b7a5}.vs{color:#e95a4f;font-family:Georgia,serif;font-weight:900}.facts{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-top:14px}.facts span{padding:6px 9px;border-radius:999px;background:#44251a;color:#efd8ba;font-size:12px}.notice{padding:12px;border-radius:14px;background:#2b1b0f;color:#f7d899;font-size:13px}.actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:18px}.actions a{display:grid;place-items:center;min-height:48px;border:1px solid rgba(255,211,126,.25);border-radius:14px;color:white;text-decoration:none;background:#3b2017;font-weight:800}.actions a:first-child{background:linear-gradient(180deg,#d2473d,#94241f)}.error{color:#ffaaa3}
    </style>
</head>
<body>
<section class="handoff">
    <?php if (isset($pageError)): ?>
        <div class="crest">⚠️</div>
        <h1>Match unavailable</h1>
        <p class="error"><?php echo htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="actions"><a href="play-friend.php">Friend tables</a><a href="index.php">Main lobby</a></div>
    <?php else: ?>
        <div class="crest">♚</div>
        <h1>Online match created</h1>
        <p>The universal countdown completed successfully and both players are now locked into this server match.</p>
        <div class="match-card">
            <div class="versus">
                <div class="player"><strong><?php echo htmlspecialchars((string) $player['displayName'], ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo $playerColor; ?> · Rating <?php echo (int) $player['rating']; ?></small></div>
                <div class="vs">VS</div>
                <div class="player"><strong><?php echo htmlspecialchars($opponentName, ENT_QUOTES, 'UTF-8'); ?></strong><small>Rating <?php echo $opponentRating; ?></small></div>
            </div>
            <div class="facts"><span><?php echo (int) $game['base_minutes']; ?> min</span><span>+<?php echo (int) $game['increment_seconds']; ?> sec</span><span><?php echo number_format($stake); ?> coins each</span></div>
        </div>
        <div class="notice">The table, lobby, invitation and countdown workflow is active. Real-time online move synchronization will be connected to this match record in the next gameplay phase.</div>
        <div class="actions"><a href="play-friend.php">Friend tables</a><a href="index.php">Main lobby</a></div>
    <?php endif; ?>
</section>
</body>
</html>

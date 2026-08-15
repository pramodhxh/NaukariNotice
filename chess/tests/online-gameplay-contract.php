<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [
    'engine' => $root . '/includes/chess-engine.php',
    'gameplay' => $root . '/includes/gameplay.php',
    'api' => $root . '/api/v1/game.php',
    'page' => $root . '/play-online.php',
    'client' => $root . '/assets/js/online-game-20260815-preview-2.js',
    'style' => $root . '/assets/css/online-game.css',
    'migration' => $root . '/migrations/007_complete_online_gameplay.sql',
    'rooms' => $root . '/includes/rooms.php',
];
$content = [];
foreach ($files as $key => $path) {
    $value = file_get_contents($path);
    if ($value === false || trim($value) === '') {
        fwrite(STDERR, "Missing online gameplay file: {$key}.\n");
        exit(1);
    }
    $content[$key] = $value;
}

$requirements = [
    'engine' => [
        'chessEngineLegalMoves' => 'server legal move generation',
        'chessEngineIsSquareAttacked' => 'king safety validation',
        'chessEngineMoveSan' => 'SAN move records',
        'chessEngineInsufficientMaterial' => 'automatic material draw detection',
    ],
    'gameplay' => [
        'chessGameplayFinalizeTimeout' => 'server clock expiration',
        'chessGameplaySettleEscrow' => 'coin escrow settlement',
        'chessGameplayApplyRatingsAndStats' => 'rating and profile statistics',
        'threefold_repetition' => 'threefold repetition result',
        'disconnect_before_first_move' => 'unplayed disconnect refund',
        'claim_disconnect' => 'disconnect result claim',
        'draw_agreement' => 'draw agreement',
        'state_version' => 'concurrent move protection',
        'chessGameplayPreviewMoves' => 'read-only move previews for both colors',
        "'previewMoves' =>" => 'preview moves in the live state response',
        'SELECT game_id FROM chess_game_runtime LIMIT 0' => 'migration-only runtime schema validation',
    ],
    'api' => [
        "action === 'move'" => 'move endpoint',
        "'resign'" => 'resignation action',
        "'offer_draw'" => 'draw offer action',
        "'claim_disconnect'" => 'disconnect claim action',
        'chessApiRequireCsrf' => 'CSRF protection',
    ],
    'page' => [
        'online-game-20260815-preview-2.js' => 'online board controller',
        'promotionModal' => 'promotion choice',
        'resultModal' => 'match result screen',
        'claimDisconnect' => 'disconnect result UI',
        'Quick Play Again' => 'rematch journey',
    ],
    'client' => [
        "action:'move'" => 'server move submission',
        'moveTimeRemainingMs' => 'per-move clock',
        'drawResponseModal' => 'draw response workflow',
        "performAction('resign'" => 'resign workflow',
        'previewByFrom' => 'spectator and opponent move previews',
        'viewerCanSubmitMove' => 'client move submission boundary',
    ],
    'rooms' => [
        'CHESS_UNTOUCHED_HANDOFF_STALE_SECONDS' => 'stale placeholder grace period',
        '$isStaleUntouchedHandoff' => 'legacy untouched-match cleanup',
        'newly created zero-move game is now a real playable match' => 'live zero-move game preservation',
    ],
    'migration' => [
        'CREATE TABLE IF NOT EXISTS chess_game_runtime' => 'runtime schema',
        'clock_started_at' => 'clock anchor',
        'white_last_seen_at' => 'white reconnect presence',
        'draw_offer_by' => 'draw offer state',
    ],
];

foreach ($requirements as $file => $checks) {
    foreach ($checks as $needle => $description) {
        if (!str_contains($content[$file], $needle)) {
            fwrite(STDERR, "Missing online gameplay contract: {$description}.\n");
            exit(1);
        }
    }
}

if (str_contains($content['gameplay'], 'CREATE TABLE IF NOT EXISTS chess_game_runtime')) {
    fwrite(STDERR, "Gameplay requests must not execute runtime DDL inside transactions.\n");
    exit(1);
}

echo "Online gameplay contract passed.\n";

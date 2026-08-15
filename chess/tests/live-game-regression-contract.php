<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [
    'js' => file_get_contents($root . '/assets/js/online-game-20260815-preview-2.js'),
    'css' => file_get_contents($root . '/assets/css/online-compact.css'),
    'gameplay' => file_get_contents($root . '/includes/gameplay.php'),
    'page' => file_get_contents($root . '/play-online.php'),
    'db' => file_get_contents($root . '/includes/db.php'),
];

$checks = [
    ['js', 'optimisticBoardForMove', 'optimistic move rendering'],
    ['js', 'selectionIsLegal', 'selection persistence'],
    ['js', 'previewByFrom', 'read-only move preview map'],
    ['js', 'viewerCanSubmitMove', 'client move-permission boundary'],
    ['js', 'opponentOfflineSamples', 'presence hysteresis'],
    ['js', "boardElement.classList.add('is-submitting')", 'instant move pending state'],
    ['js', 'piece-${pieceNames', 'theme-ready piece classes'],
    ['css', 'Live piece sets: the selected board changes the pieces', 'theme-specific live pieces'],
    ['css', 'royal-wooden-3d', 'royal piece theme'],
    ['css', 'modern-glass-3d', 'glass piece theme'],
    ['gameplay', 'CHESS_GAME_OPPONENT_ONLINE_SECONDS = 30', 'stable online threshold'],
    ['gameplay', 'Disconnect decisions are based only on the game runtime heartbeat', 'runtime-only opponent presence'],
    ['js', "document.visibilityState === 'hidden'", 'hidden WebView heartbeat polling'],
    ['js', 'schedulePoll(5000)', 'hidden WebView visibility recovery'],
    ['db', "SET time_zone = '+00:00'", 'UTC database session'],
    ['gameplay', 'Normal syncs are read-mostly and must not lock the game row', 'non-blocking sync'],
    ['gameplay', 'chessGameplayPreviewMoves', 'both-color live move previews'],
    ['gameplay', "'previewMoves' =>", 'serialized live move previews'],
    ['gameplay', 'INTERVAL 3 SECOND', 'throttled game presence writes'],
    ['page', 'online-game-20260815-preview-2.js', 'cache-safe JavaScript asset'],
    ['page', 'online-compact.css?v=20260811-captured-align-2', 'CSS cache bump'],
];

foreach ($checks as [$file, $needle, $label]) {
    if (!str_contains((string) $files[$file], $needle)) {
        fwrite(STDERR, "Contract failed: {$label}\n");
        exit(1);
    }
}

$readStart = strpos((string) $files['gameplay'], 'function chessGameplayReadState');
$moveStart = strpos((string) $files['gameplay'], 'function chessGameplaySubmitMove');
$readBlock = substr((string) $files['gameplay'], $readStart, $moveStart - $readStart);
$firstBegin = strpos($readBlock, '$database->begin_transaction()');
$firstLoad = strpos($readBlock, 'chessGameplayLoadGame($database, $publicId, $userId, false)');
if ($firstBegin === false || $firstLoad === false || $firstBegin < $firstLoad) {
    fwrite(STDERR, "Contract failed: normal sync still starts with an exclusive transaction.\n");
    exit(1);
}

echo "Live game regression contract: PASS\n";

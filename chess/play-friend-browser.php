<?php
declare(strict_types=1);

ob_start();
require __DIR__ . '/play-friend.php';
$html = (string) ob_get_clean();

$isAndroidShell = stripos((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'NNChessArenaAndroid/') !== false;
if ($isAndroidShell) {
    echo $html;
    exit;
}

$style = '<link rel="stylesheet" href="assets/css/private-waiting-room.css?v=20260803-1">';
$script = '<script src="assets/js/private-waiting-room.js?v=20260803-1"></script>';

if (str_contains($html, '</head>')) {
    $html = str_replace('</head>', $style . "\n</head>", $html, 1);
}
if (str_contains($html, '</body>')) {
    $html = str_replace('</body>', $script . "\n</body>", $html, 1);
}

echo $html;

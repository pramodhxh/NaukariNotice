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

$headPosition = stripos($html, '</head>');
if ($headPosition !== false) {
    $html = substr_replace($html, $style . "\n", $headPosition, 0);
}

$bodyPosition = stripos($html, '</body>');
if ($bodyPosition !== false) {
    $html = substr_replace($html, $script . "\n", $bodyPosition, 0);
}

echo $html;

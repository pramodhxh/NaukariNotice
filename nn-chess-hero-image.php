<?php
$svgPath = __DIR__ . '/assets/images/nn-chess-hero-approved.svg';
if (!is_file($svgPath)) {
    http_response_code(404);
    exit;
}

$svg = @file_get_contents($svgPath);
if (!is_string($svg) || !preg_match('/href="data:image\/webp;base64,([^"]+)"/i', $svg, $match)) {
    http_response_code(404);
    exit;
}

$binary = base64_decode($match[1], true);
if ($binary === false || strlen($binary) < 16 || substr($binary, 0, 4) !== 'RIFF' || substr($binary, 8, 4) !== 'WEBP') {
    http_response_code(500);
    exit;
}

header('Content-Type: image/webp');
header('Content-Length: ' . strlen($binary));
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
echo $binary;

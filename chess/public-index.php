<?php
declare(strict_types=1);

/*
 * SEO wrapper for the public NN Chess Arena landing page.
 * The game UI remains untouched; only the landing-page head metadata is
 * normalized for search engines. Internal match/account pages keep their own
 * indexing rules.
 */
ob_start();
require __DIR__ . '/index.php';
$html = (string) ob_get_clean();

$canonical = 'https://www.naukarinotice.in/chess/';
$title = 'Play Chess Online Free - Live Multiplayer Chess | Naukari Notice';
$description = 'Play chess online free on Naukari Notice. Join live multiplayer matches, find opponents, watch active tables, chat with players and enjoy NN Chess Arena.';

$html = str_replace(
    '<meta name="robots" content="noindex,nofollow,noarchive">',
    '<meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">',
    $html
);
$html = str_replace(
    '<meta name="googlebot" content="noindex,nofollow,noarchive">',
    '<meta name="googlebot" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">',
    $html
);
$html = preg_replace(
    '/<meta name="description" content="[^"]*">/i',
    '<meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">',
    $html,
    1
) ?? $html;
$html = preg_replace(
    '/<title>.*?<\/title>/is',
    '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>'
    . "\n    <link rel=\"canonical\" href=\"{$canonical}\">"
    . "\n    <meta property=\"og:type\" content=\"website\">"
    . "\n    <meta property=\"og:site_name\" content=\"Naukari Notice\">"
    . "\n    <meta property=\"og:title\" content=\"" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "\">"
    . "\n    <meta property=\"og:description\" content=\"" . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . "\">"
    . "\n    <meta property=\"og:url\" content=\"{$canonical}\">",
    $html,
    1
) ?? $html;

echo $html;

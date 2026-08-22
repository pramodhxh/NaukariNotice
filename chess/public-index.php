<?php
declare(strict_types=1);

/*
 * Public, crawlable landing route for NN Chess Arena.
 * The underlying game UI/session code remains in index.php; this wrapper only
 * normalizes search-engine metadata for the canonical /chess/ URL.
 */
if (function_exists('header_remove')) {
    header_remove('X-Robots-Tag');
}

ob_start();
require __DIR__ . '/index.php';
$html = (string) ob_get_clean();

/* index.php is an interactive app and disables browser caching for sessions.
 * Keep the public landing response revalidatable while still allowing crawlers
 * to store and process the document normally.
 */
if (function_exists('header_remove')) {
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('X-Robots-Tag');
}
header('Cache-Control: public, max-age=300, must-revalidate', true);
header('X-Robots-Tag: index, follow, max-image-preview:large', true);

$canonical = 'https://www.naukarinotice.in/chess/';
$title = 'Play Chess Online Free | NN Chess Arena';
$description = 'Play chess online free in NN Chess Arena. Use Quick Play, create a table to play with friends, watch live games, chat with players and enjoy multiplayer chess.';

$robotsMeta = '<meta name="robots" content="index,follow,max-image-preview:large">';
$googlebotMeta = '<meta name="googlebot" content="index,follow,max-image-preview:large">';
$descriptionMeta = '<meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">';

if (preg_match('/<meta\s+name=["\']robots["\'][^>]*>/i', $html)) {
    $html = preg_replace('/<meta\s+name=["\']robots["\'][^>]*>/i', $robotsMeta, $html, 1) ?? $html;
}
if (preg_match('/<meta\s+name=["\']googlebot["\'][^>]*>/i', $html)) {
    $html = preg_replace('/<meta\s+name=["\']googlebot["\'][^>]*>/i', $googlebotMeta, $html, 1) ?? $html;
}
if (preg_match('/<meta\s+name=["\']description["\'][^>]*>/i', $html)) {
    $html = preg_replace('/<meta\s+name=["\']description["\'][^>]*>/i', $descriptionMeta, $html, 1) ?? $html;
}
if (preg_match('/<title>.*?<\/title>/is', $html)) {
    $html = preg_replace('/<title>.*?<\/title>/is', '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>', $html, 1) ?? $html;
}

$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'WebApplication',
    'name' => 'NN Chess Arena',
    'url' => $canonical,
    'applicationCategory' => 'GameApplication',
    'operatingSystem' => 'Any',
    'description' => $description,
    'isAccessibleForFree' => true,
    'offers' => [
        '@type' => 'Offer',
        'price' => '0',
        'priceCurrency' => 'INR',
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'Naukari Notice',
        'url' => 'https://www.naukarinotice.in/',
    ],
];

$seoHead = "\n"
    . '    <link rel="canonical" href="' . $canonical . '">' . "\n"
    . '    <meta property="og:type" content="website">' . "\n"
    . '    <meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">' . "\n"
    . '    <meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">' . "\n"
    . '    <meta property="og:url" content="' . $canonical . '">' . "\n"
    . '    <meta name="twitter:card" content="summary">' . "\n"
    . '    <script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";

if (stripos($html, '</head>') !== false) {
    $html = str_ireplace('</head>', $seoHead . '</head>', $html);
}

echo $html;

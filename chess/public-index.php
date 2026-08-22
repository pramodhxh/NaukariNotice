<?php
declare(strict_types=1);

/* Public crawlable wrapper. Gameplay remains entirely in index.php. */
if (function_exists('header_remove')) header_remove('X-Robots-Tag');
ob_start();
require __DIR__ . '/index.php';
$html = (string) ob_get_clean();

if (function_exists('header_remove')) {
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('X-Robots-Tag');
}
header('Cache-Control: public, max-age=300, must-revalidate', true);
header('X-Robots-Tag: index, follow, max-image-preview:large', true);

$canonical = 'https://www.naukarinotice.in/chess/';
$title = 'Play Chess Online Free – Play With Friends | NN Chess Arena';
$description = 'Play chess online free in NN Chess Arena. Find opponents with Quick Play, create a private table to play chess with friends, chat and watch live games.';
$robotsMeta = '<meta name="robots" content="index,follow,max-image-preview:large">';
$googlebotMeta = '<meta name="googlebot" content="index,follow,max-image-preview:large">';
$descriptionMeta = '<meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">';

$html = preg_replace('/<meta\s+name=["\']robots["\'][^>]*>/i', $robotsMeta, $html, 1) ?? $html;
$html = preg_replace('/<meta\s+name=["\']googlebot["\'][^>]*>/i', $googlebotMeta, $html, 1) ?? $html;
$html = preg_replace('/<meta\s+name=["\']description["\'][^>]*>/i', $descriptionMeta, $html, 1) ?? $html;
$html = preg_replace('/<title>.*?<\/title>/is', '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>', $html, 1) ?? $html;

$schema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebPage', '@id' => $canonical . '#webpage', 'url' => $canonical,
            'name' => $title, 'description' => $description, 'inLanguage' => 'en-IN'
        ],
        [
            '@type' => ['WebApplication', 'Game'], '@id' => $canonical . '#game',
            'name' => 'NN Chess Arena', 'alternateName' => 'Play Chess Online', 'url' => $canonical,
            'applicationCategory' => 'GameApplication', 'gamePlatform' => ['Web Browser', 'Mobile Web'],
            'operatingSystem' => 'Any', 'description' => $description, 'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Naukari Notice', 'url' => 'https://www.naukarinotice.in/'],
            'featureList' => ['Play chess online free', 'Quick Play matchmaking', 'Play chess with friends', 'Private chess tables', 'Live chess spectators', 'Player chat']
        ]
    ]
];

$seoHead = "\n"
    . '    <link rel="canonical" href="' . $canonical . '">' . "\n"
    . '    <meta property="og:type" content="website">' . "\n"
    . '    <meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">' . "\n"
    . '    <meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">' . "\n"
    . '    <meta property="og:url" content="' . $canonical . '">' . "\n"
    . '    <meta name="twitter:card" content="summary">' . "\n"
    . '    <script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
$html = str_ireplace('</head>', $seoHead . '</head>', $html);

/* Add useful crawlable copy after the app without altering any game DOM or JS selectors. */
$seoContent = '<section id="nn-chess-seo" style="max-width:900px;margin:24px auto;padding:20px;color:#f4e5c0;background:#24170f;border:1px solid #6f4b2d;border-radius:12px;font-family:Arial,sans-serif;line-height:1.6">'
    . '<h1 style="font-size:1.5rem;margin:0 0 10px">Play Chess Online Free with NN Chess Arena</h1>'
    . '<p>NN Chess Arena is a free online chess game where you can find an opponent with Quick Play or create a table to play chess online with friends. Players can enjoy live multiplayer chess, match chat and spectator features directly in a web browser.</p>'
    . '<h2 style="font-size:1.15rem">Play Online or Invite a Friend</h2>'
    . '<p>Use Quick Play for fast matchmaking, or use Play With Friend to create a table and invite another player. The game is designed for desktop and mobile browsers.</p>'
    . '<p style="margin-bottom:0"><a style="color:#ffd36a" href="https://www.naukarinotice.in/">Naukari Notice</a> · <a style="color:#ffd36a" href="https://www.naukarinotice.in/mock-tests">Online Mock Tests</a> · <a style="color:#ffd36a" href="https://www.naukarinotice.in/tools/image-resizer">Free Image Resizer</a></p>'
    . '</section>';
$html = str_ireplace('</body>', $seoContent . "\n</body>", $html);

echo $html;

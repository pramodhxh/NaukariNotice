<?php
declare(strict_types=1);

/*
 * NN Chess Arena stays fully available to users, but it is intentionally kept
 * out of the Naukari Notice search inventory. The main domain is focused on
 * jobs, exams, education and career information; indexing an unrelated game
 * weakens that topical focus during search/AdSense quality evaluation.
 */
if (function_exists('header_remove')) {
    header_remove('X-Robots-Tag');
}
header('X-Robots-Tag: noindex, nofollow, noarchive', true);

ob_start();
require __DIR__ . '/index.php';
$html = (string) ob_get_clean();

$robotsMeta = '<meta name="robots" content="noindex,nofollow,noarchive">';
$googlebotMeta = '<meta name="googlebot" content="noindex,nofollow,noarchive">';

if (preg_match('/<meta\s+name=["\']robots["\'][^>]*>/i', $html)) {
    $html = preg_replace('/<meta\s+name=["\']robots["\'][^>]*>/i', $robotsMeta, $html, 1) ?? $html;
} elseif (stripos($html, '</head>') !== false) {
    $html = str_ireplace('</head>', "    {$robotsMeta}\n</head>", $html);
}

if (preg_match('/<meta\s+name=["\']googlebot["\'][^>]*>/i', $html)) {
    $html = preg_replace('/<meta\s+name=["\']googlebot["\'][^>]*>/i', $googlebotMeta, $html, 1) ?? $html;
} elseif (stripos($html, '</head>') !== false) {
    $html = str_ireplace('</head>', "    {$googlebotMeta}\n</head>", $html);
}

echo $html;

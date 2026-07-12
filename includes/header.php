<?php
/*
 * NaukariNotice Public Header
 * Works with local, staging and production SITE_URL values.
 */

if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}

error_reporting(0);
ini_set('display_errors', 0);

/**
 * Build a public asset URL and append the file modification time
 * so browsers load the newest CSS/JS after an update.
 */
if (!function_exists('assetUrl')) {
    function assetUrl(string $relativePath): string
    {
        $relativePath = ltrim($relativePath, '/');
        $filePath = dirname(__DIR__) . '/assets/' . $relativePath;
        $version = is_file($filePath) ? (string) filemtime($filePath) : '1';

        return rtrim(SITE_URL, '/')
            . '/assets/'
            . $relativePath
            . '?v='
            . rawurlencode($version);
    }
}

$pageTitle = isset($pageTitle) && trim((string) $pageTitle) !== ''
    ? trim((string) $pageTitle)
    : (defined('SITE_NAME') ? SITE_NAME : 'NaukariNotice');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=1100, initial-scale=0.35, minimum-scale=0.2, maximum-scale=5, user-scalable=yes">

    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>

    <link rel="icon"
          type="image/png"
          sizes="32x32"
          href="<?php echo htmlspecialchars(assetUrl('images/favicon.png'), ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Main Website CSS -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/style.css'), ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Vacancy Builder/Public Vacancy Table CSS -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/vacancy-builder.css'), ENT_QUOTES, 'UTF-8'); ?>">

    <!-- UI Typography and Spacing Polish -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/naukarinotice-ui-polish-v3.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>

<body>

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

/*
 * Backward-compatible SEO bridge.
 * Several public modules were built before the central SEO engine and still
 * set $pageTitle, $metaDescription and $canonicalUrl. Map those values only
 * when the newer $seo* variables were not explicitly provided.
 */
if (!isset($seoTitle) || trim((string) $seoTitle) === '') {
    $seoTitle = $pageTitle;
}
if ((!isset($seoDescription) || trim((string) $seoDescription) === '')
    && isset($metaDescription) && trim((string) $metaDescription) !== '') {
    $seoDescription = trim((string) $metaDescription);
}
if ((!isset($seoCanonical) || trim((string) $seoCanonical) === '')
    && isset($canonicalUrl) && trim((string) $canonicalUrl) !== '') {
    $seoCanonical = trim((string) $canonicalUrl);
}

$currentPublicPage = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$isHomePage = $currentPublicPage === '' || $currentPublicPage === 'index.php';
$isNnNewsPage = in_array($currentPublicPage, ['nn-news.php', 'nn-news-detail.php'], true);
$isManualContentPage = in_array($currentPublicPage, ['content-details.php', 'job-details.php'], true);
$needsVacancyCss = in_array($currentPublicPage, ['job-details.php', 'content-details.php'], true);

/*
 * AdSense inventory-quality guard.
 *
 * Google Publisher Policies prohibit Google-served ads on screens without
 * publisher content or with low-value/navigation-only content. Therefore the
 * global AdSense loader is deliberately limited to substantive detail pages.
 * Listing pages, search, tools, mock-test interactions, chess/game screens,
 * policy pages and other utility/navigation screens remain ad-free.
 */
$adsenseContentPages = [
    'job-details.php',
    'content-details.php',
    'nn-news-detail.php',
];
$adsenseAllowedPage = in_array($currentPublicPage, $adsenseContentPages, true);
$adsenseRobotsValue = strtolower(trim((string) ($seoRobots ?? 'index,follow')));
$adsenseAllowedPage = $adsenseAllowedPage
    && !str_contains($adsenseRobotsValue, 'noindex');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!--
        Ensure every relative link resolves from the website root.
        This is required for friendly URLs such as /job/example-slug.
    -->
    <base href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">

    <?php require_once __DIR__ . '/seo.php'; ?>

    <?php if (defined('GOOGLE_SITE_VERIFICATION') && trim((string) GOOGLE_SITE_VERIFICATION) !== '') { ?>
    <meta name="google-site-verification"
          content="<?php echo htmlspecialchars(GOOGLE_SITE_VERIFICATION, ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <?php
    $analyticsHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $analyticsAllowed =
        defined('GA4_MEASUREMENT_ID') &&
        preg_match('/^G-[A-Z0-9]+$/', (string) GA4_MEASUREMENT_ID) &&
        $analyticsHost !== 'localhost' &&
        !str_starts_with($analyticsHost, '127.0.0.1') &&
        !str_contains($analyticsHost, 'staging.') &&
        !str_contains($analyticsHost, '.test') &&
        !str_contains($analyticsHost, '.local');
    ?>

    <?php if ($analyticsAllowed) { ?>
    <!-- Load analytics after the initial page load so it cannot compete with FCP/LCP resources. -->
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', <?php echo json_encode(GA4_MEASUREMENT_ID); ?>, {anonymize_ip: true});
        window.addEventListener('load', function () {
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=<?php echo rawurlencode(GA4_MEASUREMENT_ID); ?>';
            document.head.appendChild(s);
        }, {once: true});
    </script>
    <?php } ?>

    <link rel="icon"
          type="image/png"
          sizes="32x32"
          href="<?php echo htmlspecialchars(assetUrl('images/favicon.png'), ENT_QUOTES, 'UTF-8'); ?>">

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>

    <!-- Bootstrap CSS remains critical because the public layout uses Bootstrap utilities above the fold. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Icons are decorative; load them without blocking first paint. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet"
          media="print"
          onload="this.media='all'">
    <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"></noscript>

    <!-- Google Font: load without blocking first paint -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet"
          media="print"
          onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"></noscript>

    <!-- Main Website CSS -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/style.css'), ENT_QUOTES, 'UTF-8'); ?>">

    <?php if ($needsVacancyCss) { ?>
    <!-- Vacancy tables are only used on detail pages; do not block the homepage with this CSS. -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/vacancy-builder.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <!-- UI Typography and Spacing Polish -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/naukarinotice-ui-polish-v3.css'), ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Mobile-only NaukriNotice v3 layer -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/mobile-v3.css'), ENT_QUOTES, 'UTF-8'); ?>"
          media="(max-width: 991.98px)">

    <?php if ($isHomePage) { ?>
    <!-- Current chess hero has its own scoped styles; only the homepage UX sheet is needed here. -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/home-ux.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <?php if ($isHomePage || $isNnNewsPage) { ?>
    <!-- NN News styles only where NN News cards/content are rendered -->
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/nn-news.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <script defer src="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/includes/footer-youtube-link.js?v=1', ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php if ($isManualContentPage) { ?>
    <script defer src="<?php echo htmlspecialchars(assetUrl('js/manual-content-link-render.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php } ?>
    <script defer src="<?php echo htmlspecialchars(assetUrl('js/institute-registration-menu.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>

    <?php if ($adsenseAllowedPage) { ?>
    <!--
        Ads are loaded only on substantive content detail pages. This prevents
        Google ad code from being associated with navigation, tools, games,
        test interaction screens or other low-content inventory.
    -->
    <script>
        window.addEventListener('load', function () {
            var loadAds = function () {
                if (document.querySelector('script[data-nn-adsense]')) return;
                var s = document.createElement('script');
                s.async = true;
                s.crossOrigin = 'anonymous';
                s.dataset.nnAdsense = '1';
                s.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-5011842046326871';
                document.head.appendChild(s);
            };
            if ('requestIdleCallback' in window) {
                requestIdleCallback(loadAds, {timeout: 2500});
            } else {
                setTimeout(loadAds, 800);
            }
        }, {once: true});
    </script>
    <?php } ?>

</head>

<body>
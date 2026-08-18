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
 * Search-inventory quality guard.
 *
 * Page 2+ archives and filtered news archives largely repeat titles/excerpts
 * already discoverable from the main category page. Keep them crawlable for
 * link discovery, but do not ask Google to index those near-duplicate screens.
 */
$archiveListingPages = [
    'jobs.php',
    'private-jobs.php',
    'results.php',
    'admit-card.php',
    'answer-keys.php',
    'syllabus.php',
    'admissions.php',
    'scholarships.php',
    'schemes.php',
    'important-links.php',
    'nn-news.php',
    'mock-tests.php',
];
$requestedArchivePage = isset($_GET['page']) && is_scalar($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;
$hasNewsCategoryFilter = $currentPublicPage === 'nn-news.php'
    && isset($_GET['category'])
    && trim((string) $_GET['category']) !== '';
if (in_array($currentPublicPage, $archiveListingPages, true)
    && ($requestedArchivePage > 1 || $hasNewsCategoryFilter)) {
    $seoRobots = 'noindex,follow';
}

/*
 * AdSense inventory-quality guard.
 *
 * Google Publisher Policies prohibit Google-served ads on screens without
 * publisher content or with low-value/navigation-only content. Therefore the
 * global AdSense loader is deliberately limited to substantive detail pages.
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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet"
          media="print"
          onload="this.media='all'">
    <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"></noscript>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet"
          media="print"
          onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"></noscript>

    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/style.css'), ENT_QUOTES, 'UTF-8'); ?>">

    <?php if ($needsVacancyCss) { ?>
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/vacancy-builder.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/naukarinotice-ui-polish-v3.css'), ENT_QUOTES, 'UTF-8'); ?>">

    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/mobile-v3.css'), ENT_QUOTES, 'UTF-8'); ?>"
          media="(max-width: 991.98px)">

    <?php if ($isHomePage) { ?>
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/home-ux.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <?php if ($isHomePage || $isNnNewsPage) { ?>
    <link rel="stylesheet"
          href="<?php echo htmlspecialchars(assetUrl('css/nn-news.css'), ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>

    <script defer src="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/includes/footer-youtube-link.js?v=1', ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php if ($isManualContentPage) { ?>
    <script defer src="<?php echo htmlspecialchars(assetUrl('js/manual-content-link-render.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php } ?>
    <script defer src="<?php echo htmlspecialchars(assetUrl('js/institute-registration-menu.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>

    <?php if ($adsenseAllowedPage) { ?>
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
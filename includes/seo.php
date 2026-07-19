<?php
/**
 * NaukariNotice Central SEO Engine
 *
 * Usage:
 * 1. Include this file before the public header:
 *      require_once __DIR__ . '/seo.php';
 *
 * 2. Optionally set values before including the header:
 *      $seoTitle = 'Page title';
 *      $seoDescription = 'Page description';
 *      $seoCanonical = SITE_URL . '/page.php';
 *      $seoImage = SITE_URL . '/assets/images/logo.png';
 *      $seoRobots = 'index,follow';
 */

if (!function_exists('seoEscape')) {
    function seoEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('seoNormalizeText')) {
    function seoNormalizeText($value): string
    {
        $value = strip_tags((string) $value);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value);
        return trim($value);
    }
}

if (!function_exists('seoLimitText')) {
    function seoLimitText($value, int $limit = 160): string
    {
        $value = seoNormalizeText($value);

        if ($value === '') {
            return '';
        }

        if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') <= $limit) {
            return $value;
        }

        if (!function_exists('mb_strlen') && strlen($value) <= $limit) {
            return $value;
        }

        $short = function_exists('mb_substr')
            ? mb_substr($value, 0, $limit - 1, 'UTF-8')
            : substr($value, 0, $limit - 1);

        $short = preg_replace('/\s+\S*$/u', '', $short);

        return rtrim($short, " \t\n\r\0\x0B,.-") . '…';
    }
}

if (!function_exists('seoAbsoluteUrl')) {
    function seoAbsoluteUrl($url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '';
        }

        if (preg_match('~^https?://~i', $url)) {
            return $url;
        }

        $baseUrl = defined('SITE_URL')
            ? rtrim((string) SITE_URL, '/')
            : '';

        if ($baseUrl === '') {
            return $url;
        }

        return $baseUrl . '/' . ltrim($url, '/');
    }
}

if (!function_exists('seoCurrentUrl')) {
    function seoCurrentUrl(): string
    {
        $baseUrl = defined('SITE_URL')
            ? rtrim((string) SITE_URL, '/')
            : '';

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $requestPath = strtok($requestUri, '?');

        if ($baseUrl !== '') {
            return $baseUrl . '/' . ltrim((string) $requestPath, '/');
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            ? 'https'
            : 'http';

        $host = $_SERVER['HTTP_HOST'] ?? '';

        return $host !== ''
            ? $scheme . '://' . $host . $requestPath
            : $requestPath;
    }
}

$seoSiteName = $seoSiteName ?? 'Naukari Notice';

$seoDefaultTitle = $seoDefaultTitle
    ?? 'Naukari Notice – Latest Government Jobs, Results and Admit Cards';

$seoDefaultDescription = $seoDefaultDescription
    ?? 'Get the latest government job notifications, online forms, results, admit cards, answer keys, syllabus, admissions, scholarships and schemes.';

$seoDefaultImage = $seoDefaultImage
    ?? (defined('SITE_URL')
        ? rtrim((string) SITE_URL, '/') . '/assets/images/logo.png'
        : '/assets/images/logo.png');

$seoTitle = seoNormalizeText($seoTitle ?? $seoDefaultTitle);
$seoDescription = seoLimitText(
    $seoDescription ?? $seoDefaultDescription,
    160
);

$seoCanonical = seoAbsoluteUrl(
    $seoCanonical ?? seoCurrentUrl()
);

$seoImage = seoAbsoluteUrl(
    $seoImage ?? $seoDefaultImage
);

$seoRobots = trim((string) ($seoRobots ?? 'index,follow'));

$seoHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$seoIsNonProduction =
    $seoHost === 'localhost' ||
    str_starts_with($seoHost, 'localhost:') ||
    str_starts_with($seoHost, '127.0.0.1') ||
    str_contains($seoHost, 'staging.') ||
    str_contains($seoHost, '.test') ||
    str_contains($seoHost, '.local');

if ($seoIsNonProduction) {
    $seoRobots = 'noindex,nofollow,noarchive';
}
$seoType = trim((string) ($seoType ?? 'website'));
$seoLocale = trim((string) ($seoLocale ?? 'en_IN'));

if ($seoTitle === '') {
    $seoTitle = $seoDefaultTitle;
}

if ($seoDescription === '') {
    $seoDescription = seoLimitText($seoDefaultDescription, 160);
}

if ($seoCanonical === '') {
    $seoCanonical = seoCurrentUrl();
}

if ($seoImage === '') {
    $seoImage = seoAbsoluteUrl($seoDefaultImage);
}
?>
<title><?php echo seoEscape($seoTitle); ?></title>

<meta name="description" content="<?php echo seoEscape($seoDescription); ?>">
<meta name="robots" content="<?php echo seoEscape($seoRobots); ?>">
<meta name="googlebot" content="<?php echo seoEscape($seoRobots); ?>">

<link rel="canonical" href="<?php echo seoEscape($seoCanonical); ?>">

<meta property="og:locale" content="<?php echo seoEscape($seoLocale); ?>">
<meta property="og:type" content="<?php echo seoEscape($seoType); ?>">
<meta property="og:site_name" content="<?php echo seoEscape($seoSiteName); ?>">
<meta property="og:title" content="<?php echo seoEscape($seoTitle); ?>">
<meta property="og:description" content="<?php echo seoEscape($seoDescription); ?>">
<meta property="og:url" content="<?php echo seoEscape($seoCanonical); ?>">
<meta property="og:image" content="<?php echo seoEscape($seoImage); ?>">
<meta property="og:image:alt" content="<?php echo seoEscape($seoTitle); ?>">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo seoEscape($seoTitle); ?>">
<meta name="twitter:description" content="<?php echo seoEscape($seoDescription); ?>">
<meta name="twitter:image" content="<?php echo seoEscape($seoImage); ?>">

<?php
/* NaukriNotice SEO structured data v3.1 */
$seoSchemaGraph = [];

$seoSchemaGraph[] = [
    '@type' => 'Organization',
    '@id' => rtrim((string) SITE_URL, '/') . '/#organization',
    'name' => $seoSiteName,
    'url' => rtrim((string) SITE_URL, '/') . '/',
    'logo' => [
        '@type' => 'ImageObject',
        'url' => seoAbsoluteUrl($seoDefaultImage)
    ]
];

$seoSchemaGraph[] = [
    '@type' => 'WebSite',
    '@id' => rtrim((string) SITE_URL, '/') . '/#website',
    'url' => rtrim((string) SITE_URL, '/') . '/',
    'name' => $seoSiteName,
    'publisher' => [
        '@id' => rtrim((string) SITE_URL, '/') . '/#organization'
    ],
    'inLanguage' => 'en-IN'
];

if (isset($seoBreadcrumbs) && is_array($seoBreadcrumbs) && count($seoBreadcrumbs) > 1) {
    $breadcrumbItems = [];
    $position = 1;

    foreach ($seoBreadcrumbs as $breadcrumb) {
        $name = trim((string) ($breadcrumb['name'] ?? ''));
        $url = seoAbsoluteUrl((string) ($breadcrumb['url'] ?? ''));

        if ($name === '' || $url === '') {
            continue;
        }

        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => $name,
            'item' => $url
        ];
    }

    if (count($breadcrumbItems) > 1) {
        $seoSchemaGraph[] = [
            '@type' => 'BreadcrumbList',
            '@id' => $seoCanonical . '#breadcrumb',
            'itemListElement' => $breadcrumbItems
        ];
    }
}

if ($seoSchemaGraph !== []) {
    echo '<script type="application/ld+json">'
        . json_encode(
            [
                '@context' => 'https://schema.org',
                '@graph' => $seoSchemaGraph
            ],
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        )
        . '</script>';
}
?>


<?php
if (!defined('SITE_URL')) {
    return;
}

$verifiedSocialProfiles = [
    'https://www.facebook.com/profile.php?id=61591909117618',
    'https://www.youtube.com/@naukarinotice',
];

$verifiedSocialProfiles = array_values(array_filter(
    $verifiedSocialProfiles,
    static fn($url) => filter_var($url, FILTER_VALIDATE_URL)
));

if ($verifiedSocialProfiles === []) {
    return;
}

$organizationSocialSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    '@id' => rtrim((string) SITE_URL, '/') . '/#organization',
    'sameAs' => $verifiedSocialProfiles,
];
?>
<script type="application/ld+json"><?php
echo json_encode(
    $organizationSocialSchema,
    JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
);
?></script>
<?php
$seoTitle = 'Naukari Notice – Latest Government Jobs, Results & Admit Cards';
$seoDescription = 'Naukari Notice provides latest government job notifications, online forms, results, admit cards, answer keys, syllabus, admissions, scholarships and exam updates.';
$seoCanonical = defined('SITE_URL')
    ? rtrim((string) SITE_URL, '/') . '/'
    : '/';
$seoType = 'website';
$seoAdditionalSchemas = [[
    '@type' => 'WebPage',
    '@id' => $seoCanonical . '#webpage',
    'url' => $seoCanonical,
    'name' => $seoTitle,
    'description' => $seoDescription,
    'isPartOf' => ['@id' => rtrim($seoCanonical, '/') . '/#website'],
    'about' => [
        ['@type' => 'Thing', 'name' => 'Government Jobs in India'],
        ['@type' => 'Thing', 'name' => 'Government Exam Results'],
        ['@type' => 'Thing', 'name' => 'Admit Cards'],
        ['@type' => 'Thing', 'name' => 'Competitive Exam Updates']
    ],
    'inLanguage' => ['en-IN', 'hi-IN']
]];

include 'includes/visitor-counter.php';
include 'includes/header.php';
?>

<div class="site-shell">

<?php // include 'includes/topbar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<header class="bg-light border-bottom py-3" aria-labelledby="nnHomePageTitle">
    <div class="container">
        <h1 id="nnHomePageTitle" class="h4 fw-bold mb-1">Latest Government Jobs, Results, Admit Cards &amp; Exam Updates</h1>
        <p class="small text-muted mb-0">Find current recruitment notifications, eligibility, important dates, official links, results, syllabus and free exam-practice resources.</p>
    </div>
</header>
<?php include 'includes/hero.php'; ?>
<?php include 'includes/breaking-news.php'; ?>
<?php include 'includes/nn-news-home.php'; ?>
<?php include 'includes/home-tools-links.php'; ?>
<?php include 'includes/home-boxes.php'; ?>
<?php include 'includes/statistics.php'; ?>
<?php include 'includes/featured.php'; ?>
<?php include 'includes/latest-jobs.php'; ?>
<?php include 'includes/ads-banner.php'; ?>
<?php include 'includes/latest-results.php'; ?>
<?php include 'includes/latest-admit.php'; ?>
<?php include 'includes/qualification.php'; ?>
<?php include 'includes/states.php'; ?>
<?php include 'includes/newsletter.php'; ?>
<?php include 'includes/footer.php'; ?>

</div>

<?php
$seoTitle = 'Latest Government Jobs, Results, Admit Cards & Exam Updates | NaukariNotice';
$seoDescription = 'Find the latest government job notifications, online forms, results, admit cards, answer keys, syllabus, admissions, scholarships and government schemes.';
$seoCanonical = defined('SITE_URL')
    ? rtrim((string) SITE_URL, '/') . '/'
    : '/';
$seoType = 'website';

include 'includes/visitor-counter.php';
include 'includes/header.php';
?>

<div class="site-shell">

<?php // include 'includes/topbar.php'; ?>
<?php include 'includes/navbar.php'; ?>
<?php include 'includes/hero.php'; ?>
<?php include 'includes/breaking-news.php'; ?>
<?php include 'includes/nn-news-home.php'; ?>
<?php include 'includes/home-discovery.php'; ?>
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
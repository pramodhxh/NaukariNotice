<?php
if (!defined('SITE_URL')) require_once __DIR__ . '/config.php';
$pageTitle = $staticPageTitle . ' | NaukariNotice';
$seoTitle = $pageTitle;
$seoDescription = $staticPageDescription;
$seoCanonical = rtrim(SITE_URL, '/') . '/' . basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => $staticPageTitle, 'url' => $seoCanonical],
];
include __DIR__ . '/header.php';
?>
<div class="site-shell">
<?php include __DIR__ . '/navbar.php'; ?>
<?php if (is_file(__DIR__ . '/breaking-news.php')) include __DIR__ . '/breaking-news.php'; ?>
<link rel="stylesheet" href="<?php echo htmlspecialchars(rtrim(SITE_URL,'/').'/assets/css/static-pages.css',ENT_QUOTES,'UTF-8'); ?>">
<main class="static-page-wrap"><div class="container">
<nav class="static-breadcrumb"><a href="<?php echo htmlspecialchars(rtrim(SITE_URL,'/').'/',ENT_QUOTES,'UTF-8'); ?>">Home</a> › <?php echo htmlspecialchars($staticPageTitle,ENT_QUOTES,'UTF-8'); ?></nav>
<article class="static-page-card">
<header class="static-page-header"><div class="static-page-icon"><?php echo htmlspecialchars($staticPageIcon,ENT_QUOTES,'UTF-8'); ?></div><div><h1><?php echo htmlspecialchars($staticPageTitle,ENT_QUOTES,'UTF-8'); ?></h1><p><?php echo htmlspecialchars($staticPageDescription,ENT_QUOTES,'UTF-8'); ?></p><span class="static-updated">Last updated: 16 July 2026</span></div></header>
<div class="static-page-content">
<?php foreach ($staticPageSections as $section): ?>
<section class="static-content-section"><h2><?php echo htmlspecialchars($section['heading'],ENT_QUOTES,'UTF-8'); ?></h2>
<?php foreach ($section['paragraphs'] as $p): ?><p><?php echo htmlspecialchars($p,ENT_QUOTES,'UTF-8'); ?></p><?php endforeach; ?>
<?php if (!empty($section['bullets'])): ?><ul><?php foreach ($section['bullets'] as $b): ?><li><?php echo htmlspecialchars($b,ENT_QUOTES,'UTF-8'); ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<?php endforeach; ?>
<aside class="static-contact-box">Questions or corrections? Visit our <a href="<?php echo htmlspecialchars(rtrim(SITE_URL,'/').'/contact-us.php',ENT_QUOTES,'UTF-8'); ?>">Contact Us page</a>.</aside>
</div></article></div></main>
<?php include __DIR__ . '/footer.php'; ?>
</div>


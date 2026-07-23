<?php
$current_page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));

$navigationItems = [
    ['href' => 'index.php', 'label' => 'Home', 'icon' => 'bi-house-door-fill'],
    ['href' => 'jobs.php', 'label' => 'Latest Jobs', 'icon' => 'bi-briefcase-fill'],
    ['href' => 'results.php', 'label' => 'Results', 'icon' => 'bi-trophy-fill'],
    ['href' => 'admit-card.php', 'label' => 'Admit Card', 'icon' => 'bi-person-vcard-fill'],
    ['href' => 'answer-keys.php', 'label' => 'Answer Key', 'icon' => 'bi-key-fill'],
    ['href' => 'syllabus.php', 'label' => 'Syllabus', 'icon' => 'bi-journal-bookmark-fill'],
    ['href' => 'admissions.php', 'label' => 'Admissions', 'icon' => 'bi-mortarboard-fill'],
    ['href' => 'scholarships.php', 'label' => 'Scholarships', 'icon' => 'bi-award-fill'],
    ['href' => 'schemes.php', 'label' => 'Schemes', 'icon' => 'bi-building-fill'],
    ['href' => 'private-jobs.php', 'label' => 'Private Jobs', 'icon' => 'bi-building-check'],
    ['href' => 'mock-tests', 'page' => 'mock-tests.php', 'label' => 'Mock Tests', 'icon' => 'bi-ui-checks-grid'],
    ['href' => 'tools/image-resizer', 'page' => 'image-resizer.php', 'label' => 'Image Resizer', 'icon' => 'bi-aspect-ratio-fill'],
    ['href' => 'nn-news', 'page' => 'nn-news.php', 'label' => 'NN News', 'icon' => 'bi-newspaper'],
];
?>

<div class="top-banner">
    <img
        src="assets/images/top-banner.png"
        alt="NaukariNotice - Government Jobs, Results and Admit Cards"
    >
</div>

<nav class="main-navbar" aria-label="Main navigation">
    <div class="container">
        <div class="nav-inner">

            <a href="index.php" class="brand" aria-label="NaukariNotice home">
                <img src="assets/images/logo.png" class="navbar-logo" alt="NaukariNotice Logo">
                <span class="brand-text">
                    <strong><span class="brand-white">Naukari</span><span class="brand-red">Notice</span></strong>
                    <small>Government Job Portal</small>
                </span>
            </a>

            <div class="nav-menu">
                <?php foreach ($navigationItems as $item): ?>
                    <?php
                    $itemPage = $item['page'] ?? basename($item['href']);
                    $isActive = $current_page === $itemPage
                        || ($current_page === '' && $itemPage === 'index.php');
                    ?>
                    <a
                        href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                        class="nav-box<?= $isActive ? ' active-nav' : '' ?>"
                        <?= $isActive ? 'aria-current="page"' : '' ?>
                    >
                        <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                        <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</nav>
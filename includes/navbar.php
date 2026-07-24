<?php
$current_page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$nnNewsIsCurrentPage = in_array($current_page, ['nn-news.php', 'nn-news-detail.php'], true);
$nnNewsLatestPublishedTimestamp = 0;

// One indexed lookup keeps the badge automatic and avoids a manual admin toggle.
if (isset($conn) && $conn instanceof mysqli) {
    try {
        $indiaTimezone = new DateTimeZone('Asia/Kolkata');
        $nowIndia = (new DateTimeImmutable('now', $indiaTimezone))->format('Y-m-d H:i:s');
        $latestNewsStmt = $conn->prepare("SELECT MAX(published_at) AS latest_published_at FROM nn_news_posts WHERE publication_status = 'published' AND published_at IS NOT NULL AND published_at <= ?");
        if ($latestNewsStmt) {
            $latestNewsStmt->bind_param('s', $nowIndia);
            $latestNewsStmt->execute();
            $latestNewsRow = $latestNewsStmt->get_result()->fetch_assoc();
            $latestPublishedAt = trim((string) ($latestNewsRow['latest_published_at'] ?? ''));
            if ($latestPublishedAt !== '') {
                $latestPublishedDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $latestPublishedAt, $indiaTimezone);
                $nnNewsLatestPublishedTimestamp = $latestPublishedDate ? $latestPublishedDate->getTimestamp() : 0;
            }
        }
    } catch (Throwable $ignored) {
        // Keep the public navigation available before the NN News migration exists.
    }
}

$nnNewsBadgeIsRecent = $nnNewsLatestPublishedTimestamp > 0
    && $nnNewsLatestPublishedTimestamp >= time() - (7 * 24 * 60 * 60);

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
        width="1200"
        height="50"
        loading="eager"
        decoding="async"
        fetchpriority="high"
    >
</div>

<nav class="main-navbar" aria-label="Main navigation">
    <div class="container">
        <div class="nav-inner">

            <a href="index.php" class="brand" aria-label="NaukariNotice home">
                <img src="assets/images/logo.png" class="navbar-logo" alt="NaukariNotice Logo" width="180" height="117" loading="eager" decoding="async">
                <span class="brand-text">
                    <strong><span class="brand-white">Naukari</span><span class="brand-red">Notice</span></strong>
                    <small>Government Job Portal</small>
                </span>
            </a>

            <div class="nav-menu">
                <?php foreach ($navigationItems as $item): ?>
                    <?php
                    $itemPage = $item['page'] ?? basename($item['href']);
                    $isNnNewsItem = $item['label'] === 'NN News';
                    $isActive = $current_page === $itemPage
                        || ($current_page === '' && $itemPage === 'index.php')
                        || ($isNnNewsItem && $nnNewsIsCurrentPage);
                    ?>
                    <a
                        href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                        class="nav-box<?= $isActive ? ' active-nav' : '' ?><?= $isNnNewsItem ? ' nn-news-nav-link' : '' ?>"
                        <?= $isActive ? 'aria-current="page"' : '' ?>
                    >
                        <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
                        <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($isNnNewsItem && $nnNewsBadgeIsRecent): ?>
                            <span class="nn-news-new-badge" data-latest="<?= $nnNewsLatestPublishedTimestamp ?>" aria-label="New NN News available">NEW</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</nav>
<script>
(() => {
    const badge = document.querySelector('.nn-news-new-badge[data-latest]');
    if (!badge) return;

    const latestPublished = Number(badge.dataset.latest || 0);
    const storageKey = 'nnNewsLastSeenPublishedAt';
    const onNewsPage = <?= $nnNewsIsCurrentPage ? 'true' : 'false' ?>;
    const markAsSeen = () => {
        try { localStorage.setItem(storageKey, String(latestPublished)); } catch (error) {}
    };

    try {
        const lastSeen = Number(localStorage.getItem(storageKey) || 0);
        if (onNewsPage || lastSeen >= latestPublished) badge.hidden = true;
    } catch (error) {
        if (onNewsPage) badge.hidden = true;
    }

    if (onNewsPage) markAsSeen();
    const link = badge.closest('a');
    if (link) link.addEventListener('click', markAsSeen, { once: true });
})();
</script>
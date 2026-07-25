<?php
$current_page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$nnNewsIsCurrentPage = in_array($current_page, ['nn-news.php', 'nn-news-detail.php'], true);
$nnNewsLatestPublishedTimestamp = 0;
$mockMenuPublicTests = [];
$mockMenuInstitutes = [];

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
    }

    try {
        $publicSql = "SELECT t.title,t.slug,c.name AS category_name
                      FROM mock_tests t
                      LEFT JOIN mock_test_categories c ON c.id=t.category_id
                      WHERE t.publication_status='published'
                        AND COALESCE(t.visibility,'public')='public'
                        AND (t.start_at IS NULL OR t.start_at<=NOW())
                        AND (t.expire_at IS NULL OR t.expire_at>=NOW())
                      ORDER BY c.name,t.updated_at DESC,t.id DESC";
        $publicResult = $conn->query($publicSql);
        while ($publicResult && $row = $publicResult->fetch_assoc()) {
            $category = trim((string)($row['category_name'] ?? '')) ?: 'Other Tests';
            $mockMenuPublicTests[$category][] = $row;
        }
    } catch (Throwable $ignored) {
    }

    try {
        $privateSql = "SELECT i.id AS institute_id,i.name AS institute_name,t.title,t.slug
                       FROM mock_test_institutes i
                       INNER JOIN mock_tests t ON t.institute_id=i.id
                       WHERE i.status=1
                         AND t.visibility='private'
                         AND t.publication_status='published'
                         AND (t.start_at IS NULL OR t.start_at<=NOW())
                         AND (t.expire_at IS NULL OR t.expire_at>=NOW())
                       ORDER BY i.name,t.updated_at DESC,t.id DESC";
        $privateResult = $conn->query($privateSql);
        while ($privateResult && $row = $privateResult->fetch_assoc()) {
            $id = (int)$row['institute_id'];
            $mockMenuInstitutes[$id]['name'] = $row['institute_name'];
            $mockMenuInstitutes[$id]['tests'][] = $row;
        }
    } catch (Throwable $ignored) {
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
    ['href' => 'tools/image-resizer', 'page' => 'image-resizer.php', 'label' => 'Image Resizer', 'icon' => 'bi-aspect-ratio-fill'],
    ['href' => 'nn-news', 'page' => 'nn-news.php', 'label' => 'NN News', 'icon' => 'bi-newspaper'],
];

function nnNavH($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<div class="top-banner">
    <img src="assets/images/top-banner.png" alt="NaukariNotice - Government Jobs, Results and Admit Cards" width="1200" height="50" loading="eager" decoding="async" fetchpriority="high">
</div>

<nav class="main-navbar" aria-label="Main navigation">
    <div class="container">
        <div class="nav-inner">
            <a href="index.php" class="brand" aria-label="NaukariNotice home">
                <img src="assets/images/logo.png" class="navbar-logo" alt="NaukariNotice Logo" width="180" height="117" loading="eager" decoding="async">
                <span class="brand-text"><strong><span class="brand-white">Naukari</span><span class="brand-red">Notice</span></strong><small>Government Job Portal</small></span>
            </a>

            <div class="nav-menu">
                <?php foreach ($navigationItems as $item):
                    $itemPage = $item['page'] ?? basename($item['href']);
                    $isNnNewsItem = $item['label'] === 'NN News';
                    $isActive = $current_page === $itemPage || ($current_page === '' && $itemPage === 'index.php') || ($isNnNewsItem && $nnNewsIsCurrentPage);
                ?>
                    <a href="<?=nnNavH($item['href'])?>" class="nav-box<?=$isActive?' active-nav':''?><?=$isNnNewsItem?' nn-news-nav-link':''?>" <?=$isActive?'aria-current="page"':''?>>
                        <i class="bi <?=nnNavH($item['icon'])?>"></i><span><?=nnNavH($item['label'])?></span>
                        <?php if ($isNnNewsItem && $nnNewsBadgeIsRecent): ?><span class="nn-news-new-badge" data-latest="<?=$nnNewsLatestPublishedTimestamp?>" aria-label="New NN News available">NEW</span><?php endif; ?>
                    </a>
                <?php endforeach; ?>

                <div class="nav-box mock-nav-root<?=in_array($current_page,['mock-tests.php','private-mock-tests.php','mock-test.php'],true)?' active-nav':''?>" data-mock-nav>
                    <a class="mock-nav-trigger" href="mock-tests" aria-haspopup="true" aria-expanded="false">
                        <i class="bi bi-ui-checks-grid"></i><span>Mock Tests</span><i class="bi bi-chevron-down mock-chevron"></i>
                    </a>
                    <div class="mock-level mock-level-one" role="menu">
                        <div class="mock-branch" data-branch>
                            <a href="mock-tests" class="mock-item mock-parent"><span><i class="bi bi-globe2"></i> Public Mock Tests</span><i class="bi bi-chevron-right"></i></a>
                            <div class="mock-level mock-level-two">
                                <a class="mock-item mock-all-link" href="mock-tests"><span><i class="bi bi-grid"></i> All Public Tests</span></a>
                                <?php if (!$mockMenuPublicTests): ?><span class="mock-empty">No public tests available</span><?php endif; ?>
                                <?php foreach ($mockMenuPublicTests as $category => $tests): ?>
                                    <div class="mock-branch" data-branch>
                                        <button type="button" class="mock-item mock-parent"><span><i class="bi bi-folder2-open"></i> <?=nnNavH($category)?></span><span class="mock-count"><?=count($tests)?></span><i class="bi bi-chevron-right"></i></button>
                                        <div class="mock-level mock-level-three">
                                            <?php foreach ($tests as $test): ?><a class="mock-item" href="<?=nnNavH(rtrim(SITE_URL,'/').'/mock-test/'.$test['slug'])?>"><span><i class="bi bi-play-circle"></i> <?=nnNavH($test['title'])?></span></a><?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mock-branch" data-branch>
                            <a href="private-mock-tests.php" class="mock-item mock-parent"><span><i class="bi bi-shield-lock"></i> Private Mock Tests</span><i class="bi bi-chevron-right"></i></a>
                            <div class="mock-level mock-level-two mock-institute-list">
                                <a class="mock-item mock-all-link" href="private-mock-tests.php"><span><i class="bi bi-buildings"></i> Browse All Institutes</span></a>
                                <?php if (!$mockMenuInstitutes): ?><span class="mock-empty">No private tests available</span><?php endif; ?>
                                <?php foreach ($mockMenuInstitutes as $institute): ?>
                                    <div class="mock-branch" data-branch>
                                        <button type="button" class="mock-item mock-parent"><span><i class="bi bi-building"></i> <?=nnNavH($institute['name'])?></span><span class="mock-count"><?=count($institute['tests'])?></span><i class="bi bi-chevron-right"></i></button>
                                        <div class="mock-level mock-level-three">
                                            <?php foreach ($institute['tests'] as $test): ?><a class="mock-item" href="<?=nnNavH(rtrim(SITE_URL,'/').'/private-mock-tests.php?test='.rawurlencode($test['slug']))?>"><span><i class="bi bi-file-earmark-lock2"></i> <?=nnNavH($test['title'])?></span></a><?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<style>
.mock-nav-root{position:relative;padding:0!important}.mock-nav-trigger{display:flex;align-items:center;justify-content:center;gap:5px;width:100%;height:100%;padding:8px;text-decoration:none;color:inherit}.mock-chevron{font-size:.7rem;transition:transform .2s}.mock-level{display:none;position:absolute;z-index:1200;min-width:255px;padding:8px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 18px 50px rgba(15,23,42,.2);color:#172033}.mock-level-one{top:calc(100% + 7px);right:0}.mock-level-two,.mock-level-three{top:-8px;left:calc(100% + 7px);max-height:70vh;overflow:auto}.mock-branch{position:relative}.mock-item{display:flex;width:100%;align-items:center;justify-content:space-between;gap:12px;padding:10px 11px;border:0;background:transparent;color:#263248;text-decoration:none;text-align:left;border-radius:9px;font-size:.88rem;line-height:1.25}.mock-item span:first-child{display:flex;align-items:center;gap:8px;min-width:0}.mock-item:hover,.mock-item:focus{background:#eef4ff;color:#184f94}.mock-all-link{font-weight:750;background:#f8fafc}.mock-count{margin-left:auto;padding:2px 7px;border-radius:999px;background:#ede9fe;color:#6d28d9;font-size:.7rem;font-weight:800}.mock-empty{display:block;padding:12px;color:#64748b;font-size:.82rem}.mock-nav-root:hover>.mock-level-one,.mock-nav-root:focus-within>.mock-level-one,.mock-branch:hover>.mock-level,.mock-branch:focus-within>.mock-level{display:block}.mock-nav-root:hover .mock-chevron{transform:rotate(180deg)}
@media(max-width:991px){.mock-nav-root{width:100%}.mock-nav-trigger{justify-content:flex-start}.mock-level,.mock-level-one,.mock-level-two,.mock-level-three{position:static;min-width:0;max-height:none;margin:5px 0 0;padding:5px;border-radius:10px;box-shadow:none;background:rgba(255,255,255,.97)}.mock-nav-root:hover>.mock-level-one,.mock-branch:hover>.mock-level{display:none}.mock-nav-root.menu-open>.mock-level-one,.mock-branch.menu-open>.mock-level{display:block}.mock-parent i.bi-chevron-right{transform:rotate(90deg)}.mock-item{font-size:.84rem;padding:9px}.mock-level-two{margin-left:8px}.mock-level-three{margin-left:12px}}
</style>
<script>
(() => {
    const badge = document.querySelector('.nn-news-new-badge[data-latest]');
    if (badge) {
        const latestPublished = Number(badge.dataset.latest || 0), storageKey = 'nnNewsLastSeenPublishedAt', onNewsPage = <?=$nnNewsIsCurrentPage?'true':'false'?>;
        const markAsSeen = () => { try { localStorage.setItem(storageKey, String(latestPublished)); } catch (e) {} };
        try { if (onNewsPage || Number(localStorage.getItem(storageKey) || 0) >= latestPublished) badge.hidden = true; } catch (e) { if (onNewsPage) badge.hidden = true; }
        if (onNewsPage) markAsSeen();
        const link = badge.closest('a'); if (link) link.addEventListener('click', markAsSeen, {once:true});
    }

    const root = document.querySelector('[data-mock-nav]');
    if (!root) return;
    const trigger = root.querySelector('.mock-nav-trigger');
    const mobile = () => window.matchMedia('(max-width: 991px)').matches;
    trigger.addEventListener('click', event => {
        if (!mobile()) return;
        event.preventDefault();
        root.classList.toggle('menu-open');
        trigger.setAttribute('aria-expanded', root.classList.contains('menu-open') ? 'true' : 'false');
    });
    root.querySelectorAll('[data-branch] > .mock-parent').forEach(parent => parent.addEventListener('click', event => {
        if (!mobile()) return;
        const branch = parent.parentElement;
        if (branch.querySelector(':scope > .mock-level')) {
            event.preventDefault();
            branch.classList.toggle('menu-open');
        }
    }));
    document.addEventListener('click', event => {
        if (mobile() && !root.contains(event.target)) {
            root.classList.remove('menu-open');
            root.querySelectorAll('.mock-branch.menu-open').forEach(item => item.classList.remove('menu-open'));
            trigger.setAttribute('aria-expanded','false');
        }
    });
})();
</script>
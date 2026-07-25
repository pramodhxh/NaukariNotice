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
        $latestNewsStmt = $conn->prepare("SELECT MAX(published_at) AS latest_published_at FROM nn_news_posts WHERE publication_status='published' AND published_at IS NOT NULL AND published_at<=?");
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
    } catch (Throwable $ignored) {}

    try {
        $sql = "SELECT t.title,t.slug,c.name AS category_name
                FROM mock_tests t
                LEFT JOIN mock_test_categories c ON c.id=t.category_id
                WHERE t.publication_status='published'
                  AND COALESCE(t.visibility,'public')='public'
                  AND (t.start_at IS NULL OR t.start_at<=NOW())
                  AND (t.expire_at IS NULL OR t.expire_at>=NOW())
                ORDER BY c.name,t.updated_at DESC,t.id DESC";
        $result = $conn->query($sql);
        while ($result && $row = $result->fetch_assoc()) {
            $category = trim((string)($row['category_name'] ?? '')) ?: 'Other Tests';
            $mockMenuPublicTests[$category][] = $row;
        }
    } catch (Throwable $ignored) {}

    try {
        $sql = "SELECT i.id AS institute_id,i.name AS institute_name,t.title,t.slug
                FROM mock_test_institutes i
                INNER JOIN mock_tests t ON t.institute_id=i.id
                WHERE i.status=1
                  AND t.visibility='private'
                  AND t.publication_status='published'
                  AND (t.start_at IS NULL OR t.start_at<=NOW())
                  AND (t.expire_at IS NULL OR t.expire_at>=NOW())
                ORDER BY i.name,t.updated_at DESC,t.id DESC";
        $result = $conn->query($sql);
        while ($result && $row = $result->fetch_assoc()) {
            $id = (int)$row['institute_id'];
            $mockMenuInstitutes[$id]['name'] = $row['institute_name'];
            $mockMenuInstitutes[$id]['tests'][] = $row;
        }
    } catch (Throwable $ignored) {}
}

$nnNewsBadgeIsRecent = $nnNewsLatestPublishedTimestamp > 0 && $nnNewsLatestPublishedTimestamp >= time() - (7 * 24 * 60 * 60);
$mockMenuActive = in_array($current_page, ['mock-tests.php', 'private-mock-tests.php', 'mock-test.php'], true);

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

function nnNavH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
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

                <div class="nav-box mock-mega-root<?=$mockMenuActive?' active-nav':''?>" data-mock-mega>
                    <button type="button" class="mock-mega-trigger" aria-expanded="false" aria-controls="mockMegaPanel">
                        <i class="bi bi-ui-checks-grid"></i><span>Mock Tests</span><i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="mock-mega-panel" id="mockMegaPanel" hidden>
        <div class="mock-mega-shell container">
            <div class="mock-mega-head">
                <div><span class="mock-kicker">Online Examination System</span><h2>Choose your mock test</h2><p>Practice publicly or open an institute-organised private examination.</p></div>
                <button type="button" class="mock-mega-close" aria-label="Close mock test menu"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="mock-mega-grid">
                <section class="mock-mega-column mock-public-column">
                    <div class="mock-column-title"><span class="mock-icon public"><i class="bi bi-globe2"></i></span><div><h3>Public Mock Tests</h3><p>Open practice tests for every visitor</p></div></div>
                    <a class="mock-feature-link" href="mock-tests"><span><strong>Browse all public tests</strong><small>View all available categories</small></span><i class="bi bi-arrow-right"></i></a>
                    <div class="mock-scroll-list">
                        <?php if (!$mockMenuPublicTests): ?><div class="mock-menu-empty">No public mock tests are currently available.</div><?php endif; ?>
                        <?php foreach ($mockMenuPublicTests as $category => $tests): ?>
                            <details class="mock-accordion">
                                <summary><span><i class="bi bi-folder2-open"></i><?=nnNavH($category)?></span><span class="mock-count"><?=count($tests)?></span></summary>
                                <div class="mock-test-links">
                                    <?php foreach ($tests as $test): ?><a href="<?=nnNavH(rtrim(SITE_URL,'/').'/mock-test/'.$test['slug'])?>"><i class="bi bi-play-circle"></i><span><?=nnNavH($test['title'])?></span></a><?php endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="mock-mega-column mock-private-column">
                    <div class="mock-column-title"><span class="mock-icon private"><i class="bi bi-shield-lock"></i></span><div><h3>Private Mock Tests</h3><p>Institute-wise tests protected by access code</p></div></div>
                    <a class="mock-feature-link" href="private-mock-tests.php"><span><strong>Browse all institutes</strong><small>Search and select an institute test</small></span><i class="bi bi-arrow-right"></i></a>
                    <div class="mock-scroll-list">
                        <?php if (!$mockMenuInstitutes): ?><div class="mock-menu-empty">No private mock tests are currently available.</div><?php endif; ?>
                        <?php foreach ($mockMenuInstitutes as $institute): ?>
                            <details class="mock-accordion">
                                <summary><span><i class="bi bi-building"></i><?=nnNavH($institute['name'])?></span><span class="mock-count"><?=count($institute['tests'])?></span></summary>
                                <div class="mock-test-links">
                                    <?php foreach ($institute['tests'] as $test): ?><a href="<?=nnNavH(rtrim(SITE_URL,'/').'/private-mock-tests.php?test='.rawurlencode($test['slug']))?>"><i class="bi bi-file-earmark-lock2"></i><span><?=nnNavH($test['title'])?></span></a><?php endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
</nav>
<div class="mock-mega-backdrop" hidden></div>

<style>
.mock-mega-root{padding:0!important}.mock-mega-trigger{border:0;background:transparent;color:inherit;width:100%;height:100%;display:flex;align-items:center;justify-content:center;gap:5px;padding:8px;font:inherit}.mock-mega-trigger .bi-chevron-down{font-size:.68rem;transition:transform .2s}.mock-mega-root.menu-open .bi-chevron-down{transform:rotate(180deg)}
.mock-mega-panel{position:absolute;left:0;right:0;top:100%;z-index:1300;padding:14px 12px 22px;background:transparent}.mock-mega-shell{background:#fff;border:1px solid #dfe7f1;border-radius:22px;box-shadow:0 24px 70px rgba(2,12,27,.28);padding:22px;max-height:min(78vh,720px);overflow:hidden}.mock-mega-head{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;padding-bottom:17px;border-bottom:1px solid #e5eaf1}.mock-kicker{display:block;color:#6d28d9;font-size:.72rem;text-transform:uppercase;letter-spacing:.12em;font-weight:800}.mock-mega-head h2{font-size:1.45rem;color:#14213d;margin:3px 0}.mock-mega-head p{margin:0;color:#64748b}.mock-mega-close{width:38px;height:38px;border:0;border-radius:12px;background:#f1f5f9;color:#334155}.mock-mega-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;padding-top:18px}.mock-mega-column{min-width:0;border:1px solid #e5eaf1;border-radius:18px;padding:16px;background:#fbfdff}.mock-column-title{display:flex;align-items:center;gap:12px;margin-bottom:13px}.mock-column-title h3{font-size:1.05rem;margin:0;color:#172033}.mock-column-title p{font-size:.78rem;margin:2px 0 0;color:#64748b}.mock-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:13px;font-size:1.1rem}.mock-icon.public{background:#e8f1ff;color:#1762b7}.mock-icon.private{background:#f1eaff;color:#7127b8}.mock-feature-link{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 13px;border-radius:13px;background:linear-gradient(135deg,#172554,#1d4ed8);color:#fff;text-decoration:none;margin-bottom:12px}.mock-private-column .mock-feature-link{background:linear-gradient(135deg,#4c1d95,#7c3aed)}.mock-feature-link span{display:flex;flex-direction:column}.mock-feature-link small{font-size:.72rem;opacity:.78;margin-top:2px}.mock-scroll-list{max-height:390px;overflow:auto;padding-right:4px}.mock-accordion{border-bottom:1px solid #e8edf3}.mock-accordion:last-child{border-bottom:0}.mock-accordion summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 4px;color:#24324a;font-weight:700;font-size:.88rem}.mock-accordion summary::-webkit-details-marker{display:none}.mock-accordion summary>span:first-child{display:flex;align-items:center;gap:9px;min-width:0}.mock-accordion summary>span:first-child i{color:#64748b}.mock-count{flex:0 0 auto;background:#e9e5ff;color:#5b21b6;border-radius:999px;padding:2px 8px;font-size:.68rem}.mock-test-links{display:grid;gap:5px;padding:0 0 10px 23px}.mock-test-links a{display:flex;align-items:flex-start;gap:8px;padding:8px 9px;border-radius:9px;text-decoration:none;color:#46536a;font-size:.82rem;line-height:1.3}.mock-test-links a:hover{background:#eef4ff;color:#174f96}.mock-menu-empty{padding:16px;text-align:center;color:#64748b;background:#f8fafc;border-radius:12px}.mock-mega-backdrop{position:fixed;inset:0;background:rgba(2,8,23,.5);z-index:1250}
@media(min-width:992px){.main-navbar{position:relative}.mock-mega-root:hover{background:rgba(255,255,255,.08)}.mock-mega-panel[hidden],.mock-mega-backdrop[hidden]{display:none!important}}
@media(max-width:991px){body.mock-menu-lock{overflow:hidden}.mock-mega-root{width:auto}.mock-mega-trigger{justify-content:center}.mock-mega-panel{position:fixed;inset:0;z-index:1400;padding:0;background:#f4f7fb;overflow:auto}.mock-mega-shell{max-height:none;min-height:100%;border:0;border-radius:0;box-shadow:none;padding:18px 14px 30px}.mock-mega-head{position:sticky;top:0;z-index:3;background:#f4f7fb;padding:4px 0 15px}.mock-mega-head h2{font-size:1.25rem}.mock-mega-head p{font-size:.82rem}.mock-mega-grid{grid-template-columns:1fr;gap:14px;padding-top:14px}.mock-mega-column{background:#fff;padding:14px;border-radius:16px}.mock-scroll-list{max-height:none}.mock-feature-link{padding:12px}.mock-accordion summary{padding:12px 3px}.mock-test-links{padding-left:16px}.mock-mega-backdrop{display:none!important}}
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

    const root = document.querySelector('[data-mock-mega]');
    const panel = document.getElementById('mockMegaPanel');
    const backdrop = document.querySelector('.mock-mega-backdrop');
    if (!root || !panel || !backdrop) return;
    const trigger = root.querySelector('.mock-mega-trigger');
    const closeButton = panel.querySelector('.mock-mega-close');
    let closeTimer = null;
    const desktop = () => window.matchMedia('(min-width: 992px)').matches;
    const open = () => { clearTimeout(closeTimer); panel.hidden=false; backdrop.hidden=false; root.classList.add('menu-open'); trigger.setAttribute('aria-expanded','true'); if(!desktop()) document.body.classList.add('mock-menu-lock'); };
    const close = () => { panel.hidden=true; backdrop.hidden=true; root.classList.remove('menu-open'); trigger.setAttribute('aria-expanded','false'); document.body.classList.remove('mock-menu-lock'); };
    const delayedClose = () => { if(desktop()) closeTimer=setTimeout(close,180); };

    trigger.addEventListener('click', e => { e.preventDefault(); panel.hidden ? open() : close(); });
    root.addEventListener('mouseenter', () => { if(desktop()) open(); });
    root.addEventListener('mouseleave', delayedClose);
    panel.addEventListener('mouseenter', () => clearTimeout(closeTimer));
    panel.addEventListener('mouseleave', delayedClose);
    closeButton.addEventListener('click', close);
    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', e => { if(e.key==='Escape') close(); });
    window.addEventListener('resize', () => { if(panel.hidden) return; if(desktop()) document.body.classList.remove('mock-menu-lock'); else document.body.classList.add('mock-menu-lock'); });
})();
</script>
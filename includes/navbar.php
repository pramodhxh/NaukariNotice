<?php
$current_page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
$nnNewsIsCurrentPage = in_array($current_page, ['nn-news.php', 'nn-news-detail.php'], true);
$nnNewsLatestPublishedTimestamp = 0;

/* Cache the tiny NN News badge lookup per visitor for 5 minutes. */
$newsCacheFresh = isset($_SESSION['nn_nav_news_checked_at'], $_SESSION['nn_nav_news_latest'])
    && (time() - (int) $_SESSION['nn_nav_news_checked_at']) < 300;

if ($newsCacheFresh) {
    $nnNewsLatestPublishedTimestamp = (int) $_SESSION['nn_nav_news_latest'];
} elseif (isset($conn) && $conn instanceof mysqli) {
    try {
        $indiaTimezone = new DateTimeZone('Asia/Kolkata');
        $nowIndia = (new DateTimeImmutable('now', $indiaTimezone))->format('Y-m-d H:i:s');
        $stmt = $conn->prepare("SELECT MAX(published_at) AS latest_published_at FROM nn_news_posts WHERE publication_status='published' AND published_at IS NOT NULL AND published_at<=?");
        if ($stmt) {
            $stmt->bind_param('s', $nowIndia);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $publishedAt = trim((string) ($row['latest_published_at'] ?? ''));
            if ($publishedAt !== '') {
                $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $publishedAt, $indiaTimezone);
                $nnNewsLatestPublishedTimestamp = $date ? $date->getTimestamp() : 0;
            }
            $stmt->close();
        }
    } catch (Throwable $ignored) {}
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['nn_nav_news_checked_at'] = time();
        $_SESSION['nn_nav_news_latest'] = $nnNewsLatestPublishedTimestamp;
    }
}

$nnNewsBadgeIsRecent = $nnNewsLatestPublishedTimestamp > 0 && $nnNewsLatestPublishedTimestamp >= time() - (7 * 24 * 60 * 60);
$mockMenuActive = in_array($current_page, ['mock-tests.php', 'private-mock-tests.php', 'mock-test.php', 'public-mock-test.php', 'private-mock-test.php'], true);
$navigationItems = [
    ['href'=>'/','page'=>'index.php','label'=>'Home','icon'=>'bi-house-door-fill'],
    ['href'=>'jobs.php','label'=>'Latest Jobs','icon'=>'bi-briefcase-fill'],
    ['href'=>'results.php','label'=>'Results','icon'=>'bi-trophy-fill'],
    ['href'=>'admit-card.php','label'=>'Admit Card','icon'=>'bi-person-vcard-fill'],
    ['href'=>'answer-keys.php','label'=>'Answer Key','icon'=>'bi-key-fill'],
    ['href'=>'syllabus.php','label'=>'Syllabus','icon'=>'bi-journal-bookmark-fill'],
    ['href'=>'admissions.php','label'=>'Admissions','icon'=>'bi-mortarboard-fill'],
    ['href'=>'scholarships.php','label'=>'Scholarships','icon'=>'bi-award-fill'],
    ['href'=>'schemes.php','label'=>'Schemes','icon'=>'bi-building-fill'],
    ['href'=>'private-jobs.php','label'=>'Private Jobs','icon'=>'bi-building-check'],
    ['href'=>'tools/image-resizer','page'=>'image-resizer.php','label'=>'Image Resizer','icon'=>'bi-aspect-ratio-fill'],
    ['href'=>'nn-news','page'=>'nn-news.php','label'=>'NN News','icon'=>'bi-newspaper'],
];
function nnNavH($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
?>
<div class="top-banner"><img src="assets/images/top-banner.png" alt="NaukariNotice - Government Jobs, Results and Admit Cards" width="1200" height="50" loading="eager" decoding="async" fetchpriority="high"></div>
<nav class="main-navbar" aria-label="Main navigation">
    <div class="container"><div class="nav-inner">
        <a href="/" class="brand" aria-label="NaukariNotice home">
            <img src="assets/images/logo.png" class="navbar-logo" alt="NaukariNotice Logo" width="180" height="117" loading="eager" decoding="async">
            <span class="brand-text"><strong><span class="brand-white">Naukari</span><span class="brand-red">Notice</span></strong><small>Government Job Portal</small></span>
        </a>
        <div class="nav-menu">
            <?php foreach ($navigationItems as $item):
                $itemPage = $item['page'] ?? basename($item['href']);
                $isNews = $item['label'] === 'NN News';
                $active = $current_page === $itemPage || ($current_page === '' && $itemPage === 'index.php') || ($isNews && $nnNewsIsCurrentPage);
            ?>
                <a href="<?=nnNavH($item['href'])?>" class="nav-box<?=$active?' active-nav':''?><?=$isNews?' nn-news-nav-link':''?>" <?=$active?'aria-current="page"':''?>>
                    <i class="bi <?=nnNavH($item['icon'])?>"></i><span><?=nnNavH($item['label'])?></span>
                    <?php if ($isNews && $nnNewsBadgeIsRecent): ?><span class="nn-news-new-badge" data-latest="<?=$nnNewsLatestPublishedTimestamp?>">NEW</span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <div class="nav-box mock-mega-root<?=$mockMenuActive?' active-nav':''?>" data-mock-mega>
                <button type="button" class="mock-mega-trigger" aria-expanded="false" aria-controls="mockMegaPanel"><i class="bi bi-ui-checks-grid"></i><span>Mock Tests</span><i class="bi bi-chevron-down"></i></button>
            </div>
        </div>
    </div></div>

    <div class="mock-mega-panel" id="mockMegaPanel" hidden>
        <div class="mock-mega-shell">
            <button type="button" class="mock-mega-close" aria-label="Close mock test menu"><i class="bi bi-x-lg"></i></button>
            <div class="mock-mega-grid" id="mockMegaContent" aria-live="polite">
                <div class="mock-menu-loading"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Loading tests…</div>
            </div>
        </div>
    </div>
</nav>
<div class="mock-mega-backdrop" hidden></div>
<style>
.mock-mega-root{padding:0!important}.mock-mega-trigger{border:0;background:transparent;color:inherit;width:100%;height:100%;display:flex;align-items:center;justify-content:center;gap:4px;padding:8px 6px;font:inherit}.mock-mega-trigger>span{display:inline!important;max-width:none!important;overflow:visible!important;text-overflow:clip!important;white-space:nowrap!important}.mock-mega-trigger .bi-chevron-down{font-size:.64rem;transition:.2s;flex:0 0 auto}.mock-mega-root.menu-open .bi-chevron-down{transform:rotate(180deg)}
.mock-mega-panel{position:absolute;z-index:1300}.mock-mega-shell{position:relative;background:#0d1728;border:1px solid #a62b5b;border-radius:12px;box-shadow:0 16px 38px rgba(0,0,0,.42);overflow:hidden;color:#fff}.mock-mega-close{position:absolute;right:7px;top:7px;z-index:5;width:26px;height:26px;border:1px solid #455269;border-radius:7px;background:#121f33;color:#fff;font-size:.75rem}.mock-mega-grid{display:grid;grid-template-columns:1fr 1fr}.mock-menu-loading{grid-column:1/-1;display:flex;align-items:center;justify-content:center;gap:8px;min-height:110px;color:#cbd5e1;font-size:.78rem}.mock-mega-column{min-width:0;padding:0 11px 10px}.mock-mega-column+.mock-mega-column{border-left:1px solid #2a3549}.mock-column-title{height:42px;margin:0 -11px 8px;padding:0 13px;display:flex;align-items:center;gap:8px;border-bottom:1px solid #8b244d;color:#ffc233}.mock-private-column .mock-column-title{background:linear-gradient(135deg,#611335,#841743);color:#fff}.mock-column-title i{font-size:1rem}.mock-column-title h3{font-size:.92rem;margin:0;color:inherit}.mock-feature-link{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 9px;border-radius:8px;border:1px solid #344158;background:#151f31;color:#fff;text-decoration:none;margin-top:7px;line-height:1.15}.mock-feature-link strong{display:block;font-size:.79rem}.mock-feature-link small{display:block;color:#aeb9c9;font-size:.63rem;margin-top:2px}.mock-scroll-list{max-height:245px;overflow:auto;padding-right:2px}.mock-accordion{border:1px solid #344158;border-radius:7px;background:#131e2f;margin-bottom:4px}.mock-accordion summary{list-style:none;cursor:pointer;display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:6px;padding:7px 8px;color:#fff;font-weight:700;font-size:.73rem;line-height:1.2}.mock-accordion summary::-webkit-details-marker{display:none}.mock-accordion summary>span:first-child{display:flex;align-items:center;gap:7px;min-width:0}.mock-accordion summary>span:first-child i{color:#ff6792;font-size:.75rem}.mock-accordion[open] summary>i{transform:rotate(90deg)}.mock-count{background:#30152b;color:#fff;border-radius:999px;padding:1px 6px;font-size:.6rem}.mock-test-links{display:grid;gap:2px;padding:0 5px 5px}.mock-test-links a{display:flex;gap:6px;padding:6px 7px;border-radius:6px;text-decoration:none;color:#dbe4f1;font-size:.68rem;line-height:1.25}.mock-test-links a:hover{background:#223149;color:#fff}.mock-menu-empty{padding:10px;color:#aeb9c9;text-align:center;font-size:.72rem}.mock-mega-backdrop{position:fixed;inset:0;background:rgba(2,8,23,.58);z-index:1250}
@media(min-width:992px){.main-navbar{position:relative}.mock-mega-panel{top:calc(100% + 5px);right:max(12px,calc((100vw - 1180px)/2));left:auto;width:min(760px,calc(100vw - 24px));padding:0}.mock-mega-shell{max-height:360px}.mock-mega-close{display:none}.mock-mega-panel[hidden]{display:none!important}.mock-mega-backdrop{display:none!important}.mock-mega-panel::before{content:"";position:absolute;right:28px;top:-6px;width:12px;height:12px;background:#0d1728;border-left:1px solid #a62b5b;border-top:1px solid #a62b5b;transform:rotate(45deg)}}
@media(max-width:991px){.main-navbar{position:relative}.mock-mega-root{min-width:104px!important}.mock-mega-trigger{gap:3px!important;padding:7px 5px!important}.mock-mega-trigger>span{font-size:.78rem!important;letter-spacing:-.01em!important}.mock-mega-trigger>i:first-child{font-size:.9rem!important}.mock-mega-panel{position:absolute;left:8px;right:8px;top:calc(100% + 5px);z-index:1350;padding:0;background:transparent;max-height:62vh;overflow:auto}.mock-mega-shell{width:100%;border-radius:11px;overflow:hidden}.mock-mega-grid{grid-template-columns:1fr;gap:0}.mock-mega-column{padding:0 8px 8px}.mock-mega-column+.mock-mega-column{border-left:0;border-top:1px solid #7d2449}.mock-column-title{height:36px;margin:0 -8px 6px;padding:0 10px}.mock-column-title h3{font-size:.82rem}.mock-column-title i{font-size:.88rem}.mock-scroll-list{max-height:none;overflow:visible}.mock-accordion{margin-bottom:3px}.mock-accordion summary{padding:6px 7px;font-size:.71rem}.mock-test-links a{font-size:.68rem;padding:6px}.mock-feature-link{padding:7px 8px;margin-top:5px}.mock-feature-link strong{font-size:.73rem}.mock-feature-link small{font-size:.59rem}.mock-mega-close{right:5px;top:5px;width:24px;height:24px}.mock-mega-backdrop{display:none!important}}
</style>
<script>
(()=>{
 const badge=document.querySelector('.nn-news-new-badge[data-latest]');if(badge){const latest=Number(badge.dataset.latest||0),key='nnNewsLastSeenPublishedAt',onNews=<?=$nnNewsIsCurrentPage?'true':'false'?>;const seen=()=>{try{localStorage.setItem(key,String(latest))}catch(e){}};try{if(onNews||Number(localStorage.getItem(key)||0)>=latest)badge.hidden=true}catch(e){if(onNews)badge.hidden=true}if(onNews)seen();badge.closest('a')?.addEventListener('click',seen,{once:true});}
 const root=document.querySelector('[data-mock-mega]'),panel=document.getElementById('mockMegaPanel'),backdrop=document.querySelector('.mock-mega-backdrop'),content=document.getElementById('mockMegaContent');if(!root||!panel||!backdrop||!content)return;
 const trigger=root.querySelector('.mock-mega-trigger'),closeBtn=panel.querySelector('.mock-mega-close');let timer=null,loaded=false,loading=null;const desktop=()=>matchMedia('(min-width:992px)').matches;
 const loadMenu=()=>{if(loaded)return Promise.resolve();if(loading)return loading;loading=fetch('mock-menu-data.php',{credentials:'same-origin',headers:{'X-Requested-With':'fetch'}}).then(r=>{if(!r.ok)throw new Error('menu');return r.text()}).then(html=>{content.innerHTML=html;loaded=true}).catch(()=>{content.innerHTML='<div class="mock-menu-loading"><a href="mock-tests" style="color:#fff">Open Mock Tests</a></div>'}).finally(()=>{loading=null});return loading};
 const open=()=>{clearTimeout(timer);panel.hidden=false;root.classList.add('menu-open');trigger.setAttribute('aria-expanded','true');loadMenu()};
 const close=()=>{clearTimeout(timer);panel.hidden=true;backdrop.hidden=true;root.classList.remove('menu-open');trigger.setAttribute('aria-expanded','false')};
 const scheduleClose=()=>{if(!desktop())return;clearTimeout(timer);timer=setTimeout(()=>{if(!root.matches(':hover')&&!panel.matches(':hover'))close()},320)};
 trigger.addEventListener('click',e=>{e.preventDefault();panel.hidden?open():close()});root.addEventListener('pointerenter',()=>{if(desktop())open()});root.addEventListener('pointerleave',scheduleClose);panel.addEventListener('pointerenter',()=>clearTimeout(timer));panel.addEventListener('pointerleave',scheduleClose);closeBtn.addEventListener('click',close);document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});document.addEventListener('click',e=>{if(!panel.hidden&&!root.contains(e.target)&&!panel.contains(e.target))close()});
})();
</script>

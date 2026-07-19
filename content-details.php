<?php
include 'includes/db.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$routeType = isset($_GET['type']) ? trim((string) $_GET['type']) : '';
$preview = isset($_GET['preview']) && $_GET['preview'] === '1';

if ($preview) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $isAdminAuthenticated = !empty($_SESSION['admin_id'])
        || !empty($_SESSION['admin_logged_in']);

    if (!$isAdminAuthenticated) {
        http_response_code(403);
        exit('Administrator login required for preview.');
    }
}

if ($slug !== '') {
    $stmt = $conn->prepare("SELECT * FROM manual_contents WHERE slug=? LIMIT 1");
    $stmt->bind_param('s', $slug);
} else {
    $stmt = $conn->prepare("SELECT * FROM manual_contents WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $id);
}

$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows===0){http_response_code(404);die('Content not found.');}
$content=$result->fetch_assoc();

$allowedTypes=['admit_card','result','syllabus','answer_key','admission','scholarship','scheme','important_link'];
if(!in_array($content['content_type']??'',$allowedTypes,true)){http_response_code(404);die('Content not found.');}

if ($routeType !== '' && $routeType !== ($content['content_type'] ?? '')) {
    http_response_code(404);
    die('Content not found.');
}

if(($content['publication_status']??'')!=='published'&&!$preview){http_response_code(404);die('Content not found.');}

$contentId = (int) ($content['id'] ?? 0);

$linkStmt = $conn->prepare("SELECT * FROM manual_content_links WHERE content_id=? ORDER BY sort_order,id");
$linkStmt->bind_param('i', $contentId);
$linkStmt->execute();
$links = $linkStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$typeRoutes = [
    'result' => 'result',
    'admit_card' => 'admit-card',
    'answer_key' => 'answer-key',
    'syllabus' => 'syllabus',
    'admission' => 'admission',
    'scholarship' => 'scholarship',
    'scheme' => 'scheme',
    'important_link' => 'important-link',
];
$typeLabels = [
    'result' => 'Results',
    'admit_card' => 'Admit Cards',
    'answer_key' => 'Answer Keys',
    'syllabus' => 'Syllabus',
    'admission' => 'Admissions',
    'scholarship' => 'Scholarships',
    'scheme' => 'Government Schemes',
    'important_link' => 'Important Links',
];
$typeIndexes = [
    'result' => '/results.php',
    'admit_card' => '/admit-card.php',
    'answer_key' => '/answer-keys.php',
    'syllabus' => '/syllabus.php',
    'admission' => '/admissions.php',
    'scholarship' => '/scholarships.php',
    'scheme' => '/schemes.php',
    'important_link' => '/important-links.php',
];
$contentType = (string) $content['content_type'];
$preferredPath = $slug !== ''
    ? '/' . $typeRoutes[$contentType] . '/' . rawurlencode($slug)
    : '/content-details.php?id=' . $contentId;
$seoTitle = trim((string) ($content['seo_title'] ?? '')) ?: (string) $content['title'] . ' | NaukariNotice';
$seoDescription = trim((string) ($content['meta_description'] ?? ''))
    ?: (trim((string) ($content['short_info'] ?? '')) ?: trim((string) ($content['description'] ?? '')));
$seoCanonical = trim((string) ($content['canonical_url'] ?? '')) ?: rtrim(SITE_URL, '/') . $preferredPath;
$seoImage = !empty($content['featured_image'])
    ? rtrim(SITE_URL, '/') . '/uploads/images/manual-content/' . rawurlencode((string) $content['featured_image'])
    : null;
$seoType = 'article';
$seoRobots = $preview ? 'noindex,nofollow,noarchive' : 'index,follow';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => $typeLabels[$contentType], 'url' => rtrim(SITE_URL, '/') . $typeIndexes[$contentType]],
    ['name' => (string) $content['title'], 'url' => $seoCanonical],
];

include 'includes/header.php';
?>
<div class="site-shell">
<?php include 'includes/navbar.php'; include 'includes/breaking-news.php'; ?>
<style>
.mc-details-wrap{padding:30px 0;background:#f5f5f5}.mc-card{background:#fff;border:1px solid #ddd;border-radius:5px;overflow:hidden}
.mc-title{background:#a0003d;color:#fff;padding:12px 16px;text-align:center}.mc-title h1{margin:0;font-size:24px;line-height:1.25}.mc-body{padding:20px}
.mc-section{margin-bottom:20px;border:1px solid #e0e0e0;border-radius:4px;overflow:hidden}.mc-section h3{margin:0;background:#f2a100;color:#111;padding:10px 14px;font-size:16px;line-height:1.3}
.mc-section-content{padding:15px;line-height:1.75}.mc-lines{margin:0;padding-left:22px}
.mc-preview{background:#fff3cd;color:#664d03;padding:10px 15px;text-align:center;font-weight:700}.mc-featured{max-width:100%;height:auto;display:block;margin:0 auto 20px}

.mc-breadcrumb{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:6px;
    margin:0 0 12px;
    padding:8px 11px;
    color:#64748b;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:8px;
    font-size:12px;
    line-height:1.35;
}
.mc-breadcrumb a{
    color:#174ea6;
    font-weight:650;
    text-decoration:none;
}
.mc-breadcrumb a:hover{
    color:#b91c1c;
    text-decoration:underline;
    text-underline-offset:2px;
}
.mc-breadcrumb-separator{color:#94a3b8}
.mc-breadcrumb-current{
    min-width:0;
    color:#475569;
    overflow-wrap:anywhere;
}
@media(max-width:767px){
    .mc-title{padding:10px 12px}
    .mc-title h1{font-size:20px;line-height:1.28}
    .mc-section h3{font-size:15px}
    .mc-breadcrumb{gap:5px;padding:7px 9px;font-size:11px}
}

/* Premium Important Links */
.mc-links-section{
    border:1px solid #e5e7eb;
    border-radius:16px;
    overflow:hidden;
    background:#fff;
    box-shadow:0 10px 28px rgba(15,23,42,.08);
}
.mc-links-heading{
    margin:0;
    padding:15px 18px;
    display:flex;
    align-items:center;
    gap:11px;
    color:#111827;
    font-size:16px;
    line-height:1.3;
    font-weight:800;
    background:linear-gradient(135deg,#ffb11b 0%,#f59e0b 55%,#ffd166 100%);
    border-bottom:1px solid rgba(17,24,39,.1);
}
.mc-links-heading-icon{
    width:38px;
    height:38px;
    border-radius:50%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    color:#fbbf24;
    background:#111827;
    box-shadow:0 5px 14px rgba(17,24,39,.22);
}
.mc-links-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(210px,1fr));
    gap:10px;
    padding:12px;
    background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);
}
.mc-link-card{
    --btn-start:#be123c;
    --btn-end:#9f1239;
    min-height:46px;
    display:flex;
    align-items:center;
    gap:9px;
    padding:7px 10px;
    color:#fff !important;
    text-decoration:none !important;
    border-radius:10px;
    border:1px solid rgba(255,255,255,.25);
    background:linear-gradient(135deg,var(--btn-start),var(--btn-end));
    box-shadow:0 4px 10px rgba(15,23,42,.16);
    position:relative;
    overflow:hidden;
    transition:transform .22s ease,box-shadow .22s ease,filter .22s ease;
}
.mc-link-card::before{
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(110deg,transparent 0%,rgba(255,255,255,.18) 45%,transparent 72%);
    transform:translateX(-120%);
    transition:transform .55s ease;
}
.mc-link-card:hover{
    transform:translateY(-2px);
    box-shadow:0 7px 14px rgba(15,23,42,.22);
    filter:saturate(1.08);
}
.mc-link-card:hover::before{transform:translateX(120%)}
.mc-link-icon{
    width:32px;
    height:32px;
    flex:0 0 32px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    color:var(--btn-start);
    background:rgba(255,255,255,.96);
    font-size:15px;
    box-shadow:0 3px 7px rgba(15,23,42,.12);
    position:relative;
    z-index:1;
}
.mc-link-text{
    flex:1;
    min-width:0;
    font-size:12.5px;
    line-height:1.3;
    font-weight:700;
    position:relative;
    z-index:1;
}
.mc-link-arrow{
    font-size:14px;
    opacity:.92;
    position:relative;
    z-index:1;
    transition:transform .22s ease;
}
.mc-link-card:hover .mc-link-arrow{transform:translateX(4px)}

.mc-link-primary{--btn-start:#d4145a;--btn-end:#a60046}
.mc-link-apply{--btn-start:#12b76a;--btn-end:#039855}
.mc-link-notification{--btn-start:#3b82f6;--btn-end:#1d4ed8}
.mc-link-official{--btn-start:#8b5cf6;--btn-end:#6d28d9}
.mc-link-custom{--btn-start:#ff922b;--btn-end:#f76707}
.mc-link-server2{--btn-start:#06b6d4;--btn-end:#0e7490}
.mc-link-server3{--btn-start:#6366f1;--btn-end:#4338ca}

@media(max-width:767px){
    .mc-links-grid{grid-template-columns:1fr;gap:8px;padding:10px}
    .mc-link-card{min-height:44px;padding:6px 9px}
    .mc-link-icon{width:30px;height:30px;flex-basis:30px;font-size:14px}
    .mc-link-text{font-size:12px;line-height:1.25}
    .mc-links-heading{font-size:15px}
}
</style>
<section class="mc-details-wrap"><div class="container">
<nav class="mc-breadcrumb" aria-label="Breadcrumb">
    <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">Home</a>
    <span class="mc-breadcrumb-separator" aria-hidden="true">›</span>
    <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . $typeIndexes[$contentType], ENT_QUOTES, 'UTF-8'); ?>">
        <?php echo htmlspecialchars($typeLabels[$contentType], ENT_QUOTES, 'UTF-8'); ?>
    </a>
    <span class="mc-breadcrumb-separator" aria-hidden="true">›</span>
    <span class="mc-breadcrumb-current" aria-current="page">
        <?php echo htmlspecialchars((string) $content['title'], ENT_QUOTES, 'UTF-8'); ?>
    </span>
</nav>
<div class="mc-card">
<?php if($preview&&($content['publication_status']??'')!=='published'):?><div class="mc-preview">Draft preview — not publicly published.</div><?php endif;?>
<div class="mc-title"><h1><?php echo htmlspecialchars($content['title']);?></h1><?php if(!empty($content['department'])):?><div style="margin-top:6px;"><?php echo htmlspecialchars($content['department']);?></div><?php endif;?></div>
<div class="mc-body">
<?php if(!empty($content['featured_image'])):?><img class="mc-featured" src="uploads/images/manual-content/<?php echo rawurlencode($content['featured_image']);?>" alt="<?php echo htmlspecialchars($content['title']);?>"><?php endif;?>

<?php
function cdLines(string $text):void{$lines=array_values(array_filter(array_map('trim',preg_split('/\r\n|\r|\n/',trim($text))),fn($v)=>$v!==''));if(!$lines)return;echo'<ul class="mc-lines">';foreach($lines as $line)echo'<li>'.htmlspecialchars($line).'</li>';echo'</ul>';}
function cdSection(string $heading,string $content,bool $lines=true):void{if(trim($content)==='')return;echo'<div class="mc-section"><h3>'.htmlspecialchars($heading).'</h3><div class="mc-section-content">';$lines?cdLines($content):print(nl2br(htmlspecialchars($content)));echo'</div></div>';}
cdSection('Short Information',(string)($content['short_info']??''),false);
cdSection((string)($content['important_dates_heading']?:'Important Dates'),(string)($content['important_dates_content']??''));
cdSection((string)($content['application_fee_heading']?:'Application Fee'),(string)($content['application_fee']??''));
cdSection((string)($content['age_eligibility_heading']?:'Age Limit & Eligibility'),(string)($content['age_limit']??''));

$vacancyJson=trim((string)($content['vacancy_details']??''));$showVacancy=false;
if($vacancyJson!==''){$vd=json_decode($vacancyJson,true);if(is_array($vd)&&is_array($vd['rows']??null)){foreach($vd['rows'] as $vr){foreach(($vr['cells']??[]) as $vc){if(!empty($vc['hidden']))continue;if(trim((string)($vc['text']??''))!==''||trim((string)($vc['link']??''))!==''){$showVacancy=true;break 2;}}}}}
?>
<?php if($showVacancy):?><div class="mc-section"><h3><?php echo htmlspecialchars($content['vacancy_heading']?:'Vacancy Details');?></h3><div class="mc-section-content"><div id="publicVacancyTable" data-vacancy="<?php echo htmlspecialchars($vacancyJson,ENT_QUOTES);?>"></div></div></div><?php endif;?>

<?php $sections=json_decode((string)($content['custom_sections']??'[]'),true);if(is_array($sections)):foreach($sections as $section):if(empty($section['heading'])&&empty($section['content']))continue;?>
<div class="mc-section"><h3><?php echo htmlspecialchars($section['heading']??'Additional Information');?></h3><div class="mc-section-content" style="color:<?php echo htmlspecialchars($section['color']??'#212529');?>;<?php echo !empty($section['underline'])?'text-decoration:underline;':'';?>">
<?php $type=$section['type']??'bullet';if($type==='text')echo nl2br(htmlspecialchars($section['content']??''));else{$tag=$type==='numbered'?'ol':'ul';echo'<'.$tag.' class="mc-lines">';foreach(preg_split('/\r\n|\r|\n/',trim((string)($section['content']??''))) as $line){$line=trim($line);if($line!=='')echo'<li>'.htmlspecialchars($line).'</li>';}echo'</'.$tag.'>';}?>
</div></div>
<?php endforeach;endif;?>

<?php cdSection((string)($content['how_to_apply_heading']?:'How to Apply'),(string)($content['how_to_apply']??''));cdSection('Description',(string)($content['description']??''),false);?>

<?php
$isResult=($content['content_type']??'')==='result';
$hasButtons=!empty($content['download_link'])||!empty($content['result_link_2'])||!empty($content['result_link_3'])||!empty($content['apply_link'])||!empty($content['notification_link'])||!empty($content['notification_pdf'])||!empty($content['official_website'])||!empty($links);
?>
<?php if($hasButtons):?>
<div class="mc-links-section">
    <h3 class="mc-links-heading">
        <span class="mc-links-heading-icon"><i class="bi bi-link-45deg"></i></span>
        Important Links
    </h3>

    <div class="mc-links-grid">

        <?php if(!empty($content['download_link'])):?>
            <a class="mc-link-card mc-link-primary"
               href="<?php echo htmlspecialchars($content['download_link']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-eye-fill"></i></span>
                <span class="mc-link-text">
                    <?php echo htmlspecialchars($isResult?'Result Server 1':($content['download_button_text']?:'View Details'));?>
                </span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php if($isResult&&!empty($content['result_link_2'])):?>
            <a class="mc-link-card mc-link-server2"
               href="<?php echo htmlspecialchars($content['result_link_2']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-cloud-arrow-down-fill"></i></span>
                <span class="mc-link-text">Result Server 2</span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php if($isResult&&!empty($content['result_link_3'])):?>
            <a class="mc-link-card mc-link-server3"
               href="<?php echo htmlspecialchars($content['result_link_3']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-cloud-arrow-down-fill"></i></span>
                <span class="mc-link-text">Result Server 3</span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php if(!empty($content['apply_link'])):?>
            <a class="mc-link-card mc-link-apply"
               href="<?php echo htmlspecialchars($content['apply_link']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-pencil-square"></i></span>
                <span class="mc-link-text">Apply Online</span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php if(!empty($content['notification_link'])):?>
            <a class="mc-link-card mc-link-notification"
               href="<?php echo htmlspecialchars($content['notification_link']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-file-earmark-arrow-down-fill"></i></span>
                <span class="mc-link-text">Download Notification</span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php if(!empty($content['notification_pdf'])):?>
            <a class="mc-link-card mc-link-notification"
               href="uploads/pdf/<?php echo rawurlencode($content['notification_pdf']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-file-earmark-pdf-fill"></i></span>
                <span class="mc-link-text">Notification PDF</span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php if(!empty($content['official_website'])):?>
            <a class="mc-link-card mc-link-official"
               href="<?php echo htmlspecialchars($content['official_website']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-globe2"></i></span>
                <span class="mc-link-text">Official Website</span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endif;?>

        <?php foreach($links as $link):?>
            <a class="mc-link-card mc-link-custom"
               href="<?php echo htmlspecialchars($link['link_url']);?>"
               target="_blank"
               rel="noopener">
                <span class="mc-link-icon"><i class="bi bi-box-arrow-up-right"></i></span>
                <span class="mc-link-text">
                    <?php echo htmlspecialchars($link['link_text']?:$link['link_title']);?>
                </span>
                <span class="mc-link-arrow"><i class="bi bi-chevron-right"></i></span>
            </a>
        <?php endforeach;?>

    </div>
</div>
<?php endif;?>
</div></div></div></section>

<script>
(function(){const host=document.getElementById('publicVacancyTable');if(!host)return;let data;try{data=JSON.parse(host.dataset.vacancy||'')}catch(e){return}if(!data||!Array.isArray(data.rows))return;const table=document.createElement('table');table.className='table table-bordered table-responsive';const tbody=document.createElement('tbody');data.rows.forEach(row=>{const tr=document.createElement('tr');(row.cells||[]).forEach(cell=>{if(cell.hidden)return;const td=document.createElement(cell.type==='header'?'th':'td');td.rowSpan=cell.rowspan||1;td.colSpan=cell.colspan||1;td.style.textAlign=cell.align||'left';if(cell.bold)td.style.fontWeight='700';const text=String(cell.text||'');if(cell.link){const a=document.createElement('a');a.href=cell.link;a.target=cell.target||'_blank';a.textContent=text;td.appendChild(a)}else td.textContent=text;tr.appendChild(td)});tbody.appendChild(tr)});table.appendChild(tbody);host.appendChild(table)})();
</script>
<?php include 'includes/footer.php';?></div>

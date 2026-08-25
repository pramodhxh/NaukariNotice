<?php
include 'includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$routeType = isset($_GET['type']) ? trim((string) $_GET['type']) : '';
$preview = isset($_GET['preview']) && $_GET['preview'] === '1';

if ($preview) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $isAdminAuthenticated = !empty($_SESSION['admin_id']) || !empty($_SESSION['admin_logged_in']);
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

/* Resolve the stable content-{id} fallback only after a real slug lookup misses. */
if ($result->num_rows === 0
    && $slug !== ''
    && preg_match('/^content-([1-9][0-9]*)$/', $slug, $syntheticSlugMatch)) {
    $syntheticId = (int) $syntheticSlugMatch[1];
    $stmt = $conn->prepare("SELECT * FROM manual_contents WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $syntheticId);
    $stmt->execute();
    $result = $stmt->get_result();
}

if ($result->num_rows === 0) {
    http_response_code(404);
    die('Content not found.');
}
$content = $result->fetch_assoc();

$allowedTypes = ['admit_card','result','syllabus','answer_key','admission','scholarship','scheme','important_link'];
if (!in_array($content['content_type'] ?? '', $allowedTypes, true)) {
    http_response_code(404);
    die('Content not found.');
}
if ($routeType !== '' && $routeType !== ($content['content_type'] ?? '')) {
    http_response_code(404);
    die('Content not found.');
}
if (($content['publication_status'] ?? '') !== 'published' && !$preview) {
    http_response_code(404);
    die('Content not found.');
}

$typeRoutes = [
    'result' => 'result', 'admit_card' => 'admit-card', 'answer_key' => 'answer-key',
    'syllabus' => 'syllabus', 'admission' => 'admission', 'scholarship' => 'scholarship',
    'scheme' => 'scheme', 'important_link' => 'important-link',
];

$contentType = (string) ($content['content_type'] ?? '');
$generatedCanonical = contentPublicUrl($content, $contentType);
$requestPath = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
$canonicalPath = rawurldecode((string) parse_url($generatedCanonical, PHP_URL_PATH));
$isLegacyContentEntry = (bool) preg_match('~/content-details\.php$~i', $requestPath);
$isFriendlyContentEntry = isset($typeRoutes[$contentType])
    && (bool) preg_match('~/' . preg_quote($typeRoutes[$contentType], '~') . '/[^/]+/?$~i', $requestPath);
$friendlyPathMismatch = $isFriendlyContentEntry
    && rtrim($requestPath, '/') !== rtrim($canonicalPath, '/');
$hasPublicQueryString = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)) !== '';

if (!$preview
    && !headers_sent()
    && ($slug === '' || $isLegacyContentEntry || $friendlyPathMismatch || $hasPublicQueryString)) {
    header('Location: ' . $generatedCanonical, true, 301);
    exit;
}

$contentId = (int) ($content['id'] ?? 0);
$linkStmt = $conn->prepare("SELECT * FROM manual_content_links WHERE content_id=? ORDER BY sort_order,id");
$linkStmt->bind_param('i', $contentId);
$linkStmt->execute();
$links = $linkStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$relatedContents = [];
$relatedStmt = $conn->prepare(
    "SELECT id, title, slug, content_type
     FROM manual_contents
     WHERE content_type = ?
       AND publication_status = 'published'
       AND id <> ?
     ORDER BY COALESCE(updated_at, published_at, created_at) DESC, id DESC
     LIMIT 6"
);
if ($relatedStmt) {
    $relatedStmt->bind_param('si', $contentType, $contentId);
    $relatedStmt->execute();
    $relatedResult = $relatedStmt->get_result();
    while ($relatedResult && $relatedRow = $relatedResult->fetch_assoc()) {
        $relatedContents[] = $relatedRow;
    }
    $relatedStmt->close();
}

$typeLabels = [
    'result' => 'Results', 'admit_card' => 'Admit Cards', 'answer_key' => 'Answer Keys',
    'syllabus' => 'Syllabus', 'admission' => 'Admissions', 'scholarship' => 'Scholarships',
    'scheme' => 'Government Schemes', 'important_link' => 'Important Links',
];
$typeIndexes = [
    'result' => '/results.php', 'admit_card' => '/admit-card.php', 'answer_key' => '/answer-keys.php',
    'syllabus' => '/syllabus.php', 'admission' => '/admissions.php', 'scholarship' => '/scholarships.php',
    'scheme' => '/schemes.php', 'important_link' => '/important-links.php',
];
$seoTitle = trim((string) ($content['seo_title'] ?? '')) ?: (string) $content['title'] . ' | NaukariNotice';
$seoDescription = trim((string) ($content['meta_description'] ?? ''))
    ?: (trim((string) ($content['short_info'] ?? '')) ?: trim((string) ($content['description'] ?? '')));
$seoCanonical = $generatedCanonical;
$seoImage = !empty($content['featured_image'])
    ? rtrim(SITE_URL, '/') . '/uploads/images/manual-content/' . rawurlencode((string) $content['featured_image']) : null;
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
.mc-rich-content{overflow-x:auto}.mc-rich-content p{margin:0 0 10px}.mc-rich-content ul,.mc-rich-content ol{margin:0 0 12px;padding-left:24px}.mc-rich-content table{width:100%;border-collapse:collapse;margin:8px 0 14px;background:#fff}.mc-rich-content th,.mc-rich-content td{border:1px solid #ced4da;padding:8px 10px;text-align:left;vertical-align:top}.mc-rich-content th{font-weight:700;color:#ffffff !important;background:#0b3157 !important;border-color:#0b3157 !important;text-align:center;vertical-align:middle}.mc-rich-content a{color:#0645ad;text-decoration:underline}.mc-rich-content a:hover{color:#b00020}
.mc-preview{background:#fff3cd;color:#664d03;padding:10px 15px;text-align:center;font-weight:700}.mc-featured{max-width:100%;height:auto;display:block;margin:0 auto 20px}
.mc-breadcrumb{display:flex;align-items:center;flex-wrap:wrap;gap:6px;margin:0 0 12px;padding:8px 11px;color:#64748b;background:#fff;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;line-height:1.35}
.mc-breadcrumb a{color:#174ea6;font-weight:650;text-decoration:none}.mc-breadcrumb a:hover{color:#b91c1c;text-decoration:underline;text-underline-offset:2px}.mc-breadcrumb-separator{color:#94a3b8}.mc-breadcrumb-current{min-width:0;color:#475569;overflow-wrap:anywhere}
.mc-links-title{background:#a0003d;color:#fff;padding:7px 10px;margin-top:18px;font-size:17px;line-height:1.35;font-weight:700;text-align:center}
.mc-important-links{margin-bottom:0}.mc-important-links td{vertical-align:middle}.mc-important-links .link-label{width:52%;font-weight:700;text-align:left}.mc-important-links .link-action{text-align:center}
.mc-important-links .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-width:145px;min-height:34px;margin:2px;padding:7px 12px;border:0;border-radius:7px;font-size:14px;line-height:1.2;font-weight:800;box-shadow:0 3px 8px rgba(0,0,0,.14);transition:transform .16s ease,box-shadow .16s ease,filter .16s ease}
.mc-important-links .btn:hover{transform:translateY(-1px);box-shadow:0 5px 12px rgba(0,0,0,.18);filter:brightness(1.03)}.mc-important-links .btn:active{transform:translateY(0);box-shadow:0 2px 5px rgba(0,0,0,.14)}.mc-important-links .btn-success{background:linear-gradient(135deg,#198754,#20a36a)}.mc-important-links .btn-primary{background:linear-gradient(135deg,#0d6efd,#2f80ff)}.mc-important-links .btn-danger{background:linear-gradient(135deg,#dc3545,#ef4d5b)}.mc-important-links .btn-warning{background:linear-gradient(135deg,#ffc107,#ffb300);color:#111!important}.mc-important-links .btn-info{background:linear-gradient(135deg,#0dcaf0,#39d3f2);color:#082f36!important}.mc-important-links .btn-dark{background:linear-gradient(135deg,#212529,#3b4147)}
.mc-related{margin-top:22px;padding:16px 18px;border:1px solid #d9e2ec;border-radius:8px;background:#f8fafc}.mc-related h2{margin:0 0 10px;font-size:18px;color:#172033}.mc-related ul{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 24px;margin:0;padding-left:20px}.mc-related a{color:#174ea6;font-weight:650;text-decoration:none}.mc-related a:hover{text-decoration:underline;text-underline-offset:2px}
@media(max-width:767px){.mc-title{padding:10px 12px}.mc-title h1{font-size:20px;line-height:1.28}.mc-section h3{font-size:15px}.mc-breadcrumb{gap:5px;padding:7px 9px;font-size:11px}}
@media(max-width:575.98px){.mc-important-links td{padding:8px}.mc-important-links .link-label{width:42%;font-size:13px;line-height:1.3}.mc-important-links .link-action{width:58%}.mc-important-links .btn{width:100%;min-width:0;min-height:32px;margin:0;padding:6px 8px;border-radius:6px;font-size:13px}.mc-related ul{grid-template-columns:1fr}}
</style>
<section class="mc-details-wrap"><div class="container">
<nav class="mc-breadcrumb" aria-label="Breadcrumb">
    <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>">Home</a>
    <span class="mc-breadcrumb-separator" aria-hidden="true">›</span>
    <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . $typeIndexes[$contentType], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($typeLabels[$contentType], ENT_QUOTES, 'UTF-8'); ?></a>
    <span class="mc-breadcrumb-separator" aria-hidden="true">›</span>
    <span class="mc-breadcrumb-current" aria-current="page"><?php echo htmlspecialchars((string) $content['title'], ENT_QUOTES, 'UTF-8'); ?></span>
</nav>
<div class="mc-card">
<?php if ($preview && ($content['publication_status'] ?? '') !== 'published'): ?><div class="mc-preview">Draft preview — not publicly published.</div><?php endif; ?>
<div class="mc-title"><h1><?php echo htmlspecialchars($content['title']); ?></h1><?php if (!empty($content['department'])): ?><div style="margin-top:6px;"><?php echo htmlspecialchars($content['department']); ?></div><?php endif; ?></div>
<div class="mc-body">
<?php if (!empty($content['featured_image'])): ?><img class="mc-featured" src="uploads/images/manual-content/<?php echo rawurlencode($content['featured_image']); ?>" alt="<?php echo htmlspecialchars($content['title']); ?>"><?php endif; ?>
<?php
function cdLines(string $text): void {
    $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', trim($text))), fn($v) => $v !== ''));
    if (!$lines) return;
    echo '<ul class="mc-lines">';
    foreach ($lines as $line) echo '<li>' . htmlspecialchars($line) . '</li>';
    echo '</ul>';
}

function cdLooksLikeHtml(string $text): bool {
    return (bool) preg_match('/<\/?(?:p|br|strong|b|em|i|u|ul|ol|li|table|thead|tbody|tfoot|tr|th|td|a|h[1-6]|div|span)\b/i', $text);
}

function cdRichHtml(string $html): void {
    $html = trim($html);
    if ($html === '') return;

    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><table><thead><tbody><tfoot><tr><th><td><a><h4><h5><h6><div><span>';
    $html = strip_tags($html, $allowed);
    $html = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    $html = preg_replace('/\s+style\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    $html = preg_replace_callback('/\s+href\s*=\s*("|\')([^"\']*)\1/i', function ($m) {
        $url = trim($m[2]);
        if (preg_match('/^(?:https?:|mailto:|tel:|\/|#)/i', $url) && !preg_match('/^javascript:/i', $url)) {
            return ' href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"';
        }
        return ' href="#"';
    }, $html);
    echo '<div class="mc-rich-content">' . $html . '</div>';
}

function cdSection(string $heading, string $content, bool $lines = true): void {
    if (trim($content) === '') return;
    echo '<div class="mc-section"><h3>' . htmlspecialchars($heading) . '</h3><div class="mc-section-content">';
    if (cdLooksLikeHtml($content)) cdRichHtml($content);
    elseif ($lines) cdLines($content);
    else print(nl2br(htmlspecialchars($content)));
    echo '</div></div>';
}

function cdLinkRow(string $label, string $url, string $buttonText, string $buttonClass, string $icon): void {
    if (trim($url) === '') return;
    echo '<tr><td class="link-label">' . htmlspecialchars($label) . '</td><td class="link-action"><a class="btn ' . htmlspecialchars($buttonClass) . '" href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener noreferrer"><i class="bi ' . htmlspecialchars($icon) . '"></i>' . htmlspecialchars($buttonText) . '</a></td></tr>';
}

cdSection('Short Information', (string) ($content['short_info'] ?? ''), false);
cdSection((string) ($content['important_dates_heading'] ?: 'Important Dates'), (string) ($content['important_dates_content'] ?? ''));
cdSection((string) ($content['application_fee_heading'] ?: 'Application Fee'), (string) ($content['application_fee'] ?? ''));
cdSection((string) ($content['age_eligibility_heading'] ?: 'Age Limit & Eligibility'), (string) ($content['age_limit'] ?? ''));
$vacancyJson = trim((string) ($content['vacancy_details'] ?? ''));
$showVacancy = false;
if ($vacancyJson !== '') {
    $vd = json_decode($vacancyJson, true);
    if (is_array($vd) && is_array($vd['rows'] ?? null)) {
        foreach ($vd['rows'] as $vr) {
            foreach (($vr['cells'] ?? []) as $vc) {
                if (!empty($vc['hidden'])) continue;
                if (trim((string) ($vc['text'] ?? '')) !== '' || trim((string) ($vc['link'] ?? '')) !== '') {
                    $showVacancy = true;
                    break 2;
                }
            }
        }
    }
}
?>
<?php if ($showVacancy): ?><div class="mc-section"><h3><?php echo htmlspecialchars($content['vacancy_heading'] ?: 'Vacancy Details'); ?></h3><div class="mc-section-content"><div id="publicVacancyTable" data-vacancy="<?php echo htmlspecialchars($vacancyJson, ENT_QUOTES); ?>"></div></div></div><?php endif; ?>
<?php $sections = json_decode((string) ($content['custom_sections'] ?? '[]'), true); if (is_array($sections)): foreach ($sections as $section): if (empty($section['heading']) && empty($section['content'])) continue; ?>
<div class="mc-section"><h3><?php echo htmlspecialchars($section['heading'] ?? 'Additional Information'); ?></h3><div class="mc-section-content" style="color:<?php echo htmlspecialchars($section['color'] ?? '#212529'); ?>;<?php echo !empty($section['underline']) ? 'text-decoration:underline;' : ''; ?>">
<?php
$type = $section['type'] ?? 'bullet';
$sectionContent = (string) ($section['content'] ?? '');
if (cdLooksLikeHtml($sectionContent)) {
    cdRichHtml($sectionContent);
} elseif ($type === 'text') {
    echo nl2br(htmlspecialchars($sectionContent));
} else {
    $tag = $type === 'numbered' ? 'ol' : 'ul';
    echo '<' . $tag . ' class="mc-lines">';
    foreach (preg_split('/\r\n|\r|\n/', trim($sectionContent)) as $line) {
        $line = trim($line);
        if ($line !== '') echo '<li>' . htmlspecialchars($line) . '</li>';
    }
    echo '</' . $tag . '>';
}
?>
</div></div>
<?php endforeach; endif; ?>
<?php cdSection((string) ($content['how_to_apply_heading'] ?: 'How to Apply'), (string) ($content['how_to_apply'] ?? '')); cdSection('Description', (string) ($content['description'] ?? ''), false); ?>
<?php
$isResult = ($content['content_type'] ?? '') === 'result';
$hasButtons = !empty($content['download_link']) || !empty($content['result_link_2']) || !empty($content['result_link_3']) || !empty($content['apply_link']) || !empty($content['notification_link']) || !empty($content['notification_pdf']) || !empty($content['official_website']) || !empty($links);
?>
<?php if ($hasButtons): ?>
<h3 class="mc-links-title">Important Links</h3>
<div class="table-responsive"><table class="table table-bordered mc-important-links"><tbody>
<?php
if (!empty($content['download_link'])) {
    $primaryLabel = $isResult ? 'Result Server 1' : ($content['download_button_text'] ?: 'View Details');
    cdLinkRow($primaryLabel, (string) $content['download_link'], $primaryLabel, 'btn-danger', $isResult ? 'bi-download' : 'bi-eye-fill');
}
if ($isResult && !empty($content['result_link_2'])) cdLinkRow('Result Server 2', (string) $content['result_link_2'], 'Download', 'btn-info', 'bi-cloud-arrow-down-fill');
if ($isResult && !empty($content['result_link_3'])) cdLinkRow('Result Server 3', (string) $content['result_link_3'], 'Download', 'btn-dark', 'bi-cloud-arrow-down-fill');
if (!empty($content['apply_link'])) cdLinkRow('Apply Online', (string) $content['apply_link'], 'Apply Online', 'btn-success', 'bi-pencil-square');
if (!empty($content['notification_link'])) cdLinkRow('Download Notification', (string) $content['notification_link'], 'Download', 'btn-primary', 'bi-file-earmark-arrow-down-fill');
if (!empty($content['notification_pdf'])) cdLinkRow('Notification PDF', 'uploads/pdf/' . rawurlencode((string) $content['notification_pdf']), 'Download PDF', 'btn-primary', 'bi-file-earmark-pdf-fill');
if (!empty($content['official_website'])) cdLinkRow('Official Website', (string) $content['official_website'], 'Visit Website', 'btn-warning', 'bi-globe2');
foreach ($links as $link) {
    $customLabel = (string) ($link['link_text'] ?: $link['link_title']);
    cdLinkRow($customLabel, (string) $link['link_url'], 'Open Link', 'btn-dark', 'bi-box-arrow-up-right');
}
?>
</tbody></table></div>
<?php endif; ?>
<?php if ($relatedContents !== []): ?>
<section class="mc-related" aria-labelledby="relatedContentTitle">
    <h2 id="relatedContentTitle">Related <?php echo htmlspecialchars($typeLabels[$contentType], ENT_QUOTES, 'UTF-8'); ?></h2>
    <ul>
        <?php foreach ($relatedContents as $relatedContent): ?>
        <li>
            <a href="<?php echo htmlspecialchars(contentPublicUrl($relatedContent, $contentType), ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars((string) $relatedContent['title'], ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
</div></div></div></section>
<script>
(function(){const host=document.getElementById('publicVacancyTable');if(!host)return;let data;try{data=JSON.parse(host.dataset.vacancy||'')}catch(e){return}if(!data||!Array.isArray(data.rows))return;const table=document.createElement('table');table.className='table table-bordered table-responsive';const tbody=document.createElement('tbody');data.rows.forEach(row=>{const tr=document.createElement('tr');(row.cells||[]).forEach(cell=>{if(cell.hidden)return;const td=document.createElement(cell.type==='header'?'th':'td');td.rowSpan=cell.rowspan||1;td.colSpan=cell.colspan||1;td.style.textAlign=cell.align||'left';if(cell.bold)td.style.fontWeight='700';const text=String(cell.text||'');if(cell.link){const a=document.createElement('a');a.href=cell.link;a.target=cell.target||'_blank';a.textContent=text;td.appendChild(a)}else td.textContent=text;tr.appendChild(td)});tbody.appendChild(tr)});table.appendChild(tbody);host.appendChild(table)})();
</script>
<?php include 'includes/footer.php'; ?></div>

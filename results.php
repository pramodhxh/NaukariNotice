<?php
include 'includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

$rawPage = isset($_GET['page']) && is_scalar($_GET['page']) ? trim((string) $_GET['page']) : '';
$page = max(1, (int) ($rawPage !== '' ? $rawPage : 1));
$limit = 20;
$totalQuery = $conn->query("
SELECT
(SELECT COUNT(*) FROM manual_contents WHERE content_type='result' AND publication_status='published')
+
(SELECT COUNT(*) FROM results r WHERE NOT EXISTS(SELECT 1 FROM manual_contents mc WHERE mc.content_type='result' AND mc.legacy_id=r.id))
+
(SELECT COUNT(*) FROM jobs j WHERE j.publication_status='published' AND j.deleted_at IS NULL AND (COALESCE(j.result_link_1,'')<>'' OR COALESCE(j.result_link_2,'')<>'' OR COALESCE(j.result_link_3,'')<>'' OR COALESCE(j.result_pdf,'')<>'')) total");
$total = (int) (($totalQuery ? $totalQuery->fetch_assoc()['total'] : 0) ?? 0);
$pages = max(1, (int) ceil($total / $limit));

$normalizedPage = min($page, $pages);
$normalizedPageUrl = publicPageUrl('/results.php', $normalizedPage);
$pageNeedsRedirect = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)
    !== (string) parse_url($normalizedPageUrl, PHP_URL_QUERY);
if ($pageNeedsRedirect) {
    header('Location: ' . $normalizedPageUrl, true, 301);
    exit;
}
$page = $normalizedPage;

$seoTitle = $page > 1
    ? 'Latest Government Exam Results – Page ' . $page . ' | NaukariNotice'
    : 'Latest Government Exam Results 2026 | NaukariNotice';
$seoDescription = 'Check the latest government exam results, merit lists, scorecards and result download links from official recruiting organisations.';
$seoCanonical = publicPageUrl('/results.php', $page);
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Latest Government Exam Results', 'url' => $seoCanonical],
];

include 'includes/header.php';
?>
<div class="site-shell">
<?php include 'includes/navbar.php'; include 'includes/breaking-news.php';

$offset = ($page - 1) * $limit;

$stmt=$conn->prepare("
(
SELECT mc.id,
CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci title,
CONVERT(mc.department USING utf8mb4) COLLATE utf8mb4_unicode_ci department,
CONVERT(COALESCE(mc.published_at,mc.created_at) USING utf8mb4) COLLATE utf8mb4_unicode_ci display_date,
COALESCE(UNIX_TIMESTAMP(mc.updated_at),UNIX_TIMESTAMP(mc.published_at),UNIX_TIMESTAMP(mc.created_at),0) sort_key,
CONVERT(
    CASE
        WHEN mc.slug IS NOT NULL AND mc.slug <> ''
        THEN CONCAT('result/', mc.slug)
        ELSE CONCAT('result/content-', mc.id)
    END
    USING utf8mb4
) COLLATE utf8mb4_unicode_ci final_link,
CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci source_type
FROM manual_contents mc WHERE mc.content_type='result' AND mc.publication_status='published'
)
UNION ALL
(
SELECT r.id,
CONVERT(r.title USING utf8mb4) COLLATE utf8mb4_unicode_ci,
CONVERT(r.department USING utf8mb4) COLLATE utf8mb4_unicode_ci,
CONVERT(r.created_at USING utf8mb4) COLLATE utf8mb4_unicode_ci,
COALESCE(UNIX_TIMESTAMP(r.created_at),0),
CONVERT(COALESCE(NULLIF(r.result_link,''),r.pdf) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
CONVERT('legacy' USING utf8mb4) COLLATE utf8mb4_unicode_ci
FROM results r WHERE NOT EXISTS(SELECT 1 FROM manual_contents mc WHERE mc.content_type='result' AND mc.legacy_id=r.id)
)
UNION ALL
(
SELECT j.id,
CONVERT(COALESCE(NULLIF(j.result_title,''),CONCAT(j.title,' Result Declared')) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
CONVERT(j.department USING utf8mb4) COLLATE utf8mb4_unicode_ci,
CONVERT(j.post_update USING utf8mb4) COLLATE utf8mb4_unicode_ci,
COALESCE(UNIX_TIMESTAMP(j.result_updated_at),UNIX_TIMESTAMP(j.updated_at),0),
CONVERT(CONCAT('job/',COALESCE(NULLIF(j.slug,''),CONCAT('job-',j.id)),'#important-links-result') USING utf8mb4) COLLATE utf8mb4_unicode_ci,
CONVERT('job' USING utf8mb4) COLLATE utf8mb4_unicode_ci
FROM jobs j WHERE j.publication_status='published' AND j.deleted_at IS NULL
AND (COALESCE(j.result_link_1,'')<>'' OR COALESCE(j.result_link_2,'')<>'' OR COALESCE(j.result_link_3,'')<>'' OR COALESCE(j.result_pdf,'')<>'')
)
ORDER BY sort_key DESC LIMIT ? OFFSET ?");
$stmt->bind_param('ii',$limit,$offset);$stmt->execute();$result=$stmt->get_result();
?>
<section style="padding:30px 0;background:#f5f5f5;"><div class="container"><div style="background:#fff;border:2px solid #f2a100;border-radius:3px;overflow:hidden">
<h1 style="background:#a0003d;color:#fff;text-align:center;font-size:26px;font-weight:700;padding:10px;margin:0">Latest Government Exam Results</h1>
<ul style="padding:20px 30px;margin:0">
<?php if($result&&$result->num_rows>0):while($row=$result->fetch_assoc()):?>
<li style="margin-bottom:18px;line-height:1.6">
<a href="<?php echo htmlspecialchars($row['final_link']?:'#');?>" <?php echo $row['source_type']==='legacy'?'target="_blank" rel="noopener"':'';?> class="box-link"><?php echo htmlspecialchars($row['title']);?></a><br>
<?php
$resultMeta=[];
if(!empty($row['department']))$resultMeta[]=htmlspecialchars($row['department']);
if(!empty($row['display_date'])&&strtotime($row['display_date'])!==false)$resultMeta[]='Published: '.date('d M Y',strtotime($row['display_date']));
?>
<?php if($resultMeta!==[]):?><small style="color:#555"><?php echo implode(' | ',$resultMeta);?></small><?php endif;?>
</li>
<?php endwhile;else:?><li>No Results Available.</li><?php endif;?>
</ul>
<?php if($pages>1):?><div style="text-align:center;padding:15px;border-top:1px solid #ddd;background:#fafafa">
<?php if($page>1):?><a href="<?php echo htmlspecialchars(publicPageUrl('/results.php', $page-1), ENT_QUOTES, 'UTF-8');?>" style="padding:8px 12px;margin:3px;background:#a0003d;color:#fff;text-decoration:none;border-radius:3px">Prev</a><?php endif;?>
<?php for($i=1;$i<=$pages;$i++):?><a href="<?php echo htmlspecialchars(publicPageUrl('/results.php', $i), ENT_QUOTES, 'UTF-8');?>" style="padding:8px 12px;margin:3px;text-decoration:none;border-radius:3px;<?php echo $i===$page?'background:#f2a100;color:#000;font-weight:bold':'background:#eee;color:#000';?>"><?php echo $i;?></a><?php endfor;?>
<?php if($page<$pages):?><a href="<?php echo htmlspecialchars(publicPageUrl('/results.php', $page+1), ENT_QUOTES, 'UTF-8');?>" style="padding:8px 12px;margin:3px;background:#a0003d;color:#fff;text-decoration:none;border-radius:3px">Next</a><?php endif;?>
</div><?php endif;?>
<?php include 'includes/footer.php';?></div></div></section></div>

<?php
include 'includes/db.php';
require_once 'includes/url-helper.php';
require_once 'includes/job-type.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$pageTitle = 'Latest Private Jobs | Naukari Notice';
$seoTitle = $page > 1
    ? 'Latest Private Jobs – Page ' . $page . ' | NaukariNotice'
    : $pageTitle;
$seoDescription = 'Browse the latest private-sector job openings, company vacancies, eligibility details, application deadlines and apply-online links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/private-jobs.php' . ($page > 1 ? '?page=' . $page : '');
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Private Jobs', 'url' => $seoCanonical],
];

include 'includes/header.php';
?>
<div class="site-shell">
<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';

$limit = 20;
$offset = ($page - 1) * $limit;
$typeCondition = jobTypeSqlCondition($conn, 'jobs', 'private');

$totalQuery = $conn->query("
    SELECT COUNT(*) AS total
    FROM jobs
    WHERE publication_status = 'published'
      AND deleted_at IS NULL
      AND {$typeCondition}
");
$totalRow = $totalQuery ? $totalQuery->fetch_assoc() : ['total' => 0];
$totalRecords = (int) ($totalRow['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalRecords / $limit));

$stmt = $conn->prepare("
    SELECT id, title, slug, department, last_date
    FROM jobs
    WHERE publication_status = 'published'
      AND deleted_at IS NULL
      AND {$typeCondition}
    ORDER BY updated_at DESC, id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<section style="padding:30px 0;background:#f5f5f5;">
<div class="container">
<div style="background:#fff;border:2px solid #f2a100;border-radius:3px;overflow:hidden;">
    <h1 style="background:#a0003d;color:white;text-align:center;font-size:26px;font-weight:700;padding:10px;margin:0;">
        Latest Private Jobs
    </h1>

    <ul style="padding:20px 30px;margin:0;">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()):
                $jobUrl = jobPublicUrl($row, 'jobs');
            ?>
                <li style="margin-bottom:16px;line-height:1.5;">
                    <a href="<?php echo htmlspecialchars($jobUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="box-link"
                       data-link-id="<?php echo md5($jobUrl . $row['title']); ?>">
                        <?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                    <?php if (!empty($row['department'])): ?>
                        <small style="display:block;color:#666;margin-top:3px;">
                            <?php echo htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8'); ?>
                        </small>
                    <?php endif; ?>
                </li>
            <?php endwhile; ?>
        <?php else: ?>
            <li>No private jobs available.</li>
        <?php endif; ?>
    </ul>

    <?php if ($totalPages > 1): ?>
    <div style="text-align:center;padding:15px;border-top:1px solid #ddd;background:#fafafa;">
        <?php if ($page > 1): ?>
            <a href="<?php echo rtrim(SITE_URL, '/'); ?>/private-jobs.php?page=<?php echo $page - 1; ?>"
               style="padding:8px 12px;margin:3px;background:#a0003d;color:white;text-decoration:none;border-radius:3px;">Prev</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="<?php echo rtrim(SITE_URL, '/'); ?>/private-jobs.php?page=<?php echo $i; ?>"
               style="padding:8px 12px;margin:3px;text-decoration:none;border-radius:3px;<?php
                    echo $i === $page
                        ? 'background:#f2a100;color:#000;font-weight:bold;'
                        : 'background:#eee;color:#000;';
               ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?php echo rtrim(SITE_URL, '/'); ?>/private-jobs.php?page=<?php echo $page + 1; ?>"
               style="padding:8px 12px;margin:3px;background:#a0003d;color:white;text-decoration:none;border-radius:3px;">Next</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
</div>
</section>

<?php include 'includes/footer.php'; ?>
</div>

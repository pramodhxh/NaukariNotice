<?php
include 'includes/db.php';
require_once 'includes/url-helper.php';
require_once 'includes/job-type.php';

$governmentJobCondition = jobTypeSqlCondition($conn, 'jobs', 'government');

$rawPage = isset($_GET['page']) && is_scalar($_GET['page']) ? trim((string) $_GET['page']) : '';
$page = max(1, (int) ($rawPage !== '' ? $rawPage : 1));
$limit = 20;

$totalQuery = $conn->query("
    SELECT COUNT(*) AS total
    FROM jobs
    WHERE publication_status = 'published'
      AND deleted_at IS NULL
      AND {$governmentJobCondition}
");
$totalRow = $totalQuery ? $totalQuery->fetch_assoc() : ['total' => 0];
$totalRecords = (int) ($totalRow['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalRecords / $limit));

$normalizedPage = min($page, $totalPages);
$normalizedPageUrl = publicPageUrl('/jobs.php', $normalizedPage);
$pageNeedsRedirect = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)
    !== (string) parse_url($normalizedPageUrl, PHP_URL_QUERY);
if ($pageNeedsRedirect) {
    header('Location: ' . $normalizedPageUrl, true, 301);
    exit;
}
$page = $normalizedPage;

$pageTitle = 'Latest Government Jobs | Naukari Notice';
$seoTitle = $page > 1 ? 'Latest Government Jobs – Page ' . $page . ' | NaukariNotice' : $pageTitle;
$seoDescription = 'Browse the latest government job notifications, vacancies, eligibility, important dates, official notifications and apply online links.';
$seoCanonical = publicPageUrl('/jobs.php', $page);

include 'includes/header.php';
?>

<div class="site-shell">

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';

$offset = ($page - 1) * $limit;

$stmt = $conn->prepare("
    SELECT id, title, slug, department, last_date
    FROM jobs
    WHERE publication_status = 'published'
      AND deleted_at IS NULL
      AND {$governmentJobCondition}
    ORDER BY updated_at DESC, id DESC
    LIMIT ? OFFSET ?
");

$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<section style="padding:30px 0;background:#f5f5f5;">
<div class="container">

<div style="background:#fff;border:2px solid #f2a100;border-radius:3px;overflow:hidden;">

    <h1 style="background:#a0003d;color:white;text-align:center;font-size:26px;font-weight:700;padding:10px;margin:0;">
        Latest Government Jobs
    </h1>

    <ul style="padding:20px 30px;margin:0;">

        <?php if ($result && $result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) {
                $jobUrl = jobPublicUrl($row, 'jobs');
            ?>

                <li style="margin-bottom:16px;line-height:1.5;">
                    <a href="<?php echo htmlspecialchars($jobUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       class="box-link"
                       data-link-id="<?php echo md5($jobUrl . $row['title']); ?>">
                        <?php echo htmlspecialchars($row['title']); ?>
                    </a>

                    <br>

                    <?php
                    $jobMeta = [];
                    if (!empty($row['department'])) $jobMeta[] = htmlspecialchars($row['department']);
                    if (!empty($row['last_date']) && $row['last_date'] !== '0000-00-00') {
                        $jobMeta[] = 'Last Date: ' . date('d M Y', strtotime($row['last_date']));
                    }
                    ?>
                    <?php if ($jobMeta !== []): ?>
                        <small style="color:#555;"><?php echo implode(' | ', $jobMeta); ?></small>
                    <?php endif; ?>
                </li>

            <?php } ?>

        <?php } else { ?>

            <li>No jobs available.</li>

        <?php } ?>

    </ul>

    <?php if ($totalPages > 1) { ?>

    <div style="text-align:center;padding:15px;border-top:1px solid #ddd;background:#fafafa;">

        <?php if ($page > 1) { ?>
            <a href="<?php echo htmlspecialchars(publicPageUrl('/jobs.php', $page - 1), ENT_QUOTES, 'UTF-8'); ?>"
               style="padding:8px 12px;margin:3px;background:#a0003d;color:white;text-decoration:none;border-radius:3px;">
                Prev
            </a>
        <?php } ?>

        <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
            <a href="<?php echo htmlspecialchars(publicPageUrl('/jobs.php', $i), ENT_QUOTES, 'UTF-8'); ?>"
               style="padding:8px 12px;margin:3px;text-decoration:none;border-radius:3px;<?php
                    echo ($i === $page)
                        ? 'background:#f2a100;color:#000;font-weight:bold;'
                        : 'background:#eee;color:#000;';
               ?>">
                <?php echo $i; ?>
            </a>
        <?php } ?>

        <?php if ($page < $totalPages) { ?>
            <a href="<?php echo htmlspecialchars(publicPageUrl('/jobs.php', $page + 1), ENT_QUOTES, 'UTF-8'); ?>"
               style="padding:8px 12px;margin:3px;background:#a0003d;color:white;text-decoration:none;border-radius:3px;">
                Next
            </a>
        <?php } ?>

    </div>

    <?php } ?>

    <?php include 'includes/footer.php'; ?>

</div>
</div>
</section>
</div>

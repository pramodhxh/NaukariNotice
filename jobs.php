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
$seoTitle = $page > 1 ? 'Latest Government Jobs – Page ' . $page . ' | Naukari Notice' : $pageTitle;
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
    SELECT id, title, slug, department, last_date, vacancies, qualification,
           location, short_info, short_description, updated_at, created_at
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

function jobsNewsEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function jobsNewsDate($value): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return '';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('d M Y', $timestamp) : $value;
}

function jobsNewsExcerpt(array $row): string
{
    $text = trim((string) ($row['short_info'] ?? ''));
    if ($text === '') {
        $text = trim((string) ($row['short_description'] ?? ''));
    }
    if ($text === '') {
        $text = trim((string) ($row['qualification'] ?? ''));
    }

    $text = preg_replace('/\s+/u', ' ', strip_tags($text));
    if ($text === '') {
        return 'Check eligibility, vacancy details, important dates, notification and application information.';
    }

    if (function_exists('mb_strlen') && mb_strlen($text) > 180) {
        return rtrim(mb_substr($text, 0, 177)) . '...';
    }

    if (!function_exists('mb_strlen') && strlen($text) > 180) {
        return rtrim(substr($text, 0, 177)) . '...';
    }

    return $text;
}
?>

<link rel="stylesheet" href="<?php echo jobsNewsEscape(assetUrl('css/jobs-news.css')); ?>">

<main class="jobs-news-page">
    <div class="container">
        <header class="jobs-news-masthead">
            <div class="jobs-news-title">
                <h1><span>Latest</span> Government Jobs</h1>
                <p>Fresh government recruitment updates with eligibility, vacancies, deadlines and official application details.</p>
            </div>
            <div class="jobs-news-count">
                <i class="bi bi-briefcase-fill"></i>
                <?php echo number_format($totalRecords); ?> Published Jobs
            </div>
        </header>

        <?php if ($result && $result->num_rows > 0) { ?>
            <section class="jobs-news-grid" aria-label="Latest government jobs">
                <?php while ($row = $result->fetch_assoc()) {
                    $jobUrl = jobPublicUrl($row, 'jobs');
                    $lastDate = jobsNewsDate($row['last_date'] ?? '');
                    $publishedDate = jobsNewsDate($row['updated_at'] ?? $row['created_at'] ?? '');
                    $vacancies = trim((string) ($row['vacancies'] ?? ''));
                    $qualification = trim((string) ($row['qualification'] ?? ''));
                    $location = trim((string) ($row['location'] ?? ''));
                ?>
                    <article class="jobs-news-card">
                        <div class="jobs-news-card-top">
                            <span class="jobs-news-badge"><i class="bi bi-bank2"></i> Government Job</span>
                            <?php if ($publishedDate !== '') { ?>
                                <span class="jobs-news-date"><i class="bi bi-calendar3"></i> <?php echo jobsNewsEscape($publishedDate); ?></span>
                            <?php } ?>
                        </div>

                        <div class="jobs-news-card-body">
                            <h2>
                                <a href="<?php echo jobsNewsEscape($jobUrl); ?>"
                                   data-link-id="<?php echo md5($jobUrl . $row['title']); ?>">
                                    <?php echo jobsNewsEscape($row['title']); ?>
                                </a>
                            </h2>

                            <?php if (!empty($row['department'])) { ?>
                                <p class="jobs-news-department"><i class="bi bi-building"></i> <?php echo jobsNewsEscape($row['department']); ?></p>
                            <?php } ?>

                            <p class="jobs-news-summary"><?php echo jobsNewsEscape(jobsNewsExcerpt($row)); ?></p>

                            <div class="jobs-news-meta">
                                <?php if ($vacancies !== '' && $vacancies !== '0' && $vacancies !== '0.00') { ?>
                                    <span><i class="bi bi-people-fill"></i> <?php echo jobsNewsEscape($vacancies); ?> Posts</span>
                                <?php } ?>
                                <?php if ($qualification !== '') { ?>
                                    <span><i class="bi bi-mortarboard-fill"></i> <?php echo jobsNewsEscape($qualification); ?></span>
                                <?php } ?>
                                <?php if ($location !== '') { ?>
                                    <span><i class="bi bi-geo-alt-fill"></i> <?php echo jobsNewsEscape($location); ?></span>
                                <?php } ?>
                                <?php if ($lastDate !== '') { ?>
                                    <span class="jobs-news-last-date"><i class="bi bi-clock-fill"></i> Last Date: <?php echo jobsNewsEscape($lastDate); ?></span>
                                <?php } ?>
                            </div>
                        </div>

                        <footer class="jobs-news-card-footer">
                            <span class="jobs-news-official-note"><i class="bi bi-shield-check"></i> Check official notification before applying</span>
                            <a class="jobs-news-read" href="<?php echo jobsNewsEscape($jobUrl); ?>">
                                View Job Details <i class="bi bi-arrow-right"></i>
                            </a>
                        </footer>
                    </article>
                <?php } ?>
            </section>
        <?php } else { ?>
            <div class="jobs-news-empty">
                <i class="bi bi-briefcase"></i>
                <h2>No government jobs available right now</h2>
                <p>Please check again for new recruitment updates.</p>
            </div>
        <?php } ?>

        <?php if ($totalPages > 1) { ?>
            <nav class="jobs-news-pagination" aria-label="Latest Jobs pagination">
                <?php if ($page > 1) { ?>
                    <a class="nav" rel="prev" href="<?php echo jobsNewsEscape(publicPageUrl('/jobs.php', $page - 1)); ?>">
                        <i class="bi bi-chevron-left"></i> Prev
                    </a>
                <?php } ?>

                <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                    <a class="<?php echo $i === $page ? 'active' : ''; ?>"
                       <?php echo $i === $page ? 'aria-current="page"' : ''; ?>
                       href="<?php echo jobsNewsEscape(publicPageUrl('/jobs.php', $i)); ?>">
                        <?php echo $i; ?>
                    </a>
                <?php } ?>

                <?php if ($page < $totalPages) { ?>
                    <a class="nav" rel="next" href="<?php echo jobsNewsEscape(publicPageUrl('/jobs.php', $page + 1)); ?>">
                        Next <i class="bi bi-chevron-right"></i>
                    </a>
                <?php } ?>
            </nav>
        <?php } ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>

</div>
<!-- NN_LATEST_JOBS_NATIVE_DEPLOY_20260817 -->

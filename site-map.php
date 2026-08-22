<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';
require_once __DIR__ . '/includes/nn-news-functions.php';

$pageTitle = 'Sitemap | NaukariNotice';
$seoTitle = 'NaukariNotice Sitemap - Jobs, Results, News and Tools';
$seoDescription = 'Browse all major NaukariNotice sections and recently published jobs, results, admit cards, news, mock tests and candidate tools.';
$seoCanonical = rtrim(SITE_URL, '/') . '/site-map';

$sections = [
    'Jobs & Updates' => [
        '/jobs.php' => 'Latest Government Jobs', '/private-jobs.php' => 'Private Jobs', '/results.php' => 'Results',
        '/admit-card.php' => 'Admit Cards', '/answer-keys.php' => 'Answer Keys', '/syllabus.php' => 'Syllabus',
    ],
    'Education & Opportunities' => [
        '/admissions.php' => 'Admissions', '/scholarships.php' => 'Scholarships', '/schemes.php' => 'Government Schemes',
        '/important-links.php' => 'Important Links', '/mock-tests' => 'Mock Tests', '/nn-news' => 'NN News',
    ],
    'Candidate Tools' => [
        '/tools/image-resizer' => 'Naukari Notice Image Resizer',
        '/chess/' => 'Play Chess Online - NN Chess Arena',
    ],
    'About & Policies' => [
        '/about-us.php' => 'About Us', '/why-trust-us.php' => 'Why Trust Us', '/editorial-policy.php' => 'Editorial Policy',
        '/contact-us.php' => 'Contact Us', '/privacy-policy.php' => 'Privacy Policy', '/terms-and-conditions.php' => 'Terms and Conditions',
    ],
];

$recentJobs = [];
$jobResult = $conn->query("SELECT id, title, slug FROM jobs WHERE publication_status = 'published' AND deleted_at IS NULL ORDER BY id DESC LIMIT 30");
if ($jobResult instanceof mysqli_result) while ($row = $jobResult->fetch_assoc()) $recentJobs[] = $row;

$recentNews = [];
if (nnNewsReady($conn)) {
    $newsResult = $conn->query("SELECT id, title, slug FROM nn_news_posts WHERE publication_status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() ORDER BY published_at DESC LIMIT 20");
    if ($newsResult instanceof mysqli_result) while ($row = $newsResult->fetch_assoc()) $recentNews[] = $row;
}

include __DIR__ . '/includes/visitor-counter.php';
include __DIR__ . '/includes/header.php';
?>
<div class="site-shell">
<?php include __DIR__ . '/includes/navbar.php'; ?>
<main class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3"><a href="<?= htmlspecialchars(SITE_URL) ?>">Home</a> &rsaquo; Sitemap</nav>
    <header class="mb-4"><h1>Website Sitemap</h1><p class="text-muted">Browse NaukariNotice sections and the latest published content.</p></header>
    <div class="row g-4">
        <?php foreach ($sections as $heading => $links): ?>
            <section class="col-md-6 col-lg-3"><div class="card h-100 shadow-sm"><div class="card-body"><h2 class="h5"><?= htmlspecialchars($heading) ?></h2><ul class="list-unstyled mb-0">
                <?php foreach ($links as $path => $label): ?><li class="mb-2"><a href="<?= htmlspecialchars(rtrim(SITE_URL, '/') . $path) ?>"><?= htmlspecialchars($label) ?></a></li><?php endforeach; ?>
            </ul></div></div></section>
        <?php endforeach; ?>
    </div>
    <?php if ($recentJobs): ?><section class="mt-5"><h2 class="h4">Recently Published Jobs</h2><div class="row"><ul class="col-lg-10 ps-4"><?php foreach ($recentJobs as $job): ?><li class="mb-2"><a href="<?= htmlspecialchars(jobPublicUrl($job, 'jobs')) ?>"><?= htmlspecialchars($job['title']) ?></a></li><?php endforeach; ?></ul></div></section><?php endif; ?>
    <?php if ($recentNews): ?><section class="mt-4"><h2 class="h4">Latest NN News</h2><div class="row"><ul class="col-lg-10 ps-4"><?php foreach ($recentNews as $post): ?><li class="mb-2"><a href="<?= htmlspecialchars(nnNewsPostUrl($post)) ?>"><?= htmlspecialchars($post['title']) ?></a></li><?php endforeach; ?></ul></div></section><?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</div>

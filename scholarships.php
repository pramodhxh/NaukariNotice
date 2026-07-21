<?php
include 'includes/db.php';

$seoTitle = 'Latest Scholarships 2026 in India | NaukariNotice';
$seoDescription = 'Find current scholarships in India, including eligibility, award details, deadlines and official application links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/scholarships.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Latest Scholarships', 'url' => $seoCanonical],
];

include 'includes/header.php';
?>

<div class="site-shell">

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';

$scholarships = [];

$cmsResult = $conn->query("
    SELECT id, title, department, slug, updated_at, created_at
    FROM manual_contents
    WHERE content_type = 'scholarship'
      AND publication_status = 'published'
    ORDER BY updated_at DESC, id DESC
");

if ($cmsResult) {
    while ($row = $cmsResult->fetch_assoc()) {
        $slug = trim((string) ($row['slug'] ?? ''));
        $row['scholarship_link'] = $slug !== ''
            ? 'scholarship/' . rawurlencode($slug)
            : 'content-details.php?id=' . (int) $row['id'];
        $row['source_type'] = 'cms';
        $scholarships[] = $row;
    }
} else {
    error_log('Manual scholarships query failed: ' . $conn->error);
}

$legacyResult = $conn->query("SELECT * FROM scholarships ORDER BY id DESC");

if ($legacyResult) {
    $existingTitles = [];
    foreach ($scholarships as $item) {
        $existingTitles[mb_strtolower(trim((string) ($item['title'] ?? '')), 'UTF-8')] = true;
    }

    while ($row = $legacyResult->fetch_assoc()) {
        $titleKey = mb_strtolower(trim((string) ($row['title'] ?? '')), 'UTF-8');
        if ($titleKey !== '' && isset($existingTitles[$titleKey])) {
            continue;
        }
        $row['source_type'] = 'legacy';
        $scholarships[] = $row;
    }
} else {
    error_log('Legacy scholarships query failed: ' . $conn->error);
}
?>

<section style="padding:30px 0;background:#f5f5f5;">
<div class="container" style="max-width:1300px;">

<div style="
    background:#fff;
    border:2px solid #f2a100;
    border-radius:3px;
    overflow:hidden;
">

    <h1 style="
        background:#a0003d;
        color:white;
        text-align:center;
        font-size:26px;
        font-weight:700;
        padding:10px;
        margin:0;
    ">
        Latest Scholarships in India
    </h1>

    <ul style="
        padding:20px 30px;
        margin:0;
    ">

        <?php if(!empty($scholarships)){ ?>

            <?php foreach($scholarships as $row){ ?>

                <li style="
                    margin-bottom:18px;
                    line-height:1.6;
                ">

                    <?php if(!empty($row['scholarship_link'])) { ?>

                        <a href="<?php echo htmlspecialchars((string) $row['scholarship_link'], ENT_QUOTES, 'UTF-8'); ?>"
                           <?php if (($row['source_type'] ?? '') !== 'cms'): ?>
                               target="_blank" rel="noopener noreferrer"
                           <?php endif; ?>
                           style="
                                color:#0000EE;
                                font-size:16px;
                                text-decoration:underline;
                           "
                           onmouseover="this.style.color='#cc0000';"
                           onmouseout="this.style.color='#0000EE';">

                            <?php echo htmlspecialchars((string) ($row['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>

                        </a>

                    <?php } else { ?>

                        <span style="font-size:16px;">
                            <?php echo htmlspecialchars((string) ($row['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                    <?php } ?>

                    <?php if(!empty($row['department'])) { ?>
                        <br>
                        <small style="color:#555;">
                            <?php echo htmlspecialchars((string) $row['department'], ENT_QUOTES, 'UTF-8'); ?>
                        </small>
                    <?php } ?>

                </li>

            <?php } ?>

        <?php } else { ?>

            <li>No scholarships available.</li>

        <?php } ?>

    </ul>
<?php include 'includes/footer.php'; ?>
</div>

</div>
</section>

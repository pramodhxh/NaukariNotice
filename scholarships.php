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

$result = $conn->query("
    SELECT *
    FROM (
        SELECT
            mc.id,
            CONVERT(mc.title USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS title,
            CONVERT(COALESCE(mc.department, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(
                CASE
                    WHEN mc.slug IS NOT NULL AND mc.slug <> ''
                    THEN CONCAT('scholarship/', mc.slug)
                    ELSE CONCAT('content-details.php?id=', mc.id)
                END
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS scholarship_link,
            COALESCE(
                mc.updated_at,
                mc.published_at,
                mc.created_at
            ) AS sort_date,
            CONVERT('cms' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type
        FROM manual_contents mc
        WHERE mc.content_type = 'scholarship'
          AND mc.publication_status = 'published'

        UNION ALL

        SELECT
            s.id,
            CONVERT(s.title USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS title,
            CONVERT(COALESCE(s.department, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(COALESCE(s.scholarship_link, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS scholarship_link,
            NULL AS sort_date,
            CONVERT('legacy' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type
        FROM scholarships s
        WHERE NOT EXISTS (
            SELECT 1
            FROM manual_contents mc
            WHERE mc.content_type = 'scholarship'
              AND mc.legacy_id = s.id
        )
    ) combined_scholarships
    ORDER BY sort_date DESC, id DESC
");

if ($result === false) {
    error_log('Scholarships query failed: ' . $conn->error);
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

        <?php if($result && $result->num_rows > 0){ ?>

            <?php while($row = $result->fetch_assoc()){ ?>

                <li style="
                    margin-bottom:18px;
                    line-height:1.6;
                ">

                    <?php if(!empty($row['scholarship_link'])) { ?>

                        <a href="<?php echo htmlspecialchars($row['scholarship_link']); ?>"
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

                            <?php echo htmlspecialchars($row['title']); ?>

                        </a>

                    <?php } else { ?>

                        <span style="font-size:16px;">
                            <?php echo htmlspecialchars($row['title']); ?>
                        </span>

                    <?php } ?>

                    <?php if(!empty($row['department'])) { ?>
                        <br>
                        <small style="color:#555;">
                            <?php echo htmlspecialchars($row['department']); ?>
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

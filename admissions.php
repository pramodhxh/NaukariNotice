<?php
include 'includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

$seoTitle = 'Latest Admissions 2026, Forms & Dates | NaukariNotice';
$seoDescription = 'Explore current admission notices, eligibility, important dates, application forms and official notification links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/admissions.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Latest Admissions', 'url' => $seoCanonical],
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
                COLLATE utf8mb4_unicode_ci AS institution,

            CONVERT('' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS course,

            CONVERT('' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS eligibility,

            NULL AS last_date,

            CONVERT(
                CASE
                    WHEN mc.slug IS NOT NULL AND mc.slug <> ''
                    THEN CONCAT('admission/', mc.slug)
                    ELSE CONCAT('admission/content-', mc.id)
                END
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS application_link,

            CONVERT(COALESCE(mc.notification_link, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS notification_link,

            CONVERT(COALESCE(mc.short_info, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS description,

            COALESCE(
                mc.updated_at,
                mc.published_at,
                mc.created_at
            ) AS sort_date,

            CONVERT('cms' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type

        FROM manual_contents mc
        WHERE mc.content_type = 'admission'
          AND mc.publication_status = 'published'

        UNION ALL

        SELECT
            a.id,

            CONVERT(a.title USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS title,

            CONVERT(COALESCE(a.institution, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS institution,

            CONVERT(COALESCE(a.course, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS course,

            CONVERT(COALESCE(a.eligibility, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS eligibility,

            a.last_date,

            CONVERT(COALESCE(a.application_link, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS application_link,

            CONVERT(COALESCE(a.notification_link, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS notification_link,

            CONVERT(COALESCE(a.description, '') USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS description,

            a.created_at AS sort_date,

            CONVERT('legacy' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type

        FROM admissions a
        WHERE NOT EXISTS (
            SELECT 1
            FROM manual_contents mc
            WHERE mc.content_type = 'admission'
              AND mc.legacy_id = a.id
        )
    ) combined_admissions
    ORDER BY sort_date DESC, id DESC
");

if ($result === false) {
    error_log('Admissions query failed: ' . $conn->error);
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

    <!-- Header -->
    <h1 style="
        background:#a0003d;
        color:white;
        text-align:center;
        font-size:26px;
        font-weight:700;
        padding:10px;
        margin:0;
    ">
        Latest Admissions
    </h1>

    <!-- Admission List -->
    <ul style="padding:20px 30px;margin:0;">

        <?php if($result && $result->num_rows > 0){ ?>

            <?php while($row = $result->fetch_assoc()){ ?>

                <li style="margin-bottom:16px;line-height:1.5;">

                    <?php if(!empty($row['application_link'])) { ?>

                        <a href="<?php echo htmlspecialchars($row['application_link']); ?>"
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

                    <br>

                    <small style="color:#555;">
                        <?php
                        if(isset($row['department'])){
                            echo htmlspecialchars($row['department']);
                        }
                        ?>
                    </small>

                </li>

            <?php } ?>

        <?php } else { ?>

            <li>No admissions available.</li>

        <?php } ?>

    </ul>
<?php include 'includes/footer.php'; ?>
</div>

</div>
</section>



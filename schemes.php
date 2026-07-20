<?php
include 'includes/db.php';

$seoTitle = 'Government Schemes 2026: Eligibility & Benefits | NaukariNotice';
$seoDescription = 'Discover current government schemes, eligibility criteria, benefits, deadlines and official application links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/schemes.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Government Schemes', 'url' => $seoCanonical],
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
            CONVERT(mc.slug USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS slug,
            CONVERT(mc.department USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS department,
            NULL AS scheme_link,
            CONVERT('cms' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            COALESCE(
                mc.updated_at,
                mc.published_at,
                mc.created_at
            ) AS sort_date
        FROM manual_contents mc
        WHERE mc.content_type = 'scheme'
          AND mc.publication_status = 'published'

        UNION ALL

        SELECT
            s.id,
            CONVERT(s.title USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS title,
            NULL AS slug,
            CONVERT(s.department USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(s.apply_link USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS scheme_link,
            CONVERT('manual' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            s.created_at AS sort_date
        FROM schemes s
    ) ordered_items
    ORDER BY sort_date DESC, id DESC
");

$queryError = $conn->error;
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
        Latest Government Schemes
    </h1>

    <ul style="
        padding:20px 30px;
        margin:0;
    ">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <?php
                $schemeUrl = '';
                $schemeTarget = '';

                if (($row['source_type'] ?? '') === 'cms') {
                    if (!empty($row['slug'])) {
                        $schemeUrl = rtrim(SITE_URL, '/')
                            . '/scheme/'
                            . rawurlencode((string) $row['slug']);
                    } else {
                        $schemeUrl = rtrim(SITE_URL, '/')
                            . '/content-details.php?id='
                            . (int) $row['id'];
                    }
                } elseif (!empty($row['scheme_link'])) {
                    $schemeUrl = (string) $row['scheme_link'];
                    $schemeTarget = ' target="_blank" rel="noopener noreferrer"';
                }
                ?>

                <li style="
                    margin-bottom:18px;
                    line-height:1.6;
                ">

                    <?php if ($schemeUrl !== ''): ?>

                        <a
                            href="<?php echo htmlspecialchars(
                                $schemeUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            <?php echo $schemeTarget; ?>
                            style="
                                color:#0000EE;
                                font-size:16px;
                                text-decoration:underline;
                            "
                            onmouseover="this.style.color='#cc0000';"
                            onmouseout="this.style.color='#0000EE';"
                        >
                            <?php echo htmlspecialchars(
                                (string) $row['title'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </a>

                    <?php else: ?>

                        <span style="font-size:16px;">
                            <?php echo htmlspecialchars(
                                (string) $row['title'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </span>

                    <?php endif; ?>

                    <?php if (!empty($row['department'])): ?>
                        <br>
                        <small style="color:#555;">
                            <?php echo htmlspecialchars(
                                (string) $row['department'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </small>
                    <?php endif; ?>

                </li>

            <?php endwhile; ?>

        <?php else: ?>

            <li>No government schemes available.</li>

            <?php if ($queryError !== ''): ?>
                <li style="color:#b00020;">
                    Database query error:
                    <?php echo htmlspecialchars(
                        $queryError,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </li>
            <?php endif; ?>

        <?php endif; ?>

    </ul>

<?php include 'includes/footer.php'; ?>

</div>
</div>
</section>

<?php
include 'includes/db.php';

$seoTitle = 'Important Government & Education Links | NaukariNotice';
$seoDescription = 'Access useful official government, recruitment, education and public-service websites from one directory.';
$seoCanonical = rtrim(SITE_URL, '/') . '/important-links.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Important Government & Education Links', 'url' => $seoCanonical],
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
            CONVERT('' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS description,
            NULL AS link_url,
            CONVERT('cms' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            COALESCE(
                mc.updated_at,
                mc.published_at,
                mc.created_at
            ) AS sort_date
        FROM manual_contents mc
        WHERE mc.content_type = 'important_link'
          AND mc.publication_status = 'published'

        UNION ALL

        SELECT
            il.id,
            CONVERT(il.title USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS title,
            NULL AS slug,
            CONVERT(il.description USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS description,
            CONVERT(il.link_url USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS link_url,
            CONVERT('manual' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            il.id AS sort_date
        FROM important_links il
        WHERE il.status = 1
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
        Important Government and Education Links
    </h1>

    
<ul style="
    padding:20px 30px;
    margin:0;
">

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($row = $result->fetch_assoc()): ?>

        <?php
        $importantLinkUrl = '';
        $linkAttributes = '';

        if (($row['source_type'] ?? '') === 'cms') {
            if (!empty($row['slug'])) {
                $importantLinkUrl = rtrim(SITE_URL, '/')
                    . '/important-link/'
                    . rawurlencode((string)$row['slug']);
            } else {
                $importantLinkUrl = rtrim(SITE_URL, '/')
                    . '/content-details.php?id='
                    . (int)$row['id'];
            }
        } elseif (!empty($row['link_url'])) {
            $importantLinkUrl = $row['link_url'];
            $linkAttributes = ' target="_blank" rel="noopener noreferrer"';
        }
        ?>

        <li style="margin-bottom:18px;line-height:1.6;">

            <?php if ($importantLinkUrl !== ''): ?>

                <a href="<?php echo htmlspecialchars($importantLinkUrl); ?>"
                   <?php echo $linkAttributes; ?>
                   style="
                        color:#0000EE;
                        font-size:16px;
                        text-decoration:underline;
                   "
                   onmouseover="this.style.color='#cc0000';"
                   onmouseout="this.style.color='#0000EE';">

                    <?php echo htmlspecialchars($row['title']); ?>

                </a>

            <?php else: ?>

                <span style="font-size:16px;">
                    <?php echo htmlspecialchars($row['title']); ?>
                </span>

            <?php endif; ?>

            <?php if (!empty($row['description'])) { ?>
                <br>
                <small style="color:#555;">
                    <?php echo htmlspecialchars($row['description']); ?>
                </small>
            <?php } ?>

        </li>

    <?php endwhile; ?>

<?php else: ?>

    <li>No important links available.</li>

    <?php if ($queryError !== '') { ?>
        <li style="color:#b00020;">
            Database query error:
            <?php echo htmlspecialchars($queryError); ?>
        </li>
    <?php } ?>

<?php endif; ?>

</ul>

<?php include 'includes/footer.php'; ?>


</div>
</div>
</section>

</div>

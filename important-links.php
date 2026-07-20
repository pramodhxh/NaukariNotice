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

    <div class="row" style="padding:20px;">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <?php
                $importantLinkUrl = '';
                $linkAttributes = '';

                if (($row['source_type'] ?? '') === 'cms') {
                    if (!empty($row['slug'])) {
                        $importantLinkUrl = rtrim(SITE_URL, '/')
                            . '/important-link/'
                            . rawurlencode((string) $row['slug']);
                    } else {
                        $importantLinkUrl = rtrim(SITE_URL, '/')
                            . '/content-details.php?id='
                            . (int) $row['id'];
                    }
                } elseif (!empty($row['link_url'])) {
                    $importantLinkUrl = (string) $row['link_url'];
                    $linkAttributes = ' target="_blank" rel="noopener noreferrer"';
                }
                ?>

                <div class="col-lg-4 col-md-6 mb-4">

                    <div class="card shadow-sm border-0 h-100">

                        <div class="card-body text-center">

                            <h5 class="mb-3">
                                <?php echo htmlspecialchars(
                                    (string) $row['title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </h5>

                            <?php if (!empty($row['description'])): ?>
                                <p class="text-muted">
                                    <?php echo htmlspecialchars(
                                        (string) $row['description'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($importantLinkUrl !== ''): ?>
                                <a
                                    href="<?php echo htmlspecialchars(
                                        $importantLinkUrl,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                    <?php echo $linkAttributes; ?>
                                    class="btn btn-primary"
                                >
                                    <?php echo (($row['source_type'] ?? '') === 'cms')
                                        ? 'View Details'
                                        : 'Visit Website'; ?>
                                </a>
                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">
                <div class="alert alert-warning">
                    No important links available.
                </div>
            </div>

            <?php if ($queryError !== ''): ?>
                <div class="col-12">
                    <div class="alert alert-danger">
                        Database query error:
                        <?php echo htmlspecialchars(
                            $queryError,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <?php include 'includes/footer.php'; ?>

</div>
</div>
</section>

</div>

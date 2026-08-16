<?php
include 'includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

$rawPage = isset($_GET['page']) && is_scalar($_GET['page']) ? trim((string) $_GET['page']) : '';
$page = max(1, (int) ($rawPage !== '' ? $rawPage : 1));
$limit = 20;

/*
 * Sources:
 * 1. New CMS manual Admit Cards from manual_contents
 * 2. Old legacy Admit Cards not linked to the CMS
 * 3. Admit Cards released through the existing jobs workflow
 */
$totalQuery = $conn->query("
    SELECT
        (
            SELECT COUNT(*)
            FROM manual_contents
            WHERE content_type = 'admit_card'
              AND publication_status = 'published'
        )
        +
        (
            SELECT COUNT(*)
            FROM admit_cards ac
            WHERE NOT EXISTS (
                SELECT 1
                FROM manual_contents mc
                WHERE mc.content_type = 'admit_card'
                  AND mc.legacy_id = ac.id
            )
        )
        +
        (
            SELECT COUNT(*)
            FROM jobs
            WHERE publication_status = 'published'
              AND deleted_at IS NULL
              AND admit_card_link IS NOT NULL
              AND admit_card_link != ''
        ) AS total
");

$totalRow = $totalQuery ? $totalQuery->fetch_assoc() : ['total' => 0];
$totalRecords = (int) ($totalRow['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalRecords / $limit));

$normalizedPage = min($page, $totalPages);
$normalizedPageUrl = publicPageUrl('/admit-card.php', $normalizedPage);
$pageNeedsRedirect = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)
    !== (string) parse_url($normalizedPageUrl, PHP_URL_QUERY);
if ($pageNeedsRedirect) {
    header('Location: ' . $normalizedPageUrl, true, 301);
    exit;
}
$page = $normalizedPage;

$seoTitle = $page > 1
    ? 'Government Exam Admit Cards – Page ' . $page . ' | NaukariNotice'
    : 'Government Exam Admit Cards 2026 | NaukariNotice';
$seoDescription = 'Download the latest government exam admit cards and hall tickets, with exam dates and official download links.';
$seoCanonical = publicPageUrl('/admit-card.php', $page);
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Government Exam Admit Cards', 'url' => $seoCanonical],
];

include 'includes/header.php';
?>

<div class="site-shell">

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';

$offset = ($page - 1) * $limit;

$stmt = $conn->prepare("
    (
        SELECT
            mc.id,
            CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
            CONVERT(mc.department USING utf8mb4) COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(
                COALESCE(mc.published_at, mc.created_at)
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS display_date,
            COALESCE(
                UNIX_TIMESTAMP(mc.updated_at),
                UNIX_TIMESTAMP(mc.published_at),
                UNIX_TIMESTAMP(mc.created_at),
                0
            ) AS sort_key,
            CONVERT(
                CASE
                    WHEN mc.slug IS NOT NULL AND mc.slug <> ''
                    THEN CONCAT('admit-card/', mc.slug)
                    ELSE CONCAT('admit-card/content-', mc.id)
                END
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS final_link,
            CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type
        FROM manual_contents mc
        WHERE mc.content_type = 'admit_card'
          AND mc.publication_status = 'published'
    )

    UNION ALL

    (
        SELECT
            ac.id,
            CONVERT(ac.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
            CONVERT(ac.department USING utf8mb4) COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(ac.created_at USING utf8mb4) COLLATE utf8mb4_unicode_ci AS display_date,
            COALESCE(UNIX_TIMESTAMP(ac.created_at), 0) AS sort_key,
            CONVERT(ac.download_link USING utf8mb4) COLLATE utf8mb4_unicode_ci AS final_link,
            CONVERT('legacy' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type
        FROM admit_cards ac
        WHERE NOT EXISTS (
            SELECT 1
            FROM manual_contents mc
            WHERE mc.content_type = 'admit_card'
              AND mc.legacy_id = ac.id
        )
    )

    UNION ALL

    (
        SELECT
            j.id,
            CONVERT(
                COALESCE(NULLIF(j.admit_card_title, ''), j.title)
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS title,
            CONVERT(j.department USING utf8mb4) COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(j.post_update USING utf8mb4) COLLATE utf8mb4_unicode_ci AS display_date,
            COALESCE(
                UNIX_TIMESTAMP(j.admit_card_updated_at),
                UNIX_TIMESTAMP(j.updated_at),
                UNIX_TIMESTAMP(STR_TO_DATE(j.post_update, '%d %M %Y | %h:%i %p')),
                0
            ) AS sort_key,
            CONVERT(
                CONCAT('job/', COALESCE(NULLIF(j.slug, ''), CONCAT('job-', j.id)), '#important-links-admit-card')
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS final_link,
            CONVERT('job' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type
        FROM jobs j
        WHERE j.publication_status = 'published'
          AND j.deleted_at IS NULL
          AND j.admit_card_link IS NOT NULL
          AND j.admit_card_link != ''
    )

    ORDER BY sort_key DESC
    LIMIT ? OFFSET ?
");

if (!$stmt) {
    die('Unable to load Admit Cards: ' . htmlspecialchars($conn->error));
}

$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<section style="padding:30px 0;background:#f5f5f5;">
<div class="container">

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
        Latest Government Exam Admit Cards
    </h1>

    <ul style="padding:20px 30px;margin:0;">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <li style="margin-bottom:18px;line-height:1.6;">

                    <a href="<?php echo htmlspecialchars($row['final_link'] ?: '#'); ?>"
                       <?php echo ($row['source_type'] === 'legacy') ? 'target="_blank" rel="noopener"' : ''; ?>
                       class="box-link"
                       data-link-id="<?php echo md5('admit-card-' . $row['source_type'] . '-' . $row['id'] . '-' . $row['title']); ?>">

                        <?php echo htmlspecialchars($row['title']); ?>

                    </a>

                    <br>

                    <?php
                    $admitMeta = [];
                    if (!empty($row['department'])) {
                        $admitMeta[] = htmlspecialchars($row['department']);
                    }
                    if (!empty($row['display_date']) && strtotime($row['display_date']) !== false) {
                        $admitMeta[] = 'Published: ' . date('d M Y', strtotime($row['display_date']));
                    } elseif (!empty($row['display_date'])) {
                        $admitMeta[] = 'Published: ' . htmlspecialchars($row['display_date']);
                    }
                    ?>
                    <?php if ($admitMeta !== []): ?>
                        <small style="color:#555;"><?php echo implode(' | ', $admitMeta); ?></small>
                    <?php endif; ?>

                </li>

            <?php endwhile; ?>

        <?php else: ?>

            <li>No Admit Cards Available.</li>

        <?php endif; ?>

    </ul>

    <?php if ($totalPages > 1): ?>

    <div style="
        text-align:center;
        padding:15px;
        border-top:1px solid #ddd;
        background:#fafafa;
    ">

        <?php if ($page > 1): ?>
            <a href="<?php echo htmlspecialchars(publicPageUrl('/admit-card.php', $page - 1), ENT_QUOTES, 'UTF-8'); ?>"
               style="
                    padding:8px 12px;
                    margin:3px;
                    background:#a0003d;
                    color:white;
                    text-decoration:none;
                    border-radius:3px;
               ">
                Prev
            </a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

            <a href="<?php echo htmlspecialchars(publicPageUrl('/admit-card.php', $i), ENT_QUOTES, 'UTF-8'); ?>"
               style="
                    padding:8px 12px;
                    margin:3px;
                    text-decoration:none;
                    border-radius:3px;
                    <?php echo ($i === $page)
                        ? 'background:#f2a100;color:#000;font-weight:bold;'
                        : 'background:#eee;color:#000;'; ?>
               ">
                <?php echo $i; ?>
            </a>

        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?php echo htmlspecialchars(publicPageUrl('/admit-card.php', $page + 1), ENT_QUOTES, 'UTF-8'); ?>"
               style="
                    padding:8px 12px;
                    margin:3px;
                    background:#a0003d;
                    color:white;
                    text-decoration:none;
                    border-radius:3px;
               ">
                Next
            </a>
        <?php endif; ?>

    </div>

    <?php endif; ?>

<?php include 'includes/footer.php'; ?>

</div>
</div>
</section>

</div>

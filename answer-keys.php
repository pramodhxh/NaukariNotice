<?php
include 'includes/db.php';
require_once __DIR__ . '/includes/url-helper.php';

$seoTitle = 'Government Exam Answer Keys 2026 | NaukariNotice';
$seoDescription = 'Find the latest government exam answer keys, response sheets, objection notices and official download links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/answer-keys.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Government Exam Answer Keys', 'url' => $seoCanonical],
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
            CONVERT('' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS qualification,
            NULL AS final_link,
            CONVERT('cms' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            COALESCE(
                mc.updated_at,
                mc.published_at,
                mc.created_at
            ) AS sort_date
        FROM manual_contents mc
        WHERE mc.content_type = 'answer_key'
          AND mc.publication_status = 'published'

        UNION ALL

        SELECT
            a.id,
            CONVERT(a.title USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS title,
            NULL AS slug,
            CONVERT(a.department USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS department,
            CONVERT('' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS qualification,
            CONVERT(a.answer_key_link USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS final_link,
            CONVERT('manual' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            a.created_at AS sort_date
        FROM answer_keys a
        WHERE COALESCE(a.answer_key_link, '') <> ''

        UNION ALL

        SELECT
            j.id,
            CONVERT(
                COALESCE(
                    NULLIF(j.answer_key_title, ''),
                    CONCAT(j.title, ' Answer Key Released')
                )
                USING utf8mb4
            ) COLLATE utf8mb4_unicode_ci AS title,
            CONVERT(j.slug USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS slug,
            CONVERT(j.department USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS department,
            CONVERT(j.qualification USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS qualification,
            NULL AS final_link,
            CONVERT('job' USING utf8mb4)
                COLLATE utf8mb4_unicode_ci AS source_type,
            COALESCE(
                j.answer_key_updated_at,
                j.updated_at
            ) AS sort_date
        FROM jobs j
        WHERE j.publication_status = 'published'
          AND j.deleted_at IS NULL
          AND (
                COALESCE(j.answer_key_link, '') <> ''
             OR COALESCE(j.answer_key_pdf, '') <> ''
          )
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
        Latest Government Exam Answer Keys
    </h1>

    <ul style="padding:20px 30px;margin:0;">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <?php
                $answerKeyUrl = '';
                $linkAttributes = '';

                if (($row['source_type'] ?? '') === 'cms') {
                    if (!empty($row['slug'])) {
                        $answerKeyUrl = rtrim(SITE_URL, '/')
                            . '/answer-key/'
                            . rawurlencode((string) $row['slug']);
                    } else {
                        $answerKeyUrl = rtrim(SITE_URL, '/')
                            . '/content-details.php?id='
                            . (int) $row['id'];
                    }
                } elseif (($row['source_type'] ?? '') === 'job') {
                    $answerKeyUrl = jobPublicUrl($row, 'answer_key');
                } elseif (!empty($row['final_link'])) {
                    $answerKeyUrl = (string) $row['final_link'];
                    $linkAttributes = ' target="_blank" rel="noopener noreferrer"';
                }
                ?>

                <li style="margin-bottom:18px;line-height:1.6;">

                    <?php if ($answerKeyUrl !== ''): ?>

                        <a
                            href="<?php echo htmlspecialchars(
                                $answerKeyUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                            <?php echo $linkAttributes; ?>
                            class="box-link"
                        >
                            <?php echo htmlspecialchars(
                                (string) $row['title'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </a>

                    <?php else: ?>

                        <span class="box-link">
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
                            Department:
                            <?php echo htmlspecialchars(
                                (string) $row['department'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </small>
                    <?php endif; ?>

                    <?php if (!empty($row['qualification'])): ?>
                        <br>
                        <small style="color:#777;">
                            Qualification:
                            <?php echo htmlspecialchars(
                                (string) $row['qualification'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </small>
                    <?php endif; ?>

                </li>

            <?php endwhile; ?>

        <?php else: ?>

            <li>No answer keys available.</li>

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

</div>

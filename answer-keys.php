<?php
include 'includes/db.php';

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
    (
        SELECT
            id,
            title,
            department,
            '' AS qualification,
            answer_key_link AS final_link,
            created_at AS sort_date,
            'manual' AS source_type
        FROM answer_keys
        WHERE answer_key_link IS NOT NULL
        AND answer_key_link != ''
    )

    UNION ALL

    (
        SELECT
            id,
            COALESCE(NULLIF(answer_key_title, ''), CONCAT(title, ' Answer Key Released')) AS title,
            department,
            qualification,
            CONCAT('job-details.php?id=', id) AS final_link,
            answer_key_updated_at AS sort_date,
            'job' AS source_type
        FROM jobs
        WHERE
            (answer_key_link IS NOT NULL AND answer_key_link != '')
            OR
            (answer_key_pdf IS NOT NULL AND answer_key_pdf != '')
    )

    ORDER BY sort_date DESC
");
if (!$result) {
    die("SQL Error: " . $conn->error);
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
        Latest Government Exam Answer Keys
    </h1>

    <ul style="padding:20px 30px;margin:0;">

        <?php if($result && $result->num_rows > 0){ ?>

            <?php while($row = $result->fetch_assoc()){ ?>

                <li style="margin-bottom:18px;line-height:1.6;">

                    <a href="<?php echo htmlspecialchars($row['final_link']); ?>"
                       <?php echo ($row['source_type'] == 'manual') ? 'target="_blank"' : ''; ?>
                       class="box-link">

                        <?php echo htmlspecialchars($row['title']); ?>

                    </a>

                    <?php if(!empty($row['department'])) { ?>
                        <br>
                        <small style="color:#555;">
                            Department:
                            <?php echo htmlspecialchars($row['department']); ?>
                        </small>
                    <?php } ?>

                    <?php if(!empty($row['qualification'])) { ?>
                        <br>
                        <small style="color:#777;">
                            Qualification:
                            <?php echo htmlspecialchars($row['qualification']); ?>
                        </small>
                    <?php } ?>

                </li>

            <?php } ?>

        <?php } else { ?>

            <li>No answer keys available.</li>

        <?php } ?>

    </ul>

    <?php include 'includes/footer.php'; ?>

</div>

</div>
</section>

</div>

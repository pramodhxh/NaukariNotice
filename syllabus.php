<?php
include 'includes/db.php';

$seoTitle = 'Government Exam Syllabus 2026 | NaukariNotice';
$seoDescription = 'Browse the latest government job exam syllabus and patterns with official PDF download links.';
$seoCanonical = rtrim(SITE_URL, '/') . '/syllabus.php';
$seoBreadcrumbs = [
    ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
    ['name' => 'Government Exam Syllabus', 'url' => $seoCanonical],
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
            qualification,
            syllabus_link AS final_link,
            created_at AS sort_date,
            'manual' AS source_type
        FROM syllabus
    )

    UNION ALL

    (
        SELECT
            id,
            COALESCE(NULLIF(syllabus_title, ''), title) AS title,
            department,
            qualification,
            CONCAT('job-details.php?id=', id) AS final_link,
            syllabus_updated_at AS sort_date,
            'job' AS source_type
        FROM jobs
        WHERE 
            (syllabus_link IS NOT NULL AND syllabus_link != '')
            OR
            (syllabus_pdf IS NOT NULL AND syllabus_pdf != '')
    )

    ORDER BY sort_date DESC
");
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
        Latest Government Exam Syllabus
    </h1>

    <!-- Syllabus List -->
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

                    <a href="<?php echo htmlspecialchars($row['final_link']); ?>"
   <?php echo ($row['source_type'] == 'manual') ? 'target="_blank"' : ''; ?>
   style="
        color:#0000EE;
        font-size:16px;
        text-decoration:underline;
   "
   onmouseover="this.style.color='#cc0000';"
   onmouseout="this.style.color='#0000EE';">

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

            <li>No syllabus available.</li>

        <?php } ?>
		

    </ul>
	<?php include 'includes/footer.php'; ?>

</div>

</div>
</section>





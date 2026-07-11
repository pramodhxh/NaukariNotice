<?php
include_once __DIR__ . '/db.php';

$sections = [
    ['title' => 'Latest Job', 'table' => 'jobs', 'show_more' => 'jobs.php'],
    ['title' => 'Result', 'table' => 'results', 'show_more' => 'results.php'],
    ['title' => 'Admit Card', 'table' => 'admit_cards', 'show_more' => 'admit-card.php'],
    ['title' => 'Answer Key', 'table' => 'answer_keys', 'show_more' => 'answer-keys.php'],
    ['title' => 'Syllabus', 'table' => 'syllabus', 'show_more' => 'syllabus.php'],
    ['title' => 'Admissions', 'table' => 'admissions', 'show_more' => 'admissions.php'],
    ['title' => 'Scholarships', 'table' => 'scholarships', 'show_more' => 'scholarships.php'],
    ['title' => 'Government Schemes', 'table' => 'schemes', 'show_more' => 'schemes.php'],
    ['title' => 'Important Links', 'table' => 'important_links', 'show_more' => 'important-links.php']
];
?>

<section style="padding:25px 0;background:#f5f5f5;">
<div class="container">

<div class="row g-3">

<?php foreach ($sections as $section) { ?>

<div class="col-lg-4 col-md-6">

<div style="
    background:#fff;
    border:2px solid #f2a100;
    border-radius:3px;
    min-height:520px;
    overflow:hidden;
">

    <div style="
        background:#a0003d;
        color:white;
        text-align:center;
        font-size:24px;
        font-weight:700;
        padding:8px 10px;
    ">
        <?php echo htmlspecialchars($section['title']); ?>
    </div>

    <ul style="
        padding:15px 15px 10px 30px;
        margin:0;
    ">

<?php
$table = $section['table'];

if ($table === 'admit_cards') {

    $query = "
        (
            SELECT
                id,
                title,
                created_at AS sort_date,
                'manual' AS source_type
            FROM admit_cards
        )

        UNION ALL

        (
            SELECT
                id,
                COALESCE(NULLIF(admit_card_title, ''), title) AS title,
                admit_card_updated_at AS sort_date,
                'job' AS source_type
            FROM jobs
            WHERE admit_card_link IS NOT NULL
              AND admit_card_link <> ''
        )

        ORDER BY sort_date DESC
        LIMIT 10
    ";

} elseif ($table === 'syllabus') {

    $query = "
        (
            SELECT
                id,
                title,
                created_at AS sort_date,
                'manual' AS source_type
            FROM syllabus
        )

        UNION ALL

        (
            SELECT
                id,
                COALESCE(NULLIF(syllabus_title, ''), title) AS title,
                syllabus_updated_at AS sort_date,
                'job' AS source_type
            FROM jobs
            WHERE
                (syllabus_link IS NOT NULL AND syllabus_link <> '')
                OR
                (syllabus_pdf IS NOT NULL AND syllabus_pdf <> '')
        )

        ORDER BY sort_date DESC
        LIMIT 10
    ";

} elseif ($table === 'answer_keys') {

    $query = "
        (
            SELECT
                id,
                title,
                created_at AS sort_date,
                'manual' AS source_type
            FROM answer_keys
        )

        UNION ALL

        (
            SELECT
                id,
                COALESCE(NULLIF(answer_key_title, ''), title) AS title,
                answer_key_updated_at AS sort_date,
                'job' AS source_type
            FROM jobs
            WHERE
                (answer_key_link IS NOT NULL AND answer_key_link <> '')
                OR
                (answer_key_pdf IS NOT NULL AND answer_key_pdf <> '')
        )

        ORDER BY sort_date DESC
        LIMIT 10
    ";

} elseif ($table === 'results') {

    $query = "
        (
            SELECT
                id,
                title,
                created_at AS sort_date,
                'manual' AS source_type
            FROM results
        )

        UNION ALL

        (
            SELECT
                id,
                COALESCE(
                    NULLIF(result_title, ''),
                    CONCAT(title, ' Result Declared')
                ) AS title,
                result_updated_at AS sort_date,
                'job' AS source_type
            FROM jobs
            WHERE
                (result_link_1 IS NOT NULL AND result_link_1 <> '')
                OR
                (result_link_2 IS NOT NULL AND result_link_2 <> '')
                OR
                (result_link_3 IS NOT NULL AND result_link_3 <> '')
                OR
                (result_pdf IS NOT NULL AND result_pdf <> '')
        )

        ORDER BY sort_date DESC
        LIMIT 10
    ";

} elseif ($table === 'important_links') {

    $query = "
        SELECT
            title,
            link_url
        FROM important_links
        WHERE status = 1
        ORDER BY id DESC
        LIMIT 10
    ";

} else {

    $query = "
        SELECT
            id,
            title
        FROM {$table}
        ORDER BY id DESC
        LIMIT 10
    ";
}

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        $url = $section['show_more'];
        $target = '';

        if ($table === 'jobs') {

            $url = 'job-details.php?id=' . (int)$row['id'] . '&from=jobs';

        } elseif ($table === 'important_links') {

            $url = $row['link_url'];
            $target = 'target="_blank" rel="noopener noreferrer"';

        } elseif ($table === 'results') {

            if (($row['source_type'] ?? '') === 'job') {
                $url = 'job-details.php?id=' . (int)$row['id'] . '&from=result';
            } else {
                $url = 'results.php';
            }

        } elseif ($table === 'admit_cards') {

            if (($row['source_type'] ?? '') === 'job') {
                $url = 'job-details.php?id=' . (int)$row['id'] . '&from=admit_card';
            } else {
                $url = 'admit-card.php';
            }

        } elseif ($table === 'answer_keys') {

            if (($row['source_type'] ?? '') === 'job') {
                $url = 'job-details.php?id=' . (int)$row['id'] . '&from=answer_key';
            } else {
                $url = 'answer-keys.php';
            }

        } elseif ($table === 'syllabus') {

            if (($row['source_type'] ?? '') === 'job') {
                $url = 'job-details.php?id=' . (int)$row['id'] . '&from=syllabus';
            } else {
                $url = 'syllabus.php';
            }

        } elseif ($table === 'admissions') {

            $url = 'admissions.php';

        } elseif ($table === 'scholarships') {

            $url = 'scholarships.php';

        } elseif ($table === 'schemes') {

            $url = 'schemes.php';
        }
?>

<li style="margin-bottom:18px;line-height:1.5;">

<a href="<?php echo htmlspecialchars($url); ?>"
   <?php echo $target; ?>
   class="box-link"
   data-link-id="<?php echo md5($url . ($row['title'] ?? '')); ?>">

    <?php echo htmlspecialchars($row['title'] ?? 'Untitled'); ?>

</a>

</li>

<?php
    }

} else {
?>

<li>No updates available</li>

<?php } ?>

    </ul>

    <div style="
        text-align:center;
        border-top:1px solid #ddd;
        padding:10px;
        background:#fafafa;
    ">
        <a href="<?php echo htmlspecialchars($section['show_more']); ?>"
           style="
                color:#a0003d;
                font-weight:700;
                text-decoration:none;
           ">
            View More »
        </a>
    </div>

</div>

</div>

<?php } ?>

</div>

</div>
</section>

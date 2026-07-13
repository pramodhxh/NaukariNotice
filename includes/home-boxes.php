<?php
include_once __DIR__ . '/db.php';
require_once __DIR__ . '/url-helper.php';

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
<div style="background:#fff;border:2px solid #f2a100;border-radius:3px;min-height:520px;overflow:hidden;">

    <div style="background:#a0003d;color:white;text-align:center;font-size:24px;font-weight:700;padding:8px 10px;">
        <?php echo htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8'); ?>
    </div>

    <ul style="padding:15px 15px 10px 30px;margin:0;">

<?php
if ($section['table'] === 'admit_cards') {
    $query = "
        (
            SELECT id, title, NULL AS slug, 'manual' AS source_type
            FROM admit_cards
        )
        UNION ALL
        (
            SELECT
                id,
                COALESCE(NULLIF(admit_card_title, ''), title) AS title,
                slug,
                'job' AS source_type
            FROM jobs
            WHERE admit_card_link IS NOT NULL
              AND admit_card_link != ''
        )
        ORDER BY id DESC
        LIMIT 10
    ";
} elseif ($section['table'] === 'syllabus') {
    $query = "
        (
            SELECT id, title, NULL AS slug, 'manual' AS source_type
            FROM syllabus
        )
        UNION ALL
        (
            SELECT
                id,
                COALESCE(NULLIF(syllabus_title, ''), title) AS title,
                slug,
                'job' AS source_type
            FROM jobs
            WHERE
                (syllabus_link IS NOT NULL AND syllabus_link != '')
                OR
                (syllabus_pdf IS NOT NULL AND syllabus_pdf != '')
        )
        ORDER BY id DESC
        LIMIT 10
    ";
} elseif ($section['table'] === 'answer_keys') {
    $query = "
        (
            SELECT id, title, NULL AS slug, 'manual' AS source_type
            FROM answer_keys
        )
        UNION ALL
        (
            SELECT
                id,
                COALESCE(NULLIF(answer_key_title, ''), title) AS title,
                slug,
                'job' AS source_type
            FROM jobs
            WHERE
                (answer_key_link IS NOT NULL AND answer_key_link != '')
                OR
                (answer_key_pdf IS NOT NULL AND answer_key_pdf != '')
        )
        ORDER BY id DESC
        LIMIT 10
    ";
} elseif ($section['table'] === 'important_links') {
    $query = "
        SELECT title, link_url
        FROM important_links
        WHERE status = 1
        ORDER BY id DESC
        LIMIT 10
    ";
} elseif ($section['table'] === 'jobs') {
    $query = "
        SELECT id, title, slug
        FROM jobs
        ORDER BY id DESC
        LIMIT 10
    ";
} else {
    $query = "
        SELECT id, title
        FROM {$section['table']}
        ORDER BY id DESC
        LIMIT 10
    ";
}

$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $target = '';

        if ($section['table'] === 'jobs') {
            $url = jobPublicUrl($row, 'jobs');
        } elseif ($section['table'] === 'important_links') {
            $url = (string) ($row['link_url'] ?? '');
            $target = 'target="_blank" rel="noopener noreferrer"';
        } elseif ($section['table'] === 'results') {
            $url = 'results.php';
        } elseif ($section['table'] === 'admit_cards') {
            $url = (($row['source_type'] ?? '') === 'job')
                ? jobPublicUrl($row, 'admit_card')
                : 'admit-card.php';
        } elseif ($section['table'] === 'answer_keys') {
            $url = (($row['source_type'] ?? '') === 'job')
                ? jobPublicUrl($row, 'answer_key')
                : 'answer-keys.php';
        } elseif ($section['table'] === 'syllabus') {
            $url = (($row['source_type'] ?? '') === 'job')
                ? jobPublicUrl($row, 'syllabus')
                : 'syllabus.php';
        } elseif ($section['table'] === 'admissions') {
            $url = 'admissions.php';
        } elseif ($section['table'] === 'scholarships') {
            $url = 'scholarships.php';
        } elseif ($section['table'] === 'schemes') {
            $url = 'schemes.php';
        } else {
            $url = $section['show_more'];
        }
?>

<li style="margin-bottom:18px;line-height:1.5;">
    <a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"
       <?php echo $target; ?>
       class="box-link"
       data-link-id="<?php echo md5($url . ($row['title'] ?? '')); ?>">
        <?php echo htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
    </a>
</li>

<?php
    }
} else {
?>
<li>No updates available</li>
<?php } ?>

    </ul>

    <div style="text-align:center;border-top:1px solid #ddd;padding:10px;background:#fafafa;">
        <a href="<?php echo htmlspecialchars($section['show_more'], ENT_QUOTES, 'UTF-8'); ?>"
           style="color:#a0003d;font-weight:700;text-decoration:none;">
            View More »
        </a>
    </div>

</div>
</div>

<?php } ?>

</div>
</div>
</section>

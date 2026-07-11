<?php
include 'includes/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid Job ID');
}

$id = (int) $_GET['id'];

$from = $_GET['from'] ?? 'jobs';

$allowedSources = [
    'jobs',
    'syllabus',
    'admit_card',
    'answer_key',
    'result'
];

if (!in_array($from, $allowedSources, true)) {
    $from = 'jobs';
}

$stmt = $conn->prepare("
    SELECT jobs.*, categories.name AS category_name
    FROM jobs
    LEFT JOIN categories ON jobs.category_id = categories.id
    WHERE jobs.id = ?
");

if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}

$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die('Job not found');
}

$job = $result->fetch_assoc();

function e($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function hasValue($value): bool {
    return trim((string) ($value ?? '')) !== '';
}

function formatBulletText($text): void {
    $text = trim((string) ($text ?? ''));

    echo '<ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">';

    if ($text === '') {
        echo '<li>Not Available</li></ul>';
        return;
    }

    $lines = preg_split('/\r\n|\r|\n/', $text);

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        if (strpos($line, ':') !== false) {
            [$label, $value] = explode(':', $line, 2);
            echo '<li>' . e(trim($label)) . ' : <strong style="color:#000;">' . e(trim($value)) . '</strong></li>';
        } else {
            echo '<li>' . e($line) . '</li>';
        }
    }

    echo '</ul>';
}

function sectionBox($title, $content): void {
    if (!hasValue($content)) {
        return;
    }

    echo '<div style="background:#a0003d;color:#fff;padding:10px;margin-top:25px;font-size:22px;font-weight:700;text-align:center;">' . e($title) . '</div>';
    echo '<div style="border:2px solid #f2a100;padding:18px;background:#fff;">';
    formatBulletText($content);
    echo '</div>';
}

include 'includes/header.php';
?>

<div class="site-shell">

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';
?>

<style>
    .job-section-title{
        background:#a0003d;
        color:#fff;
        padding:10px;
        margin-top:25px;
        font-size:22px;
        font-weight:700;
        text-align:center;
    }

    .job-section-body{
        border:2px solid #f2a100;
        padding:18px;
        background:#fff;
    }

    .important-links-table td{
        vertical-align:middle;
    }

    .important-links-table .link-label{
        width:52%;
        font-weight:700;
        text-align:left;
    }

    .important-links-table .link-action{
        text-align:center;
    }

    .important-links-table .btn{
        margin:3px;
    }

    @media (max-width: 576px){
        .important-links-table .link-label,
        .important-links-table .link-action{
            width:auto;
        }
    }
</style>

<section style="background:#f5f5f5;padding:30px 0;min-height:100vh;">
<div class="container">
<div class="row g-4">

<div class="col-lg-8">
<div style="background:#fff;border:2px solid #f2a100;border-radius:4px;overflow:hidden;">

<div style="background:#a0003d;color:#fff;padding:15px;text-align:center;font-size:26px;font-weight:700;">
    <?php echo e($job['title']); ?>
</div>

<div style="padding:20px;">

<?php if (hasValue($job['post_update'])) { ?>
<p style="font-weight:700;color:#a0003d;">
    Post Date / Update :
    <strong style="color:#000;"><?php echo e($job['post_update']); ?></strong>
</p>
<?php } ?>

<?php
if (hasValue($job['short_info'])) {
    sectionBox('Short Information', $job['short_info']);
} elseif (hasValue($job['short_description'])) {
    sectionBox('Short Information', $job['short_description']);
}
?>

<div class="job-section-title">Vacancy Details</div>
<div class="job-section-body">

<?php if (hasValue($job['vacancies']) || hasValue($job['location']) || hasValue($job['salary'])) { ?>
<ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
    <?php if (hasValue($job['vacancies'])) { ?>
        <li>Total Vacancies : <strong><?php echo e($job['vacancies']); ?></strong></li>
    <?php } ?>

    <?php if (hasValue($job['location'])) { ?>
        <li>Job Location : <strong><?php echo e($job['location']); ?></strong></li>
    <?php } ?>

    <?php if (hasValue($job['salary'])) { ?>
        <li>Salary / Pay Scale : <strong><?php echo e($job['salary']); ?></strong></li>
    <?php } ?>
</ul>
<?php } ?>

<?php
$vacancyQuery = $conn->prepare('SELECT * FROM job_post_details WHERE job_id = ? ORDER BY id ASC');
$vacancies = [];

if ($vacancyQuery) {
    $vacancyQuery->bind_param('i', $id);
    $vacancyQuery->execute();
    $vacancyResult = $vacancyQuery->get_result();

    while ($vacancyRow = $vacancyResult->fetch_assoc()) {
        $vacancies[] = $vacancyRow;
    }
}

$showState = false;
$showTotal = false;
$showUR = false;
$showEWS = false;
$showOBC = false;
$showSC = false;
$showST = false;
$showEligibility = false;

foreach ($vacancies as $vacancyRow) {
    if (hasValue($vacancyRow['state_name'] ?? '')) $showState = true;
    if (($vacancyRow['total_post'] ?? '') !== '' && $vacancyRow['total_post'] !== null) $showTotal = true;
    if (($vacancyRow['ur_post'] ?? '') !== '' && $vacancyRow['ur_post'] !== null) $showUR = true;
    if (($vacancyRow['ews_post'] ?? '') !== '' && $vacancyRow['ews_post'] !== null) $showEWS = true;
    if (($vacancyRow['obc_post'] ?? '') !== '' && $vacancyRow['obc_post'] !== null) $showOBC = true;
    if (($vacancyRow['sc_post'] ?? '') !== '' && $vacancyRow['sc_post'] !== null) $showSC = true;
    if (($vacancyRow['st_post'] ?? '') !== '' && $vacancyRow['st_post'] !== null) $showST = true;
    if (hasValue($vacancyRow['eligibility'] ?? '')) $showEligibility = true;
}
?>

<?php if (count($vacancies) > 0) { ?>
<div class="table-responsive mt-3">
<table class="table table-bordered table-striped mb-0">
<thead class="table-warning">
<tr>
    <?php if ($showState) { ?><th>State</th><?php } ?>
    <th>Post Name</th>
    <?php if ($showTotal) { ?><th>Total</th><?php } ?>
    <?php if ($showUR) { ?><th>UR</th><?php } ?>
    <?php if ($showEWS) { ?><th>EWS</th><?php } ?>
    <?php if ($showOBC) { ?><th>OBC</th><?php } ?>
    <?php if ($showSC) { ?><th>SC</th><?php } ?>
    <?php if ($showST) { ?><th>ST</th><?php } ?>
    <?php if ($showEligibility) { ?><th>Eligibility</th><?php } ?>
</tr>
</thead>
<tbody>
<?php foreach ($vacancies as $vac) { ?>
<tr>
    <?php if ($showState) { ?><td><?php echo e($vac['state_name']); ?></td><?php } ?>
    <td><strong><?php echo e($vac['post_name']); ?></strong></td>
    <?php if ($showTotal) { ?><td><?php echo e($vac['total_post']); ?></td><?php } ?>
    <?php if ($showUR) { ?><td><?php echo e($vac['ur_post']); ?></td><?php } ?>
    <?php if ($showEWS) { ?><td><?php echo e($vac['ews_post']); ?></td><?php } ?>
    <?php if ($showOBC) { ?><td><?php echo e($vac['obc_post']); ?></td><?php } ?>
    <?php if ($showSC) { ?><td><?php echo e($vac['sc_post']); ?></td><?php } ?>
    <?php if ($showST) { ?><td><?php echo e($vac['st_post']); ?></td><?php } ?>

    <?php if ($showEligibility) { ?>
    <td>
        <?php
        $eligibilityText = trim((string) ($vac['eligibility'] ?? ''));
        if ($eligibilityText !== '') {
            $points = preg_split('/\r\n|\r|\n/', $eligibilityText);
            echo '<ul style="margin:0;padding-left:18px;line-height:1.7;">';
            foreach ($points as $point) {
                $point = trim($point);
                if ($point !== '') {
                    echo '<li>' . e($point) . '</li>';
                }
            }
            echo '</ul>';
        } else {
            echo '-';
        }
        ?>
    </td>
    <?php } ?>
</tr>
<?php } ?>
</tbody>
</table>
</div>
<?php } ?>

</div>

<div class="job-section-title">Important Dates</div>
<div class="job-section-body">
<ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
    <?php if (hasValue($job['start_date'])) { ?><li>Application Begin : <strong><?php echo e($job['start_date']); ?></strong></li><?php } ?>
    <?php if (hasValue($job['last_date'])) { ?><li>Last Date for Apply Online : <strong><?php echo e($job['last_date']); ?></strong></li><?php } ?>
    <?php if (hasValue($job['exam_date'])) { ?><li>Exam Date : <strong><?php echo e($job['exam_date']); ?></strong></li><?php } ?>
    <?php if (hasValue($job['admit_card_date'])) { ?><li>Admit Card Available : <strong><?php echo e($job['admit_card_date']); ?></strong></li><?php } ?>
    <?php if (hasValue($job['result_date'])) { ?><li>Result Available : <strong><?php echo e($job['result_date']); ?></strong></li><?php } ?>
    <?php if (hasValue($job['interview_date'])) { ?><li>Interview Date : <strong><?php echo e($job['interview_date']); ?></strong></li><?php } ?>
</ul>
</div>

<?php sectionBox('Application Fee', $job['application_fee']); ?>

<div class="job-section-title">Age Limit &amp; Eligibility</div>
<div class="job-section-body">
    <?php formatBulletText($job['age_limit']); ?>

    <?php if (hasValue($job['qualification'])) { ?>
    <ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
        <li>Qualification : <strong><?php echo e($job['qualification']); ?></strong></li>
    </ul>
    <?php } ?>
</div>

<?php
sectionBox('Selection Process', $job['selection_process']);
sectionBox('How To Apply', $job['how_to_apply']);
sectionBox('Important Instructions', $job['important_instructions']);
sectionBox('Job Description', $job['description']);
?>

<div class="job-section-title">Important Links</div>
<div class="job-section-body">
<div class="table-responsive">
<table class="table table-bordered important-links-table mb-0">
<tbody>

<?php
$customLinkRows = [];

$customLinksStmt = $conn->prepare(
    'SELECT * FROM job_important_links
     WHERE job_id = ?
     ORDER BY sort_order ASC, id ASC'
);

if ($customLinksStmt) {
    $customLinksStmt->bind_param('i', $id);
    $customLinksStmt->execute();
    $customLinksResult = $customLinksStmt->get_result();

    while ($customLink = $customLinksResult->fetch_assoc()) {
        if (
            hasValue($customLink['link_title'] ?? '') &&
            hasValue($customLink['link_url'] ?? '')
        ) {
            $customLinkRows[] = $customLink;
        }
    }
}

$hasResult =
    hasValue($job['result_link_1'] ?? '') ||
    hasValue($job['result_link_2'] ?? '') ||
    hasValue($job['result_link_3'] ?? '') ||
    hasValue($job['result_pdf'] ?? '');

$availableLinkTypes = [];

if (hasValue($job['apply_link'] ?? '')) {
    $availableLinkTypes[] = 'apply';
}

if (
    hasValue($job['notification_link'] ?? '') ||
    hasValue($job['notification_pdf'] ?? '')
) {
    $availableLinkTypes[] = 'notification';
}

if (hasValue($job['official_website'] ?? '')) {
    $availableLinkTypes[] = 'official';
}

if (count($customLinkRows) > 0) {
    $availableLinkTypes[] = 'custom';
}

if (
    hasValue($job['syllabus_link'] ?? '') ||
    hasValue($job['syllabus_pdf'] ?? '')
) {
    $availableLinkTypes[] = 'syllabus';
}

if (hasValue($job['admit_card_link'] ?? '')) {
    $availableLinkTypes[] = 'admit_card';
}

if (
    hasValue($job['answer_key_link'] ?? '') ||
    hasValue($job['answer_key_pdf'] ?? '')
) {
    $availableLinkTypes[] = 'answer_key';
}

if ($hasResult) {
    $availableLinkTypes[] = 'result';
}

/*
 * Default order when opened from Latest Jobs:
 * Apply Online → Notification → Official Website → Custom Links
 * → Syllabus → Admit Card → Answer Key → Result
 */
$baseOrder = [
    'apply',
    'notification',
    'official',
    'custom',
    'syllabus',
    'admit_card',
    'answer_key',
    'result'
];

$priorityMap = [
    'jobs'       => null,
    'syllabus'   => 'syllabus',
    'admit_card' => 'admit_card',
    'answer_key' => 'answer_key',
    'result'     => 'result'
];

$priorityType = $priorityMap[$from] ?? null;

$linkOrder = $baseOrder;

if ($priorityType !== null) {
    $linkOrder = array_values(
        array_unique(
            array_merge([$priorityType], $baseOrder)
        )
    );
}

$linkOrder = array_values(
    array_filter(
        $linkOrder,
        static function ($type) use ($availableLinkTypes) {
            return in_array($type, $availableLinkTypes, true);
        }
    )
);

foreach ($linkOrder as $linkType) {

    if ($linkType === 'apply') {
?>
<tr>
    <td class="link-label">Apply Online</td>
    <td class="link-action">
        <?php if (filter_var($job['apply_link'], FILTER_VALIDATE_URL)) { ?>
            <a href="<?php echo e($job['apply_link']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">
                <?php
                echo e(
                    hasValue($job['apply_button_text'] ?? '')
                        ? $job['apply_button_text']
                        : 'Apply Online'
                );
                ?>
            </a>
        <?php } else { ?>
            <span class="btn btn-secondary btn-sm disabled">
                <?php echo e($job['apply_link']); ?>
            </span>
        <?php } ?>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'notification') {
?>
<tr>
    <td class="link-label">Notification</td>
    <td class="link-action">
        <?php if (hasValue($job['notification_link'] ?? '')) { ?>
            <a href="<?php echo e($job['notification_link']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-danger btn-sm">
                Download Notification
            </a>
        <?php } else { ?>
            <a href="uploads/pdf/<?php echo e($job['notification_pdf']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-danger btn-sm">
                Download Notification
            </a>
        <?php } ?>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'official') {
?>
<tr>
    <td class="link-label">Official Website</td>
    <td class="link-action">
        <a href="<?php echo e($job['official_website']); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-primary btn-sm">
            Official Website
        </a>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'custom') {
        foreach ($customLinkRows as $customLink) {
?>
<tr>
    <td class="link-label"><?php echo e($customLink['link_title']); ?></td>
    <td class="link-action">
        <a href="<?php echo e($customLink['link_url']); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-primary btn-sm">
            <?php
            echo e(
                hasValue($customLink['link_text'] ?? '')
                    ? $customLink['link_text']
                    : 'Click Here'
            );
            ?>
        </a>
    </td>
</tr>
<?php
        }
        continue;
    }

    if ($linkType === 'syllabus') {
?>
<tr>
    <td class="link-label">Syllabus</td>
    <td class="link-action">
        <?php if (hasValue($job['syllabus_link'] ?? '')) { ?>
            <a href="<?php echo e($job['syllabus_link']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-info btn-sm">
                <?php
                echo e(
                    hasValue($job['syllabus_button_text'] ?? '')
                        ? $job['syllabus_button_text']
                        : 'Download Syllabus'
                );
                ?>
            </a>
        <?php } else { ?>
            <a href="uploads/pdf/<?php echo e($job['syllabus_pdf']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-info btn-sm">
                <?php
                echo e(
                    hasValue($job['syllabus_button_text'] ?? '')
                        ? $job['syllabus_button_text']
                        : 'Download Syllabus'
                );
                ?>
            </a>
        <?php } ?>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'admit_card') {
?>
<tr>
    <td class="link-label">Admit Card</td>
    <td class="link-action">
        <a href="<?php echo e($job['admit_card_link']); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-warning btn-sm">
            <?php
            echo e(
                hasValue($job['admit_card_button_text'] ?? '')
                    ? $job['admit_card_button_text']
                    : 'Download Admit Card'
            );
            ?>
        </a>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'answer_key') {
?>
<tr>
    <td class="link-label">Answer Key</td>
    <td class="link-action">
        <?php if (hasValue($job['answer_key_link'] ?? '')) { ?>
            <a href="<?php echo e($job['answer_key_link']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-dark btn-sm">
                <?php
                echo e(
                    hasValue($job['answer_key_button_text'] ?? '')
                        ? $job['answer_key_button_text']
                        : 'Download Answer Key'
                );
                ?>
            </a>
        <?php } else { ?>
            <a href="uploads/pdf/<?php echo e($job['answer_key_pdf']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-dark btn-sm">
                <?php
                echo e(
                    hasValue($job['answer_key_button_text'] ?? '')
                        ? $job['answer_key_button_text']
                        : 'Download Answer Key'
                );
                ?>
            </a>
        <?php } ?>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'result') {
?>
<tr>
    <td class="link-label">
        <?php
        echo e(
            hasValue($job['result_button_text'] ?? '')
                ? $job['result_button_text']
                : 'Download Result'
        );
        ?>
    </td>
    <td class="link-action">
        <?php if (hasValue($job['result_link_1'] ?? '')) { ?>
            <a href="<?php echo e($job['result_link_1']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">
                Server 1
            </a>
        <?php } ?>

        <?php if (hasValue($job['result_link_2'] ?? '')) { ?>
            <a href="<?php echo e($job['result_link_2']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">
                Server 2
            </a>
        <?php } ?>

        <?php if (hasValue($job['result_link_3'] ?? '')) { ?>
            <a href="<?php echo e($job['result_link_3']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">
                Server 3
            </a>
        <?php } ?>

        <?php if (hasValue($job['result_pdf'] ?? '')) { ?>
            <a href="uploads/pdf/<?php echo e($job['result_pdf']); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-danger btn-sm">
                Result PDF
            </a>
        <?php } ?>
    </td>
</tr>
<?php
    }
}
?>

</tbody>
</table>
</div>
</div>
</div>

</div>
</div>

<div class="col-lg-4">

<div style="background:#fff;border:2px solid #f2a100;border-radius:4px;overflow:hidden;">
<div style="background:#a0003d;color:#fff;padding:10px;font-size:22px;font-weight:700;text-align:center;">
    Latest Jobs
</div>

<ul style="padding:15px 20px 10px 30px;margin:0;">
<?php
$latest = $conn->query('SELECT id, title FROM jobs ORDER BY id DESC LIMIT 8');
if ($latest && $latest->num_rows > 0) {
    while ($latestJob = $latest->fetch_assoc()) {
?>
<li style="margin-bottom:14px;line-height:1.5;">
    <a href="job-details.php?id=<?php echo (int) $latestJob['id']; ?>&amp;from=jobs"
       style="color:#0000EE;text-decoration:underline;font-size:15px;"
       onmouseover="this.style.color='#cc0000';"
       onmouseout="this.style.color='#0000EE';">
        <?php echo e($latestJob['title']); ?>
    </a>
</li>
<?php
    }
}
?>
</ul>
</div>

<div style="background:#fff;border:2px solid #f2a100;border-radius:4px;overflow:hidden;margin-top:25px;">
<div style="background:#a0003d;color:#fff;padding:10px;font-size:22px;font-weight:700;text-align:center;">
    Advertisement
</div>
<div style="padding:35px;text-align:center;">Google AdSense Area</div>
</div>

</div>

</div>
</div>
</section>

<?php include 'includes/footer.php'; ?>

</div>

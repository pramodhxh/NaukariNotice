<?php
include 'includes/db.php';
require_once 'includes/url-helper.php';

/*
 * Admin preview mode reuses this exact public rendering template.
 * A draft can only be previewed by an authenticated administrator.
 */
$isPreviewMode = isset($_GET['preview']) && $_GET['preview'] === '1';

if ($isPreviewMode) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $isAdminAuthenticated = !empty($_SESSION['admin_id'])
        || !empty($_SESSION['admin_logged_in']);

    if (!$isAdminAuthenticated) {
        http_response_code(403);
        exit('Administrator login required for preview.');
    }
}

$slug = trim((string) ($_GET['slug'] ?? ''));
$id = isset($_GET['id']) && is_numeric($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($slug === '' && $id < 1) {
    http_response_code(404);
    die('Job not found');
}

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

if ($slug !== '') {
    $stmt = $conn->prepare("
        SELECT jobs.*, categories.name AS category_name
        FROM jobs
        LEFT JOIN categories ON jobs.category_id = categories.id
        WHERE jobs.slug = ?
        LIMIT 1
    ");

    if (!$stmt) {
        die('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param('s', $slug);
} else {
    $stmt = $conn->prepare("
        SELECT jobs.*, categories.name AS category_name
        FROM jobs
        LEFT JOIN categories ON jobs.category_id = categories.id
        WHERE jobs.id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        die('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param('i', $id);
}

$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die('Job not found');
}

$job = $result->fetch_assoc();
$id = (int) $job['id'];

/* Drafts and trashed records must never be available as normal public pages. */
$publicationStatus = (string) ($job['publication_status'] ?? 'published');
$isDeleted = !empty($job['deleted_at']);

if (!$isPreviewMode && ($publicationStatus !== 'published' || $isDeleted)) {
    http_response_code(404);
    exit('Job not found');
}

$canonicalJobUrl = jobPublicUrl($job, 'jobs');

/*
 * Permanently redirect legacy ID-based URLs to the final slug URL.
 * Query parameter "from" is preserved only for module button ordering.
 */
if (!$isPreviewMode && $slug === '' && $id > 0 && !headers_sent()) {
    $redirectUrl = jobPublicUrl($job, $from);
    header('Location: ' . $redirectUrl, true, 301);
    exit;
}

/*
 * Dynamic SEO values for the central includes/seo.php engine.
 * These variables are read by includes/header.php before the page is rendered.
 */
$seoJobTitle = trim((string) ($job['title'] ?? ''));
$seoDepartment = trim((string) ($job['department'] ?? ''));
$seoQualification = trim((string) ($job['qualification'] ?? ''));
$seoLocation = trim((string) ($job['location'] ?? ''));
$seoVacancies = trim((string) ($job['vacancies'] ?? ''));
$seoShortInfo = trim((string) (
    $job['short_info']
    ?? $job['short_description']
    ?? $job['description']
    ?? ''
));

$seoSuffixMap = [
    'jobs'       => 'Apply Online',
    'syllabus'   => 'Syllabus Download',
    'admit_card' => 'Admit Card Download',
    'answer_key' => 'Answer Key Download',
    'result'     => 'Result Download'
];

$seoSuffix = $seoSuffixMap[$from] ?? 'Apply Online';

$seoTitle = $seoJobTitle !== ''
    ? ($isPreviewMode ? 'Preview: ' : '') . $seoJobTitle . ' ' . $seoSuffix . ' | Naukari Notice'
    : 'Government Job Details | Naukari Notice';

$seoDescriptionParts = [];

if ($seoJobTitle !== '') {
    $seoDescriptionParts[] = $seoSuffix . ' for ' . $seoJobTitle . '.';
}

if ($seoVacancies !== '' && $seoVacancies !== '0') {
    $seoDescriptionParts[] = 'Check ' . $seoVacancies . ' vacancies.';
}

if ($seoQualification !== '') {
    $seoDescriptionParts[] = 'Qualification: ' . $seoQualification . '.';
}

if ($seoLocation !== '') {
    $seoDescriptionParts[] = 'Location: ' . $seoLocation . '.';
}

if ($seoDepartment !== '') {
    $seoDescriptionParts[] = 'Department: ' . $seoDepartment . '.';
}

if ($seoShortInfo !== '') {
    $seoDescriptionParts[] = $seoShortInfo;
}

$seoDescription = implode(' ', $seoDescriptionParts);

if ($seoDescription === '') {
    $seoDescription = 'View government job details, eligibility, important dates, vacancies, notification and official links on Naukari Notice.';
}

$seoCanonical = $canonicalJobUrl;

$seoType = 'article';
$seoRobots = $isPreviewMode ? 'noindex,nofollow,noarchive' : 'index,follow';

/* NaukriNotice job breadcrumbs v3.1 */
$seoBreadcrumbs = [
    [
        'name' => 'Home',
        'url' => rtrim((string) SITE_URL, '/') . '/'
    ],
    [
        'name' => 'Latest Jobs',
        'url' => rtrim((string) SITE_URL, '/') . '/jobs.php'
    ],
    [
        'name' => $seoJobTitle !== '' ? $seoJobTitle : 'Job Details',
        'url' => $canonicalJobUrl
    ]
];

/**
 * Convert common admin-entered date formats to ISO 8601 dates.
 * Returns an empty string when the value cannot be parsed reliably.
 */
function jobSchemaDate($value): string
{
    $value = trim((string) ($value ?? ''));

    if ($value === '') {
        return '';
    }

    $value = preg_replace('/\s*\|\s*.*/', '', $value);
    $value = trim($value);

    $formats = [
        'Y-m-d',
        'Y-m-d H:i:s',
        'd/m/Y',
        'd-m-Y',
        'd.m.Y',
        'd F Y',
        'j F Y',
        'd M Y',
        'j M Y'
    ];

    foreach ($formats as $format) {
        $date = DateTime::createFromFormat('!' . $format, $value);

        if ($date instanceof DateTime) {
            $errors = DateTime::getLastErrors();

            if ($errors === false || (
                (int) ($errors['warning_count'] ?? 0) === 0 &&
                (int) ($errors['error_count'] ?? 0) === 0
            )) {
                return $date->format('Y-m-d');
            }
        }
    }

    return '';
}

/**
 * Build a complete HTML description using only information visible on this page.
 */
function jobSchemaDescription(array $job): string
{
    $parts = [];

    $shortInfo = trim((string) (
        $job['short_info']
        ?? $job['short_description']
        ?? ''
    ));

    if ($shortInfo !== '') {
        $parts[] = '<p>' . htmlspecialchars(
            preg_replace('/\s+/u', ' ', strip_tags($shortInfo)),
            ENT_QUOTES,
            'UTF-8'
        ) . '</p>';
    }

    $listItems = [];

    $visibleFields = [
        'department' => 'Department',
        'qualification' => 'Qualification',
        'vacancies' => 'Total vacancies',
        'location' => 'Job location',
        'salary' => 'Salary / pay scale',
        'age_limit' => 'Age limit',
        'selection_process' => 'Selection process',
        'start_date' => 'Application start date',
        'last_date' => 'Application last date'
    ];

    foreach ($visibleFields as $field => $label) {
        $value = trim((string) ($job[$field] ?? ''));

        if ($value === '' || $value === '0' || $value === '0.00') {
            continue;
        }

        $value = preg_replace('/\s+/u', ' ', strip_tags($value));

        $listItems[] = '<li>'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
            . ': '
            . htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
            . '</li>';
    }

    if ($listItems !== []) {
        $parts[] = '<ul>' . implode('', $listItems) . '</ul>';
    }

    $longDescription = trim((string) ($job['description'] ?? ''));

    if ($longDescription !== '') {
        $parts[] = '<p>' . htmlspecialchars(
            preg_replace('/\s+/u', ' ', strip_tags($longDescription)),
            ENT_QUOTES,
            'UTF-8'
        ) . '</p>';
    }

    return implode('', $parts);
}

$jobPostingSchema = [];

$schemaTitle = trim((string) ($job['title'] ?? ''));
$schemaEmployer = trim((string) ($job['department'] ?? ''));
$schemaLocation = trim((string) ($job['location'] ?? ''));
$schemaDatePosted = jobSchemaDate(
    $job['created_at']
    ?? $job['post_date']
    ?? $job['post_update']
    ?? ''
);
$schemaValidThrough = jobSchemaDate($job['last_date'] ?? '');
$schemaDescription = jobSchemaDescription($job);

if (
    $schemaTitle !== '' &&
    $schemaEmployer !== '' &&
    $schemaLocation !== '' &&
    $schemaDatePosted !== '' &&
    $schemaDescription !== ''
) {
    $jobPostingSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $schemaTitle,
        'description' => $schemaDescription,
        'datePosted' => $schemaDatePosted,
        'hiringOrganization' => [
            '@type' => 'Organization',
            'name' => $schemaEmployer
        ],
        'jobLocation' => [
            '@type' => 'Place',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $schemaLocation,
                'addressCountry' => 'IN'
            ]
        ],
        'url' => $seoCanonical
    ];

    if ($schemaValidThrough !== '') {
        $jobPostingSchema['validThrough'] = $schemaValidThrough . 'T23:59:59+05:30';
    }

    if (trim((string) ($job['qualification'] ?? '')) !== '') {
        $jobPostingSchema['qualifications'] = trim(
            (string) $job['qualification']
        );
    }

    if (trim((string) ($job['vacancies'] ?? '')) !== '') {
        $jobPostingSchema['totalJobOpenings'] = (int) $job['vacancies'];
    }

    if (filter_var((string) ($job['apply_link'] ?? ''), FILTER_VALIDATE_URL)) {
        $jobPostingSchema['directApply'] = false;
    }
}

function e($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function hasValue($value): bool {
    return trim((string) ($value ?? '')) !== '';
}

/** Optional public fields: blank, NULL and automatic zero are hidden. */
function hasDisplayValue($value): bool {
    $value = trim((string) ($value ?? ''));
    return $value !== '' && $value !== '0' && $value !== '0.00';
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


function renderCustomSections($json): void {
    $sections = json_decode((string) $json, true);
    if (!is_array($sections)) return;
    foreach ($sections as $section) {
        $heading = trim((string) ($section['heading'] ?? 'Additional Information'));
        $content = trim((string) ($section['content'] ?? ''));
        if ($content === '') continue;
        $type = in_array(($section['type'] ?? 'bullet'), ['bullet','numbered','text'], true) ? $section['type'] : 'bullet';
        $color = preg_match('/^#[0-9a-f]{6}$/i', (string) ($section['color'] ?? '')) ? $section['color'] : '#212529';
        $decoration = !empty($section['underline']) ? 'text-decoration:underline;' : '';
        echo '<div class="job-section-title">' . e($heading) . '</div><div class="job-section-body" style="color:' . e($color) . ';' . $decoration . '">';
        if ($type === 'text') echo '<div style="white-space:pre-line;line-height:1.8">' . e($content) . '</div>';
        else {
            $tag = $type === 'numbered' ? 'ol' : 'ul';
            echo '<' . $tag . ' style="margin:0;padding-left:25px;line-height:2;font-size:16px;">';
            foreach (preg_split('/\\r\\n|\\r|\\n/', $content) as $line) if (trim($line) !== '') echo '<li>' . e(trim($line)) . '</li>';
            echo '</' . $tag . '>';
        }
        echo '</div>';
    }
}

function sectionBox($title, $content): void {
    if (!hasValue($content)) {
        return;
    }

    echo '<div class="job-section-title">' . e($title) . '</div>';
    echo '<div style="border:2px solid #f2a100;padding:18px;background:#fff;">';
    formatBulletText($content);
    echo '</div>';
}

include 'includes/header.php';

if ($jobPostingSchema !== []) {
    echo '<script type="application/ld+json">'
        . json_encode(
            $jobPostingSchema,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        )
        . '</script>';
} else {
    $missingSchemaFields = [];

    if ($schemaTitle === '') {
        $missingSchemaFields[] = 'title';
    }

    if ($schemaEmployer === '') {
        $missingSchemaFields[] = 'department';
    }

    if ($schemaLocation === '') {
        $missingSchemaFields[] = 'location';
    }

    if ($schemaDatePosted === '') {
        $missingSchemaFields[] = 'valid post date';
    }

    if ($schemaDescription === '') {
        $missingSchemaFields[] = 'description';
    }

    echo '<!-- JobPosting schema not generated. Missing: '
        . htmlspecialchars(
            implode(', ', $missingSchemaFields),
            ENT_QUOTES,
            'UTF-8'
        )
        . ' -->';
}
?>

<div class="site-shell">

<?php if ($isPreviewMode): ?>
<div style="position:sticky;top:0;z-index:99999;background:#191c24;color:#fff;padding:10px 14px;box-shadow:0 3px 12px rgba(0,0,0,.28);">
    <div style="max-width:1200px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div>
            <strong>👁 Preview Mode</strong>
            <span style="display:inline-block;margin-left:8px;background:#ffc107;color:#111;padding:3px 8px;border-radius:999px;font-size:12px;font-weight:700;">
                <?php echo e(ucfirst($publicationStatus)); ?>
            </span>
            <div style="font-size:12px;opacity:.78;">This page is visible only to a logged-in administrator and is not indexed.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?php echo 'admin/jobs/edit-job.php?id=' . $id; ?>" style="background:#fff;color:#111;text-decoration:none;padding:7px 12px;border-radius:5px;font-weight:700;">Continue Editing</a>
            <?php if ($publicationStatus === 'published'): ?>
                <a href="<?php echo e($canonicalJobUrl); ?>" target="_blank" style="background:#198754;color:#fff;text-decoration:none;padding:7px 12px;border-radius:5px;font-weight:700;">Open Public Page</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
include 'includes/navbar.php';
include 'includes/breaking-news.php';
?>

<style>
    .job-section-title{
        background:#a0003d;
        color:#fff;
        padding:7px 10px;
        margin-top:18px;
        font-size:17px;
        line-height:1.35;
        font-weight:700;
        text-align:center;
    }

    .sidebar-section-title{
        background:#a0003d;
        color:#fff;
        padding:7px 10px;
        margin:0;
        font-size:17px;
        line-height:1.35;
        font-weight:700;
        text-align:center;
    }

    .job-section-body{
        border:2px solid #f2a100;
        padding:18px;
        background:#fff;
    }


    .vacancy-public-table th{
        background:#fff3cd;
        color:#212529;
        font-weight:700;
    }

    .vacancy-public-table td,
    .vacancy-public-table th{
        min-width:90px;
        padding:10px;
        border:2px solid #343a40 !important;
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

<div style="background:#a0003d;color:#fff;padding:11px 14px;text-align:center;font-size:21px;line-height:1.35;font-weight:700;">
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

<div class="job-section-title"><?php echo e(trim((string)($job['vacancy_heading'] ?? '')) ?: 'Vacancy Details'); ?></div>
<div class="job-section-body">

<?php if (hasDisplayValue($job['vacancies']) || hasValue($job['location']) || hasValue($job['salary'])) { ?>
<ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
    <?php if (hasDisplayValue($job['vacancies'])) { ?>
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


<style>
.vacancy-cell-list{margin:0;padding-left:1.35rem;text-align:left;white-space:normal;}
.vacancy-cell-list li{margin:.18rem 0;line-height:1.45;}
.vacancy-public-table td>a>.vacancy-cell-list,
.vacancy-public-table th>a>.vacancy-cell-list{color:inherit;}
</style>

<?php
$vacancyV2 = json_decode((string) ($job['vacancy_details'] ?? ''), true);
$isVacancyV2 = is_array($vacancyV2) && (int) ($vacancyV2['version'] ?? 0) === 2;

if ($isVacancyV2 && !empty($vacancyV2['rows']) && is_array($vacancyV2['rows'])) {
?>
<div class="table-responsive mt-3">
<table class="table table-bordered vacancy-public-table mb-0">
<?php
if (!empty($vacancyV2['columnWidths']) && is_array($vacancyV2['columnWidths'])) {
    echo '<colgroup>';
    foreach ($vacancyV2['columnWidths'] as $columnWidth) {
        $safeWidth = max(80, min(500, (int) $columnWidth));
        echo '<col style="width:' . $safeWidth . 'px">';
    }
    echo '</colgroup>';
}

$bodyStarted = false;
foreach ($vacancyV2['rows'] as $designerRow) {
    $rowKind = (($designerRow['kind'] ?? 'data') === 'header') ? 'header' : 'data';

    if ($rowKind === 'header' && !$bodyStarted) {
        if (!isset($headStarted)) {
            echo '<thead class="table-warning">';
            $headStarted = true;
        }
    } else {
        if (isset($headStarted) && !$bodyStarted) {
            echo '</thead><tbody>';
            $bodyStarted = true;
        } elseif (!isset($headStarted) && !$bodyStarted) {
            echo '<tbody>';
            $bodyStarted = true;
        }
    }

    echo '<tr>';
    foreach (($designerRow['cells'] ?? []) as $cell) {
        if (!empty($cell['hidden'])) continue;

        $tag = (($cell['type'] ?? $rowKind) === 'header' || $rowKind === 'header') ? 'th' : 'td';
        $rowspan = max(1, (int) ($cell['rowspan'] ?? 1));
        $colspan = max(1, (int) ($cell['colspan'] ?? 1));
        $align = in_array(($cell['align'] ?? 'left'), ['left', 'center', 'right'], true)
            ? $cell['align'] : 'left';
        $background = preg_match('/^#[0-9a-f]{6}$/i', (string) ($cell['background'] ?? ''))
            ? $cell['background'] : (($tag === 'th') ? '#fff3cd' : '#ffffff');
        $textColor = preg_match('/^#[0-9a-f]{6}$/i', (string) ($cell['color'] ?? ''))
            ? $cell['color'] : '#212529';
        $style = 'text-align:' . $align . ';vertical-align:middle;white-space:normal;';
        $style .= 'background:' . $background . ';color:' . $textColor . ';';
        if (!empty($cell['bold'])) $style .= 'font-weight:700;';
        if (!empty($cell['italic'])) $style .= 'font-style:italic;';
        if (!empty($cell['underline'])) $style .= 'text-decoration:underline;';

        $contentType = in_array(($cell['contentType'] ?? 'text'), ['text', 'bullet', 'numbered'], true)
            ? $cell['contentType']
            : 'text';
        $rawText = (string) ($cell['text'] ?? '');

        if ($contentType === 'bullet' || $contentType === 'numbered') {
            $listTag = ($contentType === 'numbered') ? 'ol' : 'ul';
            $lines = preg_split('/\r\n|\r|\n/', $rawText);
            $items = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line !== '') $items[] = '<li>' . e($line) . '</li>';
            }
            $contentHtml = '<' . $listTag . ' class="vacancy-cell-list">' . implode('', $items) . '</' . $listTag . '>';
        } else {
            $contentHtml = nl2br(e($rawText));
        }

        echo '<' . $tag . ' rowspan="' . $rowspan . '" colspan="' . $colspan . '" style="' . e($style) . '">';
        $link = trim((string) ($cell['link'] ?? ''));
        if ($link !== '' && filter_var($link, FILTER_VALIDATE_URL)) {
            $target = (($cell['target'] ?? '_blank') === '_self') ? '_self' : '_blank';
            echo '<a href="' . e($link) . '" target="' . e($target) . '" rel="noopener noreferrer">' . $contentHtml . '</a>';
        } else {
            echo $contentHtml;
        }
        echo '</' . $tag . '>';
    }
    echo '</tr>';
}
if (isset($headStarted) && !$bodyStarted) echo '</thead>';
if ($bodyStarted) echo '</tbody>';
?>
</table>
</div>
<?php
} else {
    /* Backward-compatible rendering for jobs created with the old fixed vacancy table. */
    $vacancyQuery = $conn->prepare('SELECT * FROM job_post_details WHERE job_id = ? ORDER BY id ASC');
    $vacancies = [];

    if ($vacancyQuery) {
        $vacancyQuery->bind_param('i', $id);
        $vacancyQuery->execute();
        $vacancyResult = $vacancyQuery->get_result();
        while ($vacancyRow = $vacancyResult->fetch_assoc()) $vacancies[] = $vacancyRow;
    }

    $fieldMap = [
        'state_name' => 'State', 'post_name' => 'Post Name', 'total_post' => 'Total',
        'ur_post' => 'UR', 'ews_post' => 'EWS', 'obc_post' => 'OBC',
        'sc_post' => 'SC', 'st_post' => 'ST', 'eligibility' => 'Eligibility'
    ];
    $visibleFields = [];
    $legacyNumericFields = ['total_post', 'ur_post', 'ews_post', 'obc_post', 'sc_post', 'st_post'];
    foreach ($fieldMap as $field => $label) {
        foreach ($vacancies as $legacyVacancy) {
            $fieldValue = $legacyVacancy[$field] ?? '';
            $isVisible = in_array($field, $legacyNumericFields, true)
                ? hasDisplayValue($fieldValue)
                : hasValue($fieldValue);

            if ($isVisible) {
                $visibleFields[$field] = $label;
                break;
            }
        }
    }

    if (count($vacancies) > 0) {
?>
<div class="table-responsive mt-3">
<table class="table table-bordered table-striped mb-0">
<thead class="table-warning"><tr>
<?php foreach ($visibleFields as $label) { ?><th><?php echo e($label); ?></th><?php } ?>
</tr></thead>
<tbody>
<?php foreach ($vacancies as $legacyVacancy) { ?><tr>
<?php foreach ($visibleFields as $field => $label) { ?>
<td style="white-space:pre-line;"><?php
$value = $legacyVacancy[$field] ?? '';
if (in_array($field, $legacyNumericFields, true) && !hasDisplayValue($value)) {
    echo '';
} else {
    echo e($value);
}
?></td>
<?php } ?>
</tr><?php } ?>
</tbody></table></div>
<?php
    }
}
?>

</div>

<?php
$importantDatesContent = trim((string)($job['important_dates_content'] ?? ''));
if ($importantDatesContent !== '') {
    sectionBox(trim((string)($job['important_dates_heading'] ?? '')) ?: 'Important Dates', $importantDatesContent);
} else {
?>
<div class="job-section-title">Important Dates</div><div class="job-section-body"><ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
<?php if (hasValue($job['start_date'])) { ?><li>Application Begin : <strong><?php echo e($job['start_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['last_date'])) { ?><li>Last Date for Apply Online : <strong><?php echo e($job['last_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['exam_date'])) { ?><li>Exam Date : <strong><?php echo e($job['exam_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['admit_card_date'])) { ?><li>Admit Card Available : <strong><?php echo e($job['admit_card_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['result_date'])) { ?><li>Result Available : <strong><?php echo e($job['result_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['interview_date'])) { ?><li>Interview Date : <strong><?php echo e($job['interview_date']); ?></strong></li><?php } ?>
</ul></div>
<?php } ?>
<?php sectionBox(trim((string)($job['application_fee_heading'] ?? '')) ?: 'Application Fee', $job['application_fee']); ?>

<div class="job-section-title"><?php echo e(trim((string)($job['age_eligibility_heading'] ?? '')) ?: 'Age Limit & Eligibility'); ?></div>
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
sectionBox(trim((string)($job['how_to_apply_heading'] ?? '')) ?: 'How to Fill Form', $job['how_to_apply']);
renderCustomSections($job['custom_sections'] ?? '');
sectionBox('Important Instructions', $job['important_instructions']);
sectionBox('Job Description', $job['description']);
?>

<div class="job-section-title">Important Links</div>
<div class="job-section-body">
<div class="table-responsive">
<table class="table table-bordered important-links-table mb-0">
<tbody>

<?php
/*
 * Important Links renderer
 * Uses trimmed database values directly so valid saved links always appear.
 */

$applyLink = trim((string) ($job['apply_link'] ?? ''));
$notificationLink = trim((string) ($job['notification_link'] ?? ''));
$notificationPdf = trim((string) ($job['notification_pdf'] ?? ''));
$officialWebsite = trim((string) ($job['official_website'] ?? ''));

$syllabusLink = trim((string) ($job['syllabus_link'] ?? ''));
$syllabusPdf = trim((string) ($job['syllabus_pdf'] ?? ''));

$admitCardLink = trim((string) ($job['admit_card_link'] ?? ''));

$answerKeyLink = trim((string) ($job['answer_key_link'] ?? ''));
$answerKeyPdf = trim((string) ($job['answer_key_pdf'] ?? ''));

$resultLink1 = trim((string) ($job['result_link_1'] ?? ''));
$resultLink2 = trim((string) ($job['result_link_2'] ?? ''));
$resultLink3 = trim((string) ($job['result_link_3'] ?? ''));
$resultPdf = trim((string) ($job['result_pdf'] ?? ''));

$customLinkRows = [];

$customLinksStmt = $conn->prepare(
    'SELECT link_title, link_text, link_url
     FROM job_important_links
     WHERE job_id = ?
     ORDER BY sort_order ASC, id ASC'
);

if ($customLinksStmt) {
    $customLinksStmt->bind_param('i', $id);
    $customLinksStmt->execute();
    $customLinksResult = $customLinksStmt->get_result();

    while ($customLink = $customLinksResult->fetch_assoc()) {
        $customTitle = trim((string) ($customLink['link_title'] ?? ''));
        $customText = trim((string) ($customLink['link_text'] ?? ''));
        $customUrl = trim((string) ($customLink['link_url'] ?? ''));

        if ($customTitle !== '' && $customUrl !== '') {
            $customLinkRows[] = [
                'title' => $customTitle,
                'text' => $customText !== '' ? $customText : 'Click Here',
                'url' => $customUrl
            ];
        }
    }

    $customLinksStmt->close();
}

$availableLinkTypes = [];

if ($applyLink !== '') {
    $availableLinkTypes[] = 'apply';
}

if ($notificationLink !== '' || $notificationPdf !== '') {
    $availableLinkTypes[] = 'notification';
}

if ($officialWebsite !== '') {
    $availableLinkTypes[] = 'official';
}

if (!empty($customLinkRows)) {
    $availableLinkTypes[] = 'custom';
}

if ($syllabusLink !== '' || $syllabusPdf !== '') {
    $availableLinkTypes[] = 'syllabus';
}

if ($admitCardLink !== '') {
    $availableLinkTypes[] = 'admit_card';
}

if ($answerKeyLink !== '' || $answerKeyPdf !== '') {
    $availableLinkTypes[] = 'answer_key';
}

if (
    $resultLink1 !== '' ||
    $resultLink2 !== '' ||
    $resultLink3 !== '' ||
    $resultPdf !== ''
) {
    $availableLinkTypes[] = 'result';
}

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
    'jobs' => null,
    'syllabus' => 'syllabus',
    'admit_card' => 'admit_card',
    'answer_key' => 'answer_key',
    'result' => 'result'
];

$priorityType = $priorityMap[$from] ?? null;
$linkOrder = $baseOrder;

if ($priorityType !== null) {
    $linkOrder = array_values(
        array_unique(array_merge([$priorityType], $baseOrder))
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
        $buttonText = trim((string) ($job['apply_button_text'] ?? ''));
        if ($buttonText === '') {
            $buttonText = 'Apply Online';
        }
?>
<tr>
    <td class="link-label">Apply Online</td>
    <td class="link-action">
        <a href="<?php echo e($applyLink); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-success btn-sm">
            <?php echo e($buttonText); ?>
        </a>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'notification') {
        $notificationUrl = $notificationLink !== ''
            ? $notificationLink
            : rtrim(SITE_URL, '/') . '/uploads/pdf/' . rawurlencode($notificationPdf);
?>
<tr>
    <td class="link-label">Notification</td>
    <td class="link-action">
        <a href="<?php echo e($notificationUrl); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-danger btn-sm">
            Download Notification
        </a>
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
        <a href="<?php echo e($officialWebsite); ?>"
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
    <td class="link-label"><?php echo e($customLink['title']); ?></td>
    <td class="link-action">
        <a href="<?php echo e($customLink['url']); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-primary btn-sm">
            <?php echo e($customLink['text']); ?>
        </a>
    </td>
</tr>
<?php
        }
        continue;
    }

    if ($linkType === 'syllabus') {
        $syllabusUrl = $syllabusLink !== ''
            ? $syllabusLink
            : rtrim(SITE_URL, '/') . '/uploads/pdf/' . rawurlencode($syllabusPdf);

        $buttonText = trim((string) ($job['syllabus_button_text'] ?? ''));
        if ($buttonText === '') {
            $buttonText = 'Download Syllabus';
        }
?>
<tr>
    <td class="link-label">Syllabus</td>
    <td class="link-action">
        <a href="<?php echo e($syllabusUrl); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-info btn-sm">
            <?php echo e($buttonText); ?>
        </a>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'admit_card') {
        $buttonText = trim((string) ($job['admit_card_button_text'] ?? ''));
        if ($buttonText === '') {
            $buttonText = 'Download Admit Card';
        }
?>
<tr>
    <td class="link-label">Admit Card</td>
    <td class="link-action">
        <a href="<?php echo e($admitCardLink); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-warning btn-sm">
            <?php echo e($buttonText); ?>
        </a>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'answer_key') {
        $answerKeyUrl = $answerKeyLink !== ''
            ? $answerKeyLink
            : rtrim(SITE_URL, '/') . '/uploads/pdf/' . rawurlencode($answerKeyPdf);

        $buttonText = trim((string) ($job['answer_key_button_text'] ?? ''));
        if ($buttonText === '') {
            $buttonText = 'Download Answer Key';
        }
?>
<tr>
    <td class="link-label">Answer Key</td>
    <td class="link-action">
        <a href="<?php echo e($answerKeyUrl); ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-dark btn-sm">
            <?php echo e($buttonText); ?>
        </a>
    </td>
</tr>
<?php
        continue;
    }

    if ($linkType === 'result') {
        $resultLabel = trim((string) ($job['result_button_text'] ?? ''));
        if ($resultLabel === '') {
            $resultLabel = 'Download Result';
        }
?>
<tr>
    <td class="link-label"><?php echo e($resultLabel); ?></td>
    <td class="link-action">
        <?php if ($resultLink1 !== '') { ?>
            <a href="<?php echo e($resultLink1); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">Server 1</a>
        <?php } ?>

        <?php if ($resultLink2 !== '') { ?>
            <a href="<?php echo e($resultLink2); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">Server 2</a>
        <?php } ?>

        <?php if ($resultLink3 !== '') { ?>
            <a href="<?php echo e($resultLink3); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-success btn-sm">Server 3</a>
        <?php } ?>

        <?php if ($resultPdf !== '') { ?>
            <a href="<?php echo e(rtrim(SITE_URL, '/') . '/uploads/pdf/' . rawurlencode($resultPdf)); ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-danger btn-sm">Result PDF</a>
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
<div class="sidebar-section-title">
    Latest Jobs
</div>

<ul style="padding:15px 20px 10px 30px;margin:0;">
<?php
$latest = $conn->query("SELECT id, title, slug FROM jobs WHERE publication_status = 'published' AND deleted_at IS NULL ORDER BY id DESC LIMIT 8");
if ($latest && $latest->num_rows > 0) {
    while ($latestJob = $latest->fetch_assoc()) {
?>
<li style="margin-bottom:8px;line-height:1.4;">
    <a href="<?php echo e(jobPublicUrl($latestJob, 'jobs')); ?>"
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
<div class="sidebar-section-title">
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

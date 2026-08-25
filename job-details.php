<?php
include 'includes/db.php';
require_once 'includes/url-helper.php';
require_once 'includes/job-type.php';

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
$requestedId = $id;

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

/* Support the existing job-{id} fallback without allowing it to shadow a real slug. */
if ((!$result || $result->num_rows === 0)
    && $slug !== ''
    && preg_match('/^job-([1-9][0-9]*)$/', $slug, $syntheticSlugMatch)) {
    $syntheticId = (int) $syntheticSlugMatch[1];
    $stmt = $conn->prepare("
        SELECT jobs.*, categories.name AS category_name
        FROM jobs
        LEFT JOIN categories ON jobs.category_id = categories.id
        WHERE jobs.id = ?
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param('i', $syntheticId);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}

if (!$result || $result->num_rows === 0) {
    http_response_code(404);
    exit('Job not found');
}

$job = $result->fetch_assoc();
$id = (int) $job['id'];
$jobType = normalizeJobType($job['job_type'] ?? 'government');
$jobIndexPath = $jobType === 'private' ? '/private-jobs.php' : '/jobs.php';
$jobIndexLabel = $jobType === 'private' ? 'Private Jobs' : 'Latest Jobs';

/* Drafts and trashed records must never be available as normal public pages. */
$publicationStatus = (string) ($job['publication_status'] ?? 'published');
$isDeleted = !empty($job['deleted_at']);

if (!$isPreviewMode && ($publicationStatus !== 'published' || $isDeleted)) {
    http_response_code(404);
    exit('Job not found');
}

$canonicalJobUrl = jobPublicUrl($job, 'jobs');

/*
 * Permanently consolidate legacy PHP/ID URLs, synthetic fallbacks that now
 * have a real slug, case variants and the retired ?from= UI parameter.
 * Hash navigation preserves the relevant module destination without creating
 * another server-visible/indexable URL.
 */
$requestPath = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
$canonicalPath = rawurldecode((string) parse_url($canonicalJobUrl, PHP_URL_PATH));
$isLegacyJobEntry = (bool) preg_match('~/job-details\.php$~i', $requestPath);
$isFriendlyJobEntry = (bool) preg_match('~/job/[^/]+/?$~i', $requestPath);
$friendlyPathMismatch = $isFriendlyJobEntry && rtrim($requestPath, '/') !== rtrim($canonicalPath, '/');
$hasRetiredSourceParameter = array_key_exists('from', $_GET);
$hasPublicQueryString = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)) !== '';

if (!$isPreviewMode
    && !headers_sent()
    && ($requestedId > 0
        || $isLegacyJobEntry
        || $friendlyPathMismatch
        || $hasRetiredSourceParameter
        || $hasPublicQueryString)) {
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

$seoTitleHasSuffix = $seoJobTitle !== '' && stripos($seoJobTitle, $seoSuffix) !== false;
$seoTitleCore = $seoJobTitle;
if ($seoTitleCore !== '' && !$seoTitleHasSuffix) {
    $seoTitleCore .= ' ' . $seoSuffix;
}

$seoTitle = $seoTitleCore !== ''
    ? ($isPreviewMode ? 'Preview: ' : '') . $seoTitleCore . ' | Naukari Notice'
    : 'Government Job Details | Naukari Notice';

$seoDescriptionParts = [];

if ($seoJobTitle !== '') {
    $seoDescriptionParts[] = $seoTitleHasSuffix
        ? 'Check complete details for ' . $seoJobTitle . '.'
        : $seoSuffix . ' for ' . $seoJobTitle . '.';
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
        'name' => $jobIndexLabel,
        'url' => rtrim((string) SITE_URL, '/') . $jobIndexPath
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


/*
 * Automatic FAQ data.
 * The same questions and answers are rendered visibly near the bottom of the
 * page, so the FAQPage structured data accurately reflects page content.
 */
$jobFaqItems = [];

$faqLastDate = trim((string) ($job['last_date'] ?? ''));
if ($faqLastDate !== '') {
    $jobFaqItems[] = [
        'question' => 'What is the last date to apply for ' . $schemaTitle . '?',
        'answer' => 'The last date to apply is ' . $faqLastDate . '.'
    ];
}

$faqQualification = trim((string) ($job['qualification'] ?? ''));
if ($faqQualification !== '') {
    $jobFaqItems[] = [
        'question' => 'What is the required qualification for ' . $schemaTitle . '?',
        'answer' => 'The required qualification is ' . $faqQualification . '.'
    ];
}

$faqVacancies = trim((string) ($job['vacancies'] ?? ''));
if ($faqVacancies !== '' && $faqVacancies !== '0' && $faqVacancies !== '0.00') {
    $jobFaqItems[] = [
        'question' => 'How many vacancies are available for ' . $schemaTitle . '?',
        'answer' => 'There are ' . $faqVacancies . ' vacancies listed for this recruitment.'
    ];
}

$faqAgeLimit = trim((string) ($job['age_limit'] ?? ''));
if ($faqAgeLimit !== '') {
    $jobFaqItems[] = [
        'question' => 'What is the age limit for ' . $schemaTitle . '?',
        'answer' => preg_replace('/\\s+/u', ' ', strip_tags($faqAgeLimit))
    ];
}

$faqApplicationFee = trim((string) ($job['application_fee'] ?? ''));
if ($faqApplicationFee !== '') {
    $jobFaqItems[] = [
        'question' => 'What is the application fee for ' . $schemaTitle . '?',
        'answer' => preg_replace('/\\s+/u', ' ', strip_tags($faqApplicationFee))
    ];
}

$faqHowToApply = trim((string) ($job['how_to_apply'] ?? ''));
if ($faqHowToApply !== '') {
    $jobFaqItems[] = [
        'question' => 'How can I apply for ' . $schemaTitle . '?',
        'answer' => preg_replace('/\\s+/u', ' ', strip_tags($faqHowToApply))
    ];
}

$jobFaqItems = array_slice($jobFaqItems, 0, 6);

$faqPageSchema = [];
if ($jobFaqItems !== []) {
    $faqPageSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(
            static function (array $item): array {
                return [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['answer']
                    ]
                ];
            },
            $jobFaqItems
        )
    ];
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

    if ($text === '') {
        return;
    }

    echo '<ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">';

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


function renderImportantDatesTable($text): void {
    $text = trim((string) ($text ?? ''));

    if ($text === '') {
        return;
    }

    $rows = [];

    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $line = trim((string) $line);

        if ($line === '') {
            continue;
        }

        if (strpos($line, ':') !== false) {
            [$label, $value] = explode(':', $line, 2);
            $label = trim($label);
            $value = trim($value);
        } else {
            $label = trim($line);
            $value = '';
        }

        if ($label === '' && $value === '') {
            continue;
        }

        $rows[] = [
            'label' => $label,
            'value' => $value
        ];
    }

    if ($rows === []) {
        return;
    }

    echo '<div class="table-responsive">';
    echo '<table class="table table-bordered important-dates-table mb-0">';
    echo '<tbody>';

    foreach ($rows as $row) {
        $label = $row['label'];
        $value = $row['value'];
        $isLastDate = stripos($label, 'last date') !== false
            || stripos($label, 'closing date') !== false;

        echo '<tr>';

        if ($value === '') {
            echo '<td class="important-date-label" colspan="2">' . e($label) . '</td>';
            echo '</tr>';
            continue;
        }

        echo '<td class="important-date-label">' . e($label) . '</td>';
        echo '<td class="important-date-value">';

        if ($isLastDate) {
            echo '<strong class="last-date-highlight">' . e($value) . '</strong>';
        } else {
            echo '<strong>' . e($value) . '</strong>';
        }

        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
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

if ($faqPageSchema !== []) {
    echo '<script type="application/ld+json">'
        . json_encode(
            $faqPageSchema,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        )
        . '</script>';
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


    .vacancy-table-wrap{
        position:relative;
        overflow-x:auto;
        -webkit-overflow-scrolling:touch;
        border-radius:8px;
        box-shadow:0 4px 14px rgba(0,0,0,.08);
    }

    .vacancy-public-table{
        margin-bottom:0;
        background:#fff;
    }

    .vacancy-public-table th{
        background:linear-gradient(135deg,#a0003d,#7a002f) !important;
        color:#fff !important;
        font-weight:700;
        text-align:center;
        vertical-align:middle;
    }

    .vacancy-public-table tbody tr:nth-child(even) td{
        background:#fff8fb;
    }

    .vacancy-public-table tbody tr:hover td{
        background:#fff0f6;
    }

    .vacancy-public-table td,
    .vacancy-public-table th{
        min-width:90px;
        padding:10px;
        border:1px solid #6c757d !important;
    }

    .vacancy-scroll-note{
        display:none;
        margin:0 0 8px;
        padding:7px 10px;
        border-radius:6px;
        background:#fff3cd;
        color:#664d03;
        font-size:13px;
        font-weight:700;
        text-align:center;
    }

    @media (max-width: 767.98px){
        .vacancy-scroll-note{
            display:block;
        }

        .vacancy-public-table th:first-child,
        .vacancy-public-table td:first-child{
            position:sticky;
            left:0;
            z-index:2;
            box-shadow:3px 0 6px rgba(0,0,0,.08);
        }

        .vacancy-public-table th:first-child{
            z-index:3;
            background:linear-gradient(135deg,#a0003d,#7a002f) !important;
        }

        .vacancy-public-table tbody tr:nth-child(odd) td:first-child{
            background:#fff !important;
        }

        .vacancy-public-table tbody tr:nth-child(even) td:first-child{
            background:#fff8fb !important;
        }

        .vacancy-public-table tbody tr:hover td:first-child{
            background:#fff0f6 !important;
        }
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
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
        min-width:145px;
        min-height:34px;
        margin:2px;
        padding:7px 12px;
        border:0;
        border-radius:7px;
        font-size:14px;
        line-height:1.2;
        font-weight:800;
        box-shadow:0 3px 8px rgba(0,0,0,.14);
        transition:
            transform .16s ease,
            box-shadow .16s ease,
            filter .16s ease;
    }

    .important-links-table .btn:hover{
        transform:translateY(-1px);
        box-shadow:0 5px 12px rgba(0,0,0,.18);
        filter:brightness(1.03);
    }

    .important-links-table .btn:active{
        transform:translateY(0);
        box-shadow:0 2px 5px rgba(0,0,0,.14);
    }

    .important-links-table .btn-success{
        background:linear-gradient(135deg,#198754,#20a36a);
    }

    .important-links-table .btn-primary{
        background:linear-gradient(135deg,#0d6efd,#2f80ff);
    }

    .important-links-table .btn-danger{
        background:linear-gradient(135deg,#dc3545,#ef4d5b);
    }

    .important-links-table .btn-warning{
        background:linear-gradient(135deg,#ffc107,#ffb300);
        color:#111 !important;
    }

    .important-links-table .btn-info{
        background:linear-gradient(135deg,#0dcaf0,#39d3f2);
        color:#082f36 !important;
    }

    .important-links-table .btn-dark{
        background:linear-gradient(135deg,#212529,#3b4147);
    }

    @media (max-width:575.98px){
        .important-links-table td{
            padding:8px;
        }

        .important-links-table .link-label{
            width:42%;
            font-size:13px;
            line-height:1.3;
        }

        .important-links-table .link-action{
            width:58%;
        }

        .important-links-table .btn{
            width:100%;
            min-width:0;
            min-height:32px;
            margin:0;
            padding:6px 8px;
            border-radius:6px;
            font-size:13px;
        }
    }


    .job-share-row{
        display:flex;
        justify-content:flex-end;
        margin:10px 0 8px;
    }

    .whatsapp-share-btn{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
        min-height:34px;
        padding:7px 12px;
        border:1px solid rgba(255,255,255,.28);
        border-radius:999px;
        background:linear-gradient(135deg,#25D366,#18b957);
        color:#fff !important;
        text-decoration:none;
        font-size:13px;
        line-height:1;
        font-weight:800;
        box-shadow:0 3px 9px rgba(37,211,102,.24);
        transition:
            transform .18s ease,
            box-shadow .18s ease,
            filter .18s ease;
    }

    .whatsapp-share-btn:hover{
        transform:translateY(-1px);
        box-shadow:0 5px 13px rgba(37,211,102,.32);
        filter:brightness(1.02);
    }

    .whatsapp-share-btn:active{
        transform:translateY(0);
        box-shadow:0 2px 6px rgba(37,211,102,.22);
    }

    .whatsapp-share-icon{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        width:18px;
        height:18px;
        border-radius:50%;
        background:rgba(255,255,255,.18);
        font-size:12px;
        line-height:1;
    }

    @media (max-width:575.98px){
        .job-share-row{
            margin:9px 0 7px;
        }

        .whatsapp-share-btn{
            min-height:32px;
            padding:6px 11px;
            gap:5px;
            font-size:12px;
        }

        .whatsapp-share-icon{
            width:17px;
            height:17px;
            font-size:11px;
        }
    }

    .last-date-highlight{
        background:#fff1f2 !important;
        color:#b42318 !important;
        border:1px solid #f4b4b8;
        border-radius:6px;
        padding:2px 7px;
        display:inline-block;
    }


    .important-dates-table td{
        padding:10px 12px;
        vertical-align:middle;
        border-color:#e1b8c8 !important;
    }

    .important-dates-table tr:nth-child(even) td{
        background:#fff8fb;
    }

    .important-date-label{
        width:48%;
        color:#2f3340;
        font-weight:700;
    }

    .important-date-value{
        color:#111;
    }

    @media (max-width: 575.98px){
        .important-dates-table,
        .important-dates-table tbody,
        .important-dates-table tr,
        .important-dates-table td{
            display:block;
            width:100%;
        }

        .important-dates-table tr{
            border-bottom:1px solid #e1b8c8;
        }

        .important-dates-table td{
            border:0 !important;
        }

        .important-date-label{
            padding-bottom:2px;
            color:#7a002f;
        }

        .important-date-value{
            padding-top:2px;
        }
    }

    .mobile-sticky-actions{
        display:none;
    }

    @media (max-width: 767.98px){

        .important-links-table .btn{
            width:100%;
            min-width:0;
        }

        .mobile-sticky-actions{
            position:fixed;
            left:0;
            right:0;
            bottom:0;
            z-index:9998;
            display:flex;
            gap:8px;
            padding:9px 10px;
            background:rgba(255,255,255,.97);
            border-top:1px solid #ddd;
            box-shadow:0 -4px 14px rgba(0,0,0,.12);
        }

        .mobile-sticky-actions a{
            flex:1;
            text-align:center;
            text-decoration:none;
            border-radius:8px;
            padding:10px 8px;
            font-weight:800;
            font-size:14px;
        }

        body{
            padding-bottom:70px;
        }
    }

    @media (max-width: 576px){
        .important-links-table .link-label,
        .important-links-table .link-action{
            width:auto;
        }
    }

    .job-breadcrumb{
        display:flex;
        align-items:center;
        gap:7px;
        width:100%;
        margin:0 0 12px;
        padding:9px 12px;
        border:1px solid #f2a100;
        border-radius:8px;
        background:#fff;
        color:#343a40;
        font-size:13px;
        line-height:1.35;
        overflow:hidden;
    }

    .job-breadcrumb-home-icon{
        flex:0 0 auto;
        color:#a0003d;
        font-size:17px;
        line-height:1;
    }

    .job-breadcrumb a{
        flex:0 0 auto;
        color:#a0003d;
        font-weight:700;
        text-decoration:none;
        white-space:nowrap;
    }

    .job-breadcrumb a:hover{
        text-decoration:underline;
    }

    .job-breadcrumb-separator{
        flex:0 0 auto;
        color:#7a002f;
        font-weight:800;
    }

    .job-breadcrumb-current{
        min-width:0;
        flex:1 1 auto;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        color:#343a40;
    }

    @media (max-width:575.98px){
        .job-breadcrumb{
            gap:5px;
            margin-bottom:10px;
            padding:7px 9px;
            border-radius:7px;
            font-size:11px;
        }

        .job-breadcrumb-home-icon{
            font-size:14px;
        }
    }

    .related-job-list{
        margin:0;
        padding-left:22px;
        columns:2;
        column-gap:32px;
    }

    .related-job-list li{
        margin:0 0 10px;
        break-inside:avoid;
        line-height:1.45;
    }

    .related-job-list a{
        color:#0000ee;
        text-decoration:underline;
        font-weight:600;
    }

    .job-faq-item{
        border:1px solid #e2bdca;
        border-radius:7px;
        background:#fff;
        margin-bottom:9px;
        overflow:hidden;
    }

    .job-faq-item:last-child{
        margin-bottom:0;
    }

    .job-faq-item summary{
        cursor:pointer;
        padding:11px 13px;
        color:#5f0024;
        background:#fff8fb;
        font-weight:700;
        line-height:1.45;
    }

    .job-faq-answer{
        padding:11px 13px;
        border-top:1px solid #edd4de;
        line-height:1.65;
        color:#212529;
    }

    @media (max-width: 767.98px){
        .related-job-list{
            columns:1;
        }
    }
</style>

<section style="background:#f5f5f5;padding:30px 0;min-height:100vh;">
<div class="container">
<div class="row g-4">

<div class="col-lg-8">
<div style="background:#fff;border:2px solid #f2a100;border-radius:4px;overflow:hidden;">

<div style="padding:12px 12px 0;">
    <nav class="job-breadcrumb" aria-label="Breadcrumb">
        <i class="bi bi-house-door-fill job-breadcrumb-home-icon"
           aria-hidden="true"></i>

        <a href="<?php echo e(rtrim((string) SITE_URL, '/') . '/'); ?>">
            Home
        </a>

        <span class="job-breadcrumb-separator" aria-hidden="true">›</span>

        <a href="<?php echo e(rtrim((string) SITE_URL, '/') . $jobIndexPath); ?>">
            <?php echo e($jobIndexLabel); ?>
        </a>

        <span class="job-breadcrumb-separator" aria-hidden="true">›</span>

        <span class="job-breadcrumb-current"
              title="<?php echo e($job['title']); ?>">
            <?php echo e($job['title']); ?>
        </span>
    </nav>
</div>

<div style="background:#a0003d;color:#fff;padding:11px 14px;text-align:center;">
    <h1 style="margin:0;font-size:21px;line-height:1.35;font-weight:700;">
        <?php echo e($job['title']); ?>
    </h1>
    <?php if (hasValue($job['department'])) { ?>
    <div style="margin-top:6px;font-size:14px;font-weight:600;color:#ffe082;letter-spacing:.3px;">
        <?php echo e($job['department']); ?>
    </div>
    <?php } ?>
</div>

<div style="padding:20px;">

<?php if (hasValue($job['post_update'])) { ?>
<p style="font-weight:700;color:#a0003d;">
    Post Date / Update :
    <strong style="color:#000;"><?php echo e($job['post_update']); ?></strong>
</p>
<?php } ?>

<?php
$whatsappShareText = trim((string)($job['title'] ?? 'Government Job Update'))
    . "\n\nCheck complete details and apply here:\n"
    . $canonicalJobUrl;
$whatsappShareUrl = 'https://wa.me/?text=' . rawurlencode($whatsappShareText);
?>
<div class="job-share-row">
    <a class="whatsapp-share-btn"
       href="<?php echo e($whatsappShareUrl); ?>"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Share this job on WhatsApp">
        <span class="whatsapp-share-icon" aria-hidden="true">
            <i class="bi bi-whatsapp"></i>
        </span>
        Share
    </a>
</div>

<?php
if (hasValue($job['short_info'])) {
    sectionBox('ℹ️ Short Information', $job['short_info']);
} elseif (hasValue($job['short_description'])) {
    sectionBox('ℹ️ Short Information', $job['short_description']);
}
?>

<?php if (hasValue($job['age_limit']) || hasValue($job['qualification'])) { ?>
    <div class="job-section-title"><?php echo e(trim((string)($job['age_eligibility_heading'] ?? '')) ?: '🎓 Age Limit & Eligibility'); ?></div>
    <div class="job-section-body">
        <?php formatBulletText($job['age_limit']); ?>

        <?php if (hasValue($job['qualification'])) { ?>
        <ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
            <li>Qualification : <strong><?php echo e($job['qualification']); ?></strong></li>
        </ul>
        <?php } ?>
    </div>
<?php } ?>

<?php sectionBox(trim((string)($job['application_fee_heading'] ?? '')) ?: '💰 Application Fee', $job['application_fee']); ?>

<?php
$importantDatesContent = trim((string)($job['important_dates_content'] ?? ''));
if ($importantDatesContent !== '') {
?>
<div class="job-section-title">
    <?php echo e(trim((string)($job['important_dates_heading'] ?? '')) ?: '📅 Important Dates'); ?>
</div>
<div class="job-section-body">
    <?php renderImportantDatesTable($importantDatesContent); ?>
</div>
<?php
} else {
$legacyImportantDates = [
    'start_date',
    'last_date',
    'exam_date',
    'admit_card_date',
    'result_date',
    'interview_date',
];
$hasLegacyImportantDates = false;
foreach ($legacyImportantDates as $dateField) {
    if (hasValue($job[$dateField] ?? '')) {
        $hasLegacyImportantDates = true;
        break;
    }
}

if ($hasLegacyImportantDates) {
?>
<div class="job-section-title">Important Dates</div><div class="job-section-body"><ul style="margin:0;padding-left:25px;line-height:2;font-size:16px;">
<?php if (hasValue($job['start_date'])) { ?><li>Application Begin : <strong><?php echo e($job['start_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['last_date'])) { ?><li>Last Date for Apply Online : <strong class="last-date-highlight"><?php echo e($job['last_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['exam_date'])) { ?><li>Exam Date : <strong><?php echo e($job['exam_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['admit_card_date'])) { ?><li>Admit Card Available : <strong><?php echo e($job['admit_card_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['result_date'])) { ?><li>Result Available : <strong><?php echo e($job['result_date']); ?></strong></li><?php } ?>
<?php if (hasValue($job['interview_date'])) { ?><li>Interview Date : <strong><?php echo e($job['interview_date']); ?></strong></li><?php } ?>
</ul></div>
<?php
}
}
?>
<?php
/*
 * Show Vacancy Details only when useful vacancy information exists.
 * An empty Vacancy Builder can still store JSON, so the JSON rows
 * must be checked rather than checking only whether the field is non-empty.
 */
$vacancyVisibilityJson = json_decode(
    (string)($job['vacancy_details'] ?? ''),
    true
);

$hasVacancyBuilderRows = false;

if (
    is_array($vacancyVisibilityJson) &&
    (int)($vacancyVisibilityJson['version'] ?? 0) === 2 &&
    !empty($vacancyVisibilityJson['rows']) &&
    is_array($vacancyVisibilityJson['rows'])
) {
    foreach ($vacancyVisibilityJson['rows'] as $visibilityRow) {
        $cells = $visibilityRow['cells'] ?? [];

        if (!is_array($cells)) {
            continue;
        }

        foreach ($cells as $visibilityCell) {
            if (!empty($visibilityCell['hidden'])) {
                continue;
            }

            if (trim((string)($visibilityCell['text'] ?? '')) !== '') {
                $hasVacancyBuilderRows = true;
                break 2;
            }
        }
    }
}

$hasLegacyVacancyRows = false;

$legacyVisibilityStmt = $conn->prepare(
    'SELECT id FROM job_post_details WHERE job_id = ? LIMIT 1'
);

if ($legacyVisibilityStmt) {
    $legacyVisibilityStmt->bind_param('i', $id);
    $legacyVisibilityStmt->execute();
    $legacyVisibilityResult = $legacyVisibilityStmt->get_result();

    $hasLegacyVacancyRows =
        $legacyVisibilityResult &&
        $legacyVisibilityResult->num_rows > 0;

    $legacyVisibilityStmt->close();
}

$showVacancyDetails =
    hasDisplayValue($job['vacancies'] ?? '') ||
    hasValue($job['location'] ?? '') ||
    hasValue($job['salary'] ?? '') ||
    $hasVacancyBuilderRows ||
    $hasLegacyVacancyRows;

if ($showVacancyDetails) {
?>
<div class="job-section-title"><?php echo e(trim((string)($job['vacancy_heading'] ?? '')) ?: '📊 Vacancy Details'); ?></div>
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
/* NN_VACANCY_CELL_WRAP_FIX_V1 */
/* NN_VACANCY_NATURAL_WORD_WRAP_V1 */
.vacancy-public-table{
    width:100%;
    table-layout:fixed;
}

.vacancy-public-table td,
.vacancy-public-table th{
    white-space:normal !important;
    overflow-wrap:normal;
    word-break:normal;
    hyphens:none;
    vertical-align:top;
    min-width:110px;
}

.vacancy-public-table td a,
.vacancy-public-table th a{
    display:block;
    max-width:100%;
    white-space:normal;
    overflow-wrap:normal;
    word-break:normal;
    hyphens:none;
}

.vacancy-cell-list{
    margin:0;
    padding-left:1.2rem;
    text-align:left;
    white-space:normal;
    overflow-wrap:normal;
    word-break:normal;
    hyphens:none;
}

.vacancy-cell-list li{
    margin:.25rem 0;
    line-height:1.5;
    white-space:normal;
    overflow-wrap:normal;
    word-break:normal;
    hyphens:none;
}

.vacancy-public-table td>a>.vacancy-cell-list,
.vacancy-public-table th>a>.vacancy-cell-list{
    color:inherit;
}


/* NN_VACANCY_COLUMN_WIDTH_FIX_V1 */
.vacancy-table-wrap{
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
}

.vacancy-public-table{
    width:max-content;
    min-width:100%;
    table-layout:auto !important;
}

.vacancy-public-table th,
.vacancy-public-table td{
    min-width:90px;
    max-width:260px;
}

.vacancy-public-table th:last-child,
.vacancy-public-table td:last-child{
    min-width:260px;
    max-width:420px;
}

.vacancy-cell-list{
    min-width:0;
}

</style>

<?php
$vacancyV2 = json_decode((string) ($job['vacancy_details'] ?? ''), true);
$isVacancyV2 = is_array($vacancyV2) && (int) ($vacancyV2['version'] ?? 0) === 2;

if ($isVacancyV2 && !empty($vacancyV2['rows']) && is_array($vacancyV2['rows'])) {
?>
<div class="vacancy-scroll-note">Swipe left or right to view the complete vacancy table.</div>
<div class="table-responsive vacancy-table-wrap mt-3">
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
            $escapedText = e($rawText);

/*
 * Allow wrapping only after safe separators.
 * Normal words remain intact.
 */
$escapedText = preg_replace(
    '#([/,;()])#',
    '$1<wbr>',
    $escapedText
);

$contentHtml = nl2br($escapedText);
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
<div class="vacancy-scroll-note">Swipe left or right to view the complete vacancy table.</div>
<div class="table-responsive vacancy-table-wrap mt-3">
<table class="table table-bordered vacancy-public-table mb-0">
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

<?php } ?>

<?php
sectionBox(trim((string)($job['how_to_apply_heading'] ?? '')) ?: '📝 How to Fill Form', $job['how_to_apply']);
sectionBox('⚠️ Important Instructions', $job['important_instructions']);
sectionBox('✅ Selection Process', $job['selection_process']);
renderCustomSections($job['custom_sections'] ?? '');
sectionBox('📄 Job Description', $job['description']);
?>

<style>
/* NN_COMPACT_IMPORTANT_LINK_BUTTONS_FINAL_V1 */
.important-links-table .link-action{
    text-align:center !important;
}

.important-links-table .btn{
    width:auto !important;
    min-width:135px !important;
    max-width:155px !important;
    min-height:32px !important;
    margin:2px auto !important;
    padding:6px 11px !important;
    border:0 !important;
    border-radius:7px !important;
    font-size:13px !important;
    line-height:1.25 !important;
    font-weight:800 !important;
    white-space:normal !important;
    box-shadow:
        0 3px 7px rgba(0,0,0,.16),
        inset 0 1px 0 rgba(255,255,255,.18) !important;
    transition:
        transform .16s ease,
        box-shadow .16s ease,
        filter .16s ease !important;
}

.important-links-table .btn:hover{
    transform:translateY(-1px);
    filter:brightness(1.04);
    box-shadow:
        0 5px 11px rgba(0,0,0,.20),
        inset 0 1px 0 rgba(255,255,255,.18) !important;
}

.important-links-table .btn-success{
    background:linear-gradient(135deg,#168c57,#20ad70) !important;
    color:#fff !important;
}

.important-links-table .btn-primary{
    background:linear-gradient(135deg,#1268e8,#3488ff) !important;
    color:#fff !important;
}

.important-links-table .btn-danger{
    background:linear-gradient(135deg,#cf3042,#ef5261) !important;
    color:#fff !important;
}

.important-links-table .btn-warning{
    background:linear-gradient(135deg,#ffb600,#ffc928) !important;
    color:#111 !important;
}

.important-links-table .btn-info{
    background:linear-gradient(135deg,#08b9df,#36d2ef) !important;
    color:#07353e !important;
}

.important-links-table .btn-dark{
    background:linear-gradient(135deg,#1d2329,#3c444c) !important;
    color:#fff !important;
}

@media (max-width:575.98px){
    .important-links-table td{
        padding:7px 8px !important;
    }

    .important-links-table .link-label{
        width:43% !important;
        font-size:12.5px !important;
        line-height:1.3 !important;
    }

    .important-links-table .link-action{
        width:57% !important;
    }

    .important-links-table .btn{
        width:auto !important;
        min-width:125px !important;
        max-width:145px !important;
        min-height:31px !important;
        padding:6px 9px !important;
        font-size:12.5px !important;
    }
}
</style>
<div class="job-section-title">🔗 Important Links</div>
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
<tr id="important-links-syllabus">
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
<tr id="important-links-admit-card">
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
<tr id="important-links-answer-key">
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
<tr id="important-links-result">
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

<?php
$relatedCategoryId = (int) ($job['category_id'] ?? 0);
$relatedDepartment = trim((string) ($job['department'] ?? ''));
$relatedLocation = trim((string) ($job['location'] ?? ''));
$relatedJobs = [];
$relatedTypeCondition = jobTypeSqlCondition($conn, 'jobs', $jobType);

$relatedStmt = $conn->prepare(
    "SELECT id, title, slug, department, location
     FROM jobs
     WHERE publication_status = 'published'
       AND deleted_at IS NULL
       AND id <> ?
       AND {$relatedTypeCondition}
     ORDER BY
       CASE
         WHEN category_id = ? AND ? > 0 THEN 0
         WHEN department = ? AND ? <> '' THEN 1
         WHEN location = ? AND ? <> '' THEN 2
         ELSE 3
       END,
       updated_at DESC,
       id DESC
     LIMIT 8"
);

if ($relatedStmt) {
    $relatedStmt->bind_param(
        'iiissss',
        $id,
        $relatedCategoryId,
        $relatedCategoryId,
        $relatedDepartment,
        $relatedDepartment,
        $relatedLocation,
        $relatedLocation
    );
    $relatedStmt->execute();
    $relatedResult = $relatedStmt->get_result();

    while ($relatedRow = $relatedResult->fetch_assoc()) {
        $relatedJobs[] = $relatedRow;
    }

    $relatedStmt->close();
}
?>

<?php if ($relatedJobs !== []) { ?>
<div class="job-section-title">🔎 Related <?php echo e($jobType === 'private' ? 'Private Jobs' : 'Government Jobs'); ?></div>
<div class="job-section-body">
    <ul class="related-job-list">
        <?php foreach ($relatedJobs as $relatedJob) { ?>
        <li>
            <a href="<?php echo e(jobPublicUrl($relatedJob, 'jobs')); ?>">
                <?php echo e($relatedJob['title']); ?>
            </a>
        </li>
        <?php } ?>
    </ul>
</div>
<?php } ?>

<?php if ($jobFaqItems !== []) { ?>
<div class="job-section-title">❓ Frequently Asked Questions</div>
<div class="job-section-body">
    <?php foreach ($jobFaqItems as $faqItem) { ?>
    <details class="job-faq-item">
        <summary><?php echo e($faqItem['question']); ?></summary>
        <div class="job-faq-answer"><?php echo nl2br(e($faqItem['answer'])); ?></div>
    </details>
    <?php } ?>
</div>
<?php } ?>

<?php
$mobileApplyUrl = trim((string)($job['apply_link'] ?? ''));
$mobileNotificationUrl = trim((string)($job['notification_link'] ?? ''));
if ($mobileNotificationUrl === '' && !empty($job['notification_pdf'])) {
    $mobileNotificationUrl = rtrim(SITE_URL, '/') . '/uploads/pdf/' . rawurlencode($job['notification_pdf']);
}
?>
<?php if ($mobileApplyUrl !== '' || $mobileNotificationUrl !== '') { ?>
<div class="mobile-sticky-actions">
    <?php if ($mobileApplyUrl !== '') { ?>
    <a href="<?php echo e($mobileApplyUrl); ?>" target="_blank" rel="noopener noreferrer" style="background:#198754;color:#fff;">Apply Online</a>
    <?php } ?>
    <?php if ($mobileNotificationUrl !== '') { ?>
    <a href="<?php echo e($mobileNotificationUrl); ?>" target="_blank" rel="noopener noreferrer" style="background:#dc3545;color:#fff;">Notification</a>
    <?php } ?>
</div>
<?php } ?>

</div>
</div>

<div class="col-lg-4">

<div style="background:#fff;border:2px solid #f2a100;border-radius:4px;overflow:hidden;">
<div class="sidebar-section-title">
    <?php echo e($jobType === 'private' ? 'Latest Private Jobs' : 'Latest Jobs'); ?>
</div>

<ul style="padding:15px 20px 10px 30px;margin:0;">
<?php
$latestTypeCondition = jobTypeSqlCondition($conn, 'jobs', $jobType);
$latest = $conn->query("SELECT id, title, slug FROM jobs WHERE publication_status = 'published' AND deleted_at IS NULL AND {$latestTypeCondition} ORDER BY id DESC LIMIT 8");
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

<style>
/* NN_IMPORTANT_LINKS_COMPACT_PILL_V2 */
table.important-links-table td.link-action a.btn.btn-sm{
    display:inline-flex !important;
    align-items:center !important;
    justify-content:center !important;

    width:118px !important;
    min-width:118px !important;
    max-width:118px !important;
    min-height:29px !important;

    margin:1px auto !important;
    padding:5px 7px !important;

    border:0 !important;
    border-radius:999px !important;

    font-size:11.5px !important;
    line-height:1.2 !important;
    font-weight:800 !important;
    text-align:center !important;
    white-space:normal !important;

    box-shadow:0 3px 7px rgba(0,0,0,.16) !important;
}

table.important-links-table td.link-action{
    padding:6px !important;
    text-align:center !important;
}

table.important-links-table td.link-label{
    padding:7px 8px !important;
    font-size:12px !important;
    line-height:1.25 !important;
}

table.important-links-table td.link-action a.btn-success{
    background:linear-gradient(135deg,#12884f,#26b673) !important;
}

table.important-links-table td.link-action a.btn-primary{
    background:linear-gradient(135deg,#075ed7,#368cff) !important;
}

table.important-links-table td.link-action a.btn-warning{
    background:linear-gradient(135deg,#ffb000,#ffd044) !important;
    color:#111 !important;
}

table.important-links-table td.link-action a.btn-danger{
    background:linear-gradient(135deg,#cf2538,#f05062) !important;
}

table.important-links-table td.link-action a.btn-info{
    background:linear-gradient(135deg,#08afd2,#42d8ef) !important;
    color:#07343b !important;
}

table.important-links-table td.link-action a.btn-dark{
    background:linear-gradient(135deg,#17202a,#3d4853) !important;
}

@media (max-width:575.98px){
    table.important-links-table td.link-label{
        width:40% !important;
    }

    table.important-links-table td.link-action{
        width:60% !important;
    }

    table.important-links-table td.link-action a.btn.btn-sm{
        width:112px !important;
        min-width:112px !important;
        max-width:112px !important;
        min-height:28px !important;
        padding:5px 6px !important;
        font-size:11px !important;
    }
}
</style>

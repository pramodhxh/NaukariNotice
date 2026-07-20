<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/job-type.php';
require_once '../../includes/admin-functions.php';

$jobTypeSchemaReady = ensureJobTypeColumn($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$jobTypeSchemaReady) {
    http_response_code(500);
    exit('Private Jobs setup is incomplete. Run migrations/20260720_add_job_type.sql and reload this page.');
}

if (!isset($_GET['id'])) {
    die("Invalid Job ID");
}

$id = (int) $_GET['id'];
$message = "";
$messageType = "success";
$submitAction = $_POST['submit_action'] ?? 'publish';

function tableColumnExists($conn, $table, $column) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '" . $conn->real_escape_string($column) . "'");
    return $result && $result->num_rows > 0;
}

function makeSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function generateUniqueSlug($conn, $title, $currentJobId) {
    $baseSlug = makeSlug($title);

    if ($baseSlug === '') {
        $baseSlug = 'job';
    }

    $slug = $baseSlug;
    $counter = 2;

    $checkStmt = $conn->prepare("SELECT id FROM jobs WHERE slug = ? AND id != ? LIMIT 1");

    if (!$checkStmt) {
        die("Slug check prepare failed: " . $conn->error);
    }

    while (true) {
        $checkStmt->bind_param("si", $slug, $currentJobId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {
            break;
        }

        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    $checkStmt->close();
    return $slug;
}

function postValue($key, $default = "") {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}


function buildCustomSectionsJson(): string {
    $headings = $_POST['custom_section_heading'] ?? [];
    $contents = $_POST['custom_section_content'] ?? [];
    $types = $_POST['custom_section_type'] ?? [];
    $colors = $_POST['custom_section_color'] ?? [];
    $underlines = $_POST['custom_section_underline'] ?? [];
    $sections = [];

    foreach ($headings as $index => $heading) {
        $heading = trim((string) $heading);
        $content = trim((string) ($contents[$index] ?? ''));
        if ($heading === '' && $content === '') continue;

        $type = (string) ($types[$index] ?? 'bullet');
        if (!in_array($type, ['bullet', 'numbered', 'text'], true)) $type = 'bullet';
        $color = (string) ($colors[$index] ?? '#212529');
        if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) $color = '#212529';

        $sections[] = [
            'heading' => $heading !== '' ? $heading : 'Additional Information',
            'content' => $content,
            'type' => $type,
            'color' => $color,
            'underline' => !empty($underlines[$index])
        ];
    }

    return json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function uploadPdfOrKeep($fieldName, $oldFile) {
    if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] == 0) {
        $fileName = time() . "_" . basename($_FILES[$fieldName]['name']);
        $target = "../../uploads/pdf/" . $fileName;
        move_uploaded_file($_FILES[$fieldName]['tmp_name'], $target);
        return $fileName;
    }
    return $oldFile;
}

$stmt = $conn->prepare("SELECT * FROM jobs WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Job not found.");
}

$job = $result->fetch_assoc();
$currentJobType = normalizeJobType($job['job_type'] ?? 'government');

if (!$jobTypeSchemaReady) {
    $message = 'Private Jobs setup could not update the database. Run the provided migration before changing job type.';
    $messageType = 'danger';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $submitAction = $_POST['submit_action'] ?? 'publish';
    $publicationStatus = ($submitAction === 'publish') ? 'published' : 'draft';
    $jobType = normalizeJobType(postValue('job_type', $currentJobType));

    $title = postValue('title');
    $slug = generateUniqueSlug($conn, $title, $id);
    $department = postValue('department');
    $category = null;
    $qualification = postValue('qualification');
    $vacancies = postValue('vacancies');
    $vacancies = ($vacancies === '') ? null : $vacancies;
    $location = postValue('location');
    $salary = postValue('salary');

    $post_update = postValue('post_update');

$manualPostUpdate = postValue('post_update');

if ($manualPostUpdate === '' || $manualPostUpdate === ($job['post_update'] ?? '')) {
    $post_update = date("d F Y | h:i A");
} else {
    $post_update = $manualPostUpdate;
}
    $start_date = postValue('start_date');
    $last_date = postValue('last_date');
    $exam_date = postValue('exam_date');
    $admit_card_date = postValue('admit_card_date');
    $result_date = postValue('result_date');
    $interview_date = postValue('interview_date');

    $admit_card_title = postValue('admit_card_title');
    $admit_card_link = postValue('admit_card_link');
    $admit_card_button_text = postValue('admit_card_button_text', 'Download Admit Card');
    $admit_card_updated_at = !empty($admit_card_link) ? date("Y-m-d H:i:s") : null;

    $syllabus_title = postValue('syllabus_title');
    $syllabus_link = postValue('syllabus_link');
    $syllabus_button_text = postValue('syllabus_button_text', 'Download Syllabus');
    $syllabus_pdf = uploadPdfOrKeep('syllabus_pdf', $job['syllabus_pdf'] ?? '');
    $syllabus_updated_at = (!empty($syllabus_link) || !empty($syllabus_pdf)) ? date("Y-m-d H:i:s") : null;

    $answer_key_title = postValue('answer_key_title');
    $answer_key_link = postValue('answer_key_link');
    $answer_key_button_text = postValue('answer_key_button_text', 'Download Answer Key');
    $answer_key_pdf = uploadPdfOrKeep('answer_key_pdf', $job['answer_key_pdf'] ?? '');
    $answer_key_updated_at = (!empty($answer_key_link) || !empty($answer_key_pdf)) ? date("Y-m-d H:i:s") : null;

    $result_title = postValue('result_title');
    $result_link_1 = postValue('result_link_1');
    $result_link_2 = postValue('result_link_2');
    $result_link_3 = postValue('result_link_3');
    $result_button_text = postValue('result_button_text', 'Download Result');
    $result_pdf = uploadPdfOrKeep('result_pdf', $job['result_pdf'] ?? '');
    $result_updated_at = (
        !empty($result_link_1) ||
        !empty($result_link_2) ||
        !empty($result_link_3) ||
        !empty($result_pdf)
    ) ? date("Y-m-d H:i:s") : null;

    $official_website = postValue('official_website');
    $apply_link = postValue('apply_link');
    $notification_link = postValue('notification_link');
    $notification_pdf = uploadPdfOrKeep('notification_pdf', $job['notification_pdf'] ?? '');

    $short_info = postValue('short_info');
    $age_limit = postValue('age_limit');
    $application_fee = postValue('application_fee');
    $selection_process = postValue('selection_process');
    $how_to_apply = postValue('how_to_apply');
    $important_instructions = postValue('important_instructions');
    $short_description = postValue('short_description');
    $description = postValue('description');
    $vacancy_details = postValue('vacancy_details');

    $important_dates_heading = postValue('important_dates_heading', 'Important Dates');
    if ($important_dates_heading === '') $important_dates_heading = 'Important Dates';
    $important_dates_content = postValue('important_dates_content');
    $application_fee_heading = postValue('application_fee_heading', 'Application Fee');
    if ($application_fee_heading === '') $application_fee_heading = 'Application Fee';
    $age_eligibility_heading = postValue('age_eligibility_heading', 'Age Limit & Eligibility');
    if ($age_eligibility_heading === '') $age_eligibility_heading = 'Age Limit & Eligibility';
    $how_to_apply_heading = postValue('how_to_apply_heading', 'How to Fill Form');
    if ($how_to_apply_heading === '') $how_to_apply_heading = 'How to Fill Form';
    $vacancy_heading = postValue('vacancy_heading', 'Vacancy Details');
    if ($vacancy_heading === '') $vacancy_heading = 'Vacancy Details';
    $custom_sections = buildCustomSectionsJson();

    $updateData = [
        'title' => $title,
        'slug' => $slug,
        'department' => $department,
        'category_id' => null,
        'qualification' => $qualification,
        'vacancies' => $vacancies,
        'location' => $location,
        'salary' => $salary,
        'age_limit' => $age_limit,
        'application_fee' => $application_fee,
        'post_update' => $post_update,
        'short_info' => $short_info,
        'exam_date' => $exam_date,
        'admit_card_date' => $admit_card_date,
        'result_date' => $result_date,
        'interview_date' => $interview_date,
        'selection_process' => $selection_process,
        'how_to_apply' => $how_to_apply,
        'vacancy_details' => $vacancy_details,
        'important_instructions' => $important_instructions,
        'start_date' => $start_date,
        'last_date' => $last_date,
        'official_website' => $official_website,
        'apply_link' => $apply_link,
        'admit_card_link' => $admit_card_link,
        'admit_card_title' => $admit_card_title,
        'admit_card_button_text' => $admit_card_button_text,
        'admit_card_updated_at' => $admit_card_updated_at,
        'syllabus_title' => $syllabus_title,
        'syllabus_link' => $syllabus_link,
        'syllabus_button_text' => $syllabus_button_text,
        'syllabus_pdf' => $syllabus_pdf,
        'syllabus_updated_at' => $syllabus_updated_at,
        'answer_key_title' => $answer_key_title,
        'answer_key_link' => $answer_key_link,
        'answer_key_button_text' => $answer_key_button_text,
        'answer_key_pdf' => $answer_key_pdf,
        'answer_key_updated_at' => $answer_key_updated_at,
        'result_title' => $result_title,
        'result_link_1' => $result_link_1,
        'result_link_2' => $result_link_2,
        'result_link_3' => $result_link_3,
        'result_button_text' => $result_button_text,
        'result_pdf' => $result_pdf,
        'result_updated_at' => $result_updated_at,
        'notification_link' => $notification_link,
        'notification_pdf' => $notification_pdf,
        'short_description' => $short_description,
        'description' => $description
    ];


    $optionalContentData = [
        'important_dates_heading' => $important_dates_heading,
        'important_dates_content' => $important_dates_content,
        'application_fee_heading' => $application_fee_heading,
        'age_eligibility_heading' => $age_eligibility_heading,
        'how_to_apply_heading' => $how_to_apply_heading,
        'vacancy_heading' => $vacancy_heading,
        'custom_sections' => $custom_sections
    ];
    foreach ($optionalContentData as $column => $value) {
        if (tableColumnExists($conn, 'jobs', $column)) $updateData[$column] = $value;
    }

    if (tableColumnExists($conn, 'jobs', 'job_type')) {
        $updateData['job_type'] = $jobType;
    }

    if (tableColumnExists($conn, 'jobs', 'publication_status')) {
        $updateData['publication_status'] = $publicationStatus;
    } elseif (tableColumnExists($conn, 'jobs', 'status')) {
        $updateData['status'] = $publicationStatus;
    }

    if (tableColumnExists($conn, 'jobs', 'published_at')) {
        $updateData['published_at'] = ($publicationStatus === 'published') ? date('Y-m-d H:i:s') : null;
    }

    $setParts = [];
    foreach (array_keys($updateData) as $column) {
        $setParts[] = $column . '=?';
    }

    $setClause = implode(', ', $setParts);
    $update = $conn->prepare("UPDATE jobs SET $setClause WHERE id=?");

    if (!$update) {
        die("Prepare failed: " . $conn->error);
    }

    $params = array_values($updateData);
    $params[] = $id;

    $types = str_repeat('s', count($params));
    $update->bind_param($types, ...$params);

    if ($update->execute()) {

        saveJobRevision($conn, $id, $job, 'Before update: ' . $title);

        $conn->query("DELETE FROM job_post_details WHERE job_id=" . $id);

        if (isset($_POST['post_name'])) {
            foreach ($_POST['post_name'] as $key => $post) {
                if (trim($post) == "") {
                    continue;
                }

                $vacancyStmt = $conn->prepare("
                    INSERT INTO job_post_details
                    (
                        job_id,
                        state_name,
                        post_name,
                        total_post,
                        ur_post,
                        ews_post,
                        obc_post,
                        sc_post,
                        st_post,
                        eligibility
                    )
                    VALUES
                    (?,?,?,?,?,?,?,?,?,?)
                ");

                $state_name = $_POST['state_name'][$key] ?? '';
                $post_name = $_POST['post_name'][$key] ?? '';
                $total_postRaw = trim((string) ($_POST['total_post'][$key] ?? ''));
                $total_post = ($total_postRaw === '') ? null : (int) $total_postRaw;
                $ur_postRaw = trim((string) ($_POST['ur_post'][$key] ?? ''));
                $ur_post = ($ur_postRaw === '') ? null : (int) $ur_postRaw;
                $ews_postRaw = trim((string) ($_POST['ews_post'][$key] ?? ''));
                $ews_post = ($ews_postRaw === '') ? null : (int) $ews_postRaw;
                $obc_postRaw = trim((string) ($_POST['obc_post'][$key] ?? ''));
                $obc_post = ($obc_postRaw === '') ? null : (int) $obc_postRaw;
                $sc_postRaw = trim((string) ($_POST['sc_post'][$key] ?? ''));
                $sc_post = ($sc_postRaw === '') ? null : (int) $sc_postRaw;
                $st_postRaw = trim((string) ($_POST['st_post'][$key] ?? ''));
                $st_post = ($st_postRaw === '') ? null : (int) $st_postRaw;
                $eligibility = $_POST['eligibility'][$key] ?? '';

                $vacancyStmt->bind_param(
                    "issiiiiiis",
                    $id,
                    $state_name,
                    $post_name,
                    $total_post,
                    $ur_post,
                    $ews_post,
                    $obc_post,
                    $sc_post,
                    $st_post,
                    $eligibility
                );

                $vacancyStmt->execute();
            }
        }

        $conn->query("DELETE FROM job_important_links WHERE job_id=" . $id);

        if (isset($_POST['custom_link_title'])) {
            foreach ($_POST['custom_link_title'] as $key => $linkTitle) {
                $linkTitle = trim($linkTitle);
                $linkText = trim($_POST['custom_link_text'][$key] ?? 'Click Here');
                $linkUrl = trim($_POST['custom_link_url'][$key] ?? '');

                if ($linkTitle == "" || $linkUrl == "") {
                    continue;
                }

                if ($linkText == "") {
                    $linkText = "Click Here";
                }

                $sortOrder = $key + 1;

                $customStmt = $conn->prepare("
                    INSERT INTO job_important_links
                    (
                        job_id,
                        link_title,
                        link_text,
                        link_url,
                        sort_order
                    )
                    VALUES
                    (?,?,?,?,?)
                ");

                $customStmt->bind_param(
                    "isssi",
                    $id,
                    $linkTitle,
                    $linkText,
                    $linkUrl,
                    $sortOrder
                );

                $customStmt->execute();
            }
        }

        if ($submitAction === 'preview') {
            header('Location: preview-job.php?id=' . $id);
            exit;
        }

        $message = ($publicationStatus === 'published')
            ? "Job updated and published successfully."
            : "Job saved as draft successfully.";

        $stmt = $conn->prepare("SELECT * FROM jobs WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $job = $result->fetch_assoc();
        $currentJobType = normalizeJobType($job['job_type'] ?? $jobType);
    } else {
        $message = "Error: " . $update->error;
    }
}


/* Vacancy Builder v2.0: use JSON when available; otherwise import the legacy fixed table. */
$initialVacancyJson = trim((string) ($job['vacancy_details'] ?? ''));
$decodedVacancy = json_decode($initialVacancyJson, true);

if (!is_array($decodedVacancy) || (int) ($decodedVacancy['version'] ?? 0) !== 2) {
    $legacyRows = [];
    $legacyStmt = $conn->prepare("SELECT * FROM job_post_details WHERE job_id=? ORDER BY id ASC");
    if ($legacyStmt) {
        $legacyStmt->bind_param("i", $id);
        $legacyStmt->execute();
        $legacyResult = $legacyStmt->get_result();
        while ($legacy = $legacyResult->fetch_assoc()) {
            $legacyRows[] = $legacy;
        }
    }

    if (count($legacyRows) > 0) {
        $headers = ['State', 'Post Name', 'Total', 'UR', 'EWS', 'OBC', 'SC', 'ST', 'Eligibility'];
        $rows = [];
        $headerCells = [];
        foreach ($headers as $header) {
            $headerCells[] = [
                'text' => $header, 'type' => 'header', 'align' => 'center',
                'bold' => true, 'link' => '', 'target' => '_blank',
                'rowspan' => 1, 'colspan' => 1, 'hidden' => false
            ];
        }
        $rows[] = ['kind' => 'header', 'cells' => $headerCells];

        foreach ($legacyRows as $legacy) {
            $values = [
                $legacy['state_name'] ?? '', $legacy['post_name'] ?? '', $legacy['total_post'] ?? '',
                $legacy['ur_post'] ?? '', $legacy['ews_post'] ?? '', $legacy['obc_post'] ?? '',
                $legacy['sc_post'] ?? '', $legacy['st_post'] ?? '', $legacy['eligibility'] ?? ''
            ];
            $cells = [];
            foreach ($values as $value) {
                $cells[] = [
                    'text' => (string) $value, 'type' => 'data', 'align' => 'left',
                    'bold' => false, 'link' => '', 'target' => '_blank',
                    'rowspan' => 1, 'colspan' => 1, 'hidden' => false
                ];
            }
            $rows[] = ['kind' => 'data', 'cells' => $cells];
        }

        $initialVacancyJson = json_encode([
            'version' => 2,
            'columns' => count($headers),
            'rows' => $rows
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $initialVacancyJson = '';
    }
}

$pageTitle = $currentJobType === 'private'
    ? 'Edit Private Job'
    : 'Edit Government Job';

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="../../assets/css/vacancy-builder.css?v=3.0">
<style>
/* Collapsible Add/Edit Job sections */
.form-sections-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: flex-end;
    margin: -4px 0 16px;
}
.form-section {
    overflow: hidden;
}
.form-section-title {
    position: relative;
    cursor: pointer;
    user-select: none;
    padding-right: 54px !important;
    transition: filter .2s ease, opacity .2s ease;
}
.form-section-title:hover {
    filter: brightness(.96);
}
.form-section-title:focus-visible {
    outline: 3px solid rgba(13, 110, 253, .28);
    outline-offset: -3px;
}
.form-section-toggle-icon {
    position: absolute;
    right: 17px;
    top: 50%;
    width: 27px;
    height: 27px;
    transform: translateY(-50%);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.23);
    color: inherit;
    font-size: 17px;
    font-weight: 800;
    line-height: 1;
    transition: transform .2s ease, background .2s ease;
}
.form-section.is-collapsed .form-section-toggle-icon {
    transform: translateY(-50%) rotate(-90deg);
}
.form-section-title:hover .form-section-toggle-icon {
    background: rgba(255,255,255,.36);
}
.form-section-body {
    display: block;
}
.form-section.is-collapsed .form-section-body {
    display: none;
}
.form-section.is-collapsed {
    margin-bottom: 10px;
}
@media (max-width: 575.98px) {
    .form-sections-toolbar {
        justify-content: stretch;
    }
    .form-sections-toolbar .btn {
        flex: 1 1 calc(50% - 4px);
    }
    .form-section-title {
        padding-right: 48px !important;
    }
}

.content-entry-card{border:1px solid #d9dee5;border-radius:8px;padding:16px;margin:0 0 16px;background:#fbfcfe}.custom-section-row{border:1px solid #ced4da;border-radius:8px;padding:14px;margin-top:12px;background:#fff}.custom-section-tools{display:grid;grid-template-columns:minmax(180px,1fr) 150px 110px auto;gap:10px;align-items:end}@media(max-width:767px){.custom-section-tools{grid-template-columns:1fr}}
</style>



<style id="naukrinotice-job-editor-beauty-v1">
/* NaukriNotice Job Editor visual upgrade — presentation only */
.job-editor-page-heading {
    display: flex;
    align-items: center;
    gap: 14px;
    margin: 0;
    color: #172033;
    font-size: clamp(1.55rem, 2vw, 2rem);
    font-weight: 800;
    letter-spacing: -.02em;
}
.job-editor-page-heading .page-heading-icon {
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 15px;
    color: #fff;
    background: linear-gradient(135deg, #7c2d12, #a0003d);
    box-shadow: 0 8px 20px rgba(160,0,61,.22);
    font-size: 1.35rem;
}
.job-editor-page-subtitle {
    margin: 5px 0 0 62px;
    color: #687386;
    font-size: .94rem;
}
.form-sections-toolbar {
    margin-top: 14px !important;
    margin-bottom: 20px !important;
}
.form-sections-toolbar .btn {
    border-radius: 999px;
    padding: 7px 14px;
    font-weight: 700;
}
.form-section {
    --section-accent: #2563eb;
    --section-accent-dark: #1d4ed8;
    --section-soft: #eff6ff;
    margin-bottom: 20px;
    border: 1px solid #dde4ee;
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 7px 24px rgba(22,34,52,.075);
    overflow: hidden;
    transition: box-shadow .2s ease, transform .2s ease, border-color .2s ease;
}
.form-section:hover {
    border-color: color-mix(in srgb, var(--section-accent) 35%, #dde4ee);
    box-shadow: 0 11px 30px rgba(22,34,52,.11);
}
.form-section-title {
    position: relative;
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 76px;
    padding: 14px 66px 14px 18px !important;
    margin: 0 !important;
    color: #fff !important;
    background: linear-gradient(115deg, var(--section-accent-dark), var(--section-accent)) !important;
    border: 0 !important;
    border-radius: 0 !important;
    cursor: pointer;
    user-select: none;
    box-shadow: inset 0 -1px rgba(255,255,255,.12);
}
.form-section-title:hover { filter: brightness(1.045) !important; }
.form-section-title:focus-visible {
    outline: 4px solid color-mix(in srgb, var(--section-accent) 28%, transparent) !important;
    outline-offset: -4px !important;
}
.form-section-heading-icon {
    width: 43px;
    height: 43px;
    flex: 0 0 43px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: rgba(255,255,255,.18);
    border: 1px solid rgba(255,255,255,.24);
    box-shadow: inset 0 1px rgba(255,255,255,.16);
    font-size: 1.2rem;
}
.form-section-heading-copy {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.form-section-heading-copy strong {
    color: #fff;
    font-size: 1.04rem;
    line-height: 1.2;
    font-weight: 800;
    letter-spacing: .015em;
}
.form-section-heading-copy small {
    color: rgba(255,255,255,.82);
    font-size: .78rem;
    line-height: 1.35;
    font-weight: 500;
}
.form-section-toggle-icon {
    right: 18px !important;
    width: 34px !important;
    height: 34px !important;
    color: #fff !important;
    background: rgba(255,255,255,.17) !important;
    border: 1px solid rgba(255,255,255,.24);
    font-size: 20px !important;
}
.form-section-title:hover .form-section-toggle-icon {
    background: rgba(255,255,255,.27) !important;
}
.form-section-body {
    padding: 22px;
    background: linear-gradient(180deg, var(--section-soft) 0, #fff 56px);
}
.form-section.is-collapsed {
    margin-bottom: 14px !important;
}
.form-section.is-collapsed .form-section-title {
    min-height: 66px;
}
.form-section.basic { --section-accent:#2563eb; --section-accent-dark:#173ea5; --section-soft:#eff6ff; }
.form-section.vacancy { --section-accent:#7c3aed; --section-accent-dark:#5521b5; --section-soft:#f5f3ff; }
.form-section.links { --section-accent:#0f766e; --section-accent-dark:#115e59; --section-soft:#ecfdf5; }
.form-section.custom { --section-accent:#c2410c; --section-accent-dark:#9a3412; --section-soft:#fff7ed; }
.form-section.syllabus { --section-accent:#0284c7; --section-accent-dark:#075985; --section-soft:#f0f9ff; }
.form-section.admit { --section-accent:#ca8a04; --section-accent-dark:#a16207; --section-soft:#fefce8; }
.form-section.answerkey { --section-accent:#7e22ce; --section-accent-dark:#581c87; --section-soft:#faf5ff; }
.form-section.resultmodule { --section-accent:#15803d; --section-accent-dark:#166534; --section-soft:#f0fdf4; }
.content-entry-card {
    border: 1px solid #dce3ec !important;
    border-left: 4px solid var(--section-accent) !important;
    border-radius: 12px !important;
    padding: 17px !important;
    margin-bottom: 16px !important;
    background: #fff !important;
    box-shadow: 0 4px 13px rgba(22,34,52,.055);
}
.form-section-body label {
    color: #263247;
    font-weight: 700;
    margin-bottom: 6px;
}
.form-section-body .form-control,
.form-section-body .form-select {
    border-color: #cfd7e3;
    border-radius: 9px;
}
.form-section-body .form-control:focus,
.form-section-body .form-select:focus {
    border-color: var(--section-accent);
    box-shadow: 0 0 0 .2rem color-mix(in srgb, var(--section-accent) 16%, transparent);
}
@media (max-width: 575.98px) {
    .job-editor-page-subtitle { margin-left: 0; }
    .form-section-title { min-height: 72px; padding: 12px 58px 12px 13px !important; gap: 10px; }
    .form-section-heading-icon { width: 38px; height: 38px; flex-basis: 38px; border-radius: 11px; }
    .form-section-heading-copy small { display: none; }
    .form-section-body { padding: 15px; }
}
</style>


<div class="container-fluid">

<div class="mb-2"><h2 class="job-editor-page-heading"><span class="page-heading-icon"><i class="bi bi-pencil-square"></i></span>Edit <?php echo $currentJobType === 'private' ? 'Private Job' : 'Government Job'; ?></h2><p class="job-editor-page-subtitle">Update job information or any related module without changing the existing workflow.</p></div>

<div class="form-sections-toolbar" aria-label="Form section controls">
    <button type="button" class="btn btn-outline-primary btn-sm" id="expandAllSections">
        Expand all
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="collapseAllSections">
        Collapse all
    </button>
</div>


<?php if($message != "") { ?>
<div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST" enctype="multipart/form-data" id="jobEditorForm">


<div class="form-section basic">
<div class="form-section-title basic"><span class="form-section-heading-icon"><i class="bi bi-briefcase-fill"></i></span><span class="form-section-heading-copy"><strong>Job Details</strong><small>Department, post name and complete recruitment information</small></span></div>
<div class="form-section-body">
<div class="row">
<div class="col-md-4 mb-3"><label>Job Type</label><select class="form-select" name="job_type"><option value="government" <?php echo $currentJobType === 'government' ? 'selected' : ''; ?>>Government Job</option><option value="private" <?php echo $currentJobType === 'private' ? 'selected' : ''; ?>>Private Job</option></select></div>
<div class="col-md-4 mb-3"><label>Company / Department</label><input type="text" class="form-control" name="department" value="<?php echo htmlspecialchars($job['department'] ?? ''); ?>"></div>
<div class="col-md-4 mb-3"><label>Name Of the Post <span class="text-danger">*</span></label><input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($job['title'] ?? ''); ?>" required></div>
<input type="hidden" name="qualification" value=""><input type="hidden" name="vacancies" value=""><input type="hidden" name="location" value=""><input type="hidden" name="salary" value="">
<div class="col-12 mb-3"><label>Short Information</label><textarea class="form-control" rows="4" name="short_info" placeholder="Paste or type a short introduction"><?php echo htmlspecialchars($job['short_info'] ?? ''); ?></textarea></div>
</div>

<div class="content-entry-card">
<label>Custom Heading</label><input type="text" class="form-control mb-2" name="important_dates_heading" value="<?php echo htmlspecialchars($job['important_dates_heading'] ?? 'Important Dates'); ?>" placeholder="Important Dates">
<label>Important Dates — paste all lines together</label><textarea class="form-control" rows="7" name="important_dates_content" placeholder="Application Begin : 15/07/2026&#10;Last Date : 18/08/2026&#10;Exam Date : As per Schedule"><?php
$datesText = trim((string)($job['important_dates_content'] ?? ''));
if ($datesText === '') {
    $legacyDateLines = [];
    if (!empty($job['start_date'])) $legacyDateLines[] = 'Application Begin : ' . $job['start_date'];
    if (!empty($job['last_date'])) $legacyDateLines[] = 'Last Date for Apply Online : ' . $job['last_date'];
    if (!empty($job['exam_date'])) $legacyDateLines[] = 'Exam Date : ' . $job['exam_date'];
    if (!empty($job['admit_card_date'])) $legacyDateLines[] = 'Admit Card Available : ' . $job['admit_card_date'];
    if (!empty($job['result_date'])) $legacyDateLines[] = 'Result Available : ' . $job['result_date'];
    if (!empty($job['interview_date'])) $legacyDateLines[] = 'Interview Date : ' . $job['interview_date'];
    $datesText = implode("\n", $legacyDateLines);
}
echo htmlspecialchars($datesText);
?></textarea><small class="text-muted">Each new line becomes one bullet automatically.</small>
</div>
<div class="content-entry-card">
<label>Custom Heading</label><input type="text" class="form-control mb-2" name="application_fee_heading" value="<?php echo htmlspecialchars($job['application_fee_heading'] ?? 'Application Fee'); ?>" placeholder="Application Fee">
<label>Application Fee — paste all lines together</label><textarea class="form-control" rows="6" name="application_fee" placeholder="General / OBC : ₹100&#10;SC / ST : ₹0"><?php echo htmlspecialchars($job['application_fee'] ?? ''); ?></textarea>
</div>
<div class="content-entry-card">
<label>Custom Heading</label><input type="text" class="form-control mb-2" name="age_eligibility_heading" value="<?php echo htmlspecialchars($job['age_eligibility_heading'] ?? 'Age Limit & Eligibility'); ?>">
<label>Eligibility &amp; Age Limit — paste all lines together</label><textarea class="form-control" rows="7" name="age_limit" placeholder="Minimum Age : 18 Years&#10;Maximum Age : 35 Years&#10;Bachelor Degree in Any Stream"><?php echo htmlspecialchars($job['age_limit'] ?? ''); ?></textarea>
</div>
<div class="content-entry-card">
<label>Custom Heading</label><input type="text" class="form-control mb-2" name="how_to_apply_heading" value="<?php echo htmlspecialchars($job['how_to_apply_heading'] ?? 'How to Fill Form'); ?>">
<label>How to Fill Form — one step per line</label><textarea class="form-control" rows="7" name="how_to_apply" placeholder="Read the notification carefully&#10;Complete registration&#10;Upload required documents&#10;Submit and print the form"><?php echo htmlspecialchars($job['how_to_apply'] ?? ''); ?></textarea>
</div>

<div class="content-entry-card">
<div class="d-flex justify-content-between align-items-center gap-2 mb-2"><div><strong>Custom Text Sections</strong><div class="small text-muted">Add Selection Process, Documents Required, Physical Test or any other section.</div></div><button type="button" class="btn btn-primary btn-sm" id="addCustomSection">+ Add Text Section</button></div>
<div id="customSectionsContainer"></div>
</div>
<input type="hidden" name="selection_process" value=""><input type="hidden" name="important_instructions" value=""><input type="hidden" name="short_description" value=""><input type="hidden" name="description" value=""><input type="hidden" name="start_date" value="<?php echo htmlspecialchars($job['start_date'] ?? ''); ?>"><input type="hidden" name="last_date" value="<?php echo htmlspecialchars($job['last_date'] ?? ''); ?>"><input type="hidden" name="exam_date" value="<?php echo htmlspecialchars($job['exam_date'] ?? ''); ?>"><input type="hidden" name="admit_card_date" value="<?php echo htmlspecialchars($job['admit_card_date'] ?? ''); ?>"><input type="hidden" name="result_date" value="<?php echo htmlspecialchars($job['result_date'] ?? ''); ?>"><input type="hidden" name="interview_date" value="<?php echo htmlspecialchars($job['interview_date'] ?? ''); ?>"><input type="hidden" name="post_update" value="<?php echo htmlspecialchars($job['post_update'] ?? ''); ?>">
</div></div>

<div class="form-section vacancy">
<div class="form-section-title vacancy"><span class="form-section-heading-icon"><i class="bi bi-table"></i></span><span class="form-section-heading-copy"><strong>Vacancy Builder</strong><small>Create and format the vacancy table visually</small></span></div>
<div class="form-section-body">
<div class="mb-3"><label>Custom Heading</label><input type="text" class="form-control" name="vacancy_heading" value="<?php echo htmlspecialchars($job['vacancy_heading'] ?? 'Vacancy Details'); ?>" placeholder="Vacancy Details"></div>

<div class="alert alert-info vacancy-builder-help">
    Build any vacancy table visually. Select cells to apply plain text, bullet lists or numbered lists, bold, italic, underline, links, colors and alignment. Enter one list item per line, then preview the exact public table before publishing.
</div>

<input type="hidden" name="vacancy_details" id="vacancy_details" value="<?php echo htmlspecialchars($initialVacancyJson, ENT_QUOTES, 'UTF-8'); ?>">

<div id="vacancyBuilder" class="vacancy-builder" data-input="vacancy_details">
    <div class="vacancy-builder-toolbar">
        <button type="button" class="btn btn-primary btn-sm" data-vb-action="add-row">+ Data Row</button>
        <button type="button" class="btn btn-warning btn-sm" data-vb-action="add-header-row">+ Header Row</button>
        <button type="button" class="btn btn-primary btn-sm" data-vb-action="add-column">+ Column</button>
        <button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-row">Delete Row</button>
        <button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-column">Delete Column</button>
        <button type="button" class="btn btn-success btn-sm" data-vb-action="merge">Merge Selected</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-vb-action="split">Split Cell</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-vb-action="clear-selection">Clear Selection</button>
        <button type="button" class="btn btn-dark btn-sm" data-vb-action="preview">Preview</button>
    </div>

    <div class="vacancy-builder-formatbar">
        <label>Cell type
            <select class="form-select form-select-sm" data-vb-control="type">
                <option value="data">Data</option>
                <option value="header">Header</option>
            </select>
        </label>
        <label>Alignment
            <select class="form-select form-select-sm" data-vb-control="align">
                <option value="left">Left</option>
                <option value="center">Center</option>
                <option value="right">Right</option>
            </select>
        </label>
        <label class="form-check vacancy-builder-check">
            <input class="form-check-input" type="checkbox" data-vb-control="bold">
            <span class="form-check-label">Bold</span>
        </label>
        <label>Link URL
            <input type="url" class="form-control form-control-sm" data-vb-control="link" placeholder="https://example.com">
        </label>
        <label>Link target
            <select class="form-select form-select-sm" data-vb-control="target">
                <option value="_blank">New tab</option>
                <option value="_self">Same tab</option>
            </select>
        </label>
        <button type="button" class="btn btn-outline-primary btn-sm" data-vb-action="apply-format">Apply to Selected</button>
    </div>

    <div class="vacancy-builder-status" data-vb-status>Select one or more cells to edit or merge.</div>
    <div class="vacancy-builder-canvas" data-vb-canvas></div>
</div>

<div class="modal fade" id="vacancyPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Vacancy Table Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" data-vb-preview></div>
        </div>
    </div>
</div>

</div>
</div>

<div class="form-section links">
<div class="form-section-title links"><span class="form-section-heading-icon"><i class="bi bi-link-45deg"></i></span><span class="form-section-heading-copy"><strong>Important Links &amp; Notification</strong><small>Apply link, notification and official website</small></span></div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Official Website</label>
<input type="text" class="form-control" name="official_website" value="<?php echo htmlspecialchars($job['official_website'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Apply Link</label>
<input type="text" class="form-control" name="apply_link" value="<?php echo htmlspecialchars($job['apply_link'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Notification Direct Link</label>
<input type="text" class="form-control" name="notification_link" value="<?php echo htmlspecialchars($job['notification_link'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Notification PDF</label>
<input type="file" class="form-control" name="notification_pdf" accept=".pdf">
<?php if (!empty($job['notification_pdf'])) { ?>
<p class="mt-2">Current Notification PDF: <a href="../../uploads/pdf/<?php echo htmlspecialchars($job['notification_pdf']); ?>" target="_blank">View PDF</a></p>
<?php } ?>
</div>

</div>
</div>
</div>

<div class="form-section custom">
<div class="form-section-title custom"><span class="form-section-heading-icon"><i class="bi bi-plus-circle-fill"></i></span><span class="form-section-heading-copy"><strong>Custom Important Links</strong><small>Add any extra link with your own title and button text</small></span></div>
<div class="form-section-body">

<div class="table-responsive">
<table class="table table-bordered" id="customLinksTable">
<thead class="table-warning">
<tr>
<th>Link Title</th>
<th>Button Text</th>
<th>URL</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php
$customLinks = $conn->query("SELECT * FROM job_important_links WHERE job_id=" . $id . " ORDER BY sort_order ASC, id ASC");
if ($customLinks && $customLinks->num_rows > 0) {
    while($link = $customLinks->fetch_assoc()){
?>
<tr>
<td><input type="text" name="custom_link_title[]" class="form-control" value="<?php echo htmlspecialchars($link['link_title'] ?? ''); ?>"></td>
<td><input type="text" name="custom_link_text[]" class="form-control" value="<?php echo htmlspecialchars($link['link_text'] ?? 'Click Here'); ?>"></td>
<td><input type="text" name="custom_link_url[]" class="form-control" value="<?php echo htmlspecialchars($link['link_url'] ?? ''); ?>"></td>
<td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>
</tr>
<?php
    }
} else {
?>
<tr>
<td><input type="text" name="custom_link_title[]" class="form-control" placeholder="Download Admit Card"></td>
<td><input type="text" name="custom_link_text[]" class="form-control" value="Click Here"></td>
<td><input type="text" name="custom_link_url[]" class="form-control" placeholder="https://example.com"></td>
<td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>
</tr>
<?php } ?>

</tbody>
</table>
</div>

<button type="button" class="btn btn-primary" id="addCustomLink">+ Add Custom Link</button>

</div>
</div>

<div class="form-section syllabus">
<div class="form-section-title syllabus"><span class="form-section-heading-icon"><i class="bi bi-journal-bookmark-fill"></i></span><span class="form-section-heading-copy"><strong>Syllabus Module</strong><small>Publish syllabus link or upload its PDF</small></span></div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Syllabus Display Title</label>
<input type="text" class="form-control" name="syllabus_title" value="<?php echo htmlspecialchars($job['syllabus_title'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Official Syllabus Link</label>
<input type="text" class="form-control" name="syllabus_link" value="<?php echo htmlspecialchars($job['syllabus_link'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Syllabus Button Text</label>
<input type="text" class="form-control" name="syllabus_button_text" value="<?php echo htmlspecialchars($job['syllabus_button_text'] ?? 'Download Syllabus'); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Upload Syllabus PDF</label>
<input type="file" class="form-control" name="syllabus_pdf" accept=".pdf">
<?php if (!empty($job['syllabus_pdf'])) { ?>
<p class="mt-2">Current Syllabus PDF: <a href="../../uploads/pdf/<?php echo htmlspecialchars($job['syllabus_pdf']); ?>" target="_blank">View PDF</a></p>
<?php } ?>
</div>

</div>
</div>
</div>

<div class="form-section admit">
<div class="form-section-title admit"><span class="form-section-heading-icon"><i class="bi bi-ticket-perforated-fill"></i></span><span class="form-section-heading-copy"><strong>Admit Card Module</strong><small>Add the admit-card title, link and button text</small></span></div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Admit Card Display Title</label>
<input type="text" class="form-control" name="admit_card_title" value="<?php echo htmlspecialchars($job['admit_card_title'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Admit Card Link</label>
<input type="text" class="form-control" name="admit_card_link" value="<?php echo htmlspecialchars($job['admit_card_link'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Admit Card Button Text</label>
<input type="text" class="form-control" name="admit_card_button_text" value="<?php echo htmlspecialchars($job['admit_card_button_text'] ?? 'Download Admit Card'); ?>">
</div>

</div>
</div>
</div>

<div class="form-section answerkey">
<div class="form-section-title answerkey"><span class="form-section-heading-icon"><i class="bi bi-card-checklist"></i></span><span class="form-section-heading-copy"><strong>Answer Key Module</strong><small>Publish the official answer key link or PDF</small></span></div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Answer Key Display Title</label>
<input type="text" class="form-control" name="answer_key_title" value="<?php echo htmlspecialchars($job['answer_key_title'] ?? ''); ?>" placeholder="SSC CGL Answer Key 2026">
</div>

<div class="col-md-6 mb-3">
<label>Official Answer Key Link</label>
<input type="text" class="form-control" name="answer_key_link" value="<?php echo htmlspecialchars($job['answer_key_link'] ?? ''); ?>" placeholder="https://officialwebsite.com/answer-key.pdf">
</div>

<div class="col-md-6 mb-3">
<label>Answer Key Button Text</label>
<input type="text" class="form-control" name="answer_key_button_text" value="<?php echo htmlspecialchars($job['answer_key_button_text'] ?? 'Download Answer Key'); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Upload Answer Key PDF</label>
<input type="file" class="form-control" name="answer_key_pdf" accept=".pdf">
<?php if (!empty($job['answer_key_pdf'])) { ?>
<p class="mt-2">Current Answer Key PDF: <a href="../../uploads/pdf/<?php echo htmlspecialchars($job['answer_key_pdf']); ?>" target="_blank">View PDF</a></p>
<?php } ?>
</div>

</div>
</div>
</div>

<div class="form-section resultmodule">
<div class="form-section-title resultmodule"><span class="form-section-heading-icon"><i class="bi bi-bar-chart-fill"></i></span><span class="form-section-heading-copy"><strong>Result Module</strong><small>Add result servers, PDF and display text</small></span></div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Result Display Title</label>
<input type="text" class="form-control" name="result_title" value="<?php echo htmlspecialchars($job['result_title'] ?? ''); ?>" placeholder="SSC CGL Result Declared">
</div>

<div class="col-md-6 mb-3">
<label>Result Button Text</label>
<input type="text" class="form-control" name="result_button_text" value="<?php echo htmlspecialchars($job['result_button_text'] ?? 'Download Result'); ?>">
</div>

<div class="col-md-4 mb-3">
<label>Server 1 Link</label>
<input type="text" class="form-control" name="result_link_1" value="<?php echo htmlspecialchars($job['result_link_1'] ?? ''); ?>" placeholder="https://server1.example.com/result">
</div>

<div class="col-md-4 mb-3">
<label>Server 2 Link</label>
<input type="text" class="form-control" name="result_link_2" value="<?php echo htmlspecialchars($job['result_link_2'] ?? ''); ?>" placeholder="Optional">
</div>

<div class="col-md-4 mb-3">
<label>Server 3 Link</label>
<input type="text" class="form-control" name="result_link_3" value="<?php echo htmlspecialchars($job['result_link_3'] ?? ''); ?>" placeholder="Optional">
</div>

<div class="col-md-6 mb-3">
<label>Upload Result PDF</label>
<input type="file" class="form-control" name="result_pdf" accept=".pdf">
<?php if (!empty($job['result_pdf'])) { ?>
<p class="mt-2">Current Result PDF: <a href="../../uploads/pdf/<?php echo htmlspecialchars($job['result_pdf']); ?>" target="_blank">View PDF</a></p>
<?php } ?>
</div>

</div>
</div>
</div>

<div class="form-action-box d-flex flex-wrap gap-2 align-items-center">
<button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary btn-lg">💾 Save Draft</button>
<button type="submit" name="submit_action" value="preview" class="btn btn-primary btn-lg" id="savePreviewButton">👁 Save &amp; Preview</button>
<button type="submit" name="submit_action" value="publish" class="btn btn-success btn-lg">🚀 Update &amp; Publish</button>
<a href="manage-jobs.php?job_type=<?php echo urlencode($currentJobType); ?>" class="btn btn-outline-dark btn-lg">Back</a>
<small class="text-muted w-100 mt-1">Current status: <strong><?php echo htmlspecialchars(($job['publication_status'] ?? $job['status'] ?? 'published')); ?></strong>. Preview saves your latest changes as a draft first.</small>
</div>

</form>

</div>


<script>
(function(){
 const container=document.getElementById('customSectionsContainer');
 const addButton=document.getElementById('addCustomSection');
 if(!container||!addButton)return;
 let initial=[];
 <?php if (isset($job)): ?>
 try{initial=JSON.parse(<?php echo json_encode((string)($job['custom_sections'] ?? '[]')); ?>)||[];}catch(e){initial=[];}
 <?php endif; ?>
 function addSection(data={}){
  const row=document.createElement('div'); row.className='custom-section-row';
  const underline=data.underline?'checked':'';
  row.innerHTML=`<div class="custom-section-tools"><div><label>Heading</label><input class="form-control" name="custom_section_heading[]" value="${escapeHtml(data.heading||'')}" placeholder="Selection Process"></div><div><label>Display</label><select class="form-select" name="custom_section_type[]"><option value="bullet">Bullets</option><option value="numbered">Numbered</option><option value="text">Plain text</option></select></div><div><label>Text color</label><input type="color" class="form-control form-control-color" name="custom_section_color[]" value="${/^#[0-9a-f]{6}$/i.test(data.color||'')?data.color:'#212529'}"></div><div><label>Underline</label><select class="form-select" name="custom_section_underline[]"><option value="0">No</option><option value="1">Yes</option></select></div></div><label class="mt-2">Content</label><textarea class="form-control" rows="5" name="custom_section_content[]" placeholder="Paste multiple lines here. One line becomes one bullet.">${escapeHtml(data.content||'')}</textarea><button type="button" class="btn btn-outline-danger btn-sm mt-2 remove-custom-section">Delete Section</button>`;
  const selects=row.querySelectorAll('select'); selects[0].value=['bullet','numbered','text'].includes(data.type)?data.type:'bullet'; selects[1].value=data.underline?'1':'0'; container.appendChild(row);
 }
 function escapeHtml(v){return String(v).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));}
 addButton.addEventListener('click',()=>addSection());
 container.addEventListener('click',e=>{if(e.target.classList.contains('remove-custom-section'))e.target.closest('.custom-section-row').remove();});
 initial.forEach(addSection);
})();
</script>

<script src="../../assets/js/vacancy-builder.js?v=3.1"></script>
<script>
document.getElementById("addCustomLink").addEventListener("click", function () {
    const tableBody = document.querySelector("#customLinksTable tbody");
    const newRow = document.createElement("tr");
    newRow.innerHTML = `
        <td><input type="text" name="custom_link_title[]" class="form-control" placeholder="Download Admit Card"></td>
        <td><input type="text" name="custom_link_text[]" class="form-control" value="Click Here"></td>
        <td><input type="text" name="custom_link_url[]" class="form-control" placeholder="https://example.com"></td>
        <td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>`;
    tableBody.appendChild(newRow);
});

document.addEventListener("click", function (event) {
    if (event.target.classList.contains("removeCustomLink")) {
        const rows = document.querySelectorAll("#customLinksTable tbody tr");
        if (rows.length > 1) event.target.closest("tr").remove();
        else alert("At least one custom link row is required.");
    }
});
</script>


<script>
(function () {
    const sections = Array.from(document.querySelectorAll('.form-section'));
    if (!sections.length) return;

    function setSectionState(section, expanded) {
        const title = section.querySelector(':scope > .form-section-title');
        const body = section.querySelector(':scope > .form-section-body');
        if (!title || !body) return;

        section.classList.toggle('is-collapsed', !expanded);
        title.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        body.setAttribute('aria-hidden', expanded ? 'false' : 'true');
    }

    sections.forEach(function (section, index) {
        const title = section.querySelector(':scope > .form-section-title');
        const body = section.querySelector(':scope > .form-section-body');
        if (!title || !body) return;

        const bodyId = 'job-form-section-' + (index + 1);
        body.id = bodyId;
        title.setAttribute('role', 'button');
        title.setAttribute('tabindex', '0');
        title.setAttribute('aria-controls', bodyId);

        if (!title.querySelector('.form-section-toggle-icon')) {
            const icon = document.createElement('span');
            icon.className = 'form-section-toggle-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = '⌄';
            title.appendChild(icon);
        }

        // Keep Basic Job Information open; start the remaining modules collapsed.
        setSectionState(section, index === 0);

        function toggle() {
            setSectionState(section, section.classList.contains('is-collapsed'));
        }

        title.addEventListener('click', toggle);
        title.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggle();
            }
        });
    });

    const expandAll = document.getElementById('expandAllSections');
    const collapseAll = document.getElementById('collapseAllSections');

    if (expandAll) {
        expandAll.addEventListener('click', function () {
            sections.forEach(function (section) { setSectionState(section, true); });
        });
    }

    if (collapseAll) {
        collapseAll.addEventListener('click', function () {
            sections.forEach(function (section) { setSectionState(section, false); });
        });
    }

    // Open the section containing the first invalid field after browser validation.
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('invalid', function (event) {
            const section = event.target.closest('.form-section');
            if (section) setSectionState(section, true);
        }, true);
    }
})();
</script>


<script>
(function () {
    const form = document.getElementById('jobEditorForm');
    const previewButton = document.getElementById('savePreviewButton');
    if (!form || !previewButton) return;

    previewButton.addEventListener('click', function () {
        form.setAttribute('target', '_blank');
        window.setTimeout(function () { form.removeAttribute('target'); }, 1000);
    });

    form.querySelectorAll('button[type="submit"]:not(#savePreviewButton)').forEach(function (button) {
        button.addEventListener('click', function () { form.removeAttribute('target'); });
    });
})();
</script>

<?php include '../includes/footer.php'; ?>

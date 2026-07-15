<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";
$messageType = "success";
$submitAction = $_POST['submit_action'] ?? 'publish';

function tableColumnExists($conn, $table, $column) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '" . $conn->real_escape_string($column) . "'");
    return $result && $result->num_rows > 0;
}

function postValue($key, $default = "") {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function normalizeJobTitle($title) {
    $title = preg_replace('/\s+/u', ' ', trim((string) $title));

    if (function_exists('mb_strtolower')) {
        return mb_strtolower($title, 'UTF-8');
    }

    return strtolower($title);
}


function makeSlug($text) {
    $text = trim((string) $text);

    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }

    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');

    return $text !== '' ? $text : 'job';
}

function generateUniqueSlug($conn, $title) {
    $baseSlug = makeSlug($title);
    $slug = $baseSlug;
    $counter = 2;

    $check = $conn->prepare("SELECT id FROM jobs WHERE slug = ? LIMIT 1");

    if (!$check) {
        throw new RuntimeException("Slug check failed: " . $conn->error);
    }

    while (true) {
        $check->bind_param("s", $slug);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows === 0) {
            break;
        }

        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    $check->close();
    return $slug;
}

function duplicateJobTitleExists($conn, $title) {
    $normalizedTitle = normalizeJobTitle($title);
    $check = $conn->prepare("SELECT id, title FROM jobs");

    if (!$check) {
        throw new RuntimeException("Duplicate-title check failed: " . $conn->error);
    }

    $check->execute();
    $result = $check->get_result();

    while ($existingJob = $result->fetch_assoc()) {
        if (normalizeJobTitle($existingJob['title'] ?? '') === $normalizedTitle) {
            $check->close();
            return true;
        }
    }

    $check->close();
    return false;
}

function uploadPdf($fieldName) {
    if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] == 0) {
        $fileName = time() . "_" . basename($_FILES[$fieldName]['name']);
        $target = "../../uploads/pdf/" . $fileName;
        move_uploaded_file($_FILES[$fieldName]['tmp_name'], $target);
        return $fileName;
    }
    return "";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $submitAction = $_POST['submit_action'] ?? 'publish';
    $publicationStatus = ($submitAction === 'publish') ? 'published' : 'draft';

    $title = postValue('title');

    if ($title === '') {
        $message = "Job title is required.";
        $messageType = "danger";
    } elseif (duplicateJobTitleExists($conn, $title)) {
        $message = "A job with this title already exists. Please edit the existing job or use a different title.";
        $messageType = "danger";
    } else {

    $slug = generateUniqueSlug($conn, $title);

    $department = postValue('department');
    $category = postValue('category', 0);
    $qualification = postValue('qualification');
    $vacancies = postValue('vacancies');
    $vacancies = ($vacancies === '') ? null : $vacancies;
    $location = postValue('location');
    $salary = postValue('salary');

    $post_update = postValue('post_update');
    if ($post_update === '') {
        $post_update = date("d F Y | h:i A");
    }

    $updated_at = date("Y-m-d H:i:s");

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
    $syllabus_pdf = uploadPdf('syllabus_pdf');
    $syllabus_updated_at = (!empty($syllabus_link) || !empty($syllabus_pdf)) ? date("Y-m-d H:i:s") : null;

    $answer_key_title = postValue('answer_key_title');
    $answer_key_link = postValue('answer_key_link');
    $answer_key_button_text = postValue('answer_key_button_text', 'Download Answer Key');
    $answer_key_pdf = uploadPdf('answer_key_pdf');
    $answer_key_updated_at = (!empty($answer_key_link) || !empty($answer_key_pdf)) ? date("Y-m-d H:i:s") : null;

    $result_title = postValue('result_title');
    $result_link_1 = postValue('result_link_1');
    $result_link_2 = postValue('result_link_2');
    $result_link_3 = postValue('result_link_3');
    $result_button_text = postValue('result_button_text', 'Download Result');
    $result_pdf = uploadPdf('result_pdf');
    $result_updated_at = (
        !empty($result_link_1) ||
        !empty($result_link_2) ||
        !empty($result_link_3) ||
        !empty($result_pdf)
    ) ? date("Y-m-d H:i:s") : null;

    $official_website = postValue('official_website');
    $apply_link = postValue('apply_link');
    $notification_link = postValue('notification_link');
    $notification_pdf = uploadPdf('notification_pdf');

    $short_info = postValue('short_info');
    $age_limit = postValue('age_limit');
    $application_fee = postValue('application_fee');
    $selection_process = postValue('selection_process');
    $how_to_apply = postValue('how_to_apply');
    $important_instructions = postValue('important_instructions');
    $short_description = postValue('short_description');
    $description = postValue('description');
    $vacancy_details = postValue('vacancy_details');

    $columns = [
        'title',
        'slug',
        'department',
        'category_id',
        'qualification',
        'vacancies',
        'location',
        'salary',
        'age_limit',
        'application_fee',
        'post_update',
        'updated_at',
        'short_info',
        'exam_date',
        'admit_card_date',
        'result_date',
        'interview_date',
        'selection_process',
        'how_to_apply',
        'vacancy_details',
        'important_instructions',
        'start_date',
        'last_date',
        'official_website',
        'apply_link',
        'admit_card_link',
        'admit_card_title',
        'admit_card_button_text',
        'admit_card_updated_at',
        'syllabus_title',
        'syllabus_link',
        'syllabus_button_text',
        'syllabus_pdf',
        'syllabus_updated_at',
        'answer_key_title',
        'answer_key_link',
        'answer_key_button_text',
        'answer_key_pdf',
        'answer_key_updated_at',
        'result_title',
        'result_link_1',
        'result_link_2',
        'result_link_3',
        'result_button_text',
        'result_pdf',
        'result_updated_at',
        'notification_link',
        'notification_pdf',
        'short_description',
        'description'
    ];

    $params = [
        $title,
        $slug,
        $department,
        $category,
        $qualification,
        $vacancies,
        $location,
        $salary,
        $age_limit,
        $application_fee,
        $post_update,
        $updated_at,
        $short_info,
        $exam_date,
        $admit_card_date,
        $result_date,
        $interview_date,
        $selection_process,
        $how_to_apply,
        $vacancy_details,
        $important_instructions,
        $start_date,
        $last_date,
        $official_website,
        $apply_link,
        $admit_card_link,
        $admit_card_title,
        $admit_card_button_text,
        $admit_card_updated_at,
        $syllabus_title,
        $syllabus_link,
        $syllabus_button_text,
        $syllabus_pdf,
        $syllabus_updated_at,
        $answer_key_title,
        $answer_key_link,
        $answer_key_button_text,
        $answer_key_pdf,
        $answer_key_updated_at,
        $result_title,
        $result_link_1,
        $result_link_2,
        $result_link_3,
        $result_button_text,
        $result_pdf,
        $result_updated_at,
        $notification_link,
        $notification_pdf,
        $short_description,
        $description
    ];

    if (tableColumnExists($conn, 'jobs', 'publication_status')) {
        $columns[] = 'publication_status';
        $params[] = $publicationStatus;
    } elseif (tableColumnExists($conn, 'jobs', 'status')) {
        $columns[] = 'status';
        $params[] = $publicationStatus;
    }

    if (tableColumnExists($conn, 'jobs', 'published_at')) {
        $columns[] = 'published_at';
        $params[] = ($publicationStatus === 'published') ? date('Y-m-d H:i:s') : null;
    }

    $columnList = implode(', ', $columns);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));

    $stmt = $conn->prepare("INSERT INTO jobs ($columnList) VALUES ($placeholders)");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {

        $job_id = $conn->insert_id;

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
                    $job_id,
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
                    $job_id,
                    $linkTitle,
                    $linkText,
                    $linkUrl,
                    $sortOrder
                );

                $customStmt->execute();
            }
        }

        if ($submitAction === 'preview') {
            header('Location: preview-job.php?id=' . $job_id);
            exit;
        }

        $message = ($publicationStatus === 'published')
            ? "Job published successfully! Friendly URL slug: " . $slug
            : "Job saved as draft successfully! Friendly URL slug: " . $slug;
    } else {
        $message = "Error: " . $stmt->error;
        $messageType = "danger";
    }

    }
}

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
</style>


<div class="container-fluid">

<h2 class="mb-4">Add New Job</h2>

<div class="form-sections-toolbar" aria-label="Form section controls">
    <button type="button" class="btn btn-outline-primary btn-sm" id="expandAllSections">
        Expand all
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="collapseAllSections">
        Collapse all
    </button>
</div>


<?php if ($message !== "") { ?>
<div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST" enctype="multipart/form-data" id="jobEditorForm">

<div class="form-section">
<div class="form-section-title basic">Basic Job Information</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Job Title</label>
<input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars(postValue('title')); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department" value="<?php echo htmlspecialchars(postValue('department')); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Category</label>
<select class="form-control" name="category">
<?php
$result = $conn->query("SELECT * FROM categories ORDER BY name");
while($cat = $result->fetch_assoc()){
    echo "<option value='{$cat['id']}'>" . htmlspecialchars($cat['name']) . "</option>";
}
?>
</select>
</div>

<div class="col-md-6 mb-3">
<label>Qualification</label>
<input type="text" class="form-control" name="qualification" value="<?php echo htmlspecialchars(postValue('qualification')); ?>">
</div>

<div class="col-md-4 mb-3">
<label>Vacancies</label>
<input type="number" class="form-control" name="vacancies" value="" placeholder="Leave blank if not available">
</div>

<div class="col-md-4 mb-3">
<label>Location</label>
<input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars(postValue('location')); ?>">
</div>

<div class="col-md-4 mb-3">
<label>Salary</label>
<input type="text" class="form-control" name="salary" value="<?php echo htmlspecialchars(postValue('salary')); ?>">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title content">Job Content</div>
<div class="form-section-body">

<div class="mb-3">
<label>Short Information</label>
<textarea class="form-control" rows="4" name="short_info"></textarea>
</div>

<div class="mb-3">
<label>Age Limit</label>
<textarea class="form-control" rows="5" name="age_limit"></textarea>
</div>

<div class="mb-3">
<label>Application Fee</label>
<textarea class="form-control" rows="4" name="application_fee"></textarea>
</div>

<div class="mb-3">
<label>Selection Process</label>
<textarea class="form-control" rows="4" name="selection_process"></textarea>
</div>

<div class="mb-3">
<label>How To Apply</label>
<textarea class="form-control" rows="6" name="how_to_apply"></textarea>
</div>

<div class="mb-3">
<label>Important Instructions</label>
<textarea class="form-control" rows="5" name="important_instructions"></textarea>
</div>

<div class="mb-3">
<label>Short Description</label>
<textarea class="form-control" rows="3" name="short_description"></textarea>
</div>

<div class="mb-3">
<label>Description</label>
<textarea class="form-control" rows="8" name="description"></textarea>
</div>

</div>
</div>

<div class="form-section">
<div class="form-section-title vacancy">NaukariNotice Vacancy Builder v3.0</div>
<div class="form-section-body">

<div class="alert alert-info vacancy-builder-help">
    Build any vacancy table visually. Select cells to apply plain text, bullet lists or numbered lists, bold, italic, underline, links, colors and alignment. Enter one list item per line, then preview the exact public table before publishing.
</div>

<input type="hidden" name="vacancy_details" id="vacancy_details" value="">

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

<div class="form-section">
<div class="form-section-title links">Important Links / Notification</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Official Website</label>
<input type="text" class="form-control" name="official_website">
</div>

<div class="col-md-6 mb-3">
<label>Apply Link</label>
<input type="text" class="form-control" name="apply_link" placeholder="https://officialwebsite.com/apply OR Coming Soon">
</div>

<div class="col-md-6 mb-3">
<label>Notification Direct Link</label>
<input type="text" class="form-control" name="notification_link" placeholder="https://official-website.com/notification.pdf">
</div>

<div class="col-md-6 mb-3">
<label>Notification PDF</label>
<input type="file" class="form-control" name="notification_pdf" accept=".pdf">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title custom">Custom Important Links</div>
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
<tr>
<td><input type="text" name="custom_link_title[]" class="form-control" placeholder="Download Admit Card"></td>
<td><input type="text" name="custom_link_text[]" class="form-control" value="Click Here"></td>
<td><input type="text" name="custom_link_url[]" class="form-control" placeholder="https://example.com"></td>
<td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>
</tr>
</tbody>
</table>
</div>

<button type="button" class="btn btn-primary" id="addCustomLink">+ Add Custom Link</button>

</div>
</div>

<div class="form-section">
<div class="form-section-title date">Important Dates</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Post Date / Update</label>
<input type="text" class="form-control" name="post_update" placeholder="30 June 2026 | 08:30 PM">
</div>

<div class="col-md-6 mb-3">
<label>Start Date</label>
<input type="text" class="form-control" name="start_date" placeholder="01/07/2026 or Coming Soon">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="text" class="form-control" name="last_date" placeholder="01/07/2026 or Coming Soon">
</div>

<div class="col-md-6 mb-3">
<label>Exam Date</label>
<input type="text" class="form-control" name="exam_date">
</div>

<div class="col-md-6 mb-3">
<label>Admit Card Date</label>
<input type="text" class="form-control" name="admit_card_date">
</div>

<div class="col-md-6 mb-3">
<label>Result Date</label>
<input type="text" class="form-control" name="result_date">
</div>

<div class="col-md-6 mb-3">
<label>Interview Date</label>
<input type="text" class="form-control" name="interview_date">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title syllabus">📘 Syllabus Module</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Syllabus Display Title</label>
<input type="text" class="form-control" name="syllabus_title" placeholder="SSC CGL Syllabus 2026">
</div>

<div class="col-md-6 mb-3">
<label>Official Syllabus Link</label>
<input type="text" class="form-control" name="syllabus_link" placeholder="https://officialwebsite.com/syllabus.pdf">
</div>

<div class="col-md-6 mb-3">
<label>Syllabus Button Text</label>
<input type="text" class="form-control" name="syllabus_button_text" value="Download Syllabus">
</div>

<div class="col-md-6 mb-3">
<label>Upload Syllabus PDF</label>
<input type="file" class="form-control" name="syllabus_pdf" accept=".pdf">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title admit">🎫 Admit Card Module</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Admit Card Display Title</label>
<input type="text" class="form-control" name="admit_card_title" placeholder="State Bank PO Admit Card Released">
</div>

<div class="col-md-6 mb-3">
<label>Admit Card Link</label>
<input type="text" class="form-control" name="admit_card_link" placeholder="https://example.com/admit-card">
</div>

<div class="col-md-6 mb-3">
<label>Admit Card Button Text</label>
<input type="text" class="form-control" name="admit_card_button_text" value="Download Admit Card">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title answerkey">📝 Answer Key Module</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Answer Key Display Title</label>
<input type="text" class="form-control" name="answer_key_title" placeholder="SSC CGL Answer Key 2026">
</div>

<div class="col-md-6 mb-3">
<label>Official Answer Key Link</label>
<input type="text" class="form-control" name="answer_key_link" placeholder="https://officialwebsite.com/answer-key.pdf">
</div>

<div class="col-md-6 mb-3">
<label>Answer Key Button Text</label>
<input type="text" class="form-control" name="answer_key_button_text" value="Download Answer Key">
</div>

<div class="col-md-6 mb-3">
<label>Upload Answer Key PDF</label>
<input type="file" class="form-control" name="answer_key_pdf" accept=".pdf">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title resultmodule">📊 Result Module</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Result Display Title</label>
<input type="text" class="form-control" name="result_title" placeholder="SSC CGL Result Declared">
</div>

<div class="col-md-6 mb-3">
<label>Result Button Text</label>
<input type="text" class="form-control" name="result_button_text" value="Download Result">
</div>

<div class="col-md-4 mb-3">
<label>Server 1 Link</label>
<input type="text" class="form-control" name="result_link_1" placeholder="https://server1.example.com/result">
</div>

<div class="col-md-4 mb-3">
<label>Server 2 Link</label>
<input type="text" class="form-control" name="result_link_2" placeholder="Optional">
</div>

<div class="col-md-4 mb-3">
<label>Server 3 Link</label>
<input type="text" class="form-control" name="result_link_3" placeholder="Optional">
</div>

<div class="col-md-6 mb-3">
<label>Upload Result PDF</label>
<input type="file" class="form-control" name="result_pdf" accept=".pdf">
</div>

</div>
</div>
</div>

<div class="form-action-box d-flex flex-wrap gap-2 align-items-center">
<button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary btn-lg">💾 Save Draft</button>
<button type="submit" name="submit_action" value="preview" class="btn btn-primary btn-lg" id="savePreviewButton">👁 Save &amp; Preview</button>
<button type="submit" name="submit_action" value="publish" class="btn btn-success btn-lg">🚀 Publish Job</button>
<a href="manage-jobs.php" class="btn btn-outline-dark btn-lg">Cancel</a>
<small class="text-muted w-100 mt-1">Preview saves the job as a draft and opens the real job-details layout in a new tab.</small>
</div>

</form>

</div>

<script src="../../assets/js/vacancy-builder.js?v=3.0"></script>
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

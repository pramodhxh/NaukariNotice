<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Job ID");
}

$id = (int) $_GET['id'];
$message = "";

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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = postValue('title');
    $slug = generateUniqueSlug($conn, $title, $id);
    $department = postValue('department');
    $category = postValue('category', 0);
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

    $updateData = [
        'title' => $title,
        'slug' => $slug,
        'department' => $department,
        'category_id' => $category,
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

        $message = "Job updated successfully.";

        $stmt = $conn->prepare("SELECT * FROM jobs WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $job = $result->fetch_assoc();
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

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="../../assets/css/vacancy-builder.css">

<div class="container-fluid">

<h2 class="mb-4">Edit Job</h2>

<?php if($message != "") { ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST" enctype="multipart/form-data">

<div class="form-section">
<div class="form-section-title basic">Basic Job Information</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Job Title</label>
<input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($job['title'] ?? ''); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department" value="<?php echo htmlspecialchars($job['department'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Category</label>
<select class="form-control" name="category">
<?php
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
while ($cat = $categories->fetch_assoc()) {
    $selected = ($cat['id'] == ($job['category_id'] ?? '')) ? "selected" : "";
    echo "<option value='{$cat['id']}' $selected>" . htmlspecialchars($cat['name']) . "</option>";
}
?>
</select>
</div>

<div class="col-md-6 mb-3">
<label>Qualification</label>
<input type="text" class="form-control" name="qualification" value="<?php echo htmlspecialchars($job['qualification'] ?? ''); ?>">
</div>

<div class="col-md-4 mb-3">
<label>Vacancies</label>
<input type="number" class="form-control" name="vacancies" value="<?php echo (!isset($job['vacancies']) || $job['vacancies'] === null || (string)$job['vacancies'] === '0') ? '' : htmlspecialchars((string)$job['vacancies']); ?>" placeholder="Leave blank if not available">
</div>

<div class="col-md-4 mb-3">
<label>Location</label>
<input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($job['location'] ?? ''); ?>">
</div>

<div class="col-md-4 mb-3">
<label>Salary</label>
<input type="text" class="form-control" name="salary" value="<?php echo htmlspecialchars($job['salary'] ?? ''); ?>">
</div>

</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title content">Job Content</div>
<div class="form-section-body">

<div class="mb-3">
<label>Short Information</label>
<textarea class="form-control" rows="4" name="short_info"><?php echo htmlspecialchars($job['short_info'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>Age Limit</label>
<textarea class="form-control" rows="5" name="age_limit"><?php echo htmlspecialchars($job['age_limit'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>Application Fee</label>
<textarea class="form-control" rows="4" name="application_fee"><?php echo htmlspecialchars($job['application_fee'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>Selection Process</label>
<textarea class="form-control" rows="4" name="selection_process"><?php echo htmlspecialchars($job['selection_process'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>How To Apply</label>
<textarea class="form-control" rows="6" name="how_to_apply"><?php echo htmlspecialchars($job['how_to_apply'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>Important Instructions</label>
<textarea class="form-control" rows="5" name="important_instructions"><?php echo htmlspecialchars($job['important_instructions'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>Short Description</label>
<textarea class="form-control" rows="3" name="short_description"><?php echo htmlspecialchars($job['short_description'] ?? ''); ?></textarea>
</div>

<div class="mb-3">
<label>Description</label>
<textarea class="form-control" rows="8" name="description"><?php echo htmlspecialchars($job['description'] ?? ''); ?></textarea>
</div>

</div>
</div>

<div class="form-section">
<div class="form-section-title vacancy">NaukariNotice Vacancy Builder v2.0</div>
<div class="form-section-body">

<div class="alert alert-info vacancy-builder-help">
    Build any vacancy table visually. Add header rows for sub-columns, select cells and merge them,
    add links inside cells, and preview the exact public table before publishing.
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

<div class="form-section">
<div class="form-section-title links">Important Links / Notification</div>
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

<div class="form-section">
<div class="form-section-title date">Important Dates</div>
<div class="form-section-body">
<div class="row">

<div class="col-md-6 mb-3">
<label>Post Date / Update</label>
<input type="text" class="form-control" name="post_update" value="<?php echo htmlspecialchars($job['post_update'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Start Date</label>
<input type="text" class="form-control" name="start_date" value="<?php echo htmlspecialchars($job['start_date'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="text" class="form-control" name="last_date" value="<?php echo htmlspecialchars($job['last_date'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Exam Date</label>
<input type="text" class="form-control" name="exam_date" value="<?php echo htmlspecialchars($job['exam_date'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Admit Card Date</label>
<input type="text" class="form-control" name="admit_card_date" value="<?php echo htmlspecialchars($job['admit_card_date'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Result Date</label>
<input type="text" class="form-control" name="result_date" value="<?php echo htmlspecialchars($job['result_date'] ?? ''); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Interview Date</label>
<input type="text" class="form-control" name="interview_date" value="<?php echo htmlspecialchars($job['interview_date'] ?? ''); ?>">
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

<div class="form-section">
<div class="form-section-title admit">🎫 Admit Card Module</div>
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

<div class="form-section">
<div class="form-section-title answerkey">📝 Answer Key Module</div>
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

<div class="form-section">
<div class="form-section-title resultmodule">📊 Result Module</div>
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

<div class="form-action-box">
<button class="btn btn-success btn-lg">Update Job</button>
<a href="manage-jobs.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</form>

</div>

<script src="../../assets/js/vacancy-builder.js"></script>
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

<?php include '../includes/footer.php'; ?>

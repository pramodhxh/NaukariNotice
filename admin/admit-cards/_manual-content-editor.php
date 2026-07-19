<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (empty($contentEditorConfig) || !is_array($contentEditorConfig)) {
    die('Manual content editor configuration is missing.');
}

$message = '';
$messageType = 'success';
$submitAction = $_POST['submit_action'] ?? 'publish';

function mcPost(string $key, string $default = ''): string {
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function mcSlugify(string $text): string {
    $text = trim($text);
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) $text = $converted;
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? $text : 'content';
}

function mcUniqueSlug(mysqli $conn, string $source): string {
    $base = mcSlugify($source);
    $slug = $base;
    $counter = 2;
    $stmt = $conn->prepare('SELECT id FROM manual_contents WHERE slug = ? LIMIT 1');
    if (!$stmt) throw new RuntimeException($conn->error);
    while (true) {
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) break;
        $slug = $base . '-' . $counter++;
    }
    $stmt->close();
    return $slug;
}

function mcBuildCustomSections(): string {
    $headings = $_POST['custom_section_heading'] ?? [];
    $contents = $_POST['custom_section_content'] ?? [];
    $types = $_POST['custom_section_type'] ?? [];
    $colors = $_POST['custom_section_color'] ?? [];
    $underlines = $_POST['custom_section_underline'] ?? [];
    $result = [];

    foreach ($headings as $i => $heading) {
        $heading = trim((string) $heading);
        $content = trim((string) ($contents[$i] ?? ''));
        if ($heading === '' && $content === '') continue;
        $type = (string) ($types[$i] ?? 'bullet');
        if (!in_array($type, ['bullet', 'numbered', 'text'], true)) $type = 'bullet';
        $color = (string) ($colors[$i] ?? '#212529');
        if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) $color = '#212529';
        $result[] = [
            'heading' => $heading !== '' ? $heading : 'Additional Information',
            'content' => $content,
            'type' => $type,
            'color' => $color,
            'underline' => ((string) ($underlines[$i] ?? '0')) === '1'
        ];
    }
    return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function mcUploadPdf(string $fieldName): string {
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) return '';
    $extension = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
    if ($extension !== 'pdf') throw new RuntimeException('Only PDF files are allowed.');
    $uploadDir = '../../uploads/pdf/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Unable to create PDF upload directory.');
    }
    $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $uploadDir . $fileName)) {
        throw new RuntimeException('PDF upload failed.');
    }
    return $fileName;
}

function mcUploadFeaturedImage(string $fieldName): string {
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Featured image upload failed.');
    }
    if ((int) $_FILES[$fieldName]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Featured image must be 5 MB or smaller.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string) finfo_file($finfo, $_FILES[$fieldName]['tmp_name']);
            finfo_close($finfo);
        }
    }
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Featured image must be JPG, PNG or WebP.');
    }

    $uploadDir = '../../uploads/images/manual-content/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Unable to create featured-image directory.');
    }
    $fileName = time() . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $uploadDir . $fileName)) {
        throw new RuntimeException('Featured image upload failed.');
    }
    return $fileName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mcPost('title');
    if ($title === '') {
        $message = 'Title is required.';
        $messageType = 'danger';
    } else {
        try {
            $conn->begin_transaction();
            $contentType = $contentEditorConfig['content_type'];
            $requestedSlug = mcPost('slug');
            $slug = mcUniqueSlug($conn, $requestedSlug !== '' ? $requestedSlug : $title);
            $department = mcPost('department');
            $shortInfo = mcPost('short_info');
            $datesHeading = mcPost('important_dates_heading', 'Important Dates');
            $datesContent = mcPost('important_dates_content');
            $feeHeading = mcPost('application_fee_heading', 'Application Fee');
            $applicationFee = mcPost('application_fee');
            $eligibilityHeading = mcPost('age_eligibility_heading', 'Age Limit & Eligibility');
            $ageLimit = mcPost('age_limit');
            $howHeading = mcPost('how_to_apply_heading', 'How to Apply');
            $howToApply = mcPost('how_to_apply');
            $vacancyHeading = mcPost('vacancy_heading', 'Vacancy Details');
            $vacancyDetails = mcPost('vacancy_details');
            $customSections = mcBuildCustomSections();
            $downloadLink = mcPost('download_link');
            $resultLink2 = (($contentEditorConfig['content_type'] ?? '') === 'result') ? mcPost('result_link_2') : '';
            $resultLink3 = (($contentEditorConfig['content_type'] ?? '') === 'result') ? mcPost('result_link_3') : '';
            $downloadButtonText = mcPost('download_button_text', $contentEditorConfig['download_button_default']);
            $applyLink = mcPost('apply_link');
            $notificationLink = mcPost('notification_link');
            $officialWebsite = mcPost('official_website');
            $description = mcPost('description');
            $seoTitle = mcPost('seo_title');
            $metaDescription = mcPost('meta_description');
            $metaKeywords = mcPost('meta_keywords');
            $canonicalUrl = mcPost('canonical_url');
            $featuredImage = mcUploadFeaturedImage('featured_image');
            $notificationPdf = mcUploadPdf('notification_pdf');
            $publicationStatus = $submitAction === 'publish' ? 'published' : 'draft';
            $publishedAt = $publicationStatus === 'published' ? date('Y-m-d H:i:s') : null;

            // Compatibility write: current list/home-box pages continue reading the legacy table.
            $legacyId = null;
            if ($publicationStatus === 'published' && !empty($contentEditorConfig['legacy_table'])) {
                $legacyTable = preg_replace('/[^a-zA-Z0-9_]/', '', $contentEditorConfig['legacy_table']);
                $legacyLinkColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $contentEditorConfig['legacy_link_column']);
                $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
                $legacyStmt = $conn->prepare("INSERT INTO `{$legacyTable}` (title, department, `{$legacyLinkColumn}`, description) VALUES (?, ?, ?, ?)");
                if (!$legacyStmt) throw new RuntimeException('Legacy insert failed: ' . $conn->error);
                $legacyStmt->bind_param('ssss', $title, $department, $downloadLink, $legacyDescription);
                if (!$legacyStmt->execute()) throw new RuntimeException($legacyStmt->error);
                $legacyId = $conn->insert_id;
                $legacyStmt->close();
            }

            $stmt = $conn->prepare("INSERT INTO manual_contents
                (legacy_id, content_type, title, slug, department, short_info,
                 important_dates_heading, important_dates_content,
                 application_fee_heading, application_fee,
                 age_eligibility_heading, age_limit,
                 how_to_apply_heading, how_to_apply,
                 vacancy_heading, vacancy_details, custom_sections,
                 download_link, download_button_text, apply_link,
                 notification_link, notification_pdf, official_website,
                 description, publication_status, published_at,
                 seo_title, meta_description, meta_keywords, featured_image, canonical_url,
                 result_link_2, result_link_3)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            if (!$stmt) throw new RuntimeException('CMS insert failed: ' . $conn->error);
            $bindTypes = 'i' . str_repeat('s', 32);
            $stmt->bind_param(
                $bindTypes,
                $legacyId, $contentType, $title, $slug, $department, $shortInfo,
                $datesHeading, $datesContent, $feeHeading, $applicationFee,
                $eligibilityHeading, $ageLimit, $howHeading, $howToApply,
                $vacancyHeading, $vacancyDetails, $customSections,
                $downloadLink, $downloadButtonText, $applyLink,
                $notificationLink, $notificationPdf, $officialWebsite,
                $description, $publicationStatus, $publishedAt,
                $seoTitle, $metaDescription, $metaKeywords, $featuredImage, $canonicalUrl,
                $resultLink2, $resultLink3
            );
            if (!$stmt->execute()) throw new RuntimeException($stmt->error);
            $contentId = $conn->insert_id;
            $stmt->close();

            $titles = $_POST['custom_link_title'] ?? [];
            foreach ($titles as $i => $linkTitle) {
                $linkTitle = trim((string) $linkTitle);
                $linkUrl = trim((string) ($_POST['custom_link_url'][$i] ?? ''));
                $linkText = trim((string) ($_POST['custom_link_text'][$i] ?? 'Click Here'));
                if ($linkUrl === '') continue;
                if ($linkText === '') $linkText = 'Click Here';
                if ($linkTitle === '') $linkTitle = $linkText;
                $sortOrder = $i + 1;
                $linkStmt = $conn->prepare('INSERT INTO manual_content_links (content_id, link_title, link_text, link_url, sort_order) VALUES (?,?,?,?,?)');
                if (!$linkStmt) throw new RuntimeException($conn->error);
                $linkStmt->bind_param('isssi', $contentId, $linkTitle, $linkText, $linkUrl, $sortOrder);
                if (!$linkStmt->execute()) throw new RuntimeException($linkStmt->error);
                $linkStmt->close();
            }

            $conn->commit();
            $message = $contentEditorConfig['success_label'] . ($publicationStatus === 'published' ? ' published successfully.' : ' saved as draft.');
            $_POST = [];
        } catch (Throwable $e) {
            $conn->rollback();
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'danger';
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="../../assets/css/vacancy-builder.css?v=3.0">
<style>
.mc-heading{font-weight:800;color:#172033}.mc-subtitle{color:#687386}.form-section{margin-bottom:18px;border:1px solid #dde4ee;border-radius:14px;background:#fff;overflow:hidden;box-shadow:0 7px 24px rgba(22,34,52,.075)}
.form-section-title{display:flex;align-items:center;justify-content:space-between;padding:16px 18px;color:#fff;background:linear-gradient(115deg,#173ea5,#2563eb);cursor:pointer;font-weight:800}.form-section.vacancy .form-section-title{background:linear-gradient(115deg,#5521b5,#7c3aed)}.form-section.seo .form-section-title{background:linear-gradient(115deg,#334155,#0f172a)}.form-section.links .form-section-title{background:linear-gradient(115deg,#115e59,#0f766e)}.form-section.custom .form-section-title{background:linear-gradient(115deg,#9a3412,#c2410c)}
.form-section-body{padding:20px;background:#fff}.form-section.is-collapsed .form-section-body{display:none}.content-entry-card,.custom-section-row{border:1px solid #dce3ec;border-radius:10px;padding:15px;margin-bottom:14px;background:#fbfcfe}.custom-section-tools{display:grid;grid-template-columns:minmax(180px,1fr) 150px 110px 110px;gap:10px}@media(max-width:767px){.custom-section-tools{grid-template-columns:1fr}}
</style>
<div class="container-fluid">
    <h2 class="mc-heading mb-1"><?php echo htmlspecialchars($contentEditorConfig['page_title']); ?></h2>
    <p class="mc-subtitle mb-3"><?php echo htmlspecialchars($contentEditorConfig['page_subtitle']); ?></p>
    <div class="mb-3 d-flex gap-2"><button type="button" class="btn btn-outline-primary btn-sm" id="expandAllSections">Expand all</button><button type="button" class="btn btn-outline-secondary btn-sm" id="collapseAllSections">Collapse all</button></div>
    <?php if ($message !== ''): ?><div class="alert alert-<?php echo htmlspecialchars($messageType); ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="manualContentForm">
        <div class="form-section basic">
            <div class="form-section-title"><span>Basic Information</span><span>⌄</span></div>
            <div class="form-section-body">
                <div class="row">
                    <div class="col-md-6 mb-3"><label>Department / Organisation</label><input class="form-control" name="department" value="<?php echo htmlspecialchars(mcPost('department')); ?>"></div>
                    <div class="col-md-6 mb-3"><label><?php echo htmlspecialchars($contentEditorConfig['title_label']); ?> <span class="text-danger">*</span></label><input class="form-control" name="title" required value="<?php echo htmlspecialchars(mcPost('title')); ?>"></div>
                    <div class="col-12 mb-3"><label>Short Information</label><textarea class="form-control" rows="4" name="short_info"><?php echo htmlspecialchars(mcPost('short_info')); ?></textarea></div>
                </div>
                <div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="important_dates_heading" value="<?php echo htmlspecialchars(mcPost('important_dates_heading','Important Dates')); ?>"><label>Important Dates</label><textarea class="form-control" rows="6" name="important_dates_content" placeholder="Application Begin : ...&#10;Last Date : ..."><?php echo htmlspecialchars(mcPost('important_dates_content')); ?></textarea></div>
                <div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="application_fee_heading" value="<?php echo htmlspecialchars(mcPost('application_fee_heading','Application Fee')); ?>"><label>Application Fee</label><textarea class="form-control" rows="5" name="application_fee"><?php echo htmlspecialchars(mcPost('application_fee')); ?></textarea></div>
                <div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="age_eligibility_heading" value="<?php echo htmlspecialchars(mcPost('age_eligibility_heading','Age Limit & Eligibility')); ?>"><label>Eligibility / Age Limit</label><textarea class="form-control" rows="6" name="age_limit"><?php echo htmlspecialchars(mcPost('age_limit')); ?></textarea></div>
                <div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="how_to_apply_heading" value="<?php echo htmlspecialchars(mcPost('how_to_apply_heading','How to Apply')); ?>"><label>How to Apply</label><textarea class="form-control" rows="6" name="how_to_apply"><?php echo htmlspecialchars(mcPost('how_to_apply')); ?></textarea></div>
                <div class="content-entry-card"><label>Detailed Description</label><textarea class="form-control" rows="6" name="description"><?php echo htmlspecialchars(mcPost('description')); ?></textarea></div>
                <div class="content-entry-card"><div class="d-flex justify-content-between align-items-center mb-2"><strong>Custom Text Sections</strong><button type="button" class="btn btn-primary btn-sm" id="addCustomSection">+ Add Text Section</button></div><div id="customSectionsContainer"></div></div>
            </div>
        </div>

        <div class="form-section seo is-collapsed">
            <div class="form-section-title"><span>SEO & Featured Image</span><span>⌄</span></div>
            <div class="form-section-body">
                <div class="row">
                    <div class="col-md-6 mb-3"><label>URL Slug</label><input class="form-control" name="slug" value="<?php echo htmlspecialchars(mcPost('slug')); ?>" placeholder="Leave blank to generate from title"><small class="text-muted">Use lowercase words separated by hyphens. A unique suffix is added automatically when needed.</small></div>
                    <div class="col-md-6 mb-3"><label>SEO Title</label><input class="form-control" name="seo_title" maxlength="255" value="<?php echo htmlspecialchars(mcPost('seo_title')); ?>" placeholder="Optional Google search title"></div>
                    <div class="col-12 mb-3"><label>Meta Description</label><textarea class="form-control" rows="3" maxlength="500" name="meta_description" placeholder="Concise summary for search results"><?php echo htmlspecialchars(mcPost('meta_description')); ?></textarea></div>
                    <div class="col-md-6 mb-3"><label>Meta Keywords</label><input class="form-control" name="meta_keywords" value="<?php echo htmlspecialchars(mcPost('meta_keywords')); ?>" placeholder="admit card, exam date, department"></div>
                    <div class="col-md-6 mb-3"><label>Canonical URL</label><input type="url" class="form-control" name="canonical_url" value="<?php echo htmlspecialchars(mcPost('canonical_url')); ?>" placeholder="Optional full preferred URL"></div>
                    <div class="col-md-6 mb-3"><label>Featured Image</label><input type="file" class="form-control" name="featured_image" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG, PNG or WebP; maximum 5 MB.</small></div>
                </div>
            </div>
        </div>

        <div class="form-section vacancy is-collapsed">
            <div class="form-section-title"><span>Vacancy / Seat Table Builder</span><span>⌄</span></div>
            <div class="form-section-body">
                <div class="mb-3"><label>Custom Heading</label><input class="form-control" name="vacancy_heading" value="<?php echo htmlspecialchars(mcPost('vacancy_heading','Vacancy Details')); ?>"></div>
                <input type="hidden" name="vacancy_details" id="vacancy_details" value='<?php echo htmlspecialchars(mcPost('vacancy_details','{"version":2,"columns":3,"rows":[{"kind":"data","cells":[{"text":"","type":"data","align":"left","bold":false,"italic":false,"underline":false,"link":"","target":"_blank","rowspan":1,"colspan":1,"hidden":false,"contentType":"text"},{"text":"","type":"data","align":"left","bold":false,"italic":false,"underline":false,"link":"","target":"_blank","rowspan":1,"colspan":1,"hidden":false,"contentType":"text"},{"text":"","type":"data","align":"left","bold":false,"italic":false,"underline":false,"link":"","target":"_blank","rowspan":1,"colspan":1,"hidden":false,"contentType":"text"}]}]}'), ENT_QUOTES); ?>'>
                <div id="vacancyBuilder" class="vacancy-builder" data-input="vacancy_details">
                    <div class="vacancy-builder-toolbar"><button type="button" class="btn btn-primary btn-sm" data-vb-action="add-row">+ Data Row</button><button type="button" class="btn btn-warning btn-sm" data-vb-action="add-header-row">+ Header Row</button><button type="button" class="btn btn-primary btn-sm" data-vb-action="add-column">+ Column</button><button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-row">Delete Row</button><button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-column">Delete Column</button><button type="button" class="btn btn-success btn-sm" data-vb-action="merge">Merge Selected</button><button type="button" class="btn btn-outline-secondary btn-sm" data-vb-action="split">Split Cell</button><button type="button" class="btn btn-dark btn-sm" data-vb-action="preview">Preview</button></div>
                    <div class="vacancy-builder-formatbar"><label>Cell type<select class="form-select form-select-sm" data-vb-control="type"><option value="data">Data</option><option value="header">Header</option></select></label><label>Alignment<select class="form-select form-select-sm" data-vb-control="align"><option value="left">Left</option><option value="center">Center</option><option value="right">Right</option></select></label><label class="form-check vacancy-builder-check"><input class="form-check-input" type="checkbox" data-vb-control="bold"><span class="form-check-label">Bold</span></label><label>Link URL<input type="url" class="form-control form-control-sm" data-vb-control="link"></label><label>Link target<select class="form-select form-select-sm" data-vb-control="target"><option value="_blank">New tab</option><option value="_self">Same tab</option></select></label><button type="button" class="btn btn-outline-primary btn-sm" data-vb-action="apply-format">Apply to Selected</button></div>
                    <div class="vacancy-builder-status" data-vb-status>Select one or more cells.</div><div class="vacancy-builder-canvas" data-vb-canvas></div>
                </div>
                <div class="modal fade" id="vacancyPreviewModal" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Table Preview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" data-vb-preview></div></div></div></div>
            </div>
        </div>

        <div class="form-section links is-collapsed">
            <div class="form-section-title"><span>Important Links & Notification</span><span>⌄</span></div>
            <div class="form-section-body"><div class="row">
                <div class="col-md-6 mb-3"><label><?php echo htmlspecialchars($contentEditorConfig['download_label']); ?></label><input class="form-control" name="download_link" value="<?php echo htmlspecialchars(mcPost('download_link')); ?>"></div>
                <?php if (($contentEditorConfig['content_type'] ?? '') === 'result'): ?>
                <div class="col-md-6 mb-3"><label>Result Server 2 Link</label><input class="form-control" name="result_link_2" value="<?php echo htmlspecialchars(mcPost('result_link_2')); ?>" placeholder="Optional"></div>
                <div class="col-md-6 mb-3"><label>Result Server 3 Link</label><input class="form-control" name="result_link_3" value="<?php echo htmlspecialchars(mcPost('result_link_3')); ?>" placeholder="Optional"></div>
                <?php endif; ?>
                <div class="col-md-6 mb-3"><label>Download Button Text</label><input class="form-control" name="download_button_text" value="<?php echo htmlspecialchars(mcPost('download_button_text',$contentEditorConfig['download_button_default'])); ?>"></div>
                <div class="col-md-6 mb-3"><label>Apply Link</label><input class="form-control" name="apply_link" value="<?php echo htmlspecialchars(mcPost('apply_link')); ?>"></div>
                <div class="col-md-6 mb-3"><label>Official Website</label><input class="form-control" name="official_website" value="<?php echo htmlspecialchars(mcPost('official_website')); ?>"></div>
                <div class="col-md-6 mb-3"><label>Notification Direct Link</label><input class="form-control" name="notification_link" value="<?php echo htmlspecialchars(mcPost('notification_link')); ?>"></div>
                <div class="col-md-6 mb-3"><label>Upload Notification PDF</label><input type="file" class="form-control" name="notification_pdf" accept=".pdf,application/pdf"></div>
            </div></div>
        </div>

        <div class="form-section custom is-collapsed">
            <div class="form-section-title"><span>Custom Important Links</span><span>⌄</span></div>
            <div class="form-section-body"><div class="table-responsive"><table class="table table-bordered" id="customLinksTable"><thead><tr><th>Link Title</th><th>Button Text</th><th>URL</th><th>Action</th></tr></thead><tbody><tr><td><input class="form-control" name="custom_link_title[]"></td><td><input class="form-control" name="custom_link_text[]" value="Click Here"></td><td><input class="form-control" name="custom_link_url[]"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td></tr></tbody></table></div><button type="button" class="btn btn-primary" id="addCustomLink">+ Add Custom Link</button></div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4"><button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary btn-lg">Save Draft</button><button type="submit" name="submit_action" value="publish" class="btn btn-success btn-lg">Publish</button><a class="btn btn-outline-dark btn-lg" href="<?php echo htmlspecialchars($contentEditorConfig['manage_url']); ?>">Cancel</a></div>
    </form>
</div>
<script src="../../assets/js/vacancy-builder.js?v=3.1"></script>
<script>
(function(){
 const sections=[...document.querySelectorAll('.form-section')];
 function setState(s,open){s.classList.toggle('is-collapsed',!open)}
 sections.forEach(s=>s.querySelector('.form-section-title')?.addEventListener('click',()=>setState(s,s.classList.contains('is-collapsed'))));
 document.getElementById('expandAllSections')?.addEventListener('click',()=>sections.forEach(s=>setState(s,true)));
 document.getElementById('collapseAllSections')?.addEventListener('click',()=>sections.forEach(s=>setState(s,false)));
 document.getElementById('addCustomLink')?.addEventListener('click',()=>{const tr=document.createElement('tr');tr.innerHTML='<td><input class="form-control" name="custom_link_title[]"></td><td><input class="form-control" name="custom_link_text[]" value="Click Here"></td><td><input class="form-control" name="custom_link_url[]"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>';document.querySelector('#customLinksTable tbody').appendChild(tr)});
 document.addEventListener('click',e=>{if(e.target.classList.contains('removeCustomLink')){const rows=document.querySelectorAll('#customLinksTable tbody tr');if(rows.length>1)e.target.closest('tr').remove();}});
 const cs=document.getElementById('customSectionsContainer');
 document.getElementById('addCustomSection')?.addEventListener('click',()=>{const row=document.createElement('div');row.className='custom-section-row';row.innerHTML='<div class="custom-section-tools"><div><label>Heading</label><input class="form-control" name="custom_section_heading[]"></div><div><label>Display</label><select class="form-select" name="custom_section_type[]"><option value="bullet">Bullets</option><option value="numbered">Numbered</option><option value="text">Plain text</option></select></div><div><label>Text color</label><input type="color" class="form-control form-control-color" name="custom_section_color[]" value="#212529"></div><div><label>Underline</label><select class="form-select" name="custom_section_underline[]"><option value="0">No</option><option value="1">Yes</option></select></div></div><label class="mt-2">Content</label><textarea class="form-control" rows="5" name="custom_section_content[]"></textarea><button type="button" class="btn btn-outline-danger btn-sm mt-2 remove-custom-section">Delete Section</button>';cs.appendChild(row)});
 document.addEventListener('click',e=>{if(e.target.classList.contains('remove-custom-section'))e.target.closest('.custom-section-row').remove()});
})();
</script>
<?php include '../includes/footer.php'; ?>

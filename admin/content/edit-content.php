<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    die('Invalid content ID.');
}

$stmt = $conn->prepare("SELECT * FROM manual_contents WHERE id = ? AND content_type = 'admit_card' LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Manual Admit Card not found.');
}

$content = $result->fetch_assoc();
$message = '';
$messageType = 'success';

function ecPost(string $key, string $default = ''): string {
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function ecSlugify(string $text): string {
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

function ecUniqueSlug(mysqli $conn, string $slug, int $excludeId): string {
    $base = ecSlugify($slug);
    $candidate = $base;
    $counter = 2;
    $stmt = $conn->prepare("SELECT id FROM manual_contents WHERE slug = ? AND id <> ? LIMIT 1");
    while (true) {
        $stmt->bind_param('si', $candidate, $excludeId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) break;
        $candidate = $base . '-' . $counter++;
    }
    $stmt->close();
    return $candidate;
}

function ecBuildCustomSections(): string {
    $headings = $_POST['custom_section_heading'] ?? [];
    $contents = $_POST['custom_section_content'] ?? [];
    $types = $_POST['custom_section_type'] ?? [];
    $colors = $_POST['custom_section_color'] ?? [];
    $underlines = $_POST['custom_section_underline'] ?? [];
    $result = [];

    foreach ($headings as $i => $heading) {
        $heading = trim((string) $heading);
        $sectionContent = trim((string) ($contents[$i] ?? ''));
        if ($heading === '' && $sectionContent === '') continue;

        $type = (string) ($types[$i] ?? 'bullet');
        if (!in_array($type, ['bullet', 'numbered', 'text'], true)) $type = 'bullet';

        $color = (string) ($colors[$i] ?? '#212529');
        if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) $color = '#212529';

        $result[] = [
            'heading' => $heading !== '' ? $heading : 'Additional Information',
            'content' => $sectionContent,
            'type' => $type,
            'color' => $color,
            'underline' => ((string) ($underlines[$i] ?? '0')) === '1'
        ];
    }

    return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function ecUploadImage(string $fieldName, string $existing): string {
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $existing;
    }

    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Featured image upload failed.');
    }

    if ((int) $_FILES[$fieldName]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Featured image must be 5 MB or smaller.');
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($finfo, $_FILES[$fieldName]['tmp_name']);
        finfo_close($finfo);
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Featured image must be JPG, PNG or WebP.');
    }

    $uploadDir = '../../uploads/images/manual-content/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Unable to create featured-image directory.');
    }

    $filename = time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $uploadDir . $filename)) {
        throw new RuntimeException('Featured image upload failed.');
    }

    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = ecPost('title');
        if ($title === '') throw new RuntimeException('Title is required.');

        $conn->begin_transaction();

        $slugInput = ecPost('slug', $title);
        $slug = ecUniqueSlug($conn, $slugInput !== '' ? $slugInput : $title, $id);
        $department = ecPost('department');
        $shortInfo = ecPost('short_info');
        $importantDatesHeading = ecPost('important_dates_heading', 'Important Dates');
        $importantDatesContent = ecPost('important_dates_content');
        $applicationFeeHeading = ecPost('application_fee_heading', 'Application Fee');
        $applicationFee = ecPost('application_fee');
        $ageEligibilityHeading = ecPost('age_eligibility_heading', 'Age Limit & Eligibility');
        $ageLimit = ecPost('age_limit');
        $howToApplyHeading = ecPost('how_to_apply_heading', 'How to Apply');
        $howToApply = ecPost('how_to_apply');
        $vacancyHeading = ecPost('vacancy_heading', 'Vacancy Details');
        $vacancyDetails = ecPost('vacancy_details');
        $customSections = ecBuildCustomSections();
        $downloadLink = ecPost('download_link');
        $downloadButtonText = ecPost('download_button_text', 'Download Admit Card');
        $applyLink = ecPost('apply_link');
        $notificationLink = ecPost('notification_link');
        $officialWebsite = ecPost('official_website');
        $description = ecPost('description');
        $seoTitle = ecPost('seo_title');
        $metaDescription = ecPost('meta_description');
        $metaKeywords = ecPost('meta_keywords');
        $canonicalUrl = ecPost('canonical_url');
        $featuredImage = ecUploadImage('featured_image', (string) ($content['featured_image'] ?? ''));
        $publicationStatus = ($_POST['submit_action'] ?? 'draft') === 'publish' ? 'published' : 'draft';
        $publishedAt = $publicationStatus === 'published'
            ? (!empty($content['published_at']) ? $content['published_at'] : date('Y-m-d H:i:s'))
            : null;

        $update = $conn->prepare("
            UPDATE manual_contents SET
                title=?, slug=?, department=?, short_info=?,
                important_dates_heading=?, important_dates_content=?,
                application_fee_heading=?, application_fee=?,
                age_eligibility_heading=?, age_limit=?,
                how_to_apply_heading=?, how_to_apply=?,
                vacancy_heading=?, vacancy_details=?, custom_sections=?,
                download_link=?, download_button_text=?, apply_link=?,
                notification_link=?, official_website=?, description=?,
                seo_title=?, meta_description=?, meta_keywords=?,
                canonical_url=?, featured_image=?,
                publication_status=?, published_at=?, updated_at=NOW()
            WHERE id=?
        ");

        $update->bind_param(
            'ssssssssssssssssssssssssssssi',
            $title, $slug, $department, $shortInfo,
            $importantDatesHeading, $importantDatesContent,
            $applicationFeeHeading, $applicationFee,
            $ageEligibilityHeading, $ageLimit,
            $howToApplyHeading, $howToApply,
            $vacancyHeading, $vacancyDetails, $customSections,
            $downloadLink, $downloadButtonText, $applyLink,
            $notificationLink, $officialWebsite, $description,
            $seoTitle, $metaDescription, $metaKeywords,
            $canonicalUrl, $featuredImage,
            $publicationStatus, $publishedAt, $id
        );

        if (!$update->execute()) throw new RuntimeException($update->error);
        $update->close();

        $conn->query("DELETE FROM manual_content_links WHERE content_id = " . $id);

        $titles = $_POST['custom_link_title'] ?? [];
        foreach ($titles as $i => $linkTitle) {
            $linkTitle = trim((string) $linkTitle);
            $linkUrl = trim((string) ($_POST['custom_link_url'][$i] ?? ''));
            $linkText = trim((string) ($_POST['custom_link_text'][$i] ?? 'Click Here'));
            if ($linkTitle === '' || $linkUrl === '') continue;
            if ($linkText === '') $linkText = 'Click Here';
            $sortOrder = $i + 1;
            $linkStmt = $conn->prepare("INSERT INTO manual_content_links (content_id, link_title, link_text, link_url, sort_order) VALUES (?,?,?,?,?)");
            $linkStmt->bind_param('isssi', $id, $linkTitle, $linkText, $linkUrl, $sortOrder);
            if (!$linkStmt->execute()) throw new RuntimeException($linkStmt->error);
            $linkStmt->close();
        }

        if (!empty($content['legacy_id'])) {
            $legacyUpdate = $conn->prepare("UPDATE admit_cards SET title=?, department=?, download_link=?, description=? WHERE id=?");
            $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
            $legacyId = (int) $content['legacy_id'];
            $legacyUpdate->bind_param('ssssi', $title, $department, $downloadLink, $legacyDescription, $legacyId);
            $legacyUpdate->execute();
            $legacyUpdate->close();
        } elseif ($publicationStatus === 'published') {
            $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
            $legacyInsert = $conn->prepare("INSERT INTO admit_cards (title, department, download_link, description) VALUES (?,?,?,?)");
            $legacyInsert->bind_param('ssss', $title, $department, $downloadLink, $legacyDescription);
            if (!$legacyInsert->execute()) throw new RuntimeException($legacyInsert->error);
            $legacyId = $conn->insert_id;
            $legacyInsert->close();

            $legacyRef = $conn->prepare("UPDATE manual_contents SET legacy_id=? WHERE id=?");
            $legacyRef->bind_param('ii', $legacyId, $id);
            $legacyRef->execute();
            $legacyRef->close();
        }

        $conn->commit();
        $message = $publicationStatus === 'published'
            ? 'Admit Card updated and published successfully.'
            : 'Admit Card draft updated successfully.';

        $stmt->execute();
        $content = $stmt->get_result()->fetch_assoc();
    } catch (Throwable $e) {
        $conn->rollback();
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

$linkStmt = $conn->prepare("SELECT * FROM manual_content_links WHERE content_id=? ORDER BY sort_order ASC, id ASC");
$linkStmt->bind_param('i', $id);
$linkStmt->execute();
$customLinks = $linkStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$linkStmt->close();

$customSections = json_decode((string) ($content['custom_sections'] ?? '[]'), true);
if (!is_array($customSections)) $customSections = [];

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="../../assets/css/vacancy-builder.css?v=3.0">
<style>
.form-section{margin-bottom:18px;border:1px solid #dde4ee;border-radius:14px;background:#fff;overflow:hidden}
.form-section-title{padding:16px 18px;color:#fff;background:linear-gradient(115deg,#173ea5,#2563eb);cursor:pointer;font-weight:800}
.form-section-body{padding:20px}.form-section.is-collapsed .form-section-body{display:none}
.content-entry-card,.custom-section-row{border:1px solid #dce3ec;border-radius:10px;padding:15px;margin-bottom:14px;background:#fbfcfe}
.custom-section-tools{display:grid;grid-template-columns:minmax(180px,1fr) 150px 110px 110px;gap:10px}
@media(max-width:767px){.custom-section-tools{grid-template-columns:1fr}}
</style>
<div class="container-fluid">
<h2>Edit Manual Admit Card</h2>
<p class="text-muted">Edit draft or published manual Admit Card content.</p>
<?php if ($message !== ''): ?><div class="alert alert-<?php echo htmlspecialchars($messageType); ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="manualEditForm">
<div class="form-section">
<div class="form-section-title">Basic Information</div>
<div class="form-section-body">
<div class="row">
<div class="col-md-6 mb-3"><label>Department / Organisation</label><input class="form-control" name="department" value="<?php echo htmlspecialchars($content['department'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>Admit Card Title *</label><input class="form-control" name="title" required value="<?php echo htmlspecialchars($content['title'] ?? ''); ?>"></div>
<div class="col-12 mb-3"><label>Short Information</label><textarea class="form-control" rows="4" name="short_info"><?php echo htmlspecialchars($content['short_info'] ?? ''); ?></textarea></div>
</div>
<div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="important_dates_heading" value="<?php echo htmlspecialchars($content['important_dates_heading'] ?? 'Important Dates'); ?>"><label>Important Dates</label><textarea class="form-control" rows="6" name="important_dates_content"><?php echo htmlspecialchars($content['important_dates_content'] ?? ''); ?></textarea></div>
<div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="application_fee_heading" value="<?php echo htmlspecialchars($content['application_fee_heading'] ?? 'Application Fee'); ?>"><label>Application Fee</label><textarea class="form-control" rows="5" name="application_fee"><?php echo htmlspecialchars($content['application_fee'] ?? ''); ?></textarea></div>
<div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="age_eligibility_heading" value="<?php echo htmlspecialchars($content['age_eligibility_heading'] ?? 'Age Limit & Eligibility'); ?>"><label>Eligibility / Age Limit</label><textarea class="form-control" rows="6" name="age_limit"><?php echo htmlspecialchars($content['age_limit'] ?? ''); ?></textarea></div>
<div class="content-entry-card"><label>Custom Heading</label><input class="form-control mb-2" name="how_to_apply_heading" value="<?php echo htmlspecialchars($content['how_to_apply_heading'] ?? 'How to Apply'); ?>"><label>How to Apply</label><textarea class="form-control" rows="6" name="how_to_apply"><?php echo htmlspecialchars($content['how_to_apply'] ?? ''); ?></textarea></div>
<div class="content-entry-card"><label>Detailed Description</label><textarea class="form-control" rows="6" name="description"><?php echo htmlspecialchars($content['description'] ?? ''); ?></textarea></div>
<div class="content-entry-card"><div class="d-flex justify-content-between mb-2"><strong>Custom Text Sections</strong><button type="button" class="btn btn-primary btn-sm" id="addCustomSection">+ Add Text Section</button></div><div id="customSectionsContainer"></div></div>
</div>
</div>

<div class="form-section is-collapsed">
<div class="form-section-title">Vacancy / Seat Table Builder</div>
<div class="form-section-body">
<div class="mb-3"><label>Custom Heading</label><input class="form-control" name="vacancy_heading" value="<?php echo htmlspecialchars($content['vacancy_heading'] ?? 'Vacancy Details'); ?>"></div>
<input type="hidden" name="vacancy_details" id="vacancy_details" value="<?php echo htmlspecialchars($content['vacancy_details'] ?? '', ENT_QUOTES); ?>">
<div id="vacancyBuilder" class="vacancy-builder" data-input="vacancy_details">
<div class="vacancy-builder-toolbar"><button type="button" class="btn btn-primary btn-sm" data-vb-action="add-row">+ Data Row</button><button type="button" class="btn btn-warning btn-sm" data-vb-action="add-header-row">+ Header Row</button><button type="button" class="btn btn-primary btn-sm" data-vb-action="add-column">+ Column</button><button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-row">Delete Row</button><button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-column">Delete Column</button><button type="button" class="btn btn-success btn-sm" data-vb-action="merge">Merge Selected</button><button type="button" class="btn btn-outline-secondary btn-sm" data-vb-action="split">Split Cell</button><button type="button" class="btn btn-dark btn-sm" data-vb-action="preview">Preview</button></div>
<div class="vacancy-builder-formatbar"><label>Cell type<select class="form-select form-select-sm" data-vb-control="type"><option value="data">Data</option><option value="header">Header</option></select></label><label>Alignment<select class="form-select form-select-sm" data-vb-control="align"><option value="left">Left</option><option value="center">Center</option><option value="right">Right</option></select></label><label class="form-check vacancy-builder-check"><input class="form-check-input" type="checkbox" data-vb-control="bold"><span class="form-check-label">Bold</span></label><label>Link URL<input type="url" class="form-control form-control-sm" data-vb-control="link"></label><label>Link target<select class="form-select form-select-sm" data-vb-control="target"><option value="_blank">New tab</option><option value="_self">Same tab</option></select></label><button type="button" class="btn btn-outline-primary btn-sm" data-vb-action="apply-format">Apply to Selected</button></div>
<div class="vacancy-builder-status" data-vb-status>Select one or more cells.</div><div class="vacancy-builder-canvas" data-vb-canvas></div>
</div>
<div class="modal fade" id="vacancyPreviewModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Table Preview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" data-vb-preview></div></div></div></div>
</div>
</div>

<div class="form-section is-collapsed">
<div class="form-section-title">Important Links</div>
<div class="form-section-body"><div class="row">
<div class="col-md-6 mb-3"><label>Admit Card Link</label><input class="form-control" name="download_link" value="<?php echo htmlspecialchars($content['download_link'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>Button Text</label><input class="form-control" name="download_button_text" value="<?php echo htmlspecialchars($content['download_button_text'] ?? 'Download Admit Card'); ?>"></div>
<div class="col-md-6 mb-3"><label>Apply Link</label><input class="form-control" name="apply_link" value="<?php echo htmlspecialchars($content['apply_link'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>Official Website</label><input class="form-control" name="official_website" value="<?php echo htmlspecialchars($content['official_website'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>Notification Link</label><input class="form-control" name="notification_link" value="<?php echo htmlspecialchars($content['notification_link'] ?? ''); ?>"></div>
</div></div>
</div>

<div class="form-section is-collapsed">
<div class="form-section-title">Custom Important Links</div>
<div class="form-section-body">
<table class="table table-bordered" id="customLinksTable"><thead><tr><th>Title</th><th>Button</th><th>URL</th><th>Action</th></tr></thead><tbody>
<?php if ($customLinks): foreach ($customLinks as $link): ?>
<tr><td><input class="form-control" name="custom_link_title[]" value="<?php echo htmlspecialchars($link['link_title']); ?>"></td><td><input class="form-control" name="custom_link_text[]" value="<?php echo htmlspecialchars($link['link_text']); ?>"></td><td><input class="form-control" name="custom_link_url[]" value="<?php echo htmlspecialchars($link['link_url']); ?>"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td></tr>
<?php endforeach; else: ?>
<tr><td><input class="form-control" name="custom_link_title[]"></td><td><input class="form-control" name="custom_link_text[]" value="Click Here"></td><td><input class="form-control" name="custom_link_url[]"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td></tr>
<?php endif; ?>
</tbody></table>
<button type="button" class="btn btn-primary" id="addCustomLink">+ Add Custom Link</button>
</div>
</div>

<div class="form-section is-collapsed">
<div class="form-section-title">SEO & Featured Image</div>
<div class="form-section-body"><div class="row">
<div class="col-md-6 mb-3"><label>URL Slug</label><input class="form-control" name="slug" value="<?php echo htmlspecialchars($content['slug'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>SEO Title</label><input class="form-control" name="seo_title" value="<?php echo htmlspecialchars($content['seo_title'] ?? ''); ?>"></div>
<div class="col-12 mb-3"><label>Meta Description</label><textarea class="form-control" rows="3" name="meta_description"><?php echo htmlspecialchars($content['meta_description'] ?? ''); ?></textarea></div>
<div class="col-md-6 mb-3"><label>Meta Keywords</label><input class="form-control" name="meta_keywords" value="<?php echo htmlspecialchars($content['meta_keywords'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>Canonical URL</label><input class="form-control" name="canonical_url" value="<?php echo htmlspecialchars($content['canonical_url'] ?? ''); ?>"></div>
<div class="col-md-6 mb-3"><label>Replace Featured Image</label><input type="file" class="form-control" name="featured_image" accept=".jpg,.jpeg,.png,.webp"></div>
</div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
<button type="submit" name="submit_action" value="draft" class="btn btn-outline-secondary btn-lg">Save Draft</button>
<button type="submit" name="submit_action" value="publish" class="btn btn-success btn-lg">Publish</button>
<a href="../admit-cards/manage-admit-cards.php" class="btn btn-outline-dark btn-lg">Back</a>
</div>
</form>
</div>

<script src="../../assets/js/vacancy-builder.js?v=3.1"></script>
<script>
(function(){
const sections=[...document.querySelectorAll('.form-section')];
sections.forEach(s=>s.querySelector('.form-section-title')?.addEventListener('click',()=>s.classList.toggle('is-collapsed')));
const cs=document.getElementById('customSectionsContainer');
const initial=<?php echo json_encode($customSections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
function esc(v){return String(v??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));}
function addSection(d={}){
const row=document.createElement('div');row.className='custom-section-row';
row.innerHTML=`<div class="custom-section-tools"><div><label>Heading</label><input class="form-control" name="custom_section_heading[]" value="${esc(d.heading||'')}"></div><div><label>Display</label><select class="form-select" name="custom_section_type[]"><option value="bullet">Bullets</option><option value="numbered">Numbered</option><option value="text">Plain text</option></select></div><div><label>Text color</label><input type="color" class="form-control form-control-color" name="custom_section_color[]" value="${/^#[0-9a-f]{6}$/i.test(d.color||'')?d.color:'#212529'}"></div><div><label>Underline</label><select class="form-select" name="custom_section_underline[]"><option value="0">No</option><option value="1">Yes</option></select></div></div><label class="mt-2">Content</label><textarea class="form-control" rows="5" name="custom_section_content[]">${esc(d.content||'')}</textarea><button type="button" class="btn btn-outline-danger btn-sm mt-2 remove-custom-section">Delete Section</button>`;
row.querySelectorAll('select')[0].value=d.type||'bullet';row.querySelectorAll('select')[1].value=d.underline?'1':'0';cs.appendChild(row);
}
initial.forEach(addSection);
document.getElementById('addCustomSection')?.addEventListener('click',()=>addSection());
document.getElementById('addCustomLink')?.addEventListener('click',()=>{const tr=document.createElement('tr');tr.innerHTML='<td><input class="form-control" name="custom_link_title[]"></td><td><input class="form-control" name="custom_link_text[]" value="Click Here"></td><td><input class="form-control" name="custom_link_url[]"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>';document.querySelector('#customLinksTable tbody').appendChild(tr)});
document.addEventListener('click',e=>{if(e.target.classList.contains('removeCustomLink')){const rows=document.querySelectorAll('#customLinksTable tbody tr');if(rows.length>1)e.target.closest('tr').remove();}if(e.target.classList.contains('remove-custom-section'))e.target.closest('.custom-section-row').remove();});
})();
</script>
<?php include '../includes/footer.php'; ?>

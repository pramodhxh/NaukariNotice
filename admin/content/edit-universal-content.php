<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$typeConfigs = [
    'admit_card' => ['label'=>'Admit Card','title_label'=>'Admit Card Title','links_heading'=>'Admit Card Links','primary_link_label'=>'Admit Card Link','button_default'=>'Download Admit Card'],
    'result' => ['label'=>'Result','title_label'=>'Result Title','links_heading'=>'Result Links','primary_link_label'=>'Result Server 1','button_default'=>'Download Result'],
    'syllabus' => ['label'=>'Syllabus','title_label'=>'Syllabus Title','links_heading'=>'Syllabus Links','primary_link_label'=>'Syllabus Link','button_default'=>'Download Syllabus'],
    'answer_key' => ['label'=>'Answer Key','title_label'=>'Answer Key Title','links_heading'=>'Answer Key Links','primary_link_label'=>'Answer Key Link','button_default'=>'Download Answer Key'],
    'admission' => ['label'=>'Admission','title_label'=>'Admission Title','links_heading'=>'Admission Links','primary_link_label'=>'Admission / Prospectus Link','button_default'=>'View Admission Details'],
    'scholarship' => ['label'=>'Scholarship','title_label'=>'Scholarship Title','links_heading'=>'Scholarship Links','primary_link_label'=>'Scholarship Link','button_default'=>'Apply for Scholarship'],
    'scheme' => ['label'=>'Government Scheme','title_label'=>'Scheme Title','links_heading'=>'Scheme Links','primary_link_label'=>'Scheme Link','button_default'=>'View Scheme'],
    'important_link' => ['label'=>'Important Link','title_label'=>'Resource Title','links_heading'=>'Important Links','primary_link_label'=>'Primary Link','button_default'=>'Open Link'],
];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('Invalid content ID.');

$stmt = $conn->prepare("SELECT * FROM manual_contents WHERE id=? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$content = $stmt->get_result()->fetch_assoc();
if (!$content) die('Manual content not found.');

$contentType = (string)($content['content_type'] ?? '');
if (!isset($typeConfigs[$contentType])) die('Unsupported content type.');
$config = $typeConfigs[$contentType];
$isResult = $contentType === 'result';
$message = '';
$messageType = 'success';

function erPost(string $key, string $default=''): string {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}
function erSlug(string $text): string {
    if (function_exists('iconv')) {
        $x = iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text);
        if ($x !== false) $text = $x;
    }
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/','-',$text);
    return trim((string)$text,'-') ?: 'content';
}
function erUniqueSlug(mysqli $conn,string $slug,int $id): string {
    $base=erSlug($slug); $candidate=$base; $n=2;
    $q=$conn->prepare("SELECT id FROM manual_contents WHERE slug=? AND id<>? LIMIT 1");
    while(true){
        $q->bind_param('si',$candidate,$id);
        $q->execute();
        if($q->get_result()->num_rows===0) break;
        $candidate=$base.'-'.$n++;
    }
    $q->close();
    return $candidate;
}
function erSections(): string {
    $h=$_POST['custom_section_heading']??[];
    $c=$_POST['custom_section_content']??[];
    $t=$_POST['custom_section_type']??[];
    $co=$_POST['custom_section_color']??[];
    $u=$_POST['custom_section_underline']??[];
    $r=[];
    foreach($h as $i=>$heading){
        $heading=trim((string)$heading);
        $content=trim((string)($c[$i]??''));
        if($heading===''&&$content==='') continue;
        $type=(string)($t[$i]??'bullet');
        if(!in_array($type,['bullet','numbered','text'],true)) $type='bullet';
        $color=(string)($co[$i]??'#212529');
        if(!preg_match('/^#[0-9a-f]{6}$/i',$color)) $color='#212529';
        $r[]=['heading'=>$heading?:'Additional Information','content'=>$content,'type'=>$type,'color'=>$color,'underline'=>((string)($u[$i]??'0'))==='1'];
    }
    return json_encode($r,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $title=erPost('title');
        if($title==='') throw new RuntimeException('Title is required.');
        $conn->begin_transaction();
        $slug=erUniqueSlug($conn,erPost('slug',$title),$id);
        $department=erPost('department'); $shortInfo=erPost('short_info');
        $datesHeading=erPost('important_dates_heading','Important Dates'); $datesContent=erPost('important_dates_content');
        $feeHeading=erPost('application_fee_heading','Application Fee'); $applicationFee=erPost('application_fee');
        $eligibilityHeading=erPost('age_eligibility_heading','Age Limit & Eligibility'); $ageLimit=erPost('age_limit');
        $howHeading=erPost('how_to_apply_heading','How to Apply'); $howToApply=erPost('how_to_apply');
        $vacancyHeading=erPost('vacancy_heading','Vacancy Details'); $vacancyDetails=erPost('vacancy_details');
        $customSections=erSections(); $downloadLink=erPost('download_link');
        $resultLink2=erPost('result_link_2'); $resultLink3=erPost('result_link_3');
        $buttonText=erPost('download_button_text',(string)$config['button_default']);
        $applyLink=erPost('apply_link'); $notificationLink=erPost('notification_link');
        $officialWebsite=erPost('official_website'); $description=erPost('description');
        $seoTitle=erPost('seo_title'); $metaDescription=erPost('meta_description');
        $metaKeywords=erPost('meta_keywords'); $canonicalUrl=erPost('canonical_url');
        $publicationStatus=(($_POST['submit_action']??'draft')==='publish')?'published':'draft';
        $publishedAt=$publicationStatus==='published' ? (!empty($content['published_at'])?$content['published_at']:date('Y-m-d H:i:s')) : null;

        $u=$conn->prepare("UPDATE manual_contents SET
            title=?,slug=?,department=?,short_info=?,
            important_dates_heading=?,important_dates_content=?,
            application_fee_heading=?,application_fee=?,
            age_eligibility_heading=?,age_limit=?,
            how_to_apply_heading=?,how_to_apply=?,
            vacancy_heading=?,vacancy_details=?,custom_sections=?,
            download_link=?,result_link_2=?,result_link_3=?,download_button_text=?,
            apply_link=?,notification_link=?,official_website=?,description=?,
            seo_title=?,meta_description=?,meta_keywords=?,canonical_url=?,
            publication_status=?,published_at=?,updated_at=NOW()
            WHERE id=? AND content_type=?");
        $u->bind_param('sssssssssssssssssssssssssssssis',
            $title,$slug,$department,$shortInfo,
            $datesHeading,$datesContent,$feeHeading,$applicationFee,
            $eligibilityHeading,$ageLimit,$howHeading,$howToApply,
            $vacancyHeading,$vacancyDetails,$customSections,
            $downloadLink,$resultLink2,$resultLink3,$buttonText,
            $applyLink,$notificationLink,$officialWebsite,$description,
            $seoTitle,$metaDescription,$metaKeywords,$canonicalUrl,
            $publicationStatus,$publishedAt,$id,$contentType
        );
        if(!$u->execute()) throw new RuntimeException($u->error);
        $u->close();

        $conn->query("DELETE FROM manual_content_links WHERE content_id=".$id);
        foreach(($_POST['custom_link_title']??[]) as $i=>$lt){
            $lt=trim((string)$lt); $lu=trim((string)($_POST['custom_link_url'][$i]??'')); $lx=trim((string)($_POST['custom_link_text'][$i]??'Click Here'));
            if($lt===''||$lu==='') continue;
            if($lx==='') $lx='Click Here';
            $so=$i+1;
            $q=$conn->prepare("INSERT INTO manual_content_links(content_id,link_title,link_text,link_url,sort_order)VALUES(?,?,?,?,?)");
            $q->bind_param('isssi',$id,$lt,$lx,$lu,$so);
            if(!$q->execute()) throw new RuntimeException($q->error);
            $q->close();
        }

        if ($contentType === 'result') {
            if (!empty($content['legacy_id'])) {
                $legacyId = (int)$content['legacy_id'];
                $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
                $q = $conn->prepare("UPDATE results SET title=?,department=?,result_link=?,description=? WHERE id=?");
                $q->bind_param('ssssi',$title,$department,$downloadLink,$legacyDescription,$legacyId);
                if (!$q->execute()) throw new RuntimeException($q->error); $q->close();
            } elseif ($publicationStatus === 'published') {
                $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
                $q = $conn->prepare("INSERT INTO results(title,department,result_link,description)VALUES(?,?,?,?)");
                $q->bind_param('ssss',$title,$department,$downloadLink,$legacyDescription);
                if (!$q->execute()) throw new RuntimeException($q->error);
                $legacyId = $conn->insert_id; $q->close();
                $q = $conn->prepare("UPDATE manual_contents SET legacy_id=? WHERE id=?");
                $q->bind_param('ii',$legacyId,$id);
                if (!$q->execute()) throw new RuntimeException($q->error); $q->close();
            }
        } elseif ($contentType === 'admit_card') {
            if (!empty($content['legacy_id'])) {
                $legacyId = (int)$content['legacy_id'];
                $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
                $q = $conn->prepare("UPDATE admit_cards SET title=?,department=?,download_link=?,description=? WHERE id=?");
                $q->bind_param('ssssi',$title,$department,$downloadLink,$legacyDescription,$legacyId);
                if (!$q->execute()) throw new RuntimeException($q->error); $q->close();
            } elseif ($publicationStatus === 'published') {
                $legacyDescription = $shortInfo !== '' ? $shortInfo : $description;
                $q = $conn->prepare("INSERT INTO admit_cards(title,department,download_link,description)VALUES(?,?,?,?)");
                $q->bind_param('ssss',$title,$department,$downloadLink,$legacyDescription);
                if (!$q->execute()) throw new RuntimeException($q->error);
                $legacyId = $conn->insert_id; $q->close();
                $q = $conn->prepare("UPDATE manual_contents SET legacy_id=? WHERE id=?");
                $q->bind_param('ii',$legacyId,$id);
                if (!$q->execute()) throw new RuntimeException($q->error); $q->close();
            }
        }

        $conn->commit();
        saveContentRevision($conn,'manual_contents',$id,$contentType,(string)($content['title'] ?? $title),$content,'Before update: '.$title);
        $message=$publicationStatus==='published'?$config['label'].' updated and published.':$config['label'].' draft updated.';
        $stmt->execute(); $content=$stmt->get_result()->fetch_assoc();
    } catch(Throwable $e){
        $conn->rollback(); $message='Error: '.$e->getMessage(); $messageType='danger';
    }
}

$l=$conn->prepare("SELECT * FROM manual_content_links WHERE content_id=? ORDER BY sort_order,id");
$l->bind_param('i',$id); $l->execute(); $links=$l->get_result()->fetch_all(MYSQLI_ASSOC); $l->close();
$sections=json_decode((string)($content['custom_sections']??'[]'),true); if(!is_array($sections)) $sections=[];
include '../includes/header.php'; include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="../../assets/css/vacancy-builder.css?v=3.0">
<style>
.form-section{margin-bottom:18px;border:1px solid #dde4ee;border-radius:14px;background:#fff;overflow:hidden}
.form-section-title{padding:16px 18px;color:#fff;background:linear-gradient(115deg,#173ea5,#2563eb);cursor:pointer;font-weight:800}
.form-section-body{padding:20px}.form-section.is-collapsed .form-section-body{display:none}
.content-entry-card,.custom-section-row{border:1px solid #dce3ec;border-radius:10px;padding:15px;margin-bottom:14px;background:#fbfcfe}
.custom-section-tools{display:grid;grid-template-columns:minmax(180px,1fr) 150px 110px 110px;gap:10px}
@media(max-width:767px){.custom-section-tools{grid-template-columns:1fr}}
.rich-editor-wrap{border:1px solid #cfd8e3;border-radius:8px;background:#fff;overflow:hidden}
.rich-toolbar{display:flex;flex-wrap:wrap;gap:5px;padding:8px;background:#f1f4f8;border-bottom:1px solid #cfd8e3}
.rich-toolbar .btn{min-width:36px;font-weight:700;padding:4px 8px}
.rich-toolbar .btn.active{background:#173ea5;color:#fff;border-color:#173ea5}
.rich-editor{min-height:190px;padding:12px 14px;outline:none;line-height:1.55;overflow:auto}
.rich-editor:focus{box-shadow:inset 0 0 0 2px rgba(37,99,235,.15)}
.rich-editor table{width:100%;border-collapse:collapse;margin:10px 0}
.rich-editor table th,.rich-editor table td{border:1px solid #777;padding:7px 9px;vertical-align:top}
.rich-editor table th{font-weight:700;background:#f1f1f1}
.rich-source{display:none;width:100%;min-height:190px;border:0;border-radius:0;padding:12px 14px;font-family:Consolas,Monaco,monospace;font-size:13px;line-height:1.5;resize:vertical}
.rich-editor-wrap.source-mode .rich-editor{display:none}.rich-editor-wrap.source-mode .rich-source{display:block}
.rich-help{font-size:12px;color:#6c757d;margin-top:6px}
</style>
<div class="container-fluid">
<h2>Edit <?php echo htmlspecialchars($config['label']); ?></h2>
<p class="text-muted">Edit a draft or published <?php echo htmlspecialchars($config['label']); ?>.</p>
<?php if($message!==''):?><div class="alert alert-<?php echo htmlspecialchars($messageType);?>"><?php echo htmlspecialchars($message);?></div><?php endif;?>
<form method="POST" enctype="multipart/form-data" id="universalContentForm">
<div class="form-section"><div class="form-section-title">Basic Information</div><div class="form-section-body">
<div class="row">
<div class="col-md-6 mb-3"><label>Department / Organisation</label><input class="form-control" name="department" value="<?php echo htmlspecialchars($content['department']??'');?>"></div>
<div class="col-md-6 mb-3"><label><?php echo htmlspecialchars($config['title_label']); ?> *</label><input class="form-control" name="title" required value="<?php echo htmlspecialchars($content['title']??'');?>"></div>
<div class="col-12 mb-3"><label>Short Information</label><textarea class="form-control" rows="4" name="short_info"><?php echo htmlspecialchars($content['short_info']??'');?></textarea></div>
</div>
<div class="content-entry-card"><label>Heading</label><input class="form-control mb-2" name="important_dates_heading" value="<?php echo htmlspecialchars($content['important_dates_heading']??'Important Dates');?>"><label>Important Dates</label><textarea class="form-control" rows="6" name="important_dates_content"><?php echo htmlspecialchars($content['important_dates_content']??'');?></textarea></div>
<div class="content-entry-card"><label>Heading</label><input class="form-control mb-2" name="application_fee_heading" value="<?php echo htmlspecialchars($content['application_fee_heading']??'Application Fee');?>"><label>Application Fee</label><textarea class="form-control" rows="5" name="application_fee"><?php echo htmlspecialchars($content['application_fee']??'');?></textarea></div>
<div class="content-entry-card"><label>Heading</label><input class="form-control mb-2" name="age_eligibility_heading" value="<?php echo htmlspecialchars($content['age_eligibility_heading']??'Age Limit & Eligibility');?>"><label>Eligibility / Age Limit</label><textarea class="form-control" rows="6" name="age_limit"><?php echo htmlspecialchars($content['age_limit']??'');?></textarea></div>
<div class="content-entry-card"><label>Heading</label><input class="form-control mb-2" name="how_to_apply_heading" value="<?php echo htmlspecialchars($content['how_to_apply_heading']??'How to Apply');?>"><label>How to Apply</label><textarea class="form-control" rows="6" name="how_to_apply"><?php echo htmlspecialchars($content['how_to_apply']??'');?></textarea></div>
<div class="content-entry-card"><label>Description</label><textarea class="form-control" rows="6" name="description"><?php echo htmlspecialchars($content['description']??'');?></textarea></div>
<div class="content-entry-card"><div class="d-flex justify-content-between mb-2"><strong>Custom Text Sections</strong><button type="button" class="btn btn-primary btn-sm" id="addCustomSection">+ Add Section</button></div><div id="customSectionsContainer"></div><div class="rich-help">Use the visual editor for formatted text, lists and tables. Use <strong>HTML</strong> mode when you want to paste or edit HTML directly.</div></div>
</div></div>

<div class="form-section is-collapsed"><div class="form-section-title">Vacancy / Seat Table Builder</div><div class="form-section-body">
<input class="form-control mb-3" name="vacancy_heading" value="<?php echo htmlspecialchars($content['vacancy_heading']??'Vacancy Details');?>">
<input type="hidden" name="vacancy_details" id="vacancy_details" value="<?php echo htmlspecialchars($content['vacancy_details']??'',ENT_QUOTES);?>">
<div id="vacancyBuilder" class="vacancy-builder" data-input="vacancy_details">
<div class="vacancy-builder-toolbar"><button type="button" class="btn btn-primary btn-sm" data-vb-action="add-row">+ Data Row</button><button type="button" class="btn btn-warning btn-sm" data-vb-action="add-header-row">+ Header Row</button><button type="button" class="btn btn-primary btn-sm" data-vb-action="add-column">+ Column</button><button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-row">Delete Row</button><button type="button" class="btn btn-outline-danger btn-sm" data-vb-action="delete-column">Delete Column</button><button type="button" class="btn btn-success btn-sm" data-vb-action="merge">Merge</button><button type="button" class="btn btn-outline-secondary btn-sm" data-vb-action="split">Split</button><button type="button" class="btn btn-dark btn-sm" data-vb-action="preview">Preview</button></div>
<div class="vacancy-builder-formatbar"><label>Cell type<select class="form-select form-select-sm" data-vb-control="type"><option value="data">Data</option><option value="header">Header</option></select></label><label>Alignment<select class="form-select form-select-sm" data-vb-control="align"><option value="left">Left</option><option value="center">Center</option><option value="right">Right</option></select></label><label class="form-check vacancy-builder-check"><input class="form-check-input" type="checkbox" data-vb-control="bold"><span class="form-check-label">Bold</span></label><label>Link URL<input class="form-control form-control-sm" data-vb-control="link"></label><label>Target<select class="form-select form-select-sm" data-vb-control="target"><option value="_blank">New tab</option><option value="_self">Same tab</option></select></label><button type="button" class="btn btn-outline-primary btn-sm" data-vb-action="apply-format">Apply</button></div>
<div class="vacancy-builder-status" data-vb-status>Select one or more cells.</div><div class="vacancy-builder-canvas" data-vb-canvas></div>
</div>
<div class="modal fade" id="vacancyPreviewModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header"><h5>Table Preview</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" data-vb-preview></div></div></div></div>
</div></div>

<div class="form-section is-collapsed"><div class="form-section-title"><?php echo htmlspecialchars($config['links_heading']); ?></div><div class="form-section-body"><div class="row">
<div class="col-md-<?php echo $isResult ? '4' : '6'; ?> mb-3"><label><?php echo htmlspecialchars($config['primary_link_label']); ?></label><input class="form-control" name="download_link" value="<?php echo htmlspecialchars($content['download_link']??'');?>"></div>
<?php if ($isResult): ?>
<div class="col-md-4 mb-3"><label>Result Server 2</label><input class="form-control" name="result_link_2" value="<?php echo htmlspecialchars($content['result_link_2']??'');?>"></div>
<div class="col-md-4 mb-3"><label>Result Server 3</label><input class="form-control" name="result_link_3" value="<?php echo htmlspecialchars($content['result_link_3']??'');?>"></div>
<?php else: ?>
<input type="hidden" name="result_link_2" value="<?php echo htmlspecialchars($content['result_link_2']??'');?>">
<input type="hidden" name="result_link_3" value="<?php echo htmlspecialchars($content['result_link_3']??'');?>">
<?php endif; ?>
<div class="col-md-6 mb-3"><label>Button Text</label><input class="form-control" name="download_button_text" value="<?php echo htmlspecialchars($content['download_button_text']??$config['button_default']);?>"></div>
<div class="col-md-6 mb-3"><label>Apply Link</label><input class="form-control" name="apply_link" value="<?php echo htmlspecialchars($content['apply_link']??'');?>"></div>
<div class="col-md-6 mb-3"><label>Notification</label><input class="form-control" name="notification_link" value="<?php echo htmlspecialchars($content['notification_link']??'');?>"></div>
<div class="col-md-6 mb-3"><label>Official Website</label><input class="form-control" name="official_website" value="<?php echo htmlspecialchars($content['official_website']??'');?>"></div>
</div></div></div>

<div class="form-section is-collapsed"><div class="form-section-title">Custom Important Links</div><div class="form-section-body">
<table class="table table-bordered" id="customLinksTable"><thead><tr><th>Title</th><th>Button</th><th>URL</th><th>Action</th></tr></thead><tbody>
<?php if($links):foreach($links as $link):?><tr><td><input class="form-control" name="custom_link_title[]" value="<?php echo htmlspecialchars($link['link_title']);?>"></td><td><input class="form-control" name="custom_link_text[]" value="<?php echo htmlspecialchars($link['link_text']);?>"></td><td><input class="form-control" name="custom_link_url[]" value="<?php echo htmlspecialchars($link['link_url']);?>"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td></tr><?php endforeach;else:?><tr><td><input class="form-control" name="custom_link_title[]"></td><td><input class="form-control" name="custom_link_text[]" value="Click Here"></td><td><input class="form-control" name="custom_link_url[]"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td></tr><?php endif;?>
</tbody></table><button type="button" class="btn btn-primary" id="addCustomLink">+ Add Link</button>
</div></div>

<div class="form-section is-collapsed"><div class="form-section-title">SEO</div><div class="form-section-body"><div class="row">
<div class="col-md-6 mb-3"><label>Slug</label><input class="form-control" name="slug" value="<?php echo htmlspecialchars($content['slug']??'');?>"></div>
<div class="col-md-6 mb-3"><label>SEO Title</label><input class="form-control" name="seo_title" value="<?php echo htmlspecialchars($content['seo_title']??'');?>"></div>
<div class="col-12 mb-3"><label>Meta Description</label><textarea class="form-control" name="meta_description"><?php echo htmlspecialchars($content['meta_description']??'');?></textarea></div>
<div class="col-md-6 mb-3"><label>Meta Keywords</label><input class="form-control" name="meta_keywords" value="<?php echo htmlspecialchars($content['meta_keywords']??'');?>"></div>
<div class="col-md-6 mb-3"><label>Canonical URL</label><input class="form-control" name="canonical_url" value="<?php echo htmlspecialchars($content['canonical_url']??'');?>"></div>
</div></div></div>

<div class="d-flex gap-2 mb-4"><button name="submit_action" value="draft" class="btn btn-outline-secondary btn-lg">Save Draft</button><button name="submit_action" value="publish" class="btn btn-success btn-lg">Publish</button><a href="manage-content.php" class="btn btn-outline-dark btn-lg">Back</a></div>
</form>
</div>
<script src="../../assets/js/vacancy-builder.js?v=3.1"></script>
<script>
(function(){
const sections=[...document.querySelectorAll('.form-section')];
sections.forEach(x=>x.querySelector('.form-section-title')?.addEventListener('click',()=>x.classList.toggle('is-collapsed')));
const container=document.getElementById('customSectionsContainer');
const initial=<?php echo json_encode($sections,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);?>;
const esc=v=>String(v??'').replace(/[&<>\"]/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;'}[ch]));
const js=v=>JSON.stringify(String(v??''));

function exec(editor,command,value=null){
    editor.focus();
    try{document.execCommand(command,false,value);}catch(e){}
}
function syncEditor(row){
    const editor=row.querySelector('.rich-editor');
    const source=row.querySelector('.rich-source');
    const hidden=row.querySelector('.rich-content');
    if(row.querySelector('.rich-editor-wrap').classList.contains('source-mode')) hidden.value=source.value;
    else hidden.value=editor.innerHTML;
}
function setSourceMode(row,on){
    const wrap=row.querySelector('.rich-editor-wrap');
    const editor=row.querySelector('.rich-editor');
    const source=row.querySelector('.rich-source');
    if(on){source.value=editor.innerHTML;wrap.classList.add('source-mode');}
    else{editor.innerHTML=source.value;wrap.classList.remove('source-mode');}
    row.querySelector('.source-toggle')?.classList.toggle('active',on);
    syncEditor(row);
}
function insertTable(row){
    const editor=row.querySelector('.rich-editor');
    const rows=Math.max(1,Math.min(20,parseInt(prompt('Number of rows:', '3'),10)||3));
    const cols=Math.max(1,Math.min(10,parseInt(prompt('Number of columns:', '2'),10)||2));
    const header=confirm('Make the first row a table heading?');
    let html='<table class="table table-bordered"><tbody>';
    for(let r=0;r<rows;r++){
        html+='<tr>';
        for(let c=0;c<cols;c++) html+=(r===0&&header?'<th>Heading</th>':'<td>Content</td>');
        html+='</tr>';
    }
    html+='</tbody></table><p></p>';
    exec(editor,'insertHTML',html);
    syncEditor(row);
}
function addSection(d={}){
    const row=document.createElement('div');
    row.className='custom-section-row';
    row.innerHTML=`
      <div class="custom-section-tools">
        <div><label>Heading</label><input class="form-control mb-2" name="custom_section_heading[]" value="${esc(d.heading||'')}"></div>
        <div><label>Display</label><select class="form-select" name="custom_section_type[]"><option value="bullet">Bullets</option><option value="numbered">Numbered</option><option value="text">Text</option></select></div>
        <div><label>Color</label><input type="color" class="form-control form-control-color" name="custom_section_color[]" value="${d.color||'#212529'}"></div>
        <div><label>Underline</label><select class="form-select" name="custom_section_underline[]"><option value="0">No</option><option value="1">Yes</option></select></div>
      </div>
      <div class="rich-editor-wrap mt-2">
        <div class="rich-toolbar">
          <button type="button" class="btn btn-outline-secondary" data-cmd="bold" title="Bold"><strong>B</strong></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="italic" title="Italic"><em>I</em></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="underline" title="Underline"><u>U</u></button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="formatBlock" data-value="<h3>" title="Heading">H</button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="insertUnorderedList" title="Bullets">• List</button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
          <button type="button" class="btn btn-outline-secondary" data-action="link" title="Insert link">🔗</button>
          <button type="button" class="btn btn-outline-secondary" data-action="table" title="Insert table">▦ Table</button>
          <button type="button" class="btn btn-outline-secondary" data-cmd="removeFormat" title="Clear formatting">Clear</button>
          <button type="button" class="btn btn-outline-dark source-toggle" data-action="source" title="Edit HTML source">HTML</button>
        </div>
        <div class="rich-editor" contenteditable="true" spellcheck="true"></div>
        <textarea class="rich-source" spellcheck="false"></textarea>
        <textarea class="rich-content" name="custom_section_content[]" hidden></textarea>
      </div>
      <button type="button" class="btn btn-outline-danger btn-sm mt-2 remove-custom-section">Delete</button>`;
    container.appendChild(row);
    row.querySelector('select[name="custom_section_type[]"]').value=d.type||'bullet';
    row.querySelector('select[name="custom_section_underline[]"]').value=d.underline?'1':'0';
    const editor=row.querySelector('.rich-editor');
    const source=row.querySelector('.rich-source');
    editor.innerHTML=String(d.content||'');
    source.value=editor.innerHTML;
    syncEditor(row);
}

container.addEventListener('click',e=>{
    const btn=e.target.closest('button');
    if(!btn) return;
    const row=btn.closest('.custom-section-row');
    if(!row) return;
    if(btn.dataset.cmd){exec(row.querySelector('.rich-editor'),btn.dataset.cmd,btn.dataset.value||null);syncEditor(row);return;}
    if(btn.dataset.action==='link'){
        const url=prompt('Enter URL:','https://');
        if(url) exec(row.querySelector('.rich-editor'),'createLink',url);
        syncEditor(row);return;
    }
    if(btn.dataset.action==='table'){insertTable(row);return;}
    if(btn.dataset.action==='source'){setSourceMode(row,!row.querySelector('.rich-editor-wrap').classList.contains('source-mode'));return;}
    if(btn.classList.contains('remove-custom-section')) row.remove();
});
container.addEventListener('input',e=>{const row=e.target.closest('.custom-section-row');if(row)syncEditor(row)});
container.addEventListener('keyup',e=>{const row=e.target.closest('.custom-section-row');if(row)syncEditor(row)});
container.addEventListener('change',e=>{const row=e.target.closest('.custom-section-row');if(row)syncEditor(row)});
document.getElementById('addCustomSection')?.addEventListener('click',()=>addSection());

document.getElementById('universalContentForm')?.addEventListener('submit',()=>{
    container.querySelectorAll('.custom-section-row').forEach(syncEditor);
});

initial.forEach(addSection);

document.getElementById('addCustomLink')?.addEventListener('click',()=>{
    const tr=document.createElement('tr');
    tr.innerHTML='<td><input class="form-control" name="custom_link_title[]"></td><td><input class="form-control" name="custom_link_text[]" value="Click Here"></td><td><input class="form-control" name="custom_link_url[]"></td><td><button type="button" class="btn btn-danger removeCustomLink">Delete</button></td>';
    document.querySelector('#customLinksTable tbody').appendChild(tr);
});
document.addEventListener('click',e=>{
    if(e.target.classList.contains('removeCustomLink')){
        const rows=document.querySelectorAll('#customLinksTable tbody tr');
        if(rows.length>1)e.target.closest('tr').remove();
    }
});
})();
</script>
<?php include '../includes/footer.php';?>
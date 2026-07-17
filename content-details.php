<?php
include 'includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$preview = isset($_GET['preview']) && $_GET['preview'] === '1';

$stmt = $conn->prepare("SELECT * FROM manual_contents WHERE id=? LIMIT 1");
$stmt->bind_param('i',$id);
$stmt->execute();
$result=$stmt->get_result();

if($result->num_rows===0){http_response_code(404);die('Content not found.');}
$content=$result->fetch_assoc();

$allowedTypes=['admit_card','result','syllabus','answer_key','admission','scholarship','scheme','important_link'];
if(!in_array($content['content_type']??'',$allowedTypes,true)){http_response_code(404);die('Content not found.');}
if(($content['publication_status']??'')!=='published'&&!$preview){http_response_code(404);die('Content not found.');}

$linkStmt=$conn->prepare("SELECT * FROM manual_content_links WHERE content_id=? ORDER BY sort_order,id");
$linkStmt->bind_param('i',$id);$linkStmt->execute();$links=$linkStmt->get_result()->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>
<div class="site-shell">
<?php include 'includes/navbar.php'; include 'includes/breaking-news.php'; ?>
<style>
.mc-details-wrap{padding:30px 0;background:#f5f5f5}.mc-card{background:#fff;border:1px solid #ddd;border-radius:5px;overflow:hidden}
.mc-title{background:#a0003d;color:#fff;padding:15px 20px;text-align:center}.mc-body{padding:20px}
.mc-section{margin-bottom:20px;border:1px solid #e0e0e0;border-radius:4px;overflow:hidden}.mc-section h3{margin:0;background:#f2a100;color:#111;padding:10px 14px;font-size:19px}
.mc-section-content{padding:15px;line-height:1.75}.mc-lines{margin:0;padding-left:22px}.mc-buttons{display:flex;flex-wrap:wrap;gap:10px}
.mc-buttons a{display:inline-block;padding:10px 15px;background:#a0003d;color:#fff;text-decoration:none;border-radius:4px;font-weight:700}
.mc-preview{background:#fff3cd;color:#664d03;padding:10px 15px;text-align:center;font-weight:700}.mc-featured{max-width:100%;height:auto;display:block;margin:0 auto 20px}
</style>
<section class="mc-details-wrap"><div class="container"><div class="mc-card">
<?php if($preview&&($content['publication_status']??'')!=='published'):?><div class="mc-preview">Draft preview — not publicly published.</div><?php endif;?>
<div class="mc-title"><h1 style="margin:0;font-size:28px;"><?php echo htmlspecialchars($content['title']);?></h1><?php if(!empty($content['department'])):?><div style="margin-top:6px;"><?php echo htmlspecialchars($content['department']);?></div><?php endif;?></div>
<div class="mc-body">
<?php if(!empty($content['featured_image'])):?><img class="mc-featured" src="uploads/images/manual-content/<?php echo rawurlencode($content['featured_image']);?>" alt="<?php echo htmlspecialchars($content['title']);?>"><?php endif;?>

<?php
function cdLines(string $text):void{$lines=array_values(array_filter(array_map('trim',preg_split('/\r\n|\r|\n/',trim($text))),fn($v)=>$v!==''));if(!$lines)return;echo'<ul class="mc-lines">';foreach($lines as $line)echo'<li>'.htmlspecialchars($line).'</li>';echo'</ul>';}
function cdSection(string $heading,string $content,bool $lines=true):void{if(trim($content)==='')return;echo'<div class="mc-section"><h3>'.htmlspecialchars($heading).'</h3><div class="mc-section-content">';$lines?cdLines($content):print(nl2br(htmlspecialchars($content)));echo'</div></div>';}
cdSection('Short Information',(string)($content['short_info']??''),false);
cdSection((string)($content['important_dates_heading']?:'Important Dates'),(string)($content['important_dates_content']??''));
cdSection((string)($content['application_fee_heading']?:'Application Fee'),(string)($content['application_fee']??''));
cdSection((string)($content['age_eligibility_heading']?:'Age Limit & Eligibility'),(string)($content['age_limit']??''));

$vacancyJson=trim((string)($content['vacancy_details']??''));$showVacancy=false;
if($vacancyJson!==''){$vd=json_decode($vacancyJson,true);if(is_array($vd)&&is_array($vd['rows']??null)){foreach($vd['rows'] as $vr){foreach(($vr['cells']??[]) as $vc){if(!empty($vc['hidden']))continue;if(trim((string)($vc['text']??''))!==''||trim((string)($vc['link']??''))!==''){$showVacancy=true;break 2;}}}}}
?>
<?php if($showVacancy):?><div class="mc-section"><h3><?php echo htmlspecialchars($content['vacancy_heading']?:'Vacancy Details');?></h3><div class="mc-section-content"><div id="publicVacancyTable" data-vacancy="<?php echo htmlspecialchars($vacancyJson,ENT_QUOTES);?>"></div></div></div><?php endif;?>

<?php $sections=json_decode((string)($content['custom_sections']??'[]'),true);if(is_array($sections)):foreach($sections as $section):if(empty($section['heading'])&&empty($section['content']))continue;?>
<div class="mc-section"><h3><?php echo htmlspecialchars($section['heading']??'Additional Information');?></h3><div class="mc-section-content" style="color:<?php echo htmlspecialchars($section['color']??'#212529');?>;<?php echo !empty($section['underline'])?'text-decoration:underline;':'';?>">
<?php $type=$section['type']??'bullet';if($type==='text')echo nl2br(htmlspecialchars($section['content']??''));else{$tag=$type==='numbered'?'ol':'ul';echo'<'.$tag.' class="mc-lines">';foreach(preg_split('/\r\n|\r|\n/',trim((string)($section['content']??''))) as $line){$line=trim($line);if($line!=='')echo'<li>'.htmlspecialchars($line).'</li>';}echo'</'.$tag.'>';}?>
</div></div>
<?php endforeach;endif;?>

<?php cdSection((string)($content['how_to_apply_heading']?:'How to Apply'),(string)($content['how_to_apply']??''));cdSection('Description',(string)($content['description']??''),false);?>

<?php
$isResult=($content['content_type']??'')==='result';
$hasButtons=!empty($content['download_link'])||!empty($content['result_link_2'])||!empty($content['result_link_3'])||!empty($content['apply_link'])||!empty($content['notification_link'])||!empty($content['notification_pdf'])||!empty($content['official_website'])||!empty($links);
?>
<?php if($hasButtons):?><div class="mc-section"><h3>Important Links</h3><div class="mc-section-content"><div class="mc-buttons">
<?php if(!empty($content['download_link'])):?><a href="<?php echo htmlspecialchars($content['download_link']);?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($isResult?'Result Server 1':($content['download_button_text']?:'Download Admit Card'));?></a><?php endif;?>
<?php if($isResult&&!empty($content['result_link_2'])):?><a href="<?php echo htmlspecialchars($content['result_link_2']);?>" target="_blank" rel="noopener">Result Server 2</a><?php endif;?>
<?php if($isResult&&!empty($content['result_link_3'])):?><a href="<?php echo htmlspecialchars($content['result_link_3']);?>" target="_blank" rel="noopener">Result Server 3</a><?php endif;?>
<?php if(!empty($content['apply_link'])):?><a href="<?php echo htmlspecialchars($content['apply_link']);?>" target="_blank" rel="noopener">Apply Online</a><?php endif;?>
<?php if(!empty($content['notification_link'])):?><a href="<?php echo htmlspecialchars($content['notification_link']);?>" target="_blank" rel="noopener">Download Notification</a><?php endif;?>
<?php if(!empty($content['notification_pdf'])):?><a href="uploads/pdf/<?php echo rawurlencode($content['notification_pdf']);?>" target="_blank">Notification PDF</a><?php endif;?>
<?php if(!empty($content['official_website'])):?><a href="<?php echo htmlspecialchars($content['official_website']);?>" target="_blank" rel="noopener">Official Website</a><?php endif;?>
<?php foreach($links as $link):?><a href="<?php echo htmlspecialchars($link['link_url']);?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($link['link_text']?:$link['link_title']);?></a><?php endforeach;?>
</div></div></div><?php endif;?>
</div></div></div></section>

<script>
(function(){const host=document.getElementById('publicVacancyTable');if(!host)return;let data;try{data=JSON.parse(host.dataset.vacancy||'')}catch(e){return}if(!data||!Array.isArray(data.rows))return;const table=document.createElement('table');table.className='table table-bordered table-responsive';const tbody=document.createElement('tbody');data.rows.forEach(row=>{const tr=document.createElement('tr');(row.cells||[]).forEach(cell=>{if(cell.hidden)return;const td=document.createElement(cell.type==='header'?'th':'td');td.rowSpan=cell.rowspan||1;td.colSpan=cell.colspan||1;td.style.textAlign=cell.align||'left';if(cell.bold)td.style.fontWeight='700';const text=String(cell.text||'');if(cell.link){const a=document.createElement('a');a.href=cell.link;a.target=cell.target||'_blank';a.textContent=text;td.appendChild(a)}else td.textContent=text;tr.appendChild(td)});tbody.appendChild(tr)});table.appendChild(tbody);host.appendChild(table)})();
</script>
<?php include 'includes/footer.php';?></div>
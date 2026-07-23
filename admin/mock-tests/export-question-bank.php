<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('Excel export requires the PHP Zip extension.');
}

$exam=trim($_GET['exam']??'');$subject=trim($_GET['subject']??'');$difficulty=trim($_GET['difficulty']??'');$search=trim($_GET['q']??'');
$where=['1=1'];$params=[];$types='';
if($exam!==''){$where[]='q.exam_tag=?';$params[]=$exam;$types.='s';}
if($subject!==''){$where[]='q.subject=?';$params[]=$subject;$types.='s';}
if(in_array($difficulty,['easy','medium','hard'],true)){$where[]='q.difficulty=?';$params[]=$difficulty;$types.='s';}
if($search!==''){$where[]='(q.question_en LIKE ? OR q.question_hi LIKE ? OR q.topic LIKE ?)';$like='%'.$search.'%';$params[]=$like;$params[]=$like;$params[]=$like;$types.='sss';}

$sql='SELECT q.* FROM mock_question_bank q WHERE '.implode(' AND ',$where).' ORDER BY q.id';
$s=$conn->prepare($sql);if($params)$s->bind_param($types,...$params);$s->execute();$questions=$s->get_result()->fetch_all(MYSQLI_ASSOC);

$headers=['ID','Exam Tag','Subject','Topic','Difficulty','Question English','Question Hindi','Option A English','Option A Hindi','Option B English','Option B Hindi','Option C English','Option C Hindi','Option D English','Option D Hindi','Correct Option','Explanation English','Explanation Hindi','Marks','Negative Marks'];
$rows=[];
foreach($questions as $q){
    $os=$conn->prepare('SELECT option_key,option_en,option_hi,is_correct FROM mock_question_bank_options WHERE question_id=? ORDER BY FIELD(option_key,\'A\',\'B\',\'C\',\'D\'),id');
    $os->bind_param('i',$q['id']);$os->execute();$opts=['A'=>['','','0'],'B'=>['','','0'],'C'=>['','','0'],'D'=>['','','0']];$correct='';
    foreach($os->get_result() as $o){$key=$o['option_key'];$opts[$key]=[$o['option_en'],$o['option_hi'],$o['is_correct']];if((int)$o['is_correct']===1)$correct=$key;}
    $rows[]=[(string)$q['id'],$q['exam_tag'],$q['subject'],$q['topic']??'',$q['difficulty'],$q['question_en'],$q['question_hi'],$opts['A'][0],$opts['A'][1],$opts['B'][0],$opts['B'][1],$opts['C'][0],$opts['C'][1],$opts['D'][0],$opts['D'][1],$correct,$q['explanation_en']??'',$q['explanation_hi']??'',(string)$q['marks'],(string)$q['negative_marks']];
}

function xlsxEsc(string $v):string{return htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');}
function colName(int $n):string{$s='';while($n>0){$n--; $s=chr(65+($n%26)).$s; $n=intdiv($n,26);}return $s;}

$sheetRows=[];$all=array_merge([$headers],$rows);
foreach($all as $ri=>$row){$cells=[];foreach(array_values($row) as $ci=>$value){$ref=colName($ci+1).($ri+1);$style=$ri===0?' s="1"':'';$cells[]='<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.xlsxEsc((string)$value).'</t></is></c>';}$sheetRows[]='<row r="'.($ri+1).'">'.implode('',$cells).'</row>';}
$lastRow=max(1,count($all));$lastCol=colName(count($headers));
$worksheet='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:'.$lastCol.$lastRow.'"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="5" width="16" customWidth="1"/><col min="6" max="18" width="35" customWidth="1"/><col min="19" max="20" width="14" customWidth="1"/></cols><sheetData>'.implode('',$sheetRows).'</sheetData><autoFilter ref="A1:'.$lastCol.$lastRow.'"/></worksheet>';

$tmp=tempnam(sys_get_temp_dir(),'nqbxlsx_');$zip=new ZipArchive();$zip->open($tmp,ZipArchive::OVERWRITE);
$zip->addFromString('[Content_Types].xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
$zip->addFromString('_rels/.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
$zip->addFromString('xl/workbook.xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Question Bank" sheetId="1" r:id="rId1"/></sheets></workbook>');
$zip->addFromString('xl/_rels/workbook.xml.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
$zip->addFromString('xl/styles.xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>');
$zip->addFromString('xl/worksheets/sheet1.xml',$worksheet);$zip->close();

$filename='naukari-notice-question-bank-'.date('Y-m-d-His').'.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');header('Content-Disposition: attachment; filename="'.$filename.'"');header('Content-Length: '.filesize($tmp));header('Cache-Control: no-store');readfile($tmp);unlink($tmp);exit;

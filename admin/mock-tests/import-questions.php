<?php
include '../../includes/auth.php';
include '../../includes/db.php';
$pageTitle='Import Questions';
$message='';
$messageType='danger';
$ready=($r=$conn->query("SHOW TABLES LIKE 'mock_question_bank'"))&&$r->num_rows>0;
if(!$ready){include '../includes/header.php';include '../includes/sidebar.php';echo '<div class="alert alert-warning">Import <code>migrations/20260723_create_mock_question_bank.sql</code> first.</div>';include '../includes/footer.php';exit;}

$expected=['exam_tag','subject','topic','difficulty','question_en','question_hi','option_a_en','option_a_hi','option_b_en','option_b_hi','option_c_en','option_c_hi','option_d_en','option_d_hi','correct_option','explanation_en','explanation_hi','marks','negative_marks'];

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_FILES['csv_file'])){
    $f=$_FILES['csv_file'];
    if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK){$message='Please select a valid CSV file.';}
    elseif(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='csv'){$message='Only CSV files are supported.';}
    else{
        $h=fopen($f['tmp_name'],'rb');
        $header=fgetcsv($h);
        $header=array_map(function($v){$v=(string)$v;$v=preg_replace('/^\xEF\xBB\xBF/','',$v);return strtolower(trim($v));},$header?:[]);
        if($header!==$expected){$message='CSV headings do not match the required bilingual template.';fclose($h);}else{
            $conn->begin_transaction();$count=0;$skipped=0;$line=1;
            try{
                $duplicate=$conn->prepare('SELECT id FROM mock_question_bank WHERE question_en=? AND question_hi=? LIMIT 1');
                $qs=$conn->prepare('INSERT INTO mock_question_bank(exam_tag,subject,topic,difficulty,question_en,question_hi,explanation_en,explanation_hi,marks,negative_marks) VALUES(?,?,?,?,?,?,?,?,?,?)');
                $os=$conn->prepare('INSERT INTO mock_question_bank_options(question_id,option_key,option_en,option_hi,is_correct) VALUES(?,?,?,?,?)');
                while(($row=fgetcsv($h))!==false){
                    $line++;
                    if(count($row)<19)throw new RuntimeException("Line {$line}: missing columns.");
                    $row=array_map('trim',array_slice($row,0,19));
                    if(implode('',$row)==='')continue;
                    [$exam,$subject,$topic,$difficulty,$qEn,$qHi,$aEn,$aHi,$bEn,$bHi,$cEn,$cHi,$dEn,$dHi,$correct,$eEn,$eHi,$marks,$negative]=$row;
                    if($exam===''||$subject===''||$qEn===''||$qHi==='')throw new RuntimeException("Line {$line}: exam, subject and both question languages are required.");
                    foreach([$aEn,$aHi,$bEn,$bHi,$cEn,$cHi,$dEn,$dHi] as $value){if($value==='')throw new RuntimeException("Line {$line}: all English and Hindi options are required.");}
                    $difficulty=in_array(strtolower($difficulty),['easy','medium','hard'],true)?strtolower($difficulty):'medium';
                    $correct=strtoupper($correct);
                    if(!in_array($correct,['A','B','C','D'],true))throw new RuntimeException("Line {$line}: correct_option must be A, B, C or D.");
                    $marks=(float)($marks!==''?$marks:1);
                    $negative=max(0,(float)($negative!==''?$negative:0.25));
                    $duplicate->bind_param('ss',$qEn,$qHi);$duplicate->execute();
                    if($duplicate->get_result()->num_rows){$skipped++;continue;}
                    $qs->bind_param('ssssssssdd',$exam,$subject,$topic,$difficulty,$qEn,$qHi,$eEn,$eHi,$marks,$negative);$qs->execute();
                    $qid=$conn->insert_id;
                    $options=['A'=>[$aEn,$aHi],'B'=>[$bEn,$bHi],'C'=>[$cEn,$cHi],'D'=>[$dEn,$dHi]];
                    foreach($options as $key=>$texts){$is=$key===$correct?1:0;$os->bind_param('isssi',$qid,$key,$texts[0],$texts[1],$is);$os->execute();}
                    $count++;
                }
                fclose($h);$conn->commit();
                $message="Successfully imported {$count} questions.".($skipped?" Skipped {$skipped} duplicate questions.":'');$messageType='success';
            }catch(Throwable $e){if(is_resource($h))fclose($h);$conn->rollback();$message='Import stopped: '.$e->getMessage();}
        }
    }
}
include '../includes/header.php';include '../includes/sidebar.php';
?>
<div class="container-fluid"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="mb-1">Import Question Bank</h2><p class="text-muted mb-0">Upload separate English and Hindi question fields in the approved CSV format.</p></div><a class="btn btn-outline-secondary" href="question-bank.php">Back</a></div><?php if($message):?><div class="alert alert-<?=$messageType?>"><?=htmlspecialchars($message)?></div><?php endif;?><div class="card"><div class="card-body"><a class="btn btn-outline-primary mb-3" href="question-bank-template.csv" download>Download Bilingual CSV Template</a><form method="post" enctype="multipart/form-data"><label class="form-label">CSV File</label><input class="form-control mb-3" type="file" name="csv_file" accept=".csv,text/csv" required><button class="btn btn-success">Import Questions</button></form><hr><p class="mb-1 fw-bold">Required headings</p><code><?=htmlspecialchars(implode(', ',$expected))?></code><p class="text-muted mt-2 mb-0">The importer accepts UTF-8 CSV files, removes a BOM automatically, validates all bilingual options, and skips exact duplicate questions.</p></div></div></div><?php include '../includes/footer.php'; ?>

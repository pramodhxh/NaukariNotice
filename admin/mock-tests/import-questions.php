<?php
include '../../includes/auth.php';
include '../../includes/db.php';
$pageTitle='Import Questions';$message='';$messageType='danger';
$ready=($r=$conn->query("SHOW TABLES LIKE 'mock_question_bank'"))&&$r->num_rows>0;
if(!$ready){include '../includes/header.php';include '../includes/sidebar.php';echo '<div class="alert alert-warning">Import <code>migrations/20260723_create_mock_question_bank.sql</code> first.</div>';include '../includes/footer.php';exit;}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_FILES['csv_file'])){
 $f=$_FILES['csv_file'];
 if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK){$message='Please select a valid CSV file.';}
 elseif(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='csv'){$message='Only CSV files are supported.';}
 else{
  $h=fopen($f['tmp_name'],'rb');$header=fgetcsv($h);$expected=['exam_tag','subject','topic','difficulty','question','option_a','option_b','option_c','option_d','correct_option','explanation','marks','negative_marks'];
  $header=array_map(fn($v)=>strtolower(trim((string)$v)),$header?:[]);
  if($header!==$expected){$message='CSV headings do not match the required template.';fclose($h);}else{
   $conn->begin_transaction();$count=0;$line=1;
   try{
    $qs=$conn->prepare('INSERT INTO mock_question_bank(exam_tag,subject,topic,difficulty,question_text,explanation,marks,negative_marks,status) VALUES(?,?,?,?,?,?,?,?,1)');
    $os=$conn->prepare('INSERT INTO mock_question_bank_options(question_id,option_text,is_correct,sort_order) VALUES(?,?,?,?)');
    while(($row=fgetcsv($h))!==false){$line++;if(count($row)<13)throw new RuntimeException("Line {$line}: missing columns.");$row=array_map('trim',$row);if(implode('',$row)==='')continue;
     [$exam,$subject,$topic,$difficulty,$question,$a,$b,$c,$d,$correct,$explanation,$marks,$negative]=$row;
     $difficulty=in_array(strtolower($difficulty),['easy','medium','hard'],true)?strtolower($difficulty):'medium';$correct=strtoupper($correct);if(!in_array($correct,['A','B','C','D'],true))throw new RuntimeException("Line {$line}: correct_option must be A, B, C or D.");if($question===''||$a===''||$b===''||$c===''||$d==='')throw new RuntimeException("Line {$line}: question and all four options are required.");
     $marks=(float)($marks!==''?$marks:1);$negative=max(0,(float)($negative!==''?$negative:0));$qs->bind_param('ssssssdd',$exam,$subject,$topic,$difficulty,$question,$explanation,$marks,$negative);$qs->execute();$qid=$conn->insert_id;$options=[$a,$b,$c,$d];$right=ord($correct)-65;foreach($options as $i=>$text){$is=$i===$right?1:0;$sort=$i+1;$os->bind_param('isii',$qid,$text,$is,$sort);$os->execute();}$count++;
    }
    fclose($h);$conn->commit();$message="Successfully imported {$count} questions.";$messageType='success';
   }catch(Throwable $e){if(is_resource($h))fclose($h);$conn->rollback();$message='Import stopped: '.$e->getMessage();}
  }
 }
}
include '../includes/header.php';include '../includes/sidebar.php';
?>
<div class="container-fluid"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="mb-1">Import Question Bank</h2><p class="text-muted mb-0">Upload bilingual questions in the approved CSV format.</p></div><a class="btn btn-outline-secondary" href="question-bank.php">Back</a></div><?php if($message):?><div class="alert alert-<?=$messageType?>"><?=htmlspecialchars($message)?></div><?php endif;?>
<div class="card"><div class="card-body"><a class="btn btn-outline-primary mb-3" href="question-bank-template.csv" download>Download CSV Template</a><form method="post" enctype="multipart/form-data"><label class="form-label">CSV File</label><input class="form-control mb-3" type="file" name="csv_file" accept=".csv,text/csv" required><button class="btn btn-success">Import Questions</button></form><hr><p class="mb-1 fw-bold">Required headings</p><code>exam_tag, subject, topic, difficulty, question, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks</code><p class="text-muted mt-2 mb-0">Keep English and Hindi together in each cell, for example: Computer / कंप्यूटर.</p></div></div></div>
<?php include '../includes/footer.php'; ?>
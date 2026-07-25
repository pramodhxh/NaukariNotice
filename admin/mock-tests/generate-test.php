<?php
include '../../includes/auth.php';
include '../../includes/db.php';
$pageTitle='Generate Public Mock Test';$message='';
$ready=($r=$conn->query("SHOW TABLES LIKE 'mock_question_bank'"))&&$r->num_rows>0;
if(!$ready){include '../includes/header.php';include '../includes/sidebar.php';echo '<div class="alert alert-warning">Import <code>migrations/20260723_create_mock_question_bank.sql</code> first.</div>';include '../includes/footer.php';exit;}
function genSlug(string $v):string{$v=strtolower(trim($v));$v=preg_replace('/[^a-z0-9]+/','-',$v);return trim($v,'-');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $title=trim($_POST['title']??'');$slug=genSlug($_POST['slug']??'');if($slug==='')$slug=genSlug($title);$exam=trim($_POST['exam_tag']??'');$subject=trim($_POST['subject']??'');$difficulty=trim($_POST['difficulty']??'');$limit=max(1,min(300,(int)($_POST['question_count']??20)));$duration=max(1,(int)($_POST['duration_minutes']??30));$status=($_POST['publication_status']??'draft')==='published'?'published':'draft';
 if($title===''||$slug===''){$message='Title is required.';}else{
  $where=['1=1'];$params=[];$types='';if($exam!==''){$where[]='q.exam_tag=?';$params[]=$exam;$types.='s';}if($subject!==''){$where[]='q.subject=?';$params[]=$subject;$types.='s';}if(in_array($difficulty,['easy','medium','hard'],true)){$where[]='q.difficulty=?';$params[]=$difficulty;$types.='s';}
  $sql='SELECT q.* FROM mock_question_bank q WHERE '.implode(' AND ',$where).' ORDER BY RAND() LIMIT '.$limit;$s=$conn->prepare($sql);if($params)$s->bind_param($types,...$params);$s->execute();$bankRows=$s->get_result()->fetch_all(MYSQLI_ASSOC);
  if(!$bankRows){$message='No matching questions found in the bank.';}elseif(count($bankRows)<$limit){$message='Only '.count($bankRows).' matching questions are available. Reduce the requested count.';}else{
   $conn->begin_transaction();try{
    $desc='Generated from the reusable bilingual question bank. / पुनः उपयोग योग्य द्विभाषी प्रश्न बैंक से तैयार किया गया।';
    $instructions='Answer all questions carefully. The test will auto-submit when time ends. / सभी प्रश्नों का सावधानीपूर्वक उत्तर दें। समय समाप्त होने पर परीक्षा स्वतः सबमिट हो जाएगी।';
    $language='English + Hindi';$marks=1.0;$negative=0.25;$pass=40.0;$category=0;$rq=1;$ro=1;$show=1;
    $ts=$conn->prepare("INSERT INTO mock_tests(category_id,title,slug,exam_name,description,instructions,duration_minutes,marks_per_correct,negative_marks,passing_percentage,language,randomize_questions,randomize_options,show_answers,publication_status,visibility,institute_id,access_code) VALUES(NULLIF(?,0),?,?,?,?,?,?,?,?,?,?,?,?,?,?,'public',NULL,NULL)");$ts->bind_param('isssssidddsiiis',$category,$title,$slug,$exam,$desc,$instructions,$duration,$marks,$negative,$pass,$language,$rq,$ro,$show,$status);$ts->execute();$testId=$conn->insert_id;
    $qs=$conn->prepare('INSERT INTO mock_test_questions(test_id,question_text,explanation,subject,topic,difficulty,marks,negative_marks,sort_order) VALUES(?,?,?,?,?,?,?,?,?)');
    $os=$conn->prepare('INSERT INTO mock_test_options(question_id,option_text,is_correct,sort_order) VALUES(?,?,?,?)');
    foreach($bankRows as $i=>$q){
      $order=$i+1;$qid=(int)$q['id'];$qMarks=(float)$q['marks'];$qNeg=(float)$q['negative_marks'];
      $question=trim($q['question_en'])."\n\n".trim($q['question_hi']);
      $explanation=trim((string)$q['explanation_en']);if(trim((string)$q['explanation_hi'])!=='')$explanation.="\n\n".trim($q['explanation_hi']);
      $qs->bind_param('isssssddi',$testId,$question,$explanation,$q['subject'],$q['topic'],$q['difficulty'],$qMarks,$qNeg,$order);$qs->execute();$newQid=$conn->insert_id;
      $op=$conn->prepare('SELECT option_key,option_en,option_hi,is_correct FROM mock_question_bank_options WHERE question_id=? ORDER BY FIELD(option_key,"A","B","C","D"),id');$op->bind_param('i',$qid);$op->execute();$opts=$op->get_result();$sort=0;
      while($o=$opts->fetch_assoc()){$sort++;$text=trim($o['option_en']).' / '.trim($o['option_hi']);$is=(int)$o['is_correct'];$os->bind_param('isii',$newQid,$text,$is,$sort);$os->execute();}
    }
    $conn->commit();header('Location: '.rtrim(SITE_URL,'/').'/admin/mock-tests/edit-test.php?id='.$testId);exit;
   }catch(Throwable $e){$conn->rollback();$message='Could not generate public test: '.$e->getMessage();}
  }
 }
}
$exams=$conn->query("SELECT DISTINCT exam_tag FROM mock_question_bank WHERE exam_tag<>'' ORDER BY exam_tag");$subjects=$conn->query("SELECT DISTINCT subject FROM mock_question_bank WHERE subject<>'' ORDER BY subject");
include '../includes/header.php';include '../includes/sidebar.php';
?>
<div class="container-fluid"><div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="mb-1">Generate Public Mock Test</h2><p class="text-muted mb-0">Creates a NaukariNotice public test only. It cannot be linked to an institute or access code.</p></div><a class="btn btn-outline-secondary" href="<?=SITE_URL?>/admin/public-mock-tests-v2.php">Public Tests</a></div><?php if($message):?><div class="alert alert-danger"><?=htmlspecialchars($message)?></div><?php endif;?><form method="post"><div class="card"><div class="card-body"><div class="row g-3"><div class="col-md-8"><label class="form-label">Test Title *</label><input class="form-control" name="title" required></div><div class="col-md-4"><label class="form-label">Slug</label><input class="form-control" name="slug" placeholder="auto-from-title"></div><div class="col-md-4"><label class="form-label">Exam Tag</label><select class="form-select" name="exam_tag"><option value="">Any Exam</option><?php while($x=$exams->fetch_assoc()):?><option><?=htmlspecialchars($x['exam_tag'])?></option><?php endwhile;?></select></div><div class="col-md-4"><label class="form-label">Subject</label><select class="form-select" name="subject"><option value="">Any Subject</option><?php while($x=$subjects->fetch_assoc()):?><option><?=htmlspecialchars($x['subject'])?></option><?php endwhile;?></select></div><div class="col-md-4"><label class="form-label">Difficulty</label><select class="form-select" name="difficulty"><option value="">Mixed</option><option value="easy">Easy</option><option value="medium">Medium</option><option value="hard">Hard</option></select></div><div class="col-md-4"><label class="form-label">Number of Questions</label><input class="form-control" type="number" min="1" max="300" name="question_count" value="20"></div><div class="col-md-4"><label class="form-label">Duration (minutes)</label><input class="form-control" type="number" min="1" name="duration_minutes" value="30"></div><div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="publication_status"><option value="draft">Draft</option><option value="published">Published</option></select></div></div></div><div class="card-footer"><button class="btn btn-success btn-lg">Generate Public Mock Test</button></div></div></form></div><?php include '../includes/footer.php'; ?>
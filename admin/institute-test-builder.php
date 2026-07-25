<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Institute Mock Test Builder';
function itbH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function itbSlug(string $value): string { $value=strtolower(trim($value)); $value=preg_replace('/[^a-z0-9]+/','-',$value); return trim((string)$value,'-'); }

$instituteId = max(0, (int)($_GET['institute_id'] ?? $_POST['institute_id'] ?? 0));
$testId = max(0, (int)($_GET['id'] ?? $_POST['test_id'] ?? 0));
$message = '';
$messageType = 'danger';

$institute = null;
if ($instituteId > 0) {
    $stmt=$conn->prepare('SELECT * FROM mock_test_institutes WHERE id=? LIMIT 1');
    $stmt->bind_param('i',$instituteId); $stmt->execute();
    $institute=$stmt->get_result()->fetch_assoc() ?: null;
}
if (!$institute) {
    include 'includes/header.php'; include 'includes/sidebar.php';
    echo '<div class="alert alert-warning">Select a valid institute from the Online Examination System.</div>';
    echo '<a class="btn btn-primary" href="'.itbH(SITE_URL).'/admin/institution-mock-tests.php">Back to Institutes</a>';
    include 'includes/footer.php'; exit;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title=trim((string)($_POST['title']??''));
    $slug=itbSlug(trim((string)($_POST['slug']??'')) ?: $title);
    $exam=trim((string)($_POST['exam_name']??''));
    $description=trim((string)($_POST['description']??''));
    $instructions=trim((string)($_POST['instructions']??''));
    $duration=max(1,(int)($_POST['duration_minutes']??30));
    $marks=(float)($_POST['marks_per_correct']??1);
    $negative=max(0,(float)($_POST['negative_marks']??0));
    $passing=max(0,min(100,(float)($_POST['passing_percentage']??40)));
    $language=trim((string)($_POST['language']??'English')) ?: 'English';
    $status=(($_POST['publication_status']??'draft')==='published')?'published':'draft';
    $maximumAttempts=max(1,(int)($_POST['maximum_attempts']??1));
    $accessCode=trim((string)($_POST['access_code']??''));
    $randomQuestions=isset($_POST['randomize_questions'])?1:0;
    $randomOptions=isset($_POST['randomize_options'])?1:0;
    $showAnswers=isset($_POST['show_answers'])?1:0;

    if ($title==='' || $slug==='') $message='Test title is required.';
    else {
        $conn->begin_transaction();
        try {
            $existingHash=null;
            if ($testId>0) {
                $check=$conn->prepare('SELECT access_code_hash FROM mock_tests WHERE id=? AND institute_id=? LIMIT 1');
                $check->bind_param('ii',$testId,$instituteId); $check->execute();
                $row=$check->get_result()->fetch_assoc();
                if (!$row) throw new RuntimeException('This test does not belong to the selected institute.');
                $existingHash=$row['access_code_hash']??null;
            }
            $accessHash=$accessCode!=='' ? password_hash($accessCode,PASSWORD_DEFAULT) : $existingHash;
            if ($testId>0) {
                $stmt=$conn->prepare("UPDATE mock_tests SET institute_id=?,title=?,slug=?,exam_name=?,description=?,instructions=?,duration_minutes=?,marks_per_correct=?,negative_marks=?,passing_percentage=?,language=?,randomize_questions=?,randomize_options=?,show_answers=?,publication_status=?,visibility='private',access_code_hash=?,registration_required=1,restrict_to_enrolled_students=1,maximum_attempts=?,result_release_mode='immediate',allow_marksheet_download=1,show_rank=1 WHERE id=?");
                $stmt->bind_param('isssssidddsiiissii',$instituteId,$title,$slug,$exam,$description,$instructions,$duration,$marks,$negative,$passing,$language,$randomQuestions,$randomOptions,$showAnswers,$status,$accessHash,$maximumAttempts,$testId);
                $stmt->execute();
                $conn->query('DELETE FROM mock_test_questions WHERE test_id='.(int)$testId);
            } else {
                $stmt=$conn->prepare("INSERT INTO mock_tests(institute_id,title,slug,exam_name,description,instructions,duration_minutes,marks_per_correct,negative_marks,passing_percentage,language,randomize_questions,randomize_options,show_answers,publication_status,visibility,access_code_hash,registration_required,restrict_to_enrolled_students,maximum_attempts,result_release_mode,allow_marksheet_download,show_rank) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'private',?,1,1,?,'immediate',1,1)");
                $stmt->bind_param('isssssidddsiiissi',$instituteId,$title,$slug,$exam,$description,$instructions,$duration,$marks,$negative,$passing,$language,$randomQuestions,$randomOptions,$showAnswers,$status,$accessHash,$maximumAttempts);
                $stmt->execute(); $testId=(int)$conn->insert_id;
            }

            $texts=$_POST['question_text']??[]; $explanations=$_POST['explanation']??[]; $difficulties=$_POST['difficulty']??[]; $options=$_POST['options']??[]; $correct=$_POST['correct_option']??[];
            $questionStmt=$conn->prepare('INSERT INTO mock_test_questions(test_id,question_text,explanation,difficulty,sort_order) VALUES(?,?,?,?,?)');
            $optionStmt=$conn->prepare('INSERT INTO mock_test_options(question_id,option_text,is_correct,sort_order) VALUES(?,?,?,?)');
            $savedQuestions=0;
            foreach($texts as $index=>$questionText){
                $questionText=trim((string)$questionText); if($questionText==='') continue;
                $rowOptions=$options[$index]??[]; $nonEmpty=array_filter(array_map('trim',$rowOptions),fn($v)=>$v!=='');
                if(count($nonEmpty)<2) throw new RuntimeException('Every question must contain at least two options.');
                $right=(int)($correct[$index]??0); if(!isset($rowOptions[$right]) || trim((string)$rowOptions[$right])==='') throw new RuntimeException('Select a valid correct answer for every question.');
                $explanation=trim((string)($explanations[$index]??''));
                $difficulty=in_array(($difficulties[$index]??'medium'),['easy','medium','hard'],true)?$difficulties[$index]:'medium';
                $sort=$savedQuestions+1;
                $questionStmt->bind_param('isssi',$testId,$questionText,$explanation,$difficulty,$sort); $questionStmt->execute();
                $questionId=(int)$conn->insert_id;
                foreach($rowOptions as $optionIndex=>$optionText){
                    $optionText=trim((string)$optionText); if($optionText==='') continue;
                    $isCorrect=$optionIndex===$right?1:0; $optionSort=$optionIndex+1;
                    $optionStmt->bind_param('isii',$questionId,$optionText,$isCorrect,$optionSort); $optionStmt->execute();
                }
                $savedQuestions++;
            }
            if($status==='published' && $savedQuestions<1) throw new RuntimeException('Add at least one complete question before publishing.');
            $conn->commit();
            header('Location: '.rtrim(SITE_URL,'/').'/admin/institution-mock-tests.php?saved_test=1'); exit;
        } catch(Throwable $e) {
            $conn->rollback(); $message='Could not save test: '.$e->getMessage();
        }
    }
}

$test=['title'=>'','slug'=>'','exam_name'=>'','description'=>'','instructions'=>'','duration_minutes'=>30,'marks_per_correct'=>1,'negative_marks'=>0,'passing_percentage'=>40,'language'=>'English','randomize_questions'=>0,'randomize_options'=>0,'show_answers'=>1,'publication_status'=>'draft','maximum_attempts'=>1];
$questions=[];
if($testId>0){
    $stmt=$conn->prepare('SELECT * FROM mock_tests WHERE id=? AND institute_id=? LIMIT 1'); $stmt->bind_param('ii',$testId,$instituteId); $stmt->execute();
    $found=$stmt->get_result()->fetch_assoc(); if($found){$test=array_merge($test,$found); $pageTitle='Edit Institute Mock Test';
        $result=$conn->query('SELECT * FROM mock_test_questions WHERE test_id='.(int)$testId.' ORDER BY sort_order,id');
        while($q=$result->fetch_assoc()){ $opts=$conn->query('SELECT * FROM mock_test_options WHERE question_id='.(int)$q['id'].' ORDER BY sort_order,id'); $q['options']=$opts->fetch_all(MYSQLI_ASSOC); $questions[]=$q; }
    }
}

include 'includes/header.php'; include 'includes/sidebar.php';
?>
<div class="container-fluid">
<div class="d-flex justify-content-between align-items-start gap-3 mb-3"><div><div class="text-primary fw-semibold"><i class="bi bi-building me-1"></i><?=itbH($institute['name'])?></div><h2 class="mb-1"><?=itbH($pageTitle)?></h2><p class="text-muted mb-0">Test details, questions, correct answers and explanations are managed on this one page.</p></div><a class="btn btn-outline-secondary" href="<?=itbH(SITE_URL)?>/admin/institution-mock-tests.php"><i class="bi bi-arrow-left"></i> Back to Institute</a></div>
<?php if($message!==''):?><div class="alert alert-<?=itbH($messageType)?>"><?=itbH($message)?></div><?php endif;?>
<form method="post" id="instituteTestForm"><input type="hidden" name="institute_id" value="<?=$instituteId?>"><input type="hidden" name="test_id" value="<?=$testId?>">
<div class="card mb-3"><div class="card-header fw-semibold">1. Test Details</div><div class="card-body"><div class="row g-3">
<div class="col-md-8"><label class="form-label">Test Title *</label><input class="form-control" id="testTitle" name="title" required value="<?=itbH($test['title'])?>"></div><div class="col-md-4"><label class="form-label">URL Slug</label><input class="form-control" id="testSlug" name="slug" value="<?=itbH($test['slug'])?>"></div>
<div class="col-md-4"><label class="form-label">Subject / Paper Name</label><input class="form-control" name="exam_name" value="<?=itbH($test['exam_name'])?>"></div><div class="col-md-4"><label class="form-label">Language</label><input class="form-control" name="language" value="<?=itbH($test['language'])?>"></div><div class="col-md-4"><label class="form-label">Access Code <span class="text-muted">(optional)</span></label><input class="form-control" name="access_code" placeholder="Leave blank to keep existing/no code"></div>
<div class="col-md-6"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"><?=itbH($test['description'])?></textarea></div><div class="col-md-6"><label class="form-label">Student Instructions</label><textarea class="form-control" name="instructions" rows="3"><?=itbH($test['instructions'])?></textarea></div>
<div class="col-md-2"><label class="form-label">Duration</label><input class="form-control" type="number" min="1" name="duration_minutes" value="<?=(int)$test['duration_minutes']?>"></div><div class="col-md-2"><label class="form-label">Marks / Correct</label><input class="form-control" type="number" step="0.01" name="marks_per_correct" value="<?=itbH($test['marks_per_correct'])?>"></div><div class="col-md-2"><label class="form-label">Negative Marks</label><input class="form-control" type="number" min="0" step="0.01" name="negative_marks" value="<?=itbH($test['negative_marks'])?>"></div><div class="col-md-2"><label class="form-label">Passing %</label><input class="form-control" type="number" min="0" max="100" name="passing_percentage" value="<?=itbH($test['passing_percentage'])?>"></div><div class="col-md-2"><label class="form-label">Attempts</label><input class="form-control" type="number" min="1" name="maximum_attempts" value="<?=(int)$test['maximum_attempts']?>"></div><div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="publication_status"><option value="draft" <?=$test['publication_status']==='draft'?'selected':''?>>Draft</option><option value="published" <?=$test['publication_status']==='published'?'selected':''?>>Published</option></select></div>
<div class="col-12 d-flex gap-4 flex-wrap"><label><input type="checkbox" name="randomize_questions" <?=$test['randomize_questions']?'checked':''?>> Randomise questions</label><label><input type="checkbox" name="randomize_options" <?=$test['randomize_options']?'checked':''?>> Randomise options</label><label><input type="checkbox" name="show_answers" <?=$test['show_answers']?'checked':''?>> Show answers and explanations after submission</label></div>
</div></div></div>
<div class="d-flex justify-content-between align-items-center mb-2"><div><h3 class="h5 mb-0">2. Questions, Answers & Explanations</h3><small class="text-muted">Choose the correct option using the radio button.</small></div><button class="btn btn-primary" type="button" id="addQuestion"><i class="bi bi-plus-lg"></i> Add Question</button></div>
<div id="questionBuilder"></div>
<div class="sticky-bottom bg-white border-top py-3 mt-3 d-flex gap-2"><button class="btn btn-success btn-lg" type="submit"><i class="bi bi-save"></i> Save Mock Test</button><a class="btn btn-outline-secondary" href="<?=itbH(SITE_URL)?>/admin/institution-mock-tests.php">Cancel</a></div>
</form></div>
<script>
(()=>{const existing=<?=json_encode($questions,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP)?>,wrap=document.getElementById('questionBuilder'),title=document.getElementById('testTitle'),slug=document.getElementById('testSlug');let count=0,slugEdited=slug.value.trim()!=='';const esc=v=>String(v).replace(/[&<>"]/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[m]));const slugify=v=>String(v).toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
function addQuestion(q={}){const i=count++,options=q.options||[{option_text:''},{option_text:''},{option_text:''},{option_text:''}],correct=Math.max(0,options.findIndex(o=>Number(o.is_correct)===1)),card=document.createElement('div');card.className='card mb-3';card.innerHTML=`<div class="card-header d-flex justify-content-between"><strong>Question ${i+1}</strong><button type="button" class="btn btn-sm btn-outline-danger remove-question">Remove</button></div><div class="card-body"><label class="form-label">Question *</label><textarea class="form-control mb-3" name="question_text[${i}]" rows="3" required>${esc(q.question_text||'')}</textarea><div class="row g-2">${[0,1,2,3].map(j=>`<div class="col-md-6"><div class="input-group"><span class="input-group-text"><input type="radio" name="correct_option[${i}]" value="${j}" ${j===correct?'checked':''} aria-label="Correct option"></span><input class="form-control" name="options[${i}][]" value="${esc(options[j]?.option_text||'')}" placeholder="Option ${String.fromCharCode(65+j)}" required></div></div>`).join('')}</div><div class="row g-2 mt-2"><div class="col-md-4"><label class="form-label">Difficulty</label><select class="form-select" name="difficulty[${i}]"><option value="easy" ${q.difficulty==='easy'?'selected':''}>Easy</option><option value="medium" ${!q.difficulty||q.difficulty==='medium'?'selected':''}>Medium</option><option value="hard" ${q.difficulty==='hard'?'selected':''}>Hard</option></select></div><div class="col-md-8"><label class="form-label">Explanation</label><textarea class="form-control" name="explanation[${i}]" rows="2" placeholder="Explain why the selected answer is correct">${esc(q.explanation||'')}</textarea></div></div></div>`;card.querySelector('.remove-question').onclick=()=>card.remove();wrap.appendChild(card);card.scrollIntoView({behavior:'smooth',block:'center'});}
title.addEventListener('input',()=>{if(!slugEdited||slug.value.trim()==='')slug.value=slugify(title.value)});slug.addEventListener('input',()=>slugEdited=slug.value.trim()!=='');document.getElementById('addQuestion').onclick=()=>addQuestion();if(existing.length)existing.forEach(addQuestion);else addQuestion();})();
</script>
<?php include 'includes/footer.php'; ?>

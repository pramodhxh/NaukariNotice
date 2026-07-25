<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

function mtH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = $conn->prepare("SELECT t.*, c.name AS category_name, i.name AS institute_name, i.code AS institute_code, i.logo_path AS institute_logo FROM mock_tests t LEFT JOIN mock_test_categories c ON c.id=t.category_id LEFT JOIN mock_test_institutes i ON i.id=t.institute_id WHERE t.slug=? AND t.publication_status='published' LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$test = $stmt->get_result()->fetch_assoc();
if (!$test) { http_response_code(404); $pageTitle='Mock Test Not Found'; include 'includes/header.php'; include 'includes/navbar.php'; echo '<main class="container py-5"><div class="alert alert-warning">Mock test not found or not published.</div></main>'; include 'includes/footer.php'; exit; }

$privateSessionKey = 'private_mock_test_' . (int)$test['id'];
$student = $_SESSION[$privateSessionKey] ?? null;
$loginError = '';

if (($test['visibility'] ?? 'public') === 'private' && !$student && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_login'])) {
    $name = trim((string)($_POST['student_name'] ?? ''));
    $roll = trim((string)($_POST['roll_number'] ?? ''));
    $email = trim((string)($_POST['student_email'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string)($_POST['student_mobile'] ?? ''));
    $instituteCode = strtoupper(trim((string)($_POST['institute_code'] ?? '')));
    $accessCode = (string)($_POST['access_code'] ?? '');

    if ($name === '' || $roll === '' || $email === '' || strlen($mobile) !== 10) {
        $loginError = 'Enter name, roll number, valid email and 10-digit mobile number.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginError = 'Enter a valid email address.';
    } elseif ($instituteCode !== strtoupper((string)($test['institute_code'] ?? ''))) {
        $loginError = 'Institute code is incorrect.';
    } elseif (!empty($test['access_code_hash']) && !password_verify($accessCode, $test['access_code_hash'])) {
        $loginError = 'Test access code is incorrect.';
    } else {
        $studentId = 0;
        if ((int)$test['restrict_to_enrolled_students'] === 1) {
            $s = $conn->prepare("SELECT s.id,s.full_name,s.email,s.mobile,e.allowed_attempts FROM mock_test_students s JOIN mock_test_student_enrolments e ON e.student_id=s.id AND e.test_id=? AND e.status=1 WHERE s.institute_id=? AND s.roll_number=? AND s.status=1 LIMIT 1");
            $s->bind_param('iis', $test['id'], $test['institute_id'], $roll);
            $s->execute();
            $registered = $s->get_result()->fetch_assoc();
            if (!$registered) {
                $loginError = 'This roll number is not enrolled for the selected test.';
            } else {
                $studentId = (int)$registered['id'];
                $count = $conn->prepare("SELECT COUNT(*) total FROM mock_test_attempts WHERE test_id=? AND student_id=? AND status='submitted'");
                $count->bind_param('ii', $test['id'], $studentId);
                $count->execute();
                $attemptCount = (int)$count->get_result()->fetch_assoc()['total'];
                $allowed = min(max(1, (int)$test['maximum_attempts']), max(1, (int)$registered['allowed_attempts']));
                if ($attemptCount >= $allowed) $loginError = 'Your permitted number of attempts has already been used.';
            }
        } else {
            $s = $conn->prepare("INSERT INTO mock_test_students(institute_id,full_name,roll_number,email,mobile) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),email=VALUES(email),mobile=VALUES(mobile),id=LAST_INSERT_ID(id)");
            $s->bind_param('issss', $test['institute_id'], $name, $roll, $email, $mobile);
            $s->execute();
            $studentId = (int)$conn->insert_id;
        }

        if ($loginError === '') {
            $student = ['id'=>$studentId,'name'=>$name,'roll'=>$roll,'email'=>$email,'mobile'=>$mobile];
            $_SESSION[$privateSessionKey] = $student;
            session_regenerate_id(true);
            header('Location: ' . rtrim(SITE_URL, '/') . '/mock-test/' . rawurlencode($slug));
            exit;
        }
    }
}

$pageTitle=$test['title'].' - Mock Test';
$metaDescription='Take '.$test['title'].' online mock test with timer and result.';
$canonicalUrl=rtrim(SITE_URL,'/').'/mock-test/'.$test['slug'];

if (($test['visibility'] ?? 'public') === 'private' && !$student) {
    include 'includes/header.php'; include 'includes/navbar.php'; ?>
    <main class="container py-5" style="max-width:760px"><div class="card shadow-sm"><div class="card-body p-4 p-md-5">
    <div class="text-center mb-4"><h1 class="h3 mb-2"><?=mtH($test['institute_name'] ?: 'Private Institute Test')?></h1><h2 class="h5 text-primary"><?=mtH($test['title'])?></h2><p class="text-muted mb-0">Enter your registered details to begin.</p></div>
    <?php if($loginError):?><div class="alert alert-danger"><?=mtH($loginError)?></div><?php endif;?>
    <form method="post"><input type="hidden" name="student_login" value="1"><div class="row g-3"><div class="col-md-6"><label class="form-label">Full name</label><input name="student_name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Roll number</label><input name="roll_number" class="form-control" required></div><div class="col-md-6"><label class="form-label">Email</label><input type="email" name="student_email" class="form-control" required></div><div class="col-md-6"><label class="form-label">Mobile number</label><input name="student_mobile" inputmode="numeric" maxlength="10" class="form-control" required></div><div class="col-md-6"><label class="form-label">Institute code</label><input name="institute_code" class="form-control text-uppercase" required></div><div class="col-md-6"><label class="form-label">Test access code</label><input type="password" name="access_code" class="form-control" <?=!empty($test['access_code_hash'])?'required':''?>></div></div><button class="btn btn-primary w-100 mt-4">Verify and Start Test</button></form>
    </div></div></main><?php include 'includes/footer.php'; exit;
}

$qStmt = $conn->prepare("SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY sort_order,id");
$qStmt->bind_param('i', $test['id']); $qStmt->execute(); $questions=[];
while($q=$qStmt->get_result()->fetch_assoc()){
    $oStmt=$conn->prepare("SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY sort_order,id");
    $oStmt->bind_param('i',$q['id']); $oStmt->execute(); $q['options']=$oStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if ((int)$test['randomize_options']===1) shuffle($q['options']); $questions[]=$q;
}
if ((int)$test['randomize_questions']===1) shuffle($questions);

$resultData=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['submit_test']) && $questions) {
    $answers=$_POST['answer'] ?? []; $timeTaken=max(0,(int)($_POST['time_taken'] ?? 0));
    $correct=0;$incorrect=0;$unanswered=0;$score=0.0;$review=[];$maxMarks=0.0;
    foreach($questions as $q){
        $selected=isset($answers[$q['id']])?(int)$answers[$q['id']]:0; $correctOption=null;$selectedOption=null;
        foreach($q['options'] as $o){if((int)$o['is_correct']===1)$correctOption=$o;if((int)$o['id']===$selected)$selectedOption=$o;}
        $qMarks=$q['marks']!==null?(float)$q['marks']:(float)$test['marks_per_correct']; $qNegative=$q['negative_marks']!==null?(float)$q['negative_marks']:(float)$test['negative_marks']; $maxMarks+=$qMarks;
        $isCorrect=$selected>0 && $correctOption && $selected===(int)$correctOption['id']; $awarded=0.0;
        if($selected===0){$unanswered++;}elseif($isCorrect){$correct++;$awarded=$qMarks;$score+=$qMarks;}else{$incorrect++;$awarded=-$qNegative;$score-=$qNegative;}
        $review[]=['question'=>$q,'selected'=>$selectedOption,'correct'=>$correctOption,'is_correct'=>$isCorrect,'awarded'=>$awarded];
    }
    $percentage=$maxMarks>0?max(0,($score/$maxMarks)*100):0; $token=bin2hex(random_bytes(24)); $total=count($questions);
    $studentId=$student ? (int)$student['id'] : null; $studentName=$student['name'] ?? null; $roll=$student['roll'] ?? null; $email=$student['email'] ?? null; $mobile=$student['mobile'] ?? null; $ip=$_SERVER['REMOTE_ADDR'] ?? null; $ua=substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''),0,255);
    $aStmt=$conn->prepare("INSERT INTO mock_test_attempts(test_id,student_id,student_name,roll_number,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)");
    $aStmt->bind_param('iisssssiiiiddii ss',$test['id'],$studentId,$studentName,$roll,$email,$mobile,$token,$total,$correct,$incorrect,$unanswered,$score,$percentage,$timeTaken,$timeTaken,$ip,$ua);
    // mysqli does not accept spaces in bind types; bind again with a clean signature.
    $aStmt->bind_param('iisssssiiiiddiiss',$test['id'],$studentId,$studentName,$roll,$email,$mobile,$token,$total,$correct,$incorrect,$unanswered,$score,$percentage,$timeTaken,$timeTaken,$ip,$ua);
    $aStmt->execute(); $attemptId=$conn->insert_id;
    $ansStmt=$conn->prepare("INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded,answered_at) VALUES(?,?,?,?,?,NOW())");
    foreach($review as $r){$qid=(int)$r['question']['id'];$sid=$r['selected']?(int)$r['selected']['id']:null;$ok=$r['is_correct']?1:0;$award=(float)$r['awarded'];$ansStmt->bind_param('iiiid',$attemptId,$qid,$sid,$ok,$award);$ansStmt->execute();}
    $resultData=['attempt_id'=>$attemptId,'token'=>$token,'correct'=>$correct,'incorrect'=>$incorrect,'unanswered'=>$unanswered,'score'=>$score,'max'=>$maxMarks,'percentage'=>$percentage,'time'=>$timeTaken,'review'=>$review];
    if ($student) unset($_SESSION[$privateSessionKey]);
}

include 'includes/header.php'; include 'includes/navbar.php'; ?>
<link rel="stylesheet" href="<?=mtH(assetUrl('css/mock-tests.css'))?>"><main class="mt-page"><div class="container">
<?php if ($resultData): ?>
<section class="mt-result" id="marksheet"><div class="text-center border-bottom pb-3 mb-3"><h1 class="h3 mb-1"><?=mtH($test['institute_name'] ?: 'Naukari Notice')?></h1><div class="h5 text-primary"><?=mtH($test['title'])?></div><?php if($student):?><div><?=mtH($student['name'])?> · Roll No. <?=mtH($student['roll'])?></div><?php endif;?></div>
<div class="mt-score-grid"><div class="mt-score"><strong><?=number_format($resultData['score'],2)?></strong>Score / <?=number_format($resultData['max'],2)?></div><div class="mt-score"><strong><?=$resultData['correct']?></strong>Correct</div><div class="mt-score"><strong><?=$resultData['incorrect']?></strong>Incorrect</div><div class="mt-score"><strong><?=$resultData['unanswered']?></strong>Unanswered</div><div class="mt-score"><strong><?=number_format($resultData['percentage'],1)?>%</strong><?=$resultData['percentage'] >= (float)$test['passing_percentage']?'Passed':'Needs Practice'?></div></div>
<div class="d-flex gap-2 mb-4"><button class="btn btn-primary" onclick="window.print()">Download / Print Marksheet</button><a class="btn btn-outline-secondary" href="<?=mtH(SITE_URL.'/mock-tests')?>">All Mock Tests</a></div>
<?php foreach($resultData['review'] as $i=>$r): ?><div class="mt-review-item"><strong>Q<?=$i+1?>. <?=mtH($r['question']['question_text'])?></strong><div class="mt-2 <?=$r['is_correct']?'mt-correct':'mt-wrong'?>">Chosen answer: <?=mtH($r['selected']['option_text'] ?? 'Not answered')?></div><div class="mt-correct">Right answer: <?=mtH($r['correct']['option_text'] ?? 'Not configured')?></div><div>Marks awarded: <?=number_format($r['awarded'],2)?></div><?php if(!empty($r['question']['explanation'])):?><div class="mt-explanation"><strong>Explanation:</strong> <?=nl2br(mtH($r['question']['explanation']))?></div><?php endif;?></div><?php endforeach;?></section>
<style>@media print{header,nav,footer,.btn,.mt-page~*{display:none!important}.mt-page{padding:0!important}.container{max-width:none!important}.mt-review-item{break-inside:avoid}}</style>
<?php elseif (!$questions): ?><div class="alert alert-warning">This test has no questions yet.</div>
<?php else: ?><form method="post" id="mockTestForm"><input type="hidden" name="submit_test" value="1"><div class="mt-runner"><section class="mt-main"><div class="mt-head"><div><span class="badge bg-primary"><?=mtH($test['category_name'] ?: 'Mock Test')?></span><h1 class="h4 mt-1 mb-0"><?=mtH($test['title'])?></h1><?php if($student):?><div class="text-muted"><?=mtH($student['name'])?> · <?=mtH($student['roll'])?></div><?php endif;?></div><div class="mt-timer" id="mtTimer" data-seconds="<?=(int)$test['duration_minutes']*60?>">00:00</div></div><?php if(!empty($test['instructions'])):?><div class="alert alert-info"><strong>Instructions:</strong><div><?=nl2br(mtH($test['instructions']))?></div></div><?php endif;?>
<?php foreach($questions as $index=>$q): ?><div class="mt-question<?=$index===0?'':' d-none'?>" data-index="<?=$index?>"><div class="text-muted small mb-2">Question <?=$index+1?> of <?=count($questions)?></div><h2><?=nl2br(mtH($q['question_text']))?></h2><?php foreach($q['options'] as $o): ?><label class="mt-option"><input type="radio" name="answer[<?=(int)$q['id']?>]" value="<?=(int)$o['id']?>"> <?=mtH($o['option_text'])?></label><?php endforeach;?></div><?php endforeach;?>
<div class="mt-nav"><button type="button" class="btn btn-outline-secondary" id="mtPrev">Previous</button><button type="button" class="btn btn-outline-primary" id="mtReview">Mark for Review</button><button type="button" class="btn btn-outline-danger" id="mtClear">Clear</button><button type="button" class="btn btn-primary" id="mtNext">Save & Next</button><button type="submit" class="btn btn-success ms-auto" onclick="return confirm('Submit this test now?')">Submit Test</button></div></section><aside class="mt-side"><div class="mt-head"><strong>Question Palette</strong></div><div class="mt-palette"><?php foreach($questions as $i=>$q):?><button type="button" class="mt-qbtn<?=$i===0?' active':''?>" data-index="<?=$i?>"><?=$i+1?></button><?php endforeach;?></div></aside></div><input type="hidden" name="time_taken" id="mtTimeTaken" value="0"></form>
<script>(()=>{const f=document.getElementById('mockTestForm'),q=[...document.querySelectorAll('.mt-question')],b=[...document.querySelectorAll('.mt-qbtn')],t=document.getElementById('mtTimer');let c=0,l=Number(t.dataset.seconds),s=l,r=new Set(),v=new Set([0]);function st(i){let x=q[i].querySelector('input:checked');b[i].classList.remove('answered','review','not-answered');if(r.has(i))b[i].classList.add('review');else if(x)b[i].classList.add('answered');else if(v.has(i))b[i].classList.add('not-answered')}function sh(i){st(c);c=Math.max(0,Math.min(q.length-1,i));v.add(c);q.forEach((x,j)=>x.classList.toggle('d-none',j!==c));b.forEach((x,j)=>x.classList.toggle('active',j===c));st(c)}b.forEach(x=>x.onclick=()=>sh(Number(x.dataset.index)));document.getElementById('mtPrev').onclick=()=>sh(c-1);document.getElementById('mtNext').onclick=()=>sh(c+1);document.getElementById('mtReview').onclick=()=>{r.has(c)?r.delete(c):r.add(c);st(c)};document.getElementById('mtClear').onclick=()=>{q[c].querySelectorAll('input').forEach(x=>x.checked=false);st(c)};f.onchange=()=>st(c);(function tick(){t.textContent=String(Math.floor(l/60)).padStart(2,'0')+':'+String(l%60).padStart(2,'0');document.getElementById('mtTimeTaken').value=s-l;if(l--<=0){f.submit();return}setTimeout(tick,1000)})()})();</script><?php endif;?></div></main><?php include 'includes/footer.php'; ?>
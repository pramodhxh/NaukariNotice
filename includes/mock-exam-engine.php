<?php
/**
 * Isolated mock-exam engine.
 * Required variables before include:
 *   $examMode = 'public'|'private'
 *   $examSlug = string
 */
if (!isset($examMode, $examSlug) || !in_array($examMode, ['public', 'private'], true)) {
    http_response_code(500);
    exit('Invalid mock-test mode.');
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
if (!function_exists('nnExamH')) {
    function nnExamH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}

$examError = '';
$examResultData = null;
$examStudent = null;
$examReference = '';
$visibilitySql = $examMode === 'public'
    ? "(t.visibility='public' OR t.visibility IS NULL OR t.visibility='')"
    : "t.visibility='private' AND t.institute_id IS NOT NULL";

$examStmt = $conn->prepare("SELECT t.*, c.name AS category_name, i.name AS institute_name
    FROM mock_tests t
    LEFT JOIN mock_test_categories c ON c.id=t.category_id
    LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
    WHERE t.slug=? AND t.publication_status='published' AND {$visibilitySql}
      AND (t.start_at IS NULL OR t.start_at<=NOW())
      AND (t.expire_at IS NULL OR t.expire_at>=NOW())
    LIMIT 1");
$examStmt->bind_param('s', $examSlug);
$examStmt->execute();
$examRecord = $examStmt->get_result()->fetch_assoc();
if (!$examRecord) { http_response_code(404); exit(ucfirst($examMode) . ' mock test not found.'); }

if ($examMode === 'private') {
    $portal = $_SESSION['private_test_access'] ?? null;
    if (!$portal || (int)($portal['test_id'] ?? 0) !== (int)$examRecord['id'] || (int)($portal['institute_id'] ?? 0) !== (int)$examRecord['institute_id']) {
        header('Location: ' . rtrim(SITE_URL, '/') . '/private-mock-tests.php?test=' . rawurlencode($examSlug));
        exit;
    }
    $examStudent = [
        'id'=>(int)($portal['student_id']??0), 'name'=>(string)($portal['name']??''),
        'class_name'=>(string)($portal['class_name']??''), 'email'=>(string)($portal['email']??''),
        'mobile'=>(string)($portal['mobile']??'')
    ];
    $attemptCountStmt = $conn->prepare("SELECT COUNT(*) total FROM mock_test_attempts WHERE test_id=? AND student_id=? AND status='submitted'");
    $attemptCountStmt->bind_param('ii', $examRecord['id'], $examStudent['id']);
    $attemptCountStmt->execute();
    $usedAttempts = (int)($attemptCountStmt->get_result()->fetch_assoc()['total'] ?? 0);
    if ($usedAttempts >= max(1, (int)($examRecord['maximum_attempts'] ?? 1)) && !isset($_POST['submit_test'])) {
        $pageTitle='Attempts completed'; include __DIR__.'/header.php'; include __DIR__.'/navbar.php';
        echo '<main class="container py-5"><div class="alert alert-warning"><strong>Attempts completed.</strong> All permitted attempts have been used.</div><a class="btn btn-primary" href="'.nnExamH(rtrim(SITE_URL,'/').'/private-mock-tests.php').'">Back to Private Tests</a></main>';
        include __DIR__.'/footer.php'; exit;
    }
}

$examQuestions=[];
$qStmt=$conn->prepare('SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY sort_order,id');
$qStmt->bind_param('i',$examRecord['id']); $qStmt->execute();
foreach($qStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $q){
    $oStmt=$conn->prepare('SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY sort_order,id');
    $oStmt->bind_param('i',$q['id']); $oStmt->execute();
    $q['options']=$oStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if((int)($examRecord['randomize_options']??0)===1) shuffle($q['options']);
    $examQuestions[]=$q;
}
if((int)($examRecord['randomize_questions']??0)===1) shuffle($examQuestions);

$isExamSubmission=$_SERVER['REQUEST_METHOD']==='POST' && ($_POST['submit_test']??'')==='1' && ($_POST['exam_started']??'')==='1';
if($isExamSubmission && $examQuestions){
    try{
        $answers=$_POST['answer']??[]; $timeTaken=max(0,(int)($_POST['time_taken']??0));
        $correct=$wrong=$blank=0; $score=$maximumScore=0.0; $review=[];
        foreach($examQuestions as $q){
            $selected=(int)($answers[$q['id']]??0); $right=$chosen=null;
            foreach($q['options'] as $o){ if((int)$o['is_correct']===1)$right=$o; if((int)$o['id']===$selected)$chosen=$o; }
            $marks=$q['marks']!==null?(float)$q['marks']:(float)$examRecord['marks_per_correct'];
            $negative=$q['negative_marks']!==null?(float)$q['negative_marks']:(float)$examRecord['negative_marks'];
            $maximumScore+=$marks; $isCorrect=$selected>0&&$right&&$selected===(int)$right['id']; $awarded=0.0;
            if($selected===0)$blank++; elseif($isCorrect){$correct++;$awarded=$marks;$score+=$marks;} else {$wrong++;$awarded=-$negative;$score-=$negative;}
            $review[]=['question'=>$q,'chosen'=>$chosen,'right'=>$right,'correct'=>$isCorrect,'awarded'=>$awarded];
        }
        $percentage=$maximumScore>0?max(0,($score/$maximumScore)*100):0;
        $studentId=$examStudent?(int)$examStudent['id']:null;
        $studentName=$examStudent?trim($examStudent['name']):'Public Candidate'; if($studentName==='')$studentName='Candidate';
        $className=$examStudent?(string)$examStudent['class_name']:''; $email=$examStudent?(string)$examStudent['email']:''; $mobile=$examStudent?(string)$examStudent['mobile']:'';
        $token=bin2hex(random_bytes(24)); $ip=$_SERVER['REMOTE_ADDR']??''; $ua=substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255); $total=count($examQuestions);
        $conn->begin_transaction();
        $a=$conn->prepare("INSERT INTO mock_test_attempts(test_id,student_id,student_name,class_name,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)");
        $a->bind_param('iisssssiiiiddiiss',$examRecord['id'],$studentId,$studentName,$className,$email,$mobile,$token,$total,$correct,$wrong,$blank,$score,$percentage,$timeTaken,$timeTaken,$ip,$ua); $a->execute();
        $attemptId=(int)$conn->insert_id;
        $ans=$conn->prepare('INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded,answered_at) VALUES(?,?,?,?,?,NOW())');
        foreach($review as $item){$qid=(int)$item['question']['id'];$oid=$item['chosen']?(int)$item['chosen']['id']:null;$ok=$item['correct']?1:0;$award=(float)$item['awarded'];$ans->bind_param('iiiid',$attemptId,$qid,$oid,$ok,$award);$ans->execute();}
        $conn->commit();
        $examReference='NN-'.date('Ymd').'-'.str_pad((string)$attemptId,6,'0',STR_PAD_LEFT);
        $examResultData=compact('correct','wrong','blank','score','maximumScore','percentage','review','timeTaken','attemptId');
        if($examMode==='private') unset($_SESSION['private_test_access']);
    }catch(Throwable $e){@$conn->rollback();$examError='Your test was submitted, but the result could not be saved: '.$e->getMessage();}
}

$pageTitle=$examRecord['title'].' - '.ucfirst($examMode).' Mock Test';
$metaDescription='Online mock test with timer and detailed marksheet.';
$canonicalUrl=rtrim(SITE_URL,'/').'/'.($examMode==='public'?'public-test':'private-test').'/'.$examRecord['slug'];
$seoRobots=$examMode==='private'?'noindex,nofollow,noarchive':'index,follow';
include __DIR__.'/header.php'; include __DIR__.'/navbar.php';
$brandName=$examMode==='public'?'NaukariNotice':((string)$examRecord['institute_name']?:'Institute');
$passed=$examResultData ? $examResultData['percentage'] >= (float)$examRecord['passing_percentage'] : false;
?>
<link rel="stylesheet" href="<?=nnExamH(assetUrl('css/mock-tests.css'))?>">
<style>
.nn-exam-sheet{max-width:980px;margin:auto;background:#fff;border:1px solid #dbe4ef;border-radius:22px;overflow:hidden;box-shadow:0 20px 55px rgba(15,23,42,.12)}.nn-sheet-brand{display:flex;justify-content:space-between;align-items:center;padding:18px 25px;background:#07152c;color:#fff;border-bottom:4px solid #f7bf25}.nn-sheet-brand strong{font-size:1.35rem}.nn-sheet-brand span{color:#ef3340}.nn-sheet-hero{text-align:center;padding:28px 20px;background:linear-gradient(135deg,#173f8c,#245fc8,#11a5bd);color:#fff}.nn-sheet-org{font-size:clamp(2rem,5vw,3.2rem);font-weight:900;color:#ffd447;text-transform:uppercase;line-height:1.05}.nn-sheet-title{font-size:clamp(1.25rem,3vw,2rem);font-weight:800;margin-top:14px}.nn-sheet-grid,.nn-sheet-stats{display:grid;gap:10px;padding:20px 25px}.nn-sheet-grid{grid-template-columns:repeat(3,1fr)}.nn-sheet-grid>div,.nn-sheet-stats>div{border:1px solid #dbe4ef;border-radius:12px;padding:12px;background:#f9fbfe}.nn-sheet-grid small,.nn-sheet-stats small{display:block;color:#64748b;text-transform:uppercase;font-size:.68rem}.nn-sheet-grid strong,.nn-sheet-stats strong{display:block;margin-top:4px}.nn-sheet-stats{grid-template-columns:repeat(5,1fr);padding-top:0}.nn-sheet-stats>div{text-align:center;border-top:4px solid #2563eb}.nn-sheet-meter{margin:0 25px 20px;height:12px;background:#e2e8f0;border-radius:99px;overflow:hidden}.nn-sheet-meter span{display:block;height:100%;background:linear-gradient(90deg,#7c3aed,#2563eb,#06b6d4)}.nn-sheet-actions{padding:0 25px 22px}.mt-review-item{margin:12px 25px}.nn-mode-badge{font-size:.7rem;letter-spacing:.12em;color:#f7bf25}@media(max-width:767px){.nn-sheet-grid{grid-template-columns:repeat(2,1fr);padding:15px}.nn-sheet-stats{grid-template-columns:repeat(2,1fr);padding:0 15px 15px}.nn-sheet-stats>div:first-child{grid-column:span 2}.nn-sheet-meter{margin:0 15px 15px}.nn-sheet-actions{padding:0 15px 18px}}@media print{.navbar,.nn-mobile-bottom-nav,.nn-footer-v3,.nn-sheet-actions,#answerReview{display:none!important}.nn-exam-sheet{box-shadow:none;border-radius:0}.mt-page>.container{max-width:none!important}}
</style>
<main class="mt-page"><div class="container">
<?php if($examError!==''):?><div class="alert alert-danger"><?=nnExamH($examError)?></div><?php endif;?>
<?php if($examResultData):?>
<section class="nn-exam-sheet mt-result">
 <div class="nn-sheet-brand"><div><strong>Naukari<span>Notice</span></strong><div class="small">ONLINE EXAMINATION SYSTEM</div></div><div class="nn-mode-badge"><?=strtoupper($examMode)?> TEST · CERTIFICATE OF PERFORMANCE</div></div>
 <div class="nn-sheet-hero"><div class="small opacity-75">ORGANISATION</div><div class="nn-sheet-org"><?=nnExamH($brandName)?></div><div class="nn-sheet-title"><?=nnExamH($examRecord['title'])?></div><div class="small mt-2">Verification ID: <?=nnExamH($examReference)?></div></div>
 <div class="nn-sheet-grid"><div><small>Candidate</small><strong><?=nnExamH($examStudent['name']??'Public Candidate')?></strong></div><div><small>Class</small><strong><?=nnExamH(($examStudent['class_name']??'')?:'—')?></strong></div><div><small>Time Taken</small><strong><?=gmdate('H:i:s',(int)$examResultData['timeTaken'])?></strong></div><div><small>Test Type</small><strong><?=ucfirst($examMode)?> Mock Test</strong></div><div><small>Passing Marks</small><strong><?=number_format((float)$examRecord['passing_percentage'],1)?>%</strong></div><div><small>Status</small><strong class="<?=$passed?'text-success':'text-danger'?>"><?=$passed?'PASSED':'NEEDS PRACTICE'?></strong></div></div>
 <div class="nn-sheet-stats"><div><small>Score</small><strong><?=number_format($examResultData['score'],2)?> / <?=number_format($examResultData['maximumScore'],2)?></strong></div><div><small>Correct</small><strong><?=$examResultData['correct']?></strong></div><div><small>Incorrect</small><strong><?=$examResultData['wrong']?></strong></div><div><small>Unanswered</small><strong><?=$examResultData['blank']?></strong></div><div><small>Percentage</small><strong><?=number_format($examResultData['percentage'],1)?>%</strong></div></div>
 <div class="nn-sheet-meter"><span style="width:<?=max(0,min(100,$examResultData['percentage']))?>%"></span></div>
 <div class="nn-sheet-actions d-flex flex-wrap gap-2"><button class="btn btn-primary" onclick="window.print()">Download / Print Marksheet</button><button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#answerReview">Show Detailed Answers</button></div>
 <div class="collapse" id="answerReview"><?php foreach($examResultData['review'] as $i=>$item):?><div class="mt-review-item"><strong>Q<?=$i+1?>. <?=nnExamH($item['question']['question_text'])?></strong><div class="<?=$item['correct']?'text-success':'text-danger'?>">Chosen: <?=nnExamH($item['chosen']['option_text']??'Not answered')?></div><div class="text-success">Right: <?=nnExamH($item['right']['option_text']??'Not configured')?></div><?php if(!empty($item['question']['explanation'])):?><div><strong>Explanation:</strong> <?=nl2br(nnExamH($item['question']['explanation']))?></div><?php endif;?></div><?php endforeach;?></div>
</section>
<script>try{localStorage.removeItem('nnExam:<?=nnExamH($examMode.':'.$examRecord['slug'])?>')}catch(e){}</script>
<?php elseif(!$examQuestions):?><div class="alert alert-warning">No questions are available.</div>
<?php elseif($examError===''):?>
<section class="mt-instructions" id="instructionScreen"><div class="mt-instructions-head"><div class="small text-uppercase opacity-75"><?=nnExamH($brandName)?></div><h1 class="h3 mb-1"><?=nnExamH($examRecord['title'])?></h1><p class="mb-0 opacity-75"><?=ucfirst($examMode)?> mock test</p></div><div class="mt-instructions-body"><?php if($examStudent):?><div class="alert alert-primary"><strong>Candidate:</strong> <?=nnExamH($examStudent['name'])?></div><?php endif;?><div class="mt-instruction-grid"><div class="mt-instruction-stat"><strong><?=count($examQuestions)?></strong>Questions</div><div class="mt-instruction-stat"><strong><?=(int)$examRecord['duration_minutes']?></strong>Minutes</div><div class="mt-instruction-stat"><strong><?=number_format((float)$examRecord['marks_per_correct'],2)?></strong>Marks / Correct</div><div class="mt-instruction-stat"><strong><?=number_format((float)$examRecord['negative_marks'],2)?></strong>Negative Mark</div></div><div class="mt-rules"><strong>Examination rules</strong><ul class="mb-0 mt-2"><li>The timer begins only after Start Examination.</li><li>Answers are saved in this browser during this attempt.</li><li>The test submits automatically when time expires.</li></ul></div><label class="d-flex gap-2 mt-4"><input type="checkbox" id="acceptRules" class="form-check-input"><span>I have read and understood the instructions.</span></label><button type="button" class="btn btn-success btn-lg mt-3" id="startExam" disabled>Start Examination</button></div></section>
<form method="post" id="mockTestForm" class="d-none"><input type="hidden" name="submit_test" value="1"><input type="hidden" name="exam_started" id="examStarted" value="0"><input type="hidden" name="time_taken" id="timeTaken"><div class="mt-runner"><section class="mt-main"><div class="mt-head"><div><h1 class="h4 mb-1"><?=nnExamH($examRecord['title'])?></h1></div><div class="mt-head-actions"><span class="mt-network" id="networkState">Online</span><div class="mt-timer" id="mtTimer" data-seconds="<?=max(60,(int)$examRecord['duration_minutes']*60)?>">00:00</div></div></div><?php foreach($examQuestions as $i=>$q):?><div class="mt-question<?=$i?' d-none':''?>" data-index="<?=$i?>" data-question-id="<?=(int)$q['id']?>"><div class="mt-question-count">Question <?=$i+1?> of <?=count($examQuestions)?></div><h2><?=nl2br(nnExamH($q['question_text']))?></h2><?php foreach($q['options'] as $o):?><label class="mt-option"><input type="radio" name="answer[<?=$q['id']?>]" value="<?=$o['id']?>"> <?=nnExamH($o['option_text'])?></label><?php endforeach;?></div><?php endforeach;?><div class="mt-nav"><button type="button" class="btn btn-outline-secondary" id="prev">Previous</button><button type="button" class="btn btn-outline-danger" id="clearResponse">Clear</button><button type="button" class="btn btn-outline-warning" id="markReview">Review</button><button type="button" class="btn btn-primary" id="next">Save & Next</button><span id="autosaveText">Ready</span><button type="submit" class="btn btn-success ms-auto" id="submitExam">Submit Test</button></div></section><aside class="mt-side"><div class="mt-side-title">Question Palette</div><div class="mt-palette"><?php foreach($examQuestions as $i=>$q):?><button type="button" class="mt-qbtn<?=$i?'':' active'?>" data-index="<?=$i?>"><?=$i+1?></button><?php endforeach;?></div></aside></div></form>
<script>(()=>{const f=document.getElementById('mockTestForm'),ins=document.getElementById('instructionScreen'),qs=[...document.querySelectorAll('.mt-question')],bs=[...document.querySelectorAll('.mt-qbtn')],tm=document.getElementById('mtTimer'),key='nnExam:<?=nnExamH($examMode.':'.$examRecord['slug'])?>';let cur=0,left=Number(tm.dataset.seconds),total=left,on=false,rev={};const save=()=>{if(!on)return;let a={};f.querySelectorAll('input[type=radio]:checked').forEach(x=>a[x.name]=x.value);localStorage.setItem(key,JSON.stringify({a,rev,left,cur,stamp:Date.now()}));document.getElementById('autosaveText').textContent='Saved'};const restore=()=>{try{let d=JSON.parse(localStorage.getItem(key)||'null');if(!d||Date.now()-(d.stamp||0)>21600000){localStorage.removeItem(key);return}Object.entries(d.a||{}).forEach(([n,v])=>{let x=f.querySelector('input[name="'+CSS.escape(n)+'"][value="'+CSS.escape(String(v))+'"]');if(x)x.checked=true});rev=d.rev||{};if(d.left>0&&d.left<=total)left=d.left;if(Number.isInteger(d.cur))cur=d.cur}catch(e){}};const paint=()=>qs.forEach((q,i)=>{bs[i].classList.toggle('active',i===cur);bs[i].classList.toggle('answered',!!q.querySelector('input:checked'));q.classList.toggle('d-none',i!==cur)});const show=i=>{cur=Math.max(0,Math.min(qs.length-1,i));paint();save()};const tick=()=>{if(!on)return;tm.textContent=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');document.getElementById('timeTaken').value=total-left;if(left<=0){on=false;f.requestSubmit();return}left--;if(left%10===0)save();setTimeout(tick,1000)};document.getElementById('acceptRules').onchange=e=>document.getElementById('startExam').disabled=!e.target.checked;document.getElementById('startExam').onclick=()=>{restore();document.getElementById('examStarted').value='1';ins.classList.add('d-none');f.classList.remove('d-none');on=true;show(cur);tick()};bs.forEach(b=>b.onclick=()=>show(+b.dataset.index));document.getElementById('prev').onclick=()=>show(cur-1);document.getElementById('next').onclick=()=>show(cur+1);document.getElementById('clearResponse').onclick=()=>{qs[cur].querySelectorAll('input[type=radio]').forEach(x=>x.checked=false);paint();save()};document.getElementById('markReview').onclick=()=>{rev[qs[cur].dataset.questionId]=!rev[qs[cur].dataset.questionId;save()]};f.querySelectorAll('input[type=radio]').forEach(x=>x.onchange=()=>{paint();save()});document.getElementById('submitExam').onclick=e=>{if(!confirm('Submit the test now?'))e.preventDefault();else localStorage.removeItem(key)};})();</script>
<?php endif;?></div></main><?php include __DIR__.'/footer.php'; ?>

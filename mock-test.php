<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

if (!function_exists('h')) {
    function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}

$slug = trim((string)($_GET['slug'] ?? ''));
$error = '';
$result = null;
$student = null;
$attemptReference = '';

$stmt = $conn->prepare("SELECT t.*, c.name AS category_name, i.name AS institute_name
    FROM mock_tests t
    LEFT JOIN mock_test_categories c ON c.id=t.category_id
    LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
    WHERE t.slug=? AND t.publication_status='published'
    LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$test = $stmt->get_result()->fetch_assoc();
if (!$test) { http_response_code(404); exit('Mock test not found.'); }

if (($test['visibility'] ?? 'public') === 'private') {
    $portal = $_SESSION['private_test_access'] ?? null;
    if (!$portal || (int)($portal['test_id'] ?? 0) !== (int)$test['id']) {
        header('Location: ' . rtrim(SITE_URL, '/') . '/private-mock-tests.php?test=' . rawurlencode($slug));
        exit;
    }
    $student = [
        'id' => (int)($portal['student_id'] ?? 0),
        'name' => (string)($portal['name'] ?? ''),
        'class_name' => (string)($portal['class_name'] ?? ''),
        'email' => (string)($portal['email'] ?? ''),
        'mobile' => (string)($portal['mobile'] ?? ''),
    ];
    try {
        $countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM mock_test_attempts WHERE test_id=? AND student_id=? AND status='submitted'");
        $countStmt->bind_param('ii', $test['id'], $student['id']);
        $countStmt->execute();
        $usedAttempts = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
        if ($usedAttempts >= max(1, (int)($test['maximum_attempts'] ?? 1)) && !isset($_POST['submit_test'])) {
            include 'includes/header.php'; include 'includes/navbar.php';
            echo '<main class="container py-5"><div class="alert alert-warning"><strong>Attempts completed.</strong> You have already used all permitted attempts for this test.</div><a class="btn btn-primary" href="' . h(rtrim(SITE_URL, '/') . '/private-mock-tests.php') . '">Back to Private Tests</a></main>';
            include 'includes/footer.php'; exit;
        }
    } catch (Throwable $ignored) {}
}

$questions = [];
$qStmt = $conn->prepare('SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY sort_order,id');
$qStmt->bind_param('i', $test['id']);
$qStmt->execute();
foreach ($qStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $question) {
    $oStmt = $conn->prepare('SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY sort_order,id');
    $oStmt->bind_param('i', $question['id']);
    $oStmt->execute();
    $question['options'] = $oStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if ((int)($test['randomize_options'] ?? 0) === 1) shuffle($question['options']);
    $questions[] = $question;
}
if ((int)($test['randomize_questions'] ?? 0) === 1) shuffle($questions);

$isSubmission = $_SERVER['REQUEST_METHOD'] === 'POST'
    && (string)($_POST['submit_test'] ?? '') === '1'
    && (string)($_POST['exam_started'] ?? '') === '1';

if ($isSubmission && $questions) {
    try {
        $answers = $_POST['answer'] ?? [];
        $timeTaken = max(0, (int)($_POST['time_taken'] ?? 0));
        $correct = $wrong = $blank = 0;
        $score = $maximumScore = 0.0;
        $review = [];
        foreach ($questions as $question) {
            $selectedId = (int)($answers[$question['id']] ?? 0);
            $rightOption = $chosenOption = null;
            foreach ($question['options'] as $option) {
                if ((int)$option['is_correct'] === 1) $rightOption = $option;
                if ((int)$option['id'] === $selectedId) $chosenOption = $option;
            }
            $marks = $question['marks'] !== null ? (float)$question['marks'] : (float)$test['marks_per_correct'];
            $negative = $question['negative_marks'] !== null ? (float)$question['negative_marks'] : (float)$test['negative_marks'];
            $maximumScore += $marks;
            $isCorrect = $selectedId > 0 && $rightOption && $selectedId === (int)$rightOption['id'];
            $awarded = 0.0;
            if ($selectedId === 0) $blank++;
            elseif ($isCorrect) { $correct++; $awarded = $marks; $score += $marks; }
            else { $wrong++; $awarded = -$negative; $score -= $negative; }
            $review[] = ['question'=>$question,'chosen'=>$chosenOption,'right'=>$rightOption,'correct'=>$isCorrect,'awarded'=>$awarded];
        }
        $percentage = $maximumScore > 0 ? max(0, ($score / $maximumScore) * 100) : 0;
        $token = bin2hex(random_bytes(24));
        $studentId = $student ? (int)$student['id'] : null;
        $studentName = $student ? trim((string)$student['name']) : 'Public Candidate';
        if ($studentName === '') $studentName = 'Candidate';
        $className = $student ? (string)$student['class_name'] : '';
        $email = $student ? (string)$student['email'] : '';
        $mobile = $student ? (string)$student['mobile'] : '';
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $totalQuestions = count($questions);
        $conn->begin_transaction();
        $attemptStmt = $conn->prepare("INSERT INTO mock_test_attempts
            (test_id,student_id,student_name,class_name,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)");
        if (!$attemptStmt) throw new RuntimeException('Could not prepare the result record.');
        $attemptStmt->bind_param('iisssssiiiiddiiss',$test['id'],$studentId,$studentName,$className,$email,$mobile,$token,$totalQuestions,$correct,$wrong,$blank,$score,$percentage,$timeTaken,$timeTaken,$ipAddress,$userAgent);
        $attemptStmt->execute();
        $attemptId = (int)$conn->insert_id;
        $answerStmt = $conn->prepare('INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded,answered_at) VALUES(?,?,?,?,?,NOW())');
        if (!$answerStmt) throw new RuntimeException('Could not prepare detailed answers.');
        foreach ($review as $item) {
            $questionId = (int)$item['question']['id'];
            $selectedOptionId = $item['chosen'] ? (int)$item['chosen']['id'] : null;
            $isCorrectValue = $item['correct'] ? 1 : 0;
            $marksAwarded = (float)$item['awarded'];
            $answerStmt->bind_param('iiiid',$attemptId,$questionId,$selectedOptionId,$isCorrectValue,$marksAwarded);
            $answerStmt->execute();
        }
        $conn->commit();
        $attemptReference = 'NN-' . date('Ymd') . '-' . str_pad((string)$attemptId, 6, '0', STR_PAD_LEFT);
        $result = compact('correct','wrong','blank','score','maximumScore','percentage','review','timeTaken','attemptId');
        if ($student) unset($_SESSION['private_test_access']);
    } catch (Throwable $exception) {
        @$conn->rollback();
        $error = 'Your test was submitted, but the result could not be saved: ' . $exception->getMessage();
    }
}

$pageTitle = $test['title'] . ' - Mock Test';
$metaDescription = 'Online mock test with timer and detailed marksheet.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-test/' . $test['slug'];
$examResult = $result;
include 'includes/header.php'; include 'includes/navbar.php';
$result = $examResult;
?>
<link rel="stylesheet" href="<?=h(assetUrl('css/mock-tests.css'))?>">
<main class="mt-page"><div class="container">
<?php if ($error !== ''): ?><div class="alert alert-danger"><?=h($error)?></div><?php endif; ?>

<?php if ($result): $passed = $result['percentage'] >= (float)$test['passing_percentage']; ?>
<section class="mt-result">
    <div class="mt-marksheet-head">
        <div class="small text-uppercase opacity-75"><?=h($test['institute_name'] ?: 'Naukari Notice')?></div>
        <h1 class="h3 mb-1"><?=h($test['title'])?></h1>
        <div class="mt-reference">Result Reference: <?=h($attemptReference)?></div>
    </div>
    <div class="mt-candidate-grid">
        <div class="mt-candidate-item"><small>Candidate</small><strong><?=h($student['name'] ?? 'Public Candidate')?></strong></div>
        <div class="mt-candidate-item"><small>Class</small><strong><?=h(($student['class_name'] ?? '') ?: '—')?></strong></div>
        <div class="mt-candidate-item"><small>Time Taken</small><strong><?=gmdate('H:i:s', (int)$result['timeTaken'])?></strong></div>
        <div class="mt-candidate-item"><small>Status</small><strong class="<?=$passed?'text-success':'text-danger'?>"><?=$passed?'PASSED':'NEEDS PRACTICE'?></strong></div>
    </div>
    <div class="mt-score-grid">
        <div class="mt-score"><strong><?=number_format($result['score'],2)?></strong>/ <?=number_format($result['maximumScore'],2)?></div>
        <div class="mt-score"><strong><?=$result['correct']?></strong>Correct</div>
        <div class="mt-score"><strong><?=$result['wrong']?></strong>Incorrect</div>
        <div class="mt-score"><strong><?=$result['blank']?></strong>Unanswered</div>
        <div class="mt-score <?=$passed?'pass':'fail'?>"><strong><?=number_format($result['percentage'],1)?>%</strong><?=$passed?'Passed':'Needs Practice'?></div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3"><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-download me-1"></i> Download / Print Marksheet</button><button class="btn btn-outline-secondary mt-review-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#answerReview">Show Detailed Answers</button></div>
    <div class="collapse" id="answerReview">
    <?php foreach ($result['review'] as $index => $item): ?>
        <div class="mt-review-item"><strong>Q<?=$index+1?>. <?=h($item['question']['question_text'])?></strong><div class="<?=$item['correct']?'mt-correct':'mt-wrong'?>">Chosen answer: <?=h($item['chosen']['option_text'] ?? 'Not answered')?></div><div class="mt-correct">Right answer: <?=h($item['right']['option_text'] ?? 'Not configured')?></div><div>Marks: <?=number_format($item['awarded'],2)?></div><?php if (!empty($item['question']['explanation'])): ?><div class="mt-explanation"><strong>Explanation:</strong> <?=nl2br(h($item['question']['explanation']))?></div><?php endif; ?></div>
    <?php endforeach; ?>
    </div>
</section>
<script>try{localStorage.removeItem('nnMockTest:<?=h($test['slug'])?>');}catch(e){}</script>

<?php elseif (!$questions): ?>
<div class="alert alert-warning">No questions are available.</div>

<?php elseif ($error === ''): ?>
<section class="mt-instructions" id="instructionScreen">
    <div class="mt-instructions-head"><div class="small text-uppercase opacity-75"><?=h($test['institute_name'] ?: ($test['category_name'] ?: 'Naukari Notice'))?></div><h1 class="h3 mb-1"><?=h($test['title'])?></h1><p class="mb-0 opacity-75">Read the instructions carefully before starting the examination.</p></div>
    <div class="mt-instructions-body">
        <?php if ($student): ?><div class="alert alert-primary"><strong>Candidate:</strong> <?=h($student['name'])?><?php if ($student['class_name']!==''): ?> · Class <?=h($student['class_name'])?><?php endif; ?></div><?php endif; ?>
        <div class="mt-instruction-grid"><div class="mt-instruction-stat"><strong><?=count($questions)?></strong>Questions</div><div class="mt-instruction-stat"><strong><?=(int)$test['duration_minutes']?></strong>Minutes</div><div class="mt-instruction-stat"><strong><?=number_format((float)$test['marks_per_correct'],2)?></strong>Marks / Correct</div><div class="mt-instruction-stat"><strong><?=number_format((float)$test['negative_marks'],2)?></strong>Negative Mark</div></div>
        <div class="mt-rules"><strong>Examination rules</strong><ul class="mb-0 mt-2"><li>The timer starts only after you click Start Examination.</li><li>Your selected answers are saved automatically in this browser.</li><li>Use Mark for Review to revisit a question later.</li><li>The test submits automatically when time expires.</li><li>Do not close the browser until your marksheet appears.</li></ul></div>
        <?php if (!empty($test['instructions'])): ?><div class="mt-3"><?=nl2br(h($test['instructions']))?></div><?php endif; ?>
        <label class="d-flex gap-2 align-items-start mt-4"><input type="checkbox" id="acceptRules" class="form-check-input mt-1"><span>I have read and understood the instructions.</span></label>
        <div class="d-flex flex-wrap gap-2 mt-3"><button type="button" class="btn btn-success btn-lg" id="startExam" disabled><i class="bi bi-play-circle me-1"></i> Start Examination</button><button type="button" class="btn btn-outline-primary" id="fullscreenBefore"><i class="bi bi-arrows-fullscreen me-1"></i> Full Screen</button></div>
    </div>
</section>

<form method="post" id="mockTestForm" class="d-none">
<input type="hidden" name="submit_test" value="1"><input type="hidden" name="exam_started" id="examStarted" value="0"><input type="hidden" name="time_taken" id="timeTaken">
<div class="mt-runner">
<section class="mt-main">
    <div class="mt-head"><div><h1 class="h4 mb-1"><?=h($test['title'])?></h1><?php if ($student): ?><div class="small text-muted"><?=h($student['name'])?></div><?php endif; ?></div><div class="mt-head-actions"><span class="mt-network" id="networkState">Online</span><div class="mt-timer" id="mtTimer" data-seconds="<?=max(60,(int)$test['duration_minutes']*60)?>">00:00</div></div></div>
    <?php foreach ($questions as $index => $question): ?><div class="mt-question<?=$index?' d-none':''?>" data-index="<?=$index?>" data-question-id="<?=(int)$question['id']?>"><div class="mt-question-count">Question <?=$index+1?> of <?=count($questions)?></div><h2><?=nl2br(h($question['question_text']))?></h2><?php foreach ($question['options'] as $option): ?><label class="mt-option"><input type="radio" name="answer[<?=$question['id']?>]" value="<?=$option['id']?>"> <?=h($option['option_text'])?></label><?php endforeach; ?></div><?php endforeach; ?>
    <div class="mt-nav"><button type="button" class="btn btn-outline-secondary" id="prev">Previous</button><button type="button" class="btn btn-outline-danger" id="clearResponse">Clear Response</button><button type="button" class="btn btn-outline-warning" id="markReview">Mark for Review</button><button type="button" class="btn btn-primary" id="next">Save & Next</button><span class="mt-autosave" id="autosaveText">Ready</span><button type="submit" class="btn btn-success ms-auto" id="submitExam">Submit Test</button></div>
</section>
<aside class="mt-side"><div class="mt-side-title">Question Palette</div><div class="mt-palette"><?php foreach ($questions as $index => $question): ?><button type="button" class="mt-qbtn<?=$index?'':' active'?>" data-index="<?=$index?>"><?=$index+1?></button><?php endforeach; ?></div><div class="mt-legend"><span><i class="mt-dot current"></i>Current</span><span><i class="mt-dot answered"></i>Answered</span><span><i class="mt-dot review"></i>Review</span><span><i class="mt-dot"></i>Not Visited</span></div><div class="p-3 pt-0"><button type="button" class="btn btn-sm btn-outline-primary w-100" id="fullscreenDuring">Full Screen</button></div></aside>
</div></form>
<script>
(()=>{
const form=document.getElementById('mockTestForm'),instruction=document.getElementById('instructionScreen'),questions=[...document.querySelectorAll('.mt-question')],buttons=[...document.querySelectorAll('.mt-qbtn')],timer=document.getElementById('mtTimer'),storageKey='nnMockTest:<?=h($test['slug'])?>';
let current=0,left=Number(timer.dataset.seconds),total=left,ticking=false,reviewed={};
const save=()=>{if(!ticking)return;const answers={};form.querySelectorAll('input[type=radio]:checked').forEach(x=>answers[x.name]=x.value);try{localStorage.setItem(storageKey,JSON.stringify({answers,reviewed,left,current,savedAt:Date.now()}));document.getElementById('autosaveText').textContent='Saved';}catch(e){document.getElementById('autosaveText').textContent='Save unavailable';}};
const restore=()=>{try{const data=JSON.parse(localStorage.getItem(storageKey)||'null');if(!data)return;Object.entries(data.answers||{}).forEach(([name,value])=>{const input=form.querySelector('input[name="'+CSS.escape(name)+'"][value="'+CSS.escape(String(value))+'"]');if(input)input.checked=true;});reviewed=data.reviewed||{};if(Number.isFinite(data.left)&&data.left>0)left=data.left;if(Number.isInteger(data.current))current=data.current;}catch(e){}};
const updatePalette=()=>{questions.forEach((q,i)=>{const b=buttons[i],answered=!!q.querySelector('input:checked'),qid=q.dataset.questionId;b.classList.toggle('answered',answered);b.classList.toggle('review',!!reviewed[qid]);b.classList.toggle('active',i===current);q.querySelectorAll('.mt-option').forEach(label=>label.classList.toggle('selected',!!label.querySelector('input:checked')));});};
const show=i=>{current=Math.max(0,Math.min(questions.length-1,i));questions.forEach((q,j)=>q.classList.toggle('d-none',j!==current));updatePalette();save();window.scrollTo({top:form.offsetTop-10,behavior:'smooth'});};
const tick=()=>{if(!ticking)return;timer.textContent=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');document.getElementById('timeTaken').value=total-left;if(left<=0){ticking=false;save();form.requestSubmit();return;}left--;if(left%10===0)save();setTimeout(tick,1000);};
const full=()=>{const el=document.documentElement;if(!document.fullscreenElement&&el.requestFullscreen)el.requestFullscreen().catch(()=>{});};
document.getElementById('acceptRules').addEventListener('change',e=>document.getElementById('startExam').disabled=!e.target.checked);
document.getElementById('fullscreenBefore').onclick=full;document.getElementById('fullscreenDuring').onclick=full;
document.getElementById('startExam').onclick=()=>{restore();document.getElementById('examStarted').value='1';instruction.classList.add('d-none');form.classList.remove('d-none');ticking=true;show(current);tick();};
buttons.forEach(b=>b.onclick=()=>show(Number(b.dataset.index)));document.getElementById('prev').onclick=()=>show(current-1);document.getElementById('next').onclick=()=>show(current+1);
document.getElementById('clearResponse').onclick=()=>{questions[current].querySelectorAll('input[type=radio]').forEach(x=>x.checked=false);updatePalette();save();};
document.getElementById('markReview').onclick=()=>{const id=questions[current].dataset.questionId;reviewed[id]=!reviewed[id];updatePalette();save();};
form.querySelectorAll('input[type=radio]').forEach(x=>x.addEventListener('change',()=>{updatePalette();save();}));
document.getElementById('submitExam').onclick=e=>{if(document.getElementById('examStarted').value!=='1'||!confirm('Submit the test now?'))e.preventDefault();else{document.getElementById('timeTaken').value=total-left;try{localStorage.removeItem(storageKey);}catch(err){}}};
const network=()=>{const el=document.getElementById('networkState');el.textContent=navigator.onLine?'Online':'Offline';el.classList.toggle('offline',!navigator.onLine);};window.addEventListener('online',network);window.addEventListener('offline',network);network();
window.addEventListener('beforeunload',save);updatePalette();
})();
</script>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>
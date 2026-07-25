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
$test = null;
$questions = [];

try {
    if ($slug === '') {
        throw new RuntimeException('No mock test was selected.');
    }

    $stmt = $conn->prepare("SELECT t.*, c.name AS category_name, i.name AS institute_name
        FROM mock_tests t
        LEFT JOIN mock_test_categories c ON c.id=t.category_id
        LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
        WHERE t.slug=? AND t.publication_status='published' LIMIT 1");
    if (!$stmt) throw new RuntimeException('The selected test could not be loaded.');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $test = $stmt->get_result()->fetch_assoc();
    if (!$test) {
        http_response_code(404);
        throw new RuntimeException('Mock test not found or not published.');
    }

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
    }

    $qStmt = $conn->prepare('SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY sort_order,id');
    if (!$qStmt) $qStmt = $conn->prepare('SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY id');
    if (!$qStmt) throw new RuntimeException('Questions could not be loaded.');
    $testId = (int)$test['id'];
    $qStmt->bind_param('i', $testId);
    $qStmt->execute();
    $questionRows = $qStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($questionRows as $question) {
        $oStmt = $conn->prepare('SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY sort_order,id');
        if (!$oStmt) $oStmt = $conn->prepare('SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY id');
        if (!$oStmt) throw new RuntimeException('Answer options could not be loaded.');
        $questionId = (int)$question['id'];
        $oStmt->bind_param('i', $questionId);
        $oStmt->execute();
        $question['options'] = $oStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if ((int)($test['randomize_options'] ?? 0) === 1) shuffle($question['options']);
        $questions[] = $question;
    }
    if ((int)($test['randomize_questions'] ?? 0) === 1) shuffle($questions);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

if ($test && isset($_POST['submit_test']) && $questions) {
    try {
        $answers = is_array($_POST['answer'] ?? null) ? $_POST['answer'] : [];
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
            $marks = array_key_exists('marks', $question) && $question['marks'] !== null ? (float)$question['marks'] : (float)($test['marks_per_correct'] ?? 1);
            $negative = array_key_exists('negative_marks', $question) && $question['negative_marks'] !== null ? (float)$question['negative_marks'] : (float)($test['negative_marks'] ?? 0);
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
        $studentName = $student['name'] ?? null;
        $className = $student['class_name'] ?? null;
        $email = $student['email'] ?? null;
        $mobile = $student['mobile'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $totalQuestions = count($questions);
        $testId = (int)$test['id'];

        $conn->begin_transaction();
        $attemptStmt = $conn->prepare("INSERT INTO mock_test_attempts
            (test_id,student_id,student_name,class_name,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)");
        if (!$attemptStmt) throw new RuntimeException('Could not prepare the result record.');
        $attemptStmt->bind_param('iisssssiiiiddiiss', $testId, $studentId, $studentName, $className, $email, $mobile, $token, $totalQuestions, $correct, $wrong, $blank, $score, $percentage, $timeTaken, $timeTaken, $ipAddress, $userAgent);
        $attemptStmt->execute();
        $attemptId = (int)$conn->insert_id;

        $answerStmt = $conn->prepare('INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded,answered_at) VALUES(?,?,?,?,?,NOW())');
        if ($answerStmt) {
            foreach ($review as $item) {
                $questionId = (int)$item['question']['id'];
                $selectedOptionId = $item['chosen'] ? (int)$item['chosen']['id'] : null;
                $isCorrectValue = $item['correct'] ? 1 : 0;
                $marksAwarded = (float)$item['awarded'];
                $answerStmt->bind_param('iiiid', $attemptId, $questionId, $selectedOptionId, $isCorrectValue, $marksAwarded);
                $answerStmt->execute();
            }
        }
        $conn->commit();
        $attemptReference = 'NN-' . date('Ymd') . '-' . str_pad((string)$attemptId, 6, '0', STR_PAD_LEFT);
        $result = compact('correct','wrong','blank','score','maximumScore','percentage','review','timeTaken','attemptId');
        if ($student) unset($_SESSION['private_test_access']);
    } catch (Throwable $e) {
        @$conn->rollback();
        $error = 'The result could not be saved: ' . $e->getMessage();
    }
}

$pageTitle = ($test['title'] ?? 'Mock Test') . ' - Mock Test';
$metaDescription = 'Online mock test with timer and detailed result.';
$canonicalUrl = $test ? rtrim(SITE_URL, '/') . '/mock-test/' . $test['slug'] : rtrim(SITE_URL, '/') . '/mock-tests';
include 'includes/header.php';
include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?=h(assetUrl('css/mock-tests.css'))?>">
<main class="mt-page"><div class="container py-4">
<?php if ($error !== ''): ?><div class="alert alert-danger"><strong>Mock test could not open.</strong><br><?=h($error)?></div><?php endif; ?>

<?php if ($test && $result): $passed = $result['percentage'] >= (float)($test['passing_percentage'] ?? 0); ?>
<section class="mt-result">
  <div class="mt-marksheet-head"><div class="small text-uppercase opacity-75"><?=h($test['institute_name'] ?: 'Naukari Notice')?></div><h1 class="h3 mb-1"><?=h($test['title'])?></h1><div class="mt-reference">Result Reference: <?=h($attemptReference)?></div></div>
  <div class="mt-candidate-grid"><div class="mt-candidate-item"><small>Candidate</small><strong><?=h($student['name'] ?? 'Public Candidate')?></strong></div><div class="mt-candidate-item"><small>Class</small><strong><?=h(($student['class_name'] ?? '') ?: '—')?></strong></div><div class="mt-candidate-item"><small>Time Taken</small><strong><?=gmdate('H:i:s',(int)$result['timeTaken'])?></strong></div><div class="mt-candidate-item"><small>Status</small><strong class="<?=$passed?'text-success':'text-danger'?>"><?=$passed?'PASSED':'NEEDS PRACTICE'?></strong></div></div>
  <div class="mt-score-grid"><div class="mt-score"><strong><?=number_format($result['score'],2)?></strong>/ <?=number_format($result['maximumScore'],2)?></div><div class="mt-score"><strong><?=$result['correct']?></strong>Correct</div><div class="mt-score"><strong><?=$result['wrong']?></strong>Incorrect</div><div class="mt-score"><strong><?=$result['blank']?></strong>Unanswered</div><div class="mt-score <?=$passed?'pass':'fail'?>"><strong><?=number_format($result['percentage'],1)?>%</strong><?=$passed?'Passed':'Needs Practice'?></div></div>
  <button class="btn btn-primary mb-3" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Marksheet</button>
  <?php foreach ($result['review'] as $i=>$item): ?><div class="mt-review-item"><strong>Q<?=$i+1?>. <?=h($item['question']['question_text'] ?? '')?></strong><div>Chosen: <?=h($item['chosen']['option_text'] ?? 'Not answered')?></div><div class="mt-correct">Correct: <?=h($item['right']['option_text'] ?? 'Not configured')?></div><?php if(!empty($item['question']['explanation'])):?><div class="mt-explanation"><strong>Explanation:</strong> <?=nl2br(h($item['question']['explanation']))?></div><?php endif;?></div><?php endforeach; ?>
</section>
<?php elseif ($test && !$error && !$questions): ?>
<div class="alert alert-warning">No questions are available for this test.</div>
<?php elseif ($test && !$error): ?>
<section class="mt-instructions" id="instructionScreen">
  <div class="mt-instructions-head"><div class="small text-uppercase opacity-75"><?=h($test['institute_name'] ?: ($test['category_name'] ?: 'Naukari Notice'))?></div><h1 class="h3 mb-1"><?=h($test['title'])?></h1><p class="mb-0 opacity-75">Read the instructions carefully before starting.</p></div>
  <div class="mt-instructions-body">
    <?php if($student):?><div class="alert alert-primary"><strong>Candidate:</strong> <?=h($student['name'])?><?php if($student['class_name']!==''):?> · Class <?=h($student['class_name'])?><?php endif;?></div><?php endif;?>
    <div class="mt-instruction-grid"><div class="mt-instruction-stat"><strong><?=count($questions)?></strong>Questions</div><div class="mt-instruction-stat"><strong><?=(int)($test['duration_minutes']??0)?></strong>Minutes</div><div class="mt-instruction-stat"><strong><?=number_format((float)($test['marks_per_correct']??1),2)?></strong>Marks / Correct</div><div class="mt-instruction-stat"><strong><?=number_format((float)($test['negative_marks']??0),2)?></strong>Negative Mark</div></div>
    <label class="d-flex gap-2 mt-4"><input type="checkbox" id="acceptRules" class="form-check-input"><span>I have read and understood the instructions.</span></label>
    <button type="button" class="btn btn-success btn-lg mt-3" id="startExam" disabled><i class="bi bi-play-circle me-1"></i>Start Examination</button>
  </div>
</section>
<form method="post" id="mockTestForm" class="d-none">
<input type="hidden" name="submit_test" value="1"><input type="hidden" name="time_taken" id="timeTaken" value="0">
<div class="mt-runner"><section class="mt-main"><div class="mt-head"><div><h1 class="h4 mb-0"><?=h($test['title'])?></h1></div><div class="mt-timer" id="timerDisplay">--:--</div></div>
<?php foreach($questions as $index=>$question):?><article class="mt-question <?=$index===0?'active':''?>" data-question="<?=$index?>"><h2 class="h5">Q<?=$index+1?>. <?=h($question['question_text']??'')?></h2><div class="mt-options"><?php foreach($question['options'] as $option):?><label class="mt-option"><input type="radio" name="answer[<?=(int)$question['id']?>]" value="<?=(int)$option['id']?>"><span><?=h($option['option_text'])?></span></label><?php endforeach;?></div></article><?php endforeach;?>
<div class="d-flex justify-content-between gap-2 mt-3"><button type="button" class="btn btn-outline-secondary" id="prevQuestion">Previous</button><button type="button" class="btn btn-primary" id="nextQuestion">Save & Next</button><button type="submit" class="btn btn-danger" id="submitTest">Submit Test</button></div></section>
<aside class="mt-side"><div class="mt-palette"><?php foreach($questions as $i=>$q):?><button type="button" class="mt-palette-btn <?=$i===0?'current':''?>" data-go="<?=$i?>"><?=$i+1?></button><?php endforeach;?></div></aside></div>
</form>
<script>
(()=>{const accept=document.getElementById('acceptRules'),start=document.getElementById('startExam'),screen=document.getElementById('instructionScreen'),form=document.getElementById('mockTestForm');if(!accept||!start||!form)return;const qs=[...form.querySelectorAll('.mt-question')],buttons=[...form.querySelectorAll('.mt-palette-btn')];let current=0,started=0,remaining=Math.max(60,<?=max(1,(int)($test['duration_minutes']??30))?>*60),timer;
const show=i=>{current=Math.max(0,Math.min(qs.length-1,i));qs.forEach((q,n)=>q.classList.toggle('active',n===current));buttons.forEach((b,n)=>b.classList.toggle('current',n===current));};
const tick=()=>{remaining--;document.getElementById('timeTaken').value=Math.max(0,Math.floor(Date.now()/1000)-started);const m=Math.floor(remaining/60),s=remaining%60;document.getElementById('timerDisplay').textContent=String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');if(remaining<=0)form.submit();};
accept.addEventListener('change',()=>start.disabled=!accept.checked);start.addEventListener('click',()=>{screen.classList.add('d-none');form.classList.remove('d-none');started=Math.floor(Date.now()/1000);show(0);tick();timer=setInterval(tick,1000)});document.getElementById('prevQuestion').onclick=()=>show(current-1);document.getElementById('nextQuestion').onclick=()=>show(current+1);buttons.forEach(b=>b.onclick=()=>show(Number(b.dataset.go)));form.addEventListener('submit',()=>{document.getElementById('timeTaken').value=Math.max(0,Math.floor(Date.now()/1000)-started);clearInterval(timer)});
})();
</script>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>
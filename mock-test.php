<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function mtColumnExists(mysqli $conn, string $table, string $column): bool {
    $tableSafe = str_replace('`', '', $table);
    $columnSafe = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$tableSafe}` LIKE '{$columnSafe}'");
    return $result && $result->num_rows > 0;
}

$slug = trim((string)($_GET['slug'] ?? ''));
$test = null;
$errorMessage = '';

try {
    $stmt = $conn->prepare("SELECT t.*, c.name AS category_name, i.name AS institute_name, i.code AS institute_code FROM mock_tests t LEFT JOIN mock_test_categories c ON c.id=t.category_id LEFT JOIN mock_test_institutes i ON i.id=t.institute_id WHERE t.slug=? AND t.publication_status='published' LIMIT 1");
    if (!$stmt) throw new RuntimeException('Could not load this mock test.');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $test = $stmt->get_result()->fetch_assoc();
} catch (Throwable $e) {
    $errorMessage = 'The mock test could not be loaded right now.';
}

if (!$test) {
    http_response_code($errorMessage !== '' ? 500 : 404);
    include 'includes/header.php';
    include 'includes/navbar.php';
    echo '<main class="container py-5"><div class="alert alert-danger">'.h($errorMessage ?: 'Mock test not found.').'</div><a class="btn btn-primary" href="'.h(rtrim(SITE_URL,'/').'/mock-tests.php').'">Back to Mock Tests</a></main>';
    include 'includes/footer.php';
    exit;
}

$portal = $_SESSION['private_institute_portal'] ?? null;
$student = null;

if (($test['visibility'] ?? 'public') === 'private') {
    if (!$portal || (int)($portal['institute_id'] ?? 0) !== (int)$test['institute_id']) {
        header('Location: ' . rtrim(SITE_URL, '/') . '/private-mock-tests.php?test=' . rawurlencode($slug));
        exit;
    }

    $student = [
        'id' => (int)($portal['student_id'] ?? 0),
        'name' => (string)($portal['name'] ?? ''),
        'class_name' => (string)($portal['class_name'] ?? ''),
        'roll' => '',
        'email' => (string)($portal['email'] ?? ''),
        'mobile' => (string)($portal['mobile'] ?? ''),
    ];

    $used = 0;
    try {
        $testIdForCount = (int)$test['id'];
        $studentIdForCount = (int)$student['id'];
        $statusAvailable = mtColumnExists($conn, 'mock_test_attempts', 'status');
        $countSql = $statusAvailable
            ? "SELECT COUNT(*) AS n FROM mock_test_attempts WHERE test_id=? AND student_id=? AND status='submitted'"
            : "SELECT COUNT(*) AS n FROM mock_test_attempts WHERE test_id=? AND student_id=?";
        $countStmt = $conn->prepare($countSql);
        if ($countStmt) {
            $countStmt->bind_param('ii', $testIdForCount, $studentIdForCount);
            $countStmt->execute();
            $used = (int)($countStmt->get_result()->fetch_assoc()['n'] ?? 0);
        }
    } catch (Throwable $e) {
        $used = 0;
    }

    if ($used >= max(1, (int)($test['maximum_attempts'] ?? 1)) && !isset($_POST['submit_test'])) {
        include 'includes/header.php';
        include 'includes/navbar.php';
        echo '<main class="container py-5"><div class="alert alert-warning"><strong>Attempts completed.</strong> You have already used all permitted attempts for this test.</div><a class="btn btn-primary" href="'.h(rtrim(SITE_URL,'/').'/private-mock-tests.php').'">Back to Institute Tests</a></main>';
        include 'includes/footer.php';
        exit;
    }
}

$pageTitle = $test['title'] . ' - Mock Test';
$metaDescription = 'Online mock test with timer and detailed marksheet.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-test/' . $test['slug'];

$questions = [];
try {
    $testIdForQuestions = (int)$test['id'];
    $q = $conn->prepare('SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY sort_order,id');
    if (!$q) throw new RuntimeException('Questions could not be loaded.');
    $q->bind_param('i', $testIdForQuestions);
    $q->execute();
    foreach ($q->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $questionId = (int)$row['id'];
        $o = $conn->prepare('SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY sort_order,id');
        if (!$o) continue;
        $o->bind_param('i', $questionId);
        $o->execute();
        $row['options'] = $o->get_result()->fetch_all(MYSQLI_ASSOC);
        if ((int)($test['randomize_options'] ?? 0)) shuffle($row['options']);
        $questions[] = $row;
    }
    if ((int)($test['randomize_questions'] ?? 0)) shuffle($questions);
} catch (Throwable $e) {
    $errorMessage = 'Questions for this test could not be loaded.';
}

$result = null;
if (isset($_POST['submit_test']) && $questions) {
    try {
        $answers = $_POST['answer'] ?? [];
        $time = max(0, (int)($_POST['time_taken'] ?? 0));
        $correct = $wrong = $blank = 0;
        $score = $max = 0.0;
        $review = [];

        foreach ($questions as $question) {
            $selected = (int)($answers[$question['id']] ?? 0);
            $right = null;
            $chosen = null;
            foreach ($question['options'] as $option) {
                if ((int)$option['is_correct']) $right = $option;
                if ((int)$option['id'] === $selected) $chosen = $option;
            }
            $marks = isset($question['marks']) && $question['marks'] !== null ? (float)$question['marks'] : (float)($test['marks_per_correct'] ?? 1);
            $negative = isset($question['negative_marks']) && $question['negative_marks'] !== null ? (float)$question['negative_marks'] : (float)($test['negative_marks'] ?? 0);
            $max += $marks;
            $isCorrect = $selected > 0 && $right && $selected === (int)$right['id'];
            $awarded = 0.0;
            if (!$selected) $blank++;
            elseif ($isCorrect) { $correct++; $awarded = $marks; $score += $marks; }
            else { $wrong++; $awarded = -$negative; $score -= $negative; }
            $review[] = ['q'=>$question,'chosen'=>$chosen,'right'=>$right,'ok'=>$isCorrect,'award'=>$awarded];
        }

        $percentage = $max > 0 ? max(0, $score / $max * 100) : 0;
        $token = bin2hex(random_bytes(24));
        $studentId = $student ? (int)$student['id'] : null;
        $studentName = $student['name'] ?? null;
        $className = $student['class_name'] ?? null;
        $roll = $student['roll'] ?? null;
        $email = $student['email'] ?? null;
        $mobile = $student['mobile'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $total = count($questions);
        $testId = (int)$test['id'];

        $hasClass = mtColumnExists($conn, 'mock_test_attempts', 'class_name');
        if ($hasClass) {
            $insertSql = "INSERT INTO mock_test_attempts(test_id,student_id,student_name,class_name,roll_number,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)";
            $attemptStmt = $conn->prepare($insertSql);
            if (!$attemptStmt) throw new RuntimeException('Result could not be saved.');
            $attemptStmt->bind_param('iissssssiiiiddisss', $testId, $studentId, $studentName, $className, $roll, $email, $mobile, $token, $total, $correct, $wrong, $blank, $score, $percentage, $time, $time, $ip, $userAgent);
        } else {
            $insertSql = "INSERT INTO mock_test_attempts(test_id,student_id,student_name,roll_number,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)";
            $attemptStmt = $conn->prepare($insertSql);
            if (!$attemptStmt) throw new RuntimeException('Result could not be saved.');
            $attemptStmt->bind_param('iisssssiiiiddiiss', $testId, $studentId, $studentName, $roll, $email, $mobile, $token, $total, $correct, $wrong, $blank, $score, $percentage, $time, $time, $ip, $userAgent);
        }
        $attemptStmt->execute();
        $attemptId = (int)$conn->insert_id;

        $answerStmt = $conn->prepare('INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded,answered_at) VALUES(?,?,?,?,?,NOW())');
        if ($answerStmt) {
            foreach ($review as $row) {
                $questionId = (int)$row['q']['id'];
                $optionId = $row['chosen'] ? (int)$row['chosen']['id'] : null;
                $isCorrectInt = $row['ok'] ? 1 : 0;
                $marksAwarded = (float)$row['award'];
                $answerStmt->bind_param('iiiid', $attemptId, $questionId, $optionId, $isCorrectInt, $marksAwarded);
                $answerStmt->execute();
            }
        }
        $pct = $percentage;
        $result = compact('correct','wrong','blank','score','max','pct','review');
    } catch (Throwable $e) {
        $errorMessage = 'Your test was completed, but the result could not be saved. Please contact the administrator.';
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?=h(assetUrl('css/mock-tests.css'))?>">
<main class="mt-page"><div class="container">
<?php if ($errorMessage !== ''): ?><div class="alert alert-danger"><?=h($errorMessage)?></div><?php endif; ?>
<?php if ($result): ?>
<section class="mt-result">
<div class="text-center border-bottom pb-3 mb-3"><h1 class="h3"><?=h($test['institute_name'] ?: 'Naukari Notice')?></h1><div class="h5 text-primary"><?=h($test['title'])?></div><?php if($student):?><div><?=h($student['name'])?><?php if($student['class_name']!==''):?> · Class <?=h($student['class_name'])?><?php endif;?></div><?php endif;?></div>
<div class="mt-score-grid"><div class="mt-score"><strong><?=number_format($result['score'],2)?></strong>/ <?=number_format($result['max'],2)?></div><div class="mt-score"><strong><?=$result['correct']?></strong>Correct</div><div class="mt-score"><strong><?=$result['wrong']?></strong>Incorrect</div><div class="mt-score"><strong><?=$result['blank']?></strong>Unanswered</div><div class="mt-score"><strong><?=number_format($result['pct'],1)?>%</strong><?=$result['pct']>=(float)$test['passing_percentage']?'Passed':'Needs Practice'?></div></div>
<button class="btn btn-primary mb-2" onclick="window.print()">Download / Print Marksheet</button><?php if(($test['visibility']??'public')==='private'):?><a class="btn btn-outline-secondary mb-2 ms-2" href="<?=h(rtrim(SITE_URL,'/').'/private-mock-tests.php')?>">Back to Institute Tests</a><?php endif;?>
<?php foreach($result['review'] as $index=>$row):?><div class="mt-review-item"><strong>Q<?=$index+1?>. <?=h($row['q']['question_text'])?></strong><div class="<?=$row['ok']?'mt-correct':'mt-wrong'?>">Chosen answer: <?=h($row['chosen']['option_text']??'Not answered')?></div><div class="mt-correct">Right answer: <?=h($row['right']['option_text']??'Not configured')?></div><div>Marks: <?=number_format($row['award'],2)?></div><?php if($row['q']['explanation']):?><div class="mt-explanation"><strong>Explanation:</strong> <?=nl2br(h($row['q']['explanation']))?></div><?php endif;?></div><?php endforeach;?>
</section>
<style>@media print{header,nav,footer,.btn{display:none!important}.mt-review-item{break-inside:avoid}}</style>
<?php elseif (!$questions): ?>
<div class="alert alert-warning">No questions are available.</div>
<?php else: ?>
<form method="post" id="mockTestForm"><input type="hidden" name="submit_test" value="1"><div class="mt-runner"><section class="mt-main"><div class="mt-head"><div><h1 class="h4"><?=h($test['title'])?></h1><?php if($student):?><div><?=h($student['name'])?><?php if($student['class_name']!==''):?> · Class <?=h($student['class_name'])?><?php endif;?></div><?php endif;?></div><div class="mt-timer" id="mtTimer" data-seconds="<?=(int)$test['duration_minutes']*60?>">00:00</div></div>
<?php foreach($questions as $index=>$question):?><div class="mt-question<?=$index?' d-none':''?>" data-index="<?=$index?>"><div>Question <?=$index+1?> of <?=count($questions)?></div><h2><?=nl2br(h($question['question_text']))?></h2><?php foreach($question['options'] as $option):?><label class="mt-option"><input type="radio" name="answer[<?=$question['id']?>]" value="<?=$option['id']?>"> <?=h($option['option_text'])?></label><?php endforeach;?></div><?php endforeach;?>
<div class="mt-nav"><button type="button" class="btn btn-outline-secondary" id="prev">Previous</button><button type="button" class="btn btn-primary" id="next">Save & Next</button><button class="btn btn-success ms-auto" onclick="return confirm('Submit test?')">Submit Test</button></div></section><aside class="mt-side"><div class="mt-palette"><?php foreach($questions as $index=>$question):?><button type="button" class="mt-qbtn<?=$index?'':' active'?>" data-index="<?=$index?>"><?=$index+1?></button><?php endforeach;?></div></aside></div><input type="hidden" name="time_taken" id="timeTaken"></form>
<script>(()=>{const f=document.getElementById('mockTestForm'),q=[...document.querySelectorAll('.mt-question')],b=[...document.querySelectorAll('.mt-qbtn')],t=document.getElementById('mtTimer'),prev=document.getElementById('prev'),next=document.getElementById('next'),timeTaken=document.getElementById('timeTaken');let c=0,l=Number(t.dataset.seconds),s=l;function show(i){c=Math.max(0,Math.min(q.length-1,i));q.forEach((x,j)=>x.classList.toggle('d-none',j!==c));b.forEach((x,j)=>x.classList.toggle('active',j===c));}b.forEach(x=>x.addEventListener('click',()=>show(Number(x.dataset.index))));prev.addEventListener('click',()=>show(c-1));next.addEventListener('click',()=>show(c+1));(function tick(){t.textContent=String(Math.floor(l/60)).padStart(2,'0')+':'+String(l%60).padStart(2,'0');timeTaken.value=s-l;if(l--<=0){f.submit();return;}setTimeout(tick,1000);})();})();</script>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>
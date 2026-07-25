<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$slug = trim((string)($_GET['slug'] ?? ''));
$error = '';
$result = null;
$student = null;

$stmt = $conn->prepare("SELECT t.*, c.name AS category_name, i.name AS institute_name
    FROM mock_tests t
    LEFT JOIN mock_test_categories c ON c.id=t.category_id
    LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
    WHERE t.slug=? AND t.publication_status='published'
    LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$test = $stmt->get_result()->fetch_assoc();

if (!$test) {
    http_response_code(404);
    exit('Mock test not found.');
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

    try {
        $countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM mock_test_attempts WHERE test_id=? AND student_id=? AND status='submitted'");
        $countStmt->bind_param('ii', $test['id'], $student['id']);
        $countStmt->execute();
        $usedAttempts = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
        if ($usedAttempts >= max(1, (int)($test['maximum_attempts'] ?? 1)) && !isset($_POST['submit_test'])) {
            include 'includes/header.php';
            include 'includes/navbar.php';
            echo '<main class="container py-5"><div class="alert alert-warning"><strong>Attempts completed.</strong> You have already used all permitted attempts for this test.</div><a class="btn btn-primary" href="' . h(rtrim(SITE_URL, '/') . '/private-mock-tests.php') . '">Back to Private Tests</a></main>';
            include 'includes/footer.php';
            exit;
        }
    } catch (Throwable $ignored) {
        // Keep the test available if an older database does not yet support attempt limits.
    }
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
    if ((int)($test['randomize_options'] ?? 0) === 1) {
        shuffle($question['options']);
    }
    $questions[] = $question;
}
if ((int)($test['randomize_questions'] ?? 0) === 1) {
    shuffle($questions);
}

if (isset($_POST['submit_test']) && $questions) {
    try {
        $answers = $_POST['answer'] ?? [];
        $timeTaken = max(0, (int)($_POST['time_taken'] ?? 0));
        $correct = 0;
        $wrong = 0;
        $blank = 0;
        $score = 0.0;
        $maximumScore = 0.0;
        $review = [];

        foreach ($questions as $question) {
            $selectedId = (int)($answers[$question['id']] ?? 0);
            $rightOption = null;
            $chosenOption = null;

            foreach ($question['options'] as $option) {
                if ((int)$option['is_correct'] === 1) {
                    $rightOption = $option;
                }
                if ((int)$option['id'] === $selectedId) {
                    $chosenOption = $option;
                }
            }

            $marks = $question['marks'] !== null ? (float)$question['marks'] : (float)$test['marks_per_correct'];
            $negative = $question['negative_marks'] !== null ? (float)$question['negative_marks'] : (float)$test['negative_marks'];
            $maximumScore += $marks;
            $isCorrect = $selectedId > 0 && $rightOption && $selectedId === (int)$rightOption['id'];
            $awarded = 0.0;

            if ($selectedId === 0) {
                $blank++;
            } elseif ($isCorrect) {
                $correct++;
                $awarded = $marks;
                $score += $marks;
            } else {
                $wrong++;
                $awarded = -$negative;
                $score -= $negative;
            }

            $review[] = [
                'question' => $question,
                'chosen' => $chosenOption,
                'right' => $rightOption,
                'correct' => $isCorrect,
                'awarded' => $awarded,
            ];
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

        $conn->begin_transaction();

        $attemptStmt = $conn->prepare("INSERT INTO mock_test_attempts
            (test_id,student_id,student_name,class_name,email,mobile,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds,started_at,status,ip_address,user_agent)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,DATE_SUB(NOW(),INTERVAL ? SECOND),'submitted',?,?)");

        if (!$attemptStmt) {
            throw new RuntimeException('Could not prepare the result record.');
        }

        $attemptStmt->bind_param(
            'iisssssiiiiddiiss',
            $test['id'],
            $studentId,
            $studentName,
            $className,
            $email,
            $mobile,
            $token,
            $totalQuestions,
            $correct,
            $wrong,
            $blank,
            $score,
            $percentage,
            $timeTaken,
            $timeTaken,
            $ipAddress,
            $userAgent
        );
        $attemptStmt->execute();
        $attemptId = (int)$conn->insert_id;

        $answerStmt = $conn->prepare('INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded,answered_at) VALUES(?,?,?,?,?,NOW())');
        if (!$answerStmt) {
            throw new RuntimeException('Could not prepare detailed answers.');
        }

        foreach ($review as $item) {
            $questionId = (int)$item['question']['id'];
            $selectedOptionId = $item['chosen'] ? (int)$item['chosen']['id'] : null;
            $isCorrectValue = $item['correct'] ? 1 : 0;
            $marksAwarded = (float)$item['awarded'];
            $answerStmt->bind_param('iiiid', $attemptId, $questionId, $selectedOptionId, $isCorrectValue, $marksAwarded);
            $answerStmt->execute();
        }

        $conn->commit();
        $result = compact('correct', 'wrong', 'blank', 'score', 'maximumScore', 'percentage', 'review');
        if ($student) {
            unset($_SESSION['private_test_access']);
        }
    } catch (Throwable $exception) {
        if ($conn->errno === 0 || $conn->errno !== 0) {
            @$conn->rollback();
        }
        $error = 'Your test was submitted, but the result could not be saved: ' . $exception->getMessage();
    }
}

$pageTitle = $test['title'] . ' - Mock Test';
$metaDescription = 'Online mock test with timer and detailed marksheet.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/mock-test/' . $test['slug'];
include 'includes/header.php';
include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?=h(assetUrl('css/mock-tests.css'))?>">
<main class="mt-page"><div class="container">
<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?=h($error)?></div>
<?php endif; ?>

<?php if ($result): ?>
<section class="mt-result">
    <div class="text-center border-bottom pb-3 mb-3">
        <h1 class="h3"><?=h($test['institute_name'] ?: 'Naukari Notice')?></h1>
        <div class="h5 text-primary"><?=h($test['title'])?></div>
        <?php if ($student): ?><div><?=h($student['name'])?><?php if ($student['class_name'] !== ''): ?> · Class <?=h($student['class_name'])?><?php endif; ?></div><?php endif; ?>
    </div>
    <div class="mt-score-grid">
        <div class="mt-score"><strong><?=number_format($result['score'],2)?></strong>/ <?=number_format($result['maximumScore'],2)?></div>
        <div class="mt-score"><strong><?=$result['correct']?></strong>Correct</div>
        <div class="mt-score"><strong><?=$result['wrong']?></strong>Incorrect</div>
        <div class="mt-score"><strong><?=$result['blank']?></strong>Unanswered</div>
        <div class="mt-score"><strong><?=number_format($result['percentage'],1)?>%</strong><?=$result['percentage'] >= (float)$test['passing_percentage'] ? 'Passed' : 'Needs Practice'?></div>
    </div>
    <button class="btn btn-primary mb-4" onclick="window.print()">Download / Print Marksheet</button>
    <?php foreach ($result['review'] as $index => $item): ?>
        <div class="mt-review-item">
            <strong>Q<?=$index+1?>. <?=h($item['question']['question_text'])?></strong>
            <div class="<?=$item['correct'] ? 'mt-correct' : 'mt-wrong'?>">Chosen answer: <?=h($item['chosen']['option_text'] ?? 'Not answered')?></div>
            <div class="mt-correct">Right answer: <?=h($item['right']['option_text'] ?? 'Not configured')?></div>
            <div>Marks: <?=number_format($item['awarded'],2)?></div>
            <?php if (!empty($item['question']['explanation'])): ?><div class="mt-explanation"><strong>Explanation:</strong> <?=nl2br(h($item['question']['explanation']))?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
<style>@media print{header,nav,footer,.btn{display:none!important}.mt-review-item{break-inside:avoid}}</style>
<?php elseif (!$questions): ?>
    <div class="alert alert-warning">No questions are available.</div>
<?php elseif ($error === ''): ?>
<form method="post" id="mockTestForm">
    <input type="hidden" name="submit_test" value="1">
    <div class="mt-runner">
        <section class="mt-main">
            <div class="mt-head"><div><h1 class="h4"><?=h($test['title'])?></h1><?php if ($student): ?><div><?=h($student['name'])?></div><?php endif; ?></div><div class="mt-timer" id="mtTimer" data-seconds="<?=(int)$test['duration_minutes']*60?>">00:00</div></div>
            <?php foreach ($questions as $index => $question): ?>
                <div class="mt-question<?=$index ? ' d-none' : ''?>" data-index="<?=$index?>">
                    <div>Question <?=$index+1?> of <?=count($questions)?></div>
                    <h2><?=nl2br(h($question['question_text']))?></h2>
                    <?php foreach ($question['options'] as $option): ?><label class="mt-option"><input type="radio" name="answer[<?=$question['id']?>]" value="<?=$option['id']?>"> <?=h($option['option_text'])?></label><?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <div class="mt-nav"><button type="button" class="btn btn-outline-secondary" id="prev">Previous</button><button type="button" class="btn btn-primary" id="next">Save & Next</button><button class="btn btn-success ms-auto" onclick="return confirm('Submit test?')">Submit Test</button></div>
        </section>
        <aside class="mt-side"><div class="mt-palette"><?php foreach ($questions as $index => $question): ?><button type="button" class="mt-qbtn<?=$index ? '' : ' active'?>" data-index="<?=$index?>"><?=$index+1?></button><?php endforeach; ?></div></aside>
    </div>
    <input type="hidden" name="time_taken" id="timeTaken">
</form>
<script>
(()=>{const form=document.getElementById('mockTestForm'),questions=[...document.querySelectorAll('.mt-question')],buttons=[...document.querySelectorAll('.mt-qbtn')],timer=document.getElementById('mtTimer');let current=0,left=Number(timer.dataset.seconds),total=left;function show(index){current=Math.max(0,Math.min(questions.length-1,index));questions.forEach((item,i)=>item.classList.toggle('d-none',i!==current));buttons.forEach((item,i)=>item.classList.toggle('active',i===current));}buttons.forEach(item=>item.onclick=()=>show(Number(item.dataset.index)));document.getElementById('prev').onclick=()=>show(current-1);document.getElementById('next').onclick=()=>show(current+1);(function tick(){timer.textContent=String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');document.getElementById('timeTaken').value=total-left;if(left--<=0){form.submit();return;}setTimeout(tick,1000);})();})();
</script>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>
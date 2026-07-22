<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = $conn->prepare("SELECT t.*, c.name AS category_name FROM mock_tests t LEFT JOIN mock_test_categories c ON c.id=t.category_id WHERE t.slug=? AND t.publication_status='published' LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$test = $stmt->get_result()->fetch_assoc();
if (!$test) { http_response_code(404); $pageTitle='Mock Test Not Found'; include 'includes/header.php'; include 'includes/navbar.php'; echo '<main class="container py-5"><div class="alert alert-warning">Mock test not found or not published.</div></main>'; include 'includes/footer.php'; exit; }

$qStmt = $conn->prepare("SELECT * FROM mock_test_questions WHERE test_id=? ORDER BY sort_order,id");
$qStmt->bind_param('i', $test['id']);
$qStmt->execute();
$qResult = $qStmt->get_result();
$questions=[];
while($q=$qResult->fetch_assoc()){
    $oStmt=$conn->prepare("SELECT id,option_text,is_correct FROM mock_test_options WHERE question_id=? ORDER BY sort_order,id");
    $oStmt->bind_param('i',$q['id']); $oStmt->execute();
    $q['options']=$oStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if ((int)$test['randomize_options']===1) shuffle($q['options']);
    $questions[]=$q;
}
if ((int)$test['randomize_questions']===1) shuffle($questions);

$resultData=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && $questions) {
    $answers=$_POST['answer'] ?? [];
    $timeTaken=max(0,(int)($_POST['time_taken'] ?? 0));
    $correct=0;$incorrect=0;$unanswered=0;$score=0.0;$review=[];
    foreach($questions as $q){
        $selected=isset($answers[$q['id']])?(int)$answers[$q['id']]:0;
        $correctOption=null;$selectedOption=null;
        foreach($q['options'] as $o){ if((int)$o['is_correct']===1)$correctOption=$o; if((int)$o['id']===$selected)$selectedOption=$o; }
        $qMarks=$q['marks']!==null?(float)$q['marks']:(float)$test['marks_per_correct'];
        $qNegative=$q['negative_marks']!==null?(float)$q['negative_marks']:(float)$test['negative_marks'];
        $isCorrect=$selected>0 && $correctOption && $selected===(int)$correctOption['id'];
        $awarded=0.0;
        if($selected===0){$unanswered++;}elseif($isCorrect){$correct++;$awarded=$qMarks;$score+=$qMarks;}else{$incorrect++;$awarded=-$qNegative;$score-=$qNegative;}
        $review[]=['question'=>$q,'selected'=>$selectedOption,'correct'=>$correctOption,'is_correct'=>$isCorrect,'awarded'=>$awarded];
    }
    $maxMarks=0.0; foreach($questions as $q){$maxMarks += $q['marks']!==null?(float)$q['marks']:(float)$test['marks_per_correct'];}
    $percentage=$maxMarks>0?max(0,($score/$maxMarks)*100):0;
    $token=session_id() ?: bin2hex(random_bytes(16));
    $aStmt=$conn->prepare("INSERT INTO mock_test_attempts(test_id,session_token,total_questions,correct_answers,incorrect_answers,unanswered,score,percentage,time_taken_seconds) VALUES(?,?,?,?,?,?,?,?,?)");
    $total=count($questions); $aStmt->bind_param('isiiiiddi',$test['id'],$token,$total,$correct,$incorrect,$unanswered,$score,$percentage,$timeTaken); $aStmt->execute();
    $attemptId=$conn->insert_id;
    $ansStmt=$conn->prepare("INSERT INTO mock_test_answers(attempt_id,question_id,selected_option_id,is_correct,marks_awarded) VALUES(?,?,?,?,?)");
    foreach($review as $r){$qid=(int)$r['question']['id'];$sid=$r['selected']?(int)$r['selected']['id']:null;$ok=$r['is_correct']?1:0;$award=(float)$r['awarded'];$ansStmt->bind_param('iiiid',$attemptId,$qid,$sid,$ok,$award);$ansStmt->execute();}
    $resultData=['correct'=>$correct,'incorrect'=>$incorrect,'unanswered'=>$unanswered,'score'=>$score,'max'=>$maxMarks,'percentage'=>$percentage,'time'=>$timeTaken,'review'=>$review];
}

$pageTitle=$test['title'].' - Mock Test';
$metaDescription='Take '.$test['title'].' online mock test with timer and instant result.';
$canonicalUrl=rtrim(SITE_URL,'/').'/mock-test/'.$test['slug'];
include 'includes/header.php'; include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/mock-tests.css'),ENT_QUOTES,'UTF-8') ?>">
<main class="mt-page"><div class="container">
<?php if ($resultData): ?>
<section class="mt-result"><h1 class="h3"><?= htmlspecialchars($test['title']) ?> Result</h1>
<div class="mt-score-grid"><div class="mt-score"><strong><?= number_format($resultData['score'],2) ?></strong>Score / <?= number_format($resultData['max'],2) ?></div><div class="mt-score"><strong><?= $resultData['correct'] ?></strong>Correct</div><div class="mt-score"><strong><?= $resultData['incorrect'] ?></strong>Incorrect</div><div class="mt-score"><strong><?= $resultData['unanswered'] ?></strong>Unanswered</div><div class="mt-score"><strong><?= number_format($resultData['percentage'],1) ?>%</strong><?= $resultData['percentage'] >= (float)$test['passing_percentage'] ? 'Passed' : 'Needs Practice' ?></div></div>
<div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="<?= htmlspecialchars(SITE_URL.'/mock-test/'.$test['slug']) ?>">Retry Test</a><a class="btn btn-outline-secondary" href="<?= htmlspecialchars(SITE_URL.'/mock-tests') ?>">All Mock Tests</a></div>
<?php if ((int)$test['show_answers']===1): ?><hr><h2 class="h4">Answer Review</h2><?php foreach($resultData['review'] as $i=>$r): ?><div class="mt-review-item"><strong>Q<?= $i+1 ?>. <?= htmlspecialchars($r['question']['question_text']) ?></strong><div class="mt-2 <?= $r['is_correct']?'mt-correct':'mt-wrong' ?>">Your answer: <?= htmlspecialchars($r['selected']['option_text'] ?? 'Not answered') ?></div><div class="mt-correct">Correct answer: <?= htmlspecialchars($r['correct']['option_text'] ?? 'Not configured') ?></div><?php if(!empty($r['question']['explanation'])):?><div class="mt-explanation"><strong>Explanation:</strong> <?= nl2br(htmlspecialchars($r['question']['explanation'])) ?></div><?php endif;?></div><?php endforeach; ?><?php endif; ?>
</section>
<?php elseif (!$questions): ?><div class="alert alert-warning">This test has no questions yet.</div>
<?php else: ?>
<form method="post" id="mockTestForm">
<div class="mt-runner"><section class="mt-main"><div class="mt-head"><div><span class="badge bg-primary"><?= htmlspecialchars($test['category_name'] ?: 'Mock Test') ?></span><h1 class="h4 mt-1 mb-0"><?= htmlspecialchars($test['title']) ?></h1><?php if (!empty($test['exam_name'])): ?><div class="text-muted mt-1"><strong>Exam:</strong> <?= htmlspecialchars($test['exam_name']) ?></div><?php endif; ?></div><div class="mt-timer" id="mtTimer" data-seconds="<?= (int)$test['duration_minutes']*60 ?>">00:00</div></div>
<?php if (!empty($test['instructions'])): ?><div class="alert alert-info mb-3"><strong>Instructions:</strong><div class="mt-1"><?= nl2br(htmlspecialchars($test['instructions'])) ?></div></div><?php endif; ?>
<?php foreach($questions as $index=>$q): ?><div class="mt-question<?= $index===0?'':' d-none' ?>" data-index="<?= $index ?>" data-qid="<?= (int)$q['id'] ?>"><div class="text-muted small mb-2">Question <?= $index+1 ?> of <?= count($questions) ?></div><h2><?= nl2br(htmlspecialchars($q['question_text'])) ?></h2><?php foreach($q['options'] as $o): ?><label class="mt-option"><input type="radio" name="answer[<?= (int)$q['id'] ?>]" value="<?= (int)$o['id'] ?>"> <?= htmlspecialchars($o['option_text']) ?></label><?php endforeach; ?></div><?php endforeach; ?>
<div class="mt-nav"><button type="button" class="btn btn-outline-secondary" id="mtPrev">Previous</button><button type="button" class="btn btn-outline-primary" id="mtReview">Mark for Review</button><button type="button" class="btn btn-outline-danger" id="mtClear">Clear</button><button type="button" class="btn btn-primary" id="mtNext">Save & Next</button><button type="submit" class="btn btn-success ms-auto" onclick="return confirm('Submit this test now?')">Submit Test</button></div></section>
<aside class="mt-side"><div class="mt-head"><strong>Question Palette</strong></div><div class="mt-palette"><?php foreach($questions as $i=>$q): ?><button type="button" class="mt-qbtn<?= $i===0?' active':'' ?>" data-index="<?= $i ?>"><?= $i+1 ?></button><?php endforeach; ?></div><div class="mt-legend"><span>🟢 Answered</span><span>🔴 Not answered</span><span>🟣 Marked for review</span><span>⚪ Not visited</span></div></aside></div>
<input type="hidden" name="time_taken" id="mtTimeTaken" value="0"></form>
<script>
(()=>{const form=document.getElementById('mockTestForm'),qs=[...document.querySelectorAll('.mt-question')],pbs=[...document.querySelectorAll('.mt-qbtn')],timer=document.getElementById('mtTimer');let current=0,left=Number(timer.dataset.seconds),started=left,review=new Set(),visited=new Set([0]);function state(i){const q=qs[i],checked=q.querySelector('input:checked');pbs[i].classList.remove('answered','review','not-answered');if(review.has(i))pbs[i].classList.add('review');else if(checked)pbs[i].classList.add('answered');else if(visited.has(i))pbs[i].classList.add('not-answered')}function show(i){state(current);current=Math.max(0,Math.min(qs.length-1,i));visited.add(current);qs.forEach((q,x)=>q.classList.toggle('d-none',x!==current));pbs.forEach((b,x)=>b.classList.toggle('active',x===current));state(current)}pbs.forEach(b=>b.onclick=()=>show(Number(b.dataset.index)));document.getElementById('mtPrev').onclick=()=>show(current-1);document.getElementById('mtNext').onclick=()=>show(current+1);document.getElementById('mtReview').onclick=()=>{review.has(current)?review.delete(current):review.add(current);state(current)};document.getElementById('mtClear').onclick=()=>{qs[current].querySelectorAll('input').forEach(x=>x.checked=false);state(current)};form.addEventListener('change',()=>state(current));const tick=()=>{const m=Math.floor(left/60),s=left%60;timer.textContent=String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');document.getElementById('mtTimeTaken').value=started-left;if(left<=0){form.submit();return}left--;setTimeout(tick,1000)};tick()})();
</script>
<?php endif; ?>
</div></main><?php include 'includes/footer.php'; ?>
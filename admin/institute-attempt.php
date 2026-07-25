<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Student Attempt Details';

function iadH($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function iadHasColumn(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    } catch (Throwable $e) {
        return false;
    }
}

$attemptId = max(0, (int)($_GET['id'] ?? 0));
if ($attemptId < 1) {
    http_response_code(400);
    exit('Attempt ID is required.');
}

$hasStatus = iadHasColumn($conn, 'mock_test_attempts', 'status');
$hasSubmittedAt = iadHasColumn($conn, 'mock_test_attempts', 'submitted_at');
$hasCreatedAt = iadHasColumn($conn, 'mock_test_attempts', 'created_at');
$hasStartedAt = iadHasColumn($conn, 'mock_test_attempts', 'started_at');
$hasClass = iadHasColumn($conn, 'mock_test_attempts', 'class_name');
$hasMobile = iadHasColumn($conn, 'mock_test_attempts', 'mobile');
$hasEmail = iadHasColumn($conn, 'mock_test_attempts', 'email');
$hasExplanation = iadHasColumn($conn, 'mock_test_questions', 'explanation');
$hasMarksAwarded = iadHasColumn($conn, 'mock_test_answers', 'marks_awarded');

$completedExpr = $hasSubmittedAt ? 'a.submitted_at' : ($hasCreatedAt ? 'a.created_at' : ($hasStartedAt ? 'a.started_at' : 'NULL'));
$classExpr = $hasClass ? 'a.class_name' : "'' AS class_name";
$mobileExpr = $hasMobile ? 'a.mobile' : "'' AS mobile";
$emailExpr = $hasEmail ? 'a.email' : "'' AS email";
$statusWhere = $hasStatus ? " AND a.status='submitted'" : '';

$attempt = null;
$answers = [];
$error = '';

try {
    $sql = "SELECT a.id,a.test_id,a.student_name,$classExpr,$mobileExpr,$emailExpr,
                   a.total_questions,a.correct_answers,a.incorrect_answers,a.unanswered,
                   a.score,a.percentage,a.time_taken_seconds,$completedExpr AS completed_at,
                   t.title,t.passing_percentage,t.institute_id,
                   i.name AS institute_name,i.code AS institute_code
            FROM mock_test_attempts a
            JOIN mock_tests t ON t.id=a.test_id
            LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
            WHERE a.id=? AND t.visibility='private'$statusWhere
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $attemptId);
    $stmt->execute();
    $attempt = $stmt->get_result()->fetch_assoc();

    if (!$attempt) {
        http_response_code(404);
        exit('Completed private-test attempt not found.');
    }

    $explanationSelect = $hasExplanation ? 'q.explanation' : "'' AS explanation";
    $marksSelect = $hasMarksAwarded ? 'ans.marks_awarded' : '0 AS marks_awarded';
    $sql = "SELECT q.id AS question_id,q.question_text,$explanationSelect,
                   ans.selected_option_id,ans.is_correct,$marksSelect,
                   chosen.option_text AS chosen_option,
                   (SELECT correct.option_text
                      FROM mock_test_options correct
                     WHERE correct.question_id=q.id AND correct.is_correct=1
                     ORDER BY correct.sort_order,correct.id LIMIT 1) AS correct_option
            FROM mock_test_answers ans
            JOIN mock_test_questions q ON q.id=ans.question_id
            LEFT JOIN mock_test_options chosen ON chosen.id=ans.selected_option_id
            WHERE ans.attempt_id=?
            ORDER BY q.sort_order,q.id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $attemptId);
    $stmt->execute();
    $answers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$passed = $attempt ? (float)$attempt['percentage'] >= (float)$attempt['passing_percentage'] : false;
$completedTimestamp = $attempt && !empty($attempt['completed_at']) ? strtotime((string)$attempt['completed_at']) : false;
$referenceDate = $completedTimestamp ? date('Ymd', $completedTimestamp) : date('Ymd');
$verificationId = 'NN-' . $referenceDate . '-' . str_pad((string)$attemptId, 6, '0', STR_PAD_LEFT);

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.attempt-shell{max-width:1100px;margin:0 auto}.attempt-card{border:0;border-radius:18px;box-shadow:0 10px 30px rgba(15,23,42,.08)}
.certificate{overflow:hidden;border:1px solid #dbe4ef;border-radius:22px;background:#fff;box-shadow:0 20px 55px rgba(15,23,42,.12)}
.certificate-brand{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:18px 25px;background:#07152c;color:#fff;border-bottom:4px solid #f7bf25}.certificate-brand strong{font-size:1.35rem}.certificate-brand span{color:#ef3340}.certificate-mode{font-size:.7rem;letter-spacing:.12em;color:#f7bf25;text-align:right}
.certificate-hero{text-align:center;padding:30px 20px;background:linear-gradient(135deg,#173f8c,#245fc8,#11a5bd);color:#fff}.certificate-org{font-size:clamp(1.7rem,5vw,3rem);font-weight:900;color:#ffd447;text-transform:uppercase;line-height:1.05}.certificate-title{font-size:clamp(1.2rem,3vw,1.85rem);font-weight:800;margin-top:14px}
.certificate-grid,.certificate-stats{display:grid;gap:10px;padding:20px 25px}.certificate-grid{grid-template-columns:repeat(3,1fr)}.certificate-stats{grid-template-columns:repeat(5,1fr);padding-top:0}.certificate-grid>div,.certificate-stats>div{border:1px solid #dbe4ef;border-radius:12px;padding:12px;background:#f9fbfe}.certificate-stats>div{text-align:center;border-top:4px solid #2563eb}.certificate-grid small,.certificate-stats small{display:block;color:#64748b;text-transform:uppercase;font-size:.68rem}.certificate-grid strong,.certificate-stats strong{display:block;margin-top:4px}
.answer-item{border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin-bottom:12px;background:#fff}.answer-number{width:34px;height:34px;display:inline-grid;place-items:center;border-radius:50%;background:#111827;color:#fff;font-weight:800}.answer-option{padding:8px 10px;border-radius:10px;background:#f8fafc}
@media(max-width:767px){.certificate-grid{grid-template-columns:repeat(2,1fr);padding:15px}.certificate-stats{grid-template-columns:repeat(2,1fr);padding:0 15px 15px}.certificate-stats>div:first-child{grid-column:span 2}.certificate-brand{align-items:flex-start;flex-direction:column}.certificate-mode{text-align:left}}
@media print{
    body *{visibility:hidden!important}.print-area,.print-area *{visibility:visible!important}.print-area{position:absolute;left:0;top:0;width:100%;margin:0!important}.print-hide{display:none!important}.certificate{box-shadow:none;border-radius:0}.certificate-grid,.certificate-stats{break-inside:avoid}.answer-item{break-inside:avoid}
}
</style>
<div class="container-fluid attempt-shell">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4 print-hide">
        <div><h2 class="mb-1"><i class="bi bi-person-vcard me-2"></i>Student Attempt Details</h2><p class="text-muted mb-0">Verified private-test result and question-by-question review.</p></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="<?=iadH(SITE_URL)?>/admin/institute-results.php?institute_id=<?=(int)$attempt['institute_id']?>&test_id=<?=(int)$attempt['test_id']?>"><i class="bi bi-arrow-left me-1"></i>Completed Students</a><button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Marksheet</button></div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-danger print-hide"><?=iadH($error)?></div><?php endif; ?>

    <?php if ($attempt): ?>
    <div class="print-area">
        <section class="certificate mb-4">
            <div class="certificate-brand"><div><strong>Naukari<span>Notice</span></strong><div class="small">ONLINE EXAMINATION SYSTEM</div></div><div class="certificate-mode">PRIVATE TEST · CERTIFICATE OF PERFORMANCE</div></div>
            <div class="certificate-hero"><div class="small opacity-75">ORGANISATION</div><div class="certificate-org"><?=iadH($attempt['institute_name'] ?: 'Institute')?></div><div class="certificate-title"><?=iadH($attempt['title'])?></div><div class="small mt-2">Verification ID: <?=iadH($verificationId)?></div></div>
            <div class="certificate-grid">
                <div><small>Candidate</small><strong><?=iadH($attempt['student_name'] ?: 'Student')?></strong></div>
                <div><small>Class</small><strong><?=iadH($attempt['class_name'] ?: '—')?></strong></div>
                <div><small>Completed</small><strong><?=iadH($attempt['completed_at'] ?: '—')?></strong></div>
                <div><small>Mobile</small><strong><?=iadH($attempt['mobile'] ?: '—')?></strong></div>
                <div><small>Email</small><strong><?=iadH($attempt['email'] ?: '—')?></strong></div>
                <div><small>Status</small><strong class="<?=$passed ? 'text-success' : 'text-danger'?>"><?=$passed ? 'PASSED' : 'NEEDS PRACTICE'?></strong></div>
            </div>
            <div class="certificate-stats">
                <div><small>Score</small><strong><?=number_format((float)$attempt['score'],2)?></strong></div>
                <div><small>Correct</small><strong><?=(int)$attempt['correct_answers']?></strong></div>
                <div><small>Incorrect</small><strong><?=(int)$attempt['incorrect_answers']?></strong></div>
                <div><small>Unanswered</small><strong><?=(int)$attempt['unanswered']?></strong></div>
                <div><small>Percentage</small><strong><?=number_format((float)$attempt['percentage'],1)?>%</strong></div>
            </div>
            <div class="px-4 pb-4 d-flex flex-wrap justify-content-between gap-2 small text-muted"><span>Time taken: <?=gmdate('H:i:s', max(0, (int)$attempt['time_taken_seconds']))?></span><span>Passing percentage: <?=number_format((float)$attempt['passing_percentage'],1)?>%</span><span>Powered by NaukariNotice</span></div>
        </section>

        <section class="card attempt-card">
            <div class="card-header bg-white"><h3 class="h5 mb-0">Detailed Answer Sheet</h3><small class="text-muted"><?=count($answers)?> recorded answer(s)</small></div>
            <div class="card-body">
                <?php if (!$answers): ?><div class="alert alert-info mb-0">No detailed answers were recorded for this attempt.</div><?php endif; ?>
                <?php foreach ($answers as $index => $answer): $isCorrect = (int)$answer['is_correct'] === 1; ?>
                    <article class="answer-item">
                        <div class="d-flex align-items-start gap-3"><span class="answer-number"><?=$index + 1?></span><div class="flex-grow-1"><h4 class="h6 mb-3"><?=nl2br(iadH($answer['question_text']))?></h4>
                            <div class="row g-2">
                                <div class="col-md-6"><div class="answer-option border <?=$isCorrect ? 'border-success' : 'border-danger'?>"><small class="text-muted d-block">Student Answer</small><strong class="<?=$isCorrect ? 'text-success' : 'text-danger'?>"><?=iadH($answer['chosen_option'] ?: 'Not answered')?></strong></div></div>
                                <div class="col-md-6"><div class="answer-option border border-success"><small class="text-muted d-block">Correct Answer</small><strong class="text-success"><?=iadH($answer['correct_option'] ?: 'Not configured')?></strong></div></div>
                            </div>
                            <?php if ($answer['explanation'] !== ''): ?><div class="mt-3"><strong>Explanation:</strong> <?=nl2br(iadH($answer['explanation']))?></div><?php endif; ?>
                            <div class="mt-2 small"><span class="badge bg-<?=$isCorrect ? 'success' : 'danger'?>"><?=$isCorrect ? 'Correct' : 'Incorrect / Unanswered'?></span> <span class="text-muted ms-2">Marks awarded: <?=number_format((float)$answer['marks_awarded'],2)?></span></div>
                        </div></div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
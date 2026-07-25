<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Institute Test Analytics';

function iaH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function iaHasColumn(mysqli $conn, string $table, string $column): bool {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    } catch (Throwable $e) { return false; }
}

$instituteId = max(0, (int)($_GET['institute_id'] ?? 0));
$testId = max(0, (int)($_GET['test_id'] ?? 0));
$hasStatus = iaHasColumn($conn, 'mock_test_attempts', 'status');
$hasSubmittedAt = iaHasColumn($conn, 'mock_test_attempts', 'submitted_at');
$hasCreatedAt = iaHasColumn($conn, 'mock_test_attempts', 'created_at');
$hasStartedAt = iaHasColumn($conn, 'mock_test_attempts', 'started_at');
$hasStudentId = iaHasColumn($conn, 'mock_test_attempts', 'student_id');
$hasClass = iaHasColumn($conn, 'mock_test_attempts', 'class_name');
$hasAnswerTime = iaHasColumn($conn, 'mock_test_answers', 'time_spent_seconds');
$completedExpr = $hasSubmittedAt ? 'a.submitted_at' : ($hasCreatedAt ? 'a.created_at' : ($hasStartedAt ? 'a.started_at' : 'NULL'));
$statusJoin = $hasStatus ? " AND a.status='submitted'" : '';

$institutes = [];
$tests = [];
$summary = ['tests'=>0,'attempts'=>0,'candidates'=>0,'average'=>0,'pass_rate'=>0,'today'=>0];
$testRows = [];
$topRows = [];
$questionRows = [];
$error = '';

try {
    $instituteSql = iaHasColumn($conn, 'mock_test_institutes', 'status')
        ? 'SELECT id,name,code FROM mock_test_institutes WHERE status=1 ORDER BY name'
        : 'SELECT id,name,code FROM mock_test_institutes ORDER BY name';
    $result = $conn->query($instituteSql);
    while ($result && $row = $result->fetch_assoc()) $institutes[] = $row;

    if ($instituteId > 0) {
        $stmt = $conn->prepare("SELECT id,title FROM mock_tests WHERE institute_id=? AND visibility='private' ORDER BY title");
        $stmt->bind_param('i', $instituteId); $stmt->execute();
        $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if ($testId > 0) {
            $validTest = false;
            foreach ($tests as $test) {
                if ((int)$test['id'] === $testId) { $validTest = true; break; }
            }
            if (!$validTest) $testId = 0;
        }

        $filterTest = $testId > 0 ? ' AND t.id=' . $testId : '';
        $candidateExpr = $hasStudentId
            ? "COUNT(DISTINCT CASE WHEN a.student_id IS NOT NULL AND a.student_id>0 THEN CONCAT('id:',a.student_id) ELSE CONCAT('name:',COALESCE(a.student_name,'')) END)"
            : 'COUNT(DISTINCT a.student_name)';
        $todayExpr = $completedExpr !== 'NULL' ? "SUM(DATE($completedExpr)=CURDATE())" : '0';
        $sql = "SELECT COUNT(DISTINCT t.id) tests,
                       COUNT(a.id) attempts,
                       $candidateExpr candidates,
                       COALESCE(AVG(a.percentage),0) average_score,
                       COALESCE(AVG(CASE WHEN a.percentage>=t.passing_percentage THEN 100 ELSE 0 END),0) pass_rate,
                       COALESCE($todayExpr,0) today_attempts
                FROM mock_tests t
                LEFT JOIN mock_test_attempts a ON a.test_id=t.id$statusJoin
                WHERE t.institute_id=? AND t.visibility='private'$filterTest";
        $stmt = $conn->prepare($sql); $stmt->bind_param('i',$instituteId); $stmt->execute();
        if ($row = $stmt->get_result()->fetch_assoc()) {
            $summary = ['tests'=>(int)$row['tests'],'attempts'=>(int)$row['attempts'],'candidates'=>(int)$row['candidates'],'average'=>(float)$row['average_score'],'pass_rate'=>(float)$row['pass_rate'],'today'=>(int)$row['today_attempts']];
        }

        $sql = "SELECT t.id,t.title,t.publication_status,t.passing_percentage,
                       COUNT(a.id) attempts,
                       COALESCE(AVG(a.percentage),0) average_score,
                       COALESCE(AVG(CASE WHEN a.percentage>=t.passing_percentage THEN 100 ELSE 0 END),0) pass_rate,
                       COALESCE(MAX(a.percentage),0) best_score
                FROM mock_tests t
                LEFT JOIN mock_test_attempts a ON a.test_id=t.id$statusJoin
                WHERE t.institute_id=? AND t.visibility='private'$filterTest
                GROUP BY t.id,t.title,t.publication_status,t.passing_percentage
                ORDER BY t.id DESC";
        $stmt=$conn->prepare($sql);$stmt->bind_param('i',$instituteId);$stmt->execute();$testRows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $classSelect = $hasClass ? 'a.class_name' : "'' AS class_name";
        $sql = "SELECT a.id,a.student_name,$classSelect,a.score,a.percentage,a.time_taken_seconds,t.title,$completedExpr AS completed_at
                FROM mock_test_attempts a JOIN mock_tests t ON t.id=a.test_id
                WHERE t.institute_id=? AND t.visibility='private'$filterTest" . ($hasStatus ? " AND a.status='submitted'" : '') . "
                ORDER BY a.percentage DESC,a.time_taken_seconds ASC,a.id ASC LIMIT 10";
        $stmt=$conn->prepare($sql);$stmt->bind_param('i',$instituteId);$stmt->execute();$topRows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if ($testId > 0) {
            $answerStatusJoin = $hasStatus ? " AND qa.status='submitted'" : '';
            $averageSecondsExpr = $hasAnswerTime
                ? 'COALESCE(AVG(CASE WHEN qa.id IS NOT NULL THEN ans.time_spent_seconds END),0)'
                : '0';
            $sql = "SELECT q.id,q.question_text,
                           COUNT(qa.id) total_answers,
                           SUM(CASE WHEN qa.id IS NOT NULL AND ans.is_correct=1 THEN 1 ELSE 0 END) correct_answers,
                           $averageSecondsExpr average_seconds
                    FROM mock_test_questions q
                    LEFT JOIN mock_test_answers ans ON ans.question_id=q.id
                    LEFT JOIN mock_test_attempts qa ON qa.id=ans.attempt_id AND qa.test_id=q.test_id$answerStatusJoin
                    WHERE q.test_id=?
                    GROUP BY q.id,q.question_text,q.sort_order
                    ORDER BY (SUM(CASE WHEN qa.id IS NOT NULL AND ans.is_correct=1 THEN 1 ELSE 0 END)/NULLIF(COUNT(qa.id),0)) ASC,q.sort_order,q.id";
            $stmt=$conn->prepare($sql);$stmt->bind_param('i',$testId);$stmt->execute();$questionRows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
    }
} catch (Throwable $e) { $error = $e->getMessage(); }

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.analytics-hero{padding:24px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#0f766e,#2563eb 60%,#7c3aed);box-shadow:0 14px 36px rgba(37,99,235,.22)}
.metric{border:0;border-radius:17px;box-shadow:0 8px 25px rgba(15,23,42,.07)}.metric-icon{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;background:#eef4ff;color:#2563eb;font-size:1.25rem}.panel{border:0;border-radius:17px;box-shadow:0 8px 25px rgba(15,23,42,.07)}.progress{height:8px}.rank-badge{width:32px;height:32px;border-radius:50%;display:inline-grid;place-items:center;background:#111827;color:#fff;font-weight:700}.question-text{max-width:540px;white-space:normal}.soft-chip{display:inline-flex;padding:5px 9px;border-radius:999px;background:#f1f5f9;font-size:.8rem;font-weight:700}
</style>
<div class="container-fluid">
<div class="analytics-hero d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4"><div><h2 class="mb-1"><i class="bi bi-graph-up-arrow me-2"></i>Institute Test Analytics</h2><p class="mb-0 opacity-75">Performance, pass rate, toppers and question-level insights.</p></div><div class="d-flex gap-2 flex-wrap"><a class="btn btn-light" href="<?=iaH(SITE_URL)?>/admin/institute-results.php<?= $instituteId > 0 ? '?institute_id=' . $instituteId . ($testId > 0 ? '&test_id=' . $testId : '') : '' ?>"><i class="bi bi-people-fill me-1"></i>Completed Students</a><a class="btn btn-outline-light" href="<?=iaH(SITE_URL)?>/admin/institution-mock-tests.php"><i class="bi bi-buildings me-1"></i>Institution Tests</a></div></div>
<?php if($error!==''):?><div class="alert alert-danger"><?=iaH($error)?></div><?php endif;?>
<form method="get" class="card panel mb-4"><div class="card-body"><div class="row g-3 align-items-end"><div class="col-md-5"><label class="form-label fw-semibold">Institute</label><select class="form-select" name="institute_id" onchange="this.form.test_id.value='0';this.form.submit()"><option value="0">Select institute</option><?php foreach($institutes as $inst):?><option value="<?=(int)$inst['id']?>" <?=$instituteId===(int)$inst['id']?'selected':''?>><?=iaH($inst['name'])?></option><?php endforeach;?></select></div><div class="col-md-5"><label class="form-label fw-semibold">Private Test</label><select class="form-select" name="test_id"><option value="0">All private tests</option><?php foreach($tests as $test):?><option value="<?=(int)$test['id']?>" <?=$testId===(int)$test['id']?'selected':''?>><?=iaH($test['title'])?></option><?php endforeach;?></select></div><div class="col-md-2"><button class="btn btn-primary w-100">View Analytics</button></div></div></div></form>
<?php if($instituteId>0):?>
<div class="row g-3 mb-4">
<?php $metrics=[['Tests',$summary['tests'],'bi-journal-check'],['Attempts',$summary['attempts'],'bi-clipboard-data'],['Candidates',$summary['candidates'],'bi-people'],['Average',number_format($summary['average'],1).'%','bi-speedometer2'],['Pass Rate',number_format($summary['pass_rate'],1).'%','bi-award'],['Today',$summary['today'],'bi-calendar-check']];foreach($metrics as $m):?><div class="col-6 col-xl-2"><div class="card metric h-100"><div class="card-body d-flex align-items-center gap-3"><div class="metric-icon"><i class="bi <?=$m[2]?>"></i></div><div><div class="small text-muted"><?=$m[0]?></div><div class="fs-4 fw-bold"><?=$m[1]?></div></div></div></div></div><?php endforeach;?>
</div>
<div class="card panel mb-4"><div class="card-header bg-white d-flex flex-wrap justify-content-between gap-2 align-items-center"><div><h3 class="h5 mb-0">Test Performance</h3><small class="text-muted">Average, pass rate and best result</small></div><a class="btn btn-success btn-sm" href="<?=iaH(SITE_URL)?>/admin/export-institute-results.php?institute_id=<?=$instituteId?>&test_id=<?=$testId?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a></div><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Test</th><th>Status</th><th>Attempts</th><th>Average</th><th>Pass Rate</th><th>Best</th><th>Students</th></tr></thead><tbody><?php if(!$testRows):?><tr><td colspan="7" class="text-center text-muted py-4">No private tests found.</td></tr><?php endif;?><?php foreach($testRows as $row):?><tr><td><strong><?=iaH($row['title'])?></strong></td><td><span class="badge bg-<?=$row['publication_status']==='published'?'success':'secondary'?>"><?=iaH(ucfirst($row['publication_status']))?></span></td><td><?=(int)$row['attempts']?></td><td style="min-width:150px"><div class="d-flex justify-content-between small"><span><?=number_format((float)$row['average_score'],1)?>%</span></div><div class="progress"><div class="progress-bar" style="width:<?=min(100,max(0,(float)$row['average_score']))?>%"></div></div></td><td><?=number_format((float)$row['pass_rate'],1)?>%</td><td><?=number_format((float)$row['best_score'],1)?>%</td><td><a class="btn btn-sm btn-outline-primary" href="<?=iaH(SITE_URL)?>/admin/institute-results.php?institute_id=<?=$instituteId?>&test_id=<?=(int)$row['id']?>">View</a></td></tr><?php endforeach;?></tbody></table></div></div>
<div class="card panel mb-4"><div class="card-header bg-white"><h3 class="h5 mb-0">Top Performers</h3></div><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Rank</th><th>Candidate</th><th>Test</th><th>Score</th><th>Percentage</th><th>Time</th><th>Completed</th><th>Details</th></tr></thead><tbody><?php if(!$topRows):?><tr><td colspan="8" class="text-center text-muted py-4">No completed attempts yet.</td></tr><?php endif;?><?php foreach($topRows as $index=>$row):?><tr><td><span class="rank-badge"><?=$index+1?></span></td><td><strong><?=iaH($row['student_name']?:'Student')?></strong><br><small class="text-muted"><?=iaH($row['class_name']?:'—')?></small></td><td><?=iaH($row['title'])?></td><td><?=number_format((float)$row['score'],2)?></td><td><span class="soft-chip"><?=number_format((float)$row['percentage'],1)?>%</span></td><td><?=gmdate('H:i:s',max(0,(int)$row['time_taken_seconds']))?></td><td><?=iaH($row['completed_at']?:'—')?></td><td><a class="btn btn-sm btn-primary" href="<?=iaH(SITE_URL)?>/admin/institute-attempt.php?id=<?=(int)$row['id']?>">View</a></td></tr><?php endforeach;?></tbody></table></div></div>
<?php if($testId>0):?><div class="card panel"><div class="card-header bg-white"><h3 class="h5 mb-0">Question Difficulty Analysis</h3><small class="text-muted">Questions with the lowest success rate appear first.</small></div><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>#</th><th>Question</th><th>Answers</th><th>Correct</th><th>Success Rate</th><th>Avg. Time</th><th>Difficulty</th></tr></thead><tbody><?php if(!$questionRows):?><tr><td colspan="7" class="text-center text-muted py-4">No answer analytics available.</td></tr><?php endif;?><?php foreach($questionRows as $index=>$row):$rate=(int)$row['total_answers']>0?((int)$row['correct_answers']/(int)$row['total_answers']*100):0;$difficulty=$rate<40?'Hard':($rate<70?'Medium':'Easy');?><tr><td><?=$index+1?></td><td class="question-text"><?=iaH($row['question_text'])?></td><td><?=(int)$row['total_answers']?></td><td><?=(int)$row['correct_answers']?></td><td><?=number_format($rate,1)?>%</td><td><?=$hasAnswerTime?number_format((float)$row['average_seconds'],1).'s':'—'?></td><td><span class="badge bg-<?=$difficulty==='Hard'?'danger':($difficulty==='Medium'?'warning text-dark':'success')?>"><?=$difficulty?></span></td></tr><?php endforeach;?></tbody></table></div></div><?php endif;?>
<?php else:?><div class="alert alert-info">Select an institute to view its examination analytics.</div><?php endif;?>
</div>
<?php include 'includes/footer.php'; ?>
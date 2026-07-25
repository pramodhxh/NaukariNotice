<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Completed Students';

function irH($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function irHasColumn(mysqli $conn, string $table, string $column): bool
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

function irBind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types !== '' && $params) {
        $stmt->bind_param($types, ...$params);
    }
}

$instituteId = max(0, (int)($_GET['institute_id'] ?? 0));
$testId = max(0, (int)($_GET['test_id'] ?? 0));
$resultStatus = (string)($_GET['result_status'] ?? 'all');
$resultStatus = in_array($resultStatus, ['all', 'pass', 'fail'], true) ? $resultStatus : 'all';
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$institutes = [];
$tests = [];
$rows = [];
$summary = ['attempts' => 0, 'candidates' => 0, 'average' => 0.0, 'pass_rate' => 0.0, 'best' => 0.0];
$totalRows = 0;
$error = '';

$hasStatus = irHasColumn($conn, 'mock_test_attempts', 'status');
$hasSubmittedAt = irHasColumn($conn, 'mock_test_attempts', 'submitted_at');
$hasCreatedAt = irHasColumn($conn, 'mock_test_attempts', 'created_at');
$hasStartedAt = irHasColumn($conn, 'mock_test_attempts', 'started_at');
$hasStudentId = irHasColumn($conn, 'mock_test_attempts', 'student_id');
$hasClass = irHasColumn($conn, 'mock_test_attempts', 'class_name');
$hasMobile = irHasColumn($conn, 'mock_test_attempts', 'mobile');
$hasEmail = irHasColumn($conn, 'mock_test_attempts', 'email');

$completedExpr = $hasSubmittedAt ? 'a.submitted_at' : ($hasCreatedAt ? 'a.created_at' : ($hasStartedAt ? 'a.started_at' : 'NULL'));
$orderExpr = $completedExpr !== 'NULL' ? $completedExpr : 'a.id';
$classExpr = $hasClass ? 'a.class_name' : "'' AS class_name";
$mobileExpr = $hasMobile ? 'a.mobile' : "'' AS mobile";
$emailExpr = $hasEmail ? 'a.email' : "'' AS email";

try {
    $instituteSql = irHasColumn($conn, 'mock_test_institutes', 'status')
        ? 'SELECT id,name,code FROM mock_test_institutes WHERE status=1 ORDER BY name'
        : 'SELECT id,name,code FROM mock_test_institutes ORDER BY name';
    $result = $conn->query($instituteSql);
    while ($result && $row = $result->fetch_assoc()) {
        $institutes[] = $row;
    }

    if ($instituteId > 0) {
        $stmt = $conn->prepare("SELECT id,title FROM mock_tests WHERE institute_id=? AND visibility='private' ORDER BY title");
        $stmt->bind_param('i', $instituteId);
        $stmt->execute();
        $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $where = ["t.visibility='private'"];
    $params = [];
    $types = '';

    if ($hasStatus) {
        $where[] = "a.status='submitted'";
    }
    if ($instituteId > 0) {
        $where[] = 't.institute_id=?';
        $params[] = $instituteId;
        $types .= 'i';
    }
    if ($testId > 0) {
        $where[] = 't.id=?';
        $params[] = $testId;
        $types .= 'i';
    }
    if ($resultStatus === 'pass') {
        $where[] = 'a.percentage>=t.passing_percentage';
    } elseif ($resultStatus === 'fail') {
        $where[] = 'a.percentage<t.passing_percentage';
    }
    if ($search !== '') {
        $searchParts = ['a.student_name LIKE ?', 't.title LIKE ?', 'i.name LIKE ?'];
        if ($hasClass) $searchParts[] = 'a.class_name LIKE ?';
        if ($hasMobile) $searchParts[] = 'a.mobile LIKE ?';
        if ($hasEmail) $searchParts[] = 'a.email LIKE ?';
        $where[] = '(' . implode(' OR ', $searchParts) . ')';
        $like = '%' . $search . '%';
        foreach ($searchParts as $_) {
            $params[] = $like;
            $types .= 's';
        }
    }

    $whereSql = implode(' AND ', $where);
    $candidateExpr = $hasStudentId
        ? "COUNT(DISTINCT CASE WHEN a.student_id IS NOT NULL AND a.student_id>0 THEN CONCAT('id:',a.student_id) ELSE CONCAT('name:',COALESCE(a.student_name,'')) END)"
        : "COUNT(DISTINCT a.student_name)";

    $summarySql = "SELECT COUNT(a.id) attempts,
                          $candidateExpr candidates,
                          COALESCE(AVG(a.percentage),0) average_score,
                          COALESCE(AVG(CASE WHEN a.percentage>=t.passing_percentage THEN 100 ELSE 0 END),0) pass_rate,
                          COALESCE(MAX(a.percentage),0) best_score
                   FROM mock_test_attempts a
                   JOIN mock_tests t ON t.id=a.test_id
                   LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
                   WHERE $whereSql";
    $stmt = $conn->prepare($summarySql);
    irBind($stmt, $types, $params);
    $stmt->execute();
    if ($data = $stmt->get_result()->fetch_assoc()) {
        $summary = [
            'attempts' => (int)$data['attempts'],
            'candidates' => (int)$data['candidates'],
            'average' => (float)$data['average_score'],
            'pass_rate' => (float)$data['pass_rate'],
            'best' => (float)$data['best_score'],
        ];
        $totalRows = $summary['attempts'];
    }

    $listSql = "SELECT a.id,a.test_id,t.title,t.passing_percentage,
                       i.name AS institute_name,i.code AS institute_code,
                       a.student_name,$classExpr,$mobileExpr,$emailExpr,
                       a.total_questions,a.correct_answers,a.incorrect_answers,a.unanswered,
                       a.score,a.percentage,a.time_taken_seconds,$completedExpr AS completed_at
                FROM mock_test_attempts a
                JOIN mock_tests t ON t.id=a.test_id
                LEFT JOIN mock_test_institutes i ON i.id=t.institute_id
                WHERE $whereSql
                ORDER BY $orderExpr DESC,a.id DESC
                LIMIT ? OFFSET ?";
    $listParams = $params;
    $listTypes = $types . 'ii';
    $listParams[] = $perPage;
    $listParams[] = $offset;
    $stmt = $conn->prepare($listSql);
    irBind($stmt, $listTypes, $listParams);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$totalPages = max(1, (int)ceil($totalRows / $perPage));
$queryBase = $_GET;
unset($queryBase['page']);

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.results-hero{padding:24px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#172554,#1d4ed8 58%,#0891b2);box-shadow:0 14px 36px rgba(29,78,216,.22)}
.results-card{border:0;border-radius:17px;box-shadow:0 8px 25px rgba(15,23,42,.07)}
.metric-icon{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;background:#eef4ff;color:#1d4ed8;font-size:1.2rem}
.student-contact{font-size:.78rem;color:#64748b}.score-chip{display:inline-flex;min-width:70px;justify-content:center;padding:6px 10px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-weight:800}.nowrap{white-space:nowrap}
</style>
<div class="container-fluid">
    <div class="results-hero d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4">
        <div><h2 class="mb-1"><i class="bi bi-people-fill me-2"></i>Completed Students</h2><p class="mb-0 opacity-75">Search private-test attempts, review answer sheets and print marksheets.</p></div>
        <div class="d-flex gap-2 flex-wrap"><a class="btn btn-light" href="<?=irH(SITE_URL)?>/admin/institution-mock-tests.php"><i class="bi bi-buildings me-1"></i>Institutes &amp; Tests</a><a class="btn btn-outline-light" href="<?=irH(SITE_URL)?>/admin/institute-analytics.php<?= $instituteId > 0 ? '?institute_id=' . $instituteId . ($testId > 0 ? '&test_id=' . $testId : '') : '' ?>"><i class="bi bi-graph-up-arrow me-1"></i>Analytics</a></div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?=irH($error)?></div><?php endif; ?>

    <form method="get" class="card results-card mb-4"><div class="card-body"><div class="row g-3 align-items-end">
        <div class="col-lg-3"><label class="form-label fw-semibold">Institute</label><select class="form-select" name="institute_id" onchange="this.form.test_id.value='0';this.form.submit()"><option value="0">All institutes</option><?php foreach ($institutes as $inst): ?><option value="<?=(int)$inst['id']?>" <?=$instituteId === (int)$inst['id'] ? 'selected' : ''?>><?=irH($inst['name'])?></option><?php endforeach; ?></select></div>
        <div class="col-lg-3"><label class="form-label fw-semibold">Private Test</label><select class="form-select" name="test_id"><option value="0">All private tests</option><?php foreach ($tests as $test): ?><option value="<?=(int)$test['id']?>" <?=$testId === (int)$test['id'] ? 'selected' : ''?>><?=irH($test['title'])?></option><?php endforeach; ?></select></div>
        <div class="col-lg-2"><label class="form-label fw-semibold">Result</label><select class="form-select" name="result_status"><option value="all" <?=$resultStatus === 'all' ? 'selected' : ''?>>All results</option><option value="pass" <?=$resultStatus === 'pass' ? 'selected' : ''?>>Passed</option><option value="fail" <?=$resultStatus === 'fail' ? 'selected' : ''?>>Needs Practice</option></select></div>
        <div class="col-lg-3"><label class="form-label fw-semibold">Search</label><input class="form-control" name="q" value="<?=irH($search)?>" placeholder="Student, test, mobile or email"></div>
        <div class="col-lg-1"><button class="btn btn-primary w-100">Go</button></div>
    </div></div></form>

    <div class="row g-3 mb-4">
        <?php $metrics = [['Attempts',$summary['attempts'],'bi-clipboard-check'],['Candidates',$summary['candidates'],'bi-people'],['Average',number_format($summary['average'],1).'%','bi-speedometer2'],['Pass Rate',number_format($summary['pass_rate'],1).'%','bi-award'],['Best',number_format($summary['best'],1).'%','bi-trophy']]; foreach ($metrics as $metric): ?>
        <div class="col-6 col-xl"><div class="card results-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="metric-icon"><i class="bi <?=$metric[2]?>"></i></div><div><div class="small text-muted"><?=$metric[0]?></div><div class="fs-4 fw-bold"><?=$metric[1]?></div></div></div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card results-card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h3 class="h5 mb-0">Student Attempts</h3><small class="text-muted"><?=number_format($totalRows)?> matching completed attempt(s)</small></div><?php if ($instituteId > 0): ?><a class="btn btn-success btn-sm" href="<?=irH(SITE_URL)?>/admin/export-institute-results.php?institute_id=<?=$instituteId?>&test_id=<?=$testId?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a><?php endif; ?></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Student</th><th>Institute / Test</th><th>Score</th><th>Result</th><th>Answers</th><th>Time</th><th>Completed</th><th>Action</th></tr></thead><tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5">No completed student attempts match these filters.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): $passed = (float)$row['percentage'] >= (float)$row['passing_percentage']; ?>
            <tr>
                <td style="min-width:210px"><strong><?=irH($row['student_name'] ?: 'Student')?></strong><div class="student-contact"><?=irH($row['class_name'] ?: 'Class not provided')?><?php if ($row['mobile'] !== ''): ?> · <?=irH($row['mobile'])?><?php endif; ?></div><?php if ($row['email'] !== ''): ?><div class="student-contact"><?=irH($row['email'])?></div><?php endif; ?></td>
                <td style="min-width:230px"><strong><?=irH($row['institute_name'] ?: 'Institute')?></strong><div class="text-muted small"><?=irH($row['title'])?></div></td>
                <td><span class="score-chip"><?=number_format((float)$row['percentage'],1)?>%</span><div class="small text-muted mt-1"><?=number_format((float)$row['score'],2)?> marks</div></td>
                <td><span class="badge bg-<?=$passed ? 'success' : 'warning text-dark'?>"><?=$passed ? 'Passed' : 'Needs Practice'?></span></td>
                <td class="nowrap"><span class="text-success fw-semibold"><?=(int)$row['correct_answers']?></span> / <span class="text-danger"><?=(int)$row['incorrect_answers']?></span> / <span class="text-muted"><?=(int)$row['unanswered']?></span></td>
                <td class="nowrap"><?=gmdate('H:i:s', max(0, (int)$row['time_taken_seconds']))?></td>
                <td class="nowrap"><?=irH($row['completed_at'] ?: '—')?></td>
                <td><a class="btn btn-sm btn-primary" href="<?=irH(SITE_URL)?>/admin/institute-attempt.php?id=<?=(int)$row['id']?>"><i class="bi bi-eye me-1"></i>View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($totalPages > 1): ?><div class="card-footer bg-white"><nav><ul class="pagination mb-0 flex-wrap"><?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): $query = $queryBase; $query['page'] = $p; ?><li class="page-item <?=$p === $page ? 'active' : ''?>"><a class="page-link" href="?<?=irH(http_build_query($query))?>"><?=$p?></a></li><?php endfor; ?></ul></nav></div><?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
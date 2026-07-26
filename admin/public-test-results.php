<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Public Test Candidates';

function ptrH($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function ptrHasColumn(mysqli $conn, string $table, string $column): bool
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

function ptrBind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types !== '' && $params) $stmt->bind_param($types, ...$params);
}

$testId = max(0, (int)($_GET['test_id'] ?? 0));
$stateFilter = trim((string)($_GET['state'] ?? ''));
$resultStatus = (string)($_GET['result_status'] ?? 'all');
$resultStatus = in_array($resultStatus, ['all', 'pass', 'fail'], true) ? $resultStatus : 'all';
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$tests = [];
$states = [];
$rows = [];
$summary = ['attempts' => 0, 'candidates' => 0, 'average' => 0.0, 'pass_rate' => 0.0, 'best' => 0.0];
$totalRows = 0;
$error = '';

$hasStatus = ptrHasColumn($conn, 'mock_test_attempts', 'status');
$hasSubmittedAt = ptrHasColumn($conn, 'mock_test_attempts', 'submitted_at');
$hasCreatedAt = ptrHasColumn($conn, 'mock_test_attempts', 'created_at');
$hasStartedAt = ptrHasColumn($conn, 'mock_test_attempts', 'started_at');
$hasClass = ptrHasColumn($conn, 'mock_test_attempts', 'class_name');
$hasMobile = ptrHasColumn($conn, 'mock_test_attempts', 'mobile');
$hasEmail = ptrHasColumn($conn, 'mock_test_attempts', 'email');
$hasState = ptrHasColumn($conn, 'mock_test_attempts', 'state');

$completedExpr = $hasSubmittedAt ? 'a.submitted_at' : ($hasCreatedAt ? 'a.created_at' : ($hasStartedAt ? 'a.started_at' : 'NULL'));
$orderExpr = $completedExpr !== 'NULL' ? $completedExpr : 'a.id';
$mobileExpr = $hasMobile ? 'a.mobile' : "'' AS mobile";
$emailExpr = $hasEmail ? 'a.email' : "'' AS email";
$stateExpr = $hasState ? 'a.state' : ($hasClass ? 'a.class_name' : "''");
$stateSelect = $stateExpr . ' AS candidate_state';

try {
    $result = $conn->query("SELECT id,title FROM mock_tests WHERE (visibility='public' OR visibility IS NULL OR visibility='') ORDER BY title");
    while ($result && $row = $result->fetch_assoc()) $tests[] = $row;

    $stateSql = "SELECT DISTINCT TRIM($stateExpr) AS candidate_state
                 FROM mock_test_attempts a
                 JOIN mock_tests t ON t.id=a.test_id
                 WHERE (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
                   AND TRIM(COALESCE($stateExpr,''))<>''
                 ORDER BY candidate_state";
    $result = $conn->query($stateSql);
    while ($result && $row = $result->fetch_assoc()) $states[] = $row['candidate_state'];

    $where = ["(t.visibility='public' OR t.visibility IS NULL OR t.visibility='')"];
    $params = [];
    $types = '';

    if ($hasStatus) $where[] = "a.status='submitted'";
    if ($testId > 0) { $where[] = 't.id=?'; $params[] = $testId; $types .= 'i'; }
    if ($stateFilter !== '') { $where[] = "TRIM($stateExpr)=?"; $params[] = $stateFilter; $types .= 's'; }
    if ($resultStatus === 'pass') $where[] = 'a.percentage>=t.passing_percentage';
    elseif ($resultStatus === 'fail') $where[] = 'a.percentage<t.passing_percentage';

    if ($search !== '') {
        $searchParts = ['a.student_name LIKE ?', 't.title LIKE ?'];
        if ($hasMobile) $searchParts[] = 'a.mobile LIKE ?';
        if ($hasEmail) $searchParts[] = 'a.email LIKE ?';
        $searchParts[] = "$stateExpr LIKE ?";
        $where[] = '(' . implode(' OR ', $searchParts) . ')';
        $like = '%' . $search . '%';
        foreach ($searchParts as $_) { $params[] = $like; $types .= 's'; }
    }

    $whereSql = implode(' AND ', $where);
    $candidatePieces = [];
    if ($hasEmail) $candidatePieces[] = "NULLIF(LOWER(TRIM(a.email)),'')";
    if ($hasMobile) $candidatePieces[] = "NULLIF(TRIM(a.mobile),'')";
    $candidatePieces[] = "LOWER(TRIM(COALESCE(a.student_name,'')))";
    $candidateKey = 'COALESCE(' . implode(',', $candidatePieces) . ')';

    $summarySql = "SELECT COUNT(a.id) attempts,
                          COUNT(DISTINCT $candidateKey) candidates,
                          COALESCE(AVG(a.percentage),0) average_score,
                          COALESCE(AVG(CASE WHEN a.percentage>=t.passing_percentage THEN 100 ELSE 0 END),0) pass_rate,
                          COALESCE(MAX(a.percentage),0) best_score
                   FROM mock_test_attempts a
                   JOIN mock_tests t ON t.id=a.test_id
                   WHERE $whereSql";
    $stmt = $conn->prepare($summarySql);
    ptrBind($stmt, $types, $params);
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
                       a.student_name,$mobileExpr,$emailExpr,$stateSelect,
                       a.total_questions,a.correct_answers,a.incorrect_answers,a.unanswered,
                       a.score,a.percentage,a.time_taken_seconds,$completedExpr AS completed_at
                FROM mock_test_attempts a
                JOIN mock_tests t ON t.id=a.test_id
                WHERE $whereSql
                ORDER BY $orderExpr DESC,a.id DESC
                LIMIT ? OFFSET ?";
    $listParams = $params;
    $listTypes = $types . 'ii';
    $listParams[] = $perPage;
    $listParams[] = $offset;
    $stmt = $conn->prepare($listSql);
    ptrBind($stmt, $listTypes, $listParams);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$totalPages = max(1, (int)ceil($totalRows / $perPage));
$queryBase = $_GET;
unset($queryBase['page']);
$exportQuery = http_build_query(['test_id' => $testId, 'state' => $stateFilter, 'result_status' => $resultStatus, 'q' => $search]);

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.results-hero{padding:24px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#0f3d56,#1677e8 58%,#13a89e);box-shadow:0 14px 36px rgba(22,119,232,.22)}.results-card{border:0;border-radius:17px;box-shadow:0 8px 25px rgba(15,23,42,.07)}.metric-icon{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;background:#eef7ff;color:#1677e8;font-size:1.2rem}.candidate-contact{font-size:.78rem;color:#64748b}.score-chip{display:inline-flex;min-width:70px;justify-content:center;padding:6px 10px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-weight:800}.nowrap{white-space:nowrap}
</style>
<div class="container-fluid">
    <div class="results-hero d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4">
        <div><h2 class="mb-1"><i class="bi bi-people-fill me-2"></i>Public Test Candidates</h2><p class="mb-0 opacity-75">Review completed public mock-test attempts, candidate details and answer sheets.</p></div>
        <div class="d-flex gap-2 flex-wrap"><a class="btn btn-light" href="<?=ptrH(SITE_URL)?>/admin/public-mock-tests-v2.php"><i class="bi bi-globe2 me-1"></i>Public Tests</a><a class="btn btn-outline-light" href="<?=ptrH(SITE_URL)?>/admin/export-public-results.php?<?=ptrH($exportQuery)?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a></div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?=ptrH($error)?></div><?php endif; ?>
    <?php if (!$hasState): ?><div class="alert alert-warning">The dedicated <code>state</code> column is not installed yet. Public candidate state is temporarily read from the legacy class field. Import <code>migrations/20260726_add_public_mock_candidate_state.sql</code>.</div><?php endif; ?>

    <form method="get" class="card results-card mb-4"><div class="card-body"><div class="row g-3 align-items-end">
        <div class="col-lg-3"><label class="form-label fw-semibold">Public Test</label><select class="form-select" name="test_id"><option value="0">All public tests</option><?php foreach ($tests as $test): ?><option value="<?=(int)$test['id']?>" <?=$testId === (int)$test['id'] ? 'selected' : ''?>><?=ptrH($test['title'])?></option><?php endforeach; ?></select></div>
        <div class="col-lg-2"><label class="form-label fw-semibold">State</label><select class="form-select" name="state"><option value="">All states</option><?php foreach ($states as $state): ?><option value="<?=ptrH($state)?>" <?=$stateFilter === $state ? 'selected' : ''?>><?=ptrH($state)?></option><?php endforeach; ?></select></div>
        <div class="col-lg-2"><label class="form-label fw-semibold">Result</label><select class="form-select" name="result_status"><option value="all" <?=$resultStatus === 'all' ? 'selected' : ''?>>All results</option><option value="pass" <?=$resultStatus === 'pass' ? 'selected' : ''?>>Passed</option><option value="fail" <?=$resultStatus === 'fail' ? 'selected' : ''?>>Needs Practice</option></select></div>
        <div class="col-lg-4"><label class="form-label fw-semibold">Search</label><input class="form-control" name="q" value="<?=ptrH($search)?>" placeholder="Name, mobile, email, state or test"></div>
        <div class="col-lg-1"><button class="btn btn-primary w-100">Go</button></div>
    </div></div></form>

    <div class="row g-3 mb-4">
        <?php $metrics = [['Attempts',$summary['attempts'],'bi-clipboard-check'],['Candidates',$summary['candidates'],'bi-people'],['Average',number_format($summary['average'],1).'%','bi-speedometer2'],['Pass Rate',number_format($summary['pass_rate'],1).'%','bi-award'],['Best',number_format($summary['best'],1).'%','bi-trophy']]; foreach ($metrics as $metric): ?>
        <div class="col-6 col-xl"><div class="card results-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="metric-icon"><i class="bi <?=$metric[2]?>"></i></div><div><div class="small text-muted"><?=$metric[0]?></div><div class="fs-4 fw-bold"><?=$metric[1]?></div></div></div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card results-card">
        <div class="card-header bg-white"><h3 class="h5 mb-0">Completed Attempts</h3><small class="text-muted"><?=number_format($totalRows)?> matching completed attempt(s)</small></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Candidate</th><th>Test / State</th><th>Score</th><th>Result</th><th>Answers</th><th>Time</th><th>Completed</th><th>Action</th></tr></thead><tbody>
        <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5">No completed public-test attempts match these filters.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): $passed = (float)$row['percentage'] >= (float)$row['passing_percentage']; ?>
            <tr>
                <td style="min-width:220px"><strong><?=ptrH($row['student_name'] ?: 'Public Candidate')?></strong><?php if ($row['mobile'] !== ''): ?><div class="candidate-contact"><i class="bi bi-telephone me-1"></i><?=ptrH($row['mobile'])?></div><?php endif; ?><?php if ($row['email'] !== ''): ?><div class="candidate-contact"><i class="bi bi-envelope me-1"></i><?=ptrH($row['email'])?></div><?php endif; ?></td>
                <td style="min-width:230px"><strong><?=ptrH($row['title'])?></strong><div class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?=ptrH($row['candidate_state'] ?: 'State not provided')?></div></td>
                <td><span class="score-chip"><?=number_format((float)$row['percentage'],1)?>%</span><div class="small text-muted mt-1"><?=number_format((float)$row['score'],2)?> marks</div></td>
                <td><span class="badge bg-<?=$passed ? 'success' : 'warning text-dark'?>"><?=$passed ? 'Passed' : 'Needs Practice'?></span></td>
                <td class="nowrap"><span class="text-success fw-semibold"><?=(int)$row['correct_answers']?></span> / <span class="text-danger"><?=(int)$row['incorrect_answers']?></span> / <span class="text-muted"><?=(int)$row['unanswered']?></span></td>
                <td class="nowrap"><?=gmdate('H:i:s', max(0, (int)$row['time_taken_seconds']))?></td>
                <td class="nowrap"><?=ptrH($row['completed_at'] ?: '—')?></td>
                <td><a class="btn btn-sm btn-primary" href="<?=ptrH(SITE_URL)?>/admin/public-attempt.php?id=<?=(int)$row['id']?>"><i class="bi bi-eye me-1"></i>View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($totalPages > 1): ?><div class="card-footer bg-white"><nav><ul class="pagination mb-0 flex-wrap"><?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): $query = $queryBase; $query['page'] = $p; ?><li class="page-item <?=$p === $page ? 'active' : ''?>"><a class="page-link" href="?<?=ptrH(http_build_query($query))?>"><?=$p?></a></li><?php endfor; ?></ul></nav></div><?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

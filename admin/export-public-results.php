<?php
include '../includes/auth.php';
include '../includes/db.php';

function eprHasColumn(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $result && $result->num_rows > 0;
}

function eprBind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types !== '' && $params) $stmt->bind_param($types, ...$params);
}

$testId = max(0, (int)($_GET['test_id'] ?? 0));
$stateFilter = trim((string)($_GET['state'] ?? ''));
$resultStatus = (string)($_GET['result_status'] ?? 'all');
$resultStatus = in_array($resultStatus, ['all','pass','fail'], true) ? $resultStatus : 'all';
$search = trim((string)($_GET['q'] ?? ''));

$hasStatus = eprHasColumn($conn, 'mock_test_attempts', 'status');
$hasSubmittedAt = eprHasColumn($conn, 'mock_test_attempts', 'submitted_at');
$hasCreatedAt = eprHasColumn($conn, 'mock_test_attempts', 'created_at');
$hasStartedAt = eprHasColumn($conn, 'mock_test_attempts', 'started_at');
$hasClass = eprHasColumn($conn, 'mock_test_attempts', 'class_name');
$hasMobile = eprHasColumn($conn, 'mock_test_attempts', 'mobile');
$hasEmail = eprHasColumn($conn, 'mock_test_attempts', 'email');
$hasState = eprHasColumn($conn, 'mock_test_attempts', 'state');

$completedExpr = $hasSubmittedAt ? 'a.submitted_at' : ($hasCreatedAt ? 'a.created_at' : ($hasStartedAt ? 'a.started_at' : 'NULL'));
$stateExpr = $hasState ? 'a.state' : ($hasClass ? 'a.class_name' : "''");
$mobileExpr = $hasMobile ? 'a.mobile' : "''";
$emailExpr = $hasEmail ? 'a.email' : "''";
$where = ["(t.visibility='public' OR t.visibility IS NULL OR t.visibility='')"];
$params = [];
$types = '';
if ($hasStatus) $where[] = "a.status='submitted'";
if ($testId > 0) { $where[] = 't.id=?'; $params[] = $testId; $types .= 'i'; }
if ($stateFilter !== '') { $where[] = "TRIM($stateExpr)=?"; $params[] = $stateFilter; $types .= 's'; }
if ($resultStatus === 'pass') $where[] = 'a.percentage>=t.passing_percentage';
elseif ($resultStatus === 'fail') $where[] = 'a.percentage<t.passing_percentage';
if ($search !== '') {
    $parts = ['a.student_name LIKE ?','t.title LIKE ?',"$stateExpr LIKE ?"];
    if ($hasMobile) $parts[] = 'a.mobile LIKE ?';
    if ($hasEmail) $parts[] = 'a.email LIKE ?';
    $where[] = '(' . implode(' OR ', $parts) . ')';
    $like = '%' . $search . '%';
    foreach ($parts as $_) { $params[] = $like; $types .= 's'; }
}

$sql = "SELECT a.id,a.student_name,$mobileExpr AS mobile,$emailExpr AS email,$stateExpr AS candidate_state,
               t.title,a.total_questions,a.correct_answers,a.incorrect_answers,a.unanswered,
               a.score,a.percentage,a.time_taken_seconds,$completedExpr AS completed_at,
               CASE WHEN a.percentage>=t.passing_percentage THEN 'Passed' ELSE 'Needs Practice' END AS result_status
        FROM mock_test_attempts a
        JOIN mock_tests t ON t.id=a.test_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY " . ($completedExpr !== 'NULL' ? $completedExpr : 'a.id') . " DESC,a.id DESC";
$stmt = $conn->prepare($sql);
eprBind($stmt, $types, $params);
$stmt->execute();
$result = $stmt->get_result();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="public-mock-test-results-' . date('Y-m-d-His') . '.csv"');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
fputcsv($out, ['Attempt ID','Candidate Name','Mobile','Email','State','Public Test','Questions','Correct','Incorrect','Unanswered','Score','Percentage','Result','Time Taken','Completed']);
while ($row = $result->fetch_assoc()) {
    fputcsv($out, [
        $row['id'],$row['student_name'],$row['mobile'],$row['email'],$row['candidate_state'],$row['title'],
        $row['total_questions'],$row['correct_answers'],$row['incorrect_answers'],$row['unanswered'],
        $row['score'],$row['percentage'],$row['result_status'],gmdate('H:i:s', max(0, (int)$row['time_taken_seconds'])),$row['completed_at']
    ]);
}
fclose($out);
exit;

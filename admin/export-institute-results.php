<?php
include '../includes/auth.php';
include '../includes/db.php';

function erHasColumn(mysqli $conn, string $table, string $column): bool {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    } catch (Throwable $e) { return false; }
}

$instituteId = max(0, (int)($_GET['institute_id'] ?? 0));
$testId = max(0, (int)($_GET['test_id'] ?? 0));
if ($instituteId < 1) { http_response_code(400); exit('Institute is required.'); }

$hasStatus = erHasColumn($conn,'mock_test_attempts','status');
$hasClass = erHasColumn($conn,'mock_test_attempts','class_name');
$hasCreated = erHasColumn($conn,'mock_test_attempts','created_at');
$hasSubmitted = erHasColumn($conn,'mock_test_attempts','submitted_at');
$completedColumn = $hasCreated ? 'a.created_at' : ($hasSubmitted ? 'a.submitted_at' : 'a.id');
$classSelect = $hasClass ? 'a.class_name' : "'' AS class_name";
$statusWhere = $hasStatus ? " AND a.status='submitted'" : '';
$testWhere = $testId > 0 ? ' AND t.id=' . $testId : '';

$stmt = $conn->prepare('SELECT name,code FROM mock_test_institutes WHERE id=? LIMIT 1');
$stmt->bind_param('i',$instituteId);$stmt->execute();$institute=$stmt->get_result()->fetch_assoc();
if(!$institute){http_response_code(404);exit('Institute not found.');}

$sql="SELECT t.title,a.student_name,$classSelect,a.mobile,a.email,a.score,a.percentage,
             a.correct_answers,a.incorrect_answers,a.unanswered,a.time_taken_seconds,$completedColumn AS completed_at
      FROM mock_tests t
      JOIN mock_test_attempts a ON a.test_id=t.id
      WHERE t.institute_id=? AND t.visibility='private'$statusWhere$testWhere
      ORDER BY t.title,a.percentage DESC,a.time_taken_seconds ASC";
$stmt=$conn->prepare($sql);$stmt->bind_param('i',$instituteId);$stmt->execute();$result=$stmt->get_result();

$safeName=preg_replace('/[^a-zA-Z0-9_-]+/','-',strtolower((string)$institute['code']));
$filename='institute-results-'.$safeName.'-'.date('Ymd-His').'.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Pragma: no-cache');
header('Expires: 0');
$output=fopen('php://output','w');
fwrite($output,"\xEF\xBB\xBF");
fputcsv($output,['Institute','Test','Student Name','Class','Mobile','Email','Score','Percentage','Correct','Incorrect','Unanswered','Time Taken','Completed At']);
while($row=$result->fetch_assoc()){
    fputcsv($output,[$institute['name'],$row['title'],$row['student_name'],$row['class_name'],$row['mobile'],$row['email'],$row['score'],$row['percentage'],$row['correct_answers'],$row['incorrect_answers'],$row['unanswered'],gmdate('H:i:s',max(0,(int)$row['time_taken_seconds'])),$row['completed_at']]);
}
fclose($output);
exit;

<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function post(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    try {
        if ($action === 'save_institute') {
            $id = (int)post('id', '0');
            $name = post('name');
            $code = strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', post('code')));
            if ($name === '' || $code === '') throw new RuntimeException('Institute name and code are required.');

            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE mock_test_institutes SET name=?, code=?, address=?, contact_person=?, email=?, mobile=?, status=? WHERE id=?');
                $status = isset($_POST['status']) ? 1 : 0;
                $address = post('address'); $contact = post('contact_person'); $email = post('email'); $mobile = post('mobile');
                $stmt->bind_param('ssssssii', $name, $code, $address, $contact, $email, $mobile, $status, $id);
            } else {
                $stmt = $conn->prepare('INSERT INTO mock_test_institutes (name, code, address, contact_person, email, mobile, status) VALUES (?,?,?,?,?,?,1)');
                $address = post('address'); $contact = post('contact_person'); $email = post('email'); $mobile = post('mobile');
                $stmt->bind_param('ssssss', $name, $code, $address, $contact, $email, $mobile);
            }
            $stmt->execute();
            $message = 'Institute saved successfully.';
        }

        if ($action === 'configure_test') {
            $testId = (int)post('test_id');
            $instituteId = (int)post('institute_id');
            $visibility = post('visibility', 'private') === 'public' ? 'public' : 'private';
            $accessCode = post('access_code');
            $accessHash = $accessCode !== '' ? password_hash($accessCode, PASSWORD_DEFAULT) : null;
            $registrationRequired = isset($_POST['registration_required']) ? 1 : 0;
            $restrict = isset($_POST['restrict_to_enrolled_students']) ? 1 : 0;
            $maximumAttempts = max(1, (int)post('maximum_attempts', '1'));
            $releaseMode = in_array(post('result_release_mode'), ['immediate','manual','scheduled'], true) ? post('result_release_mode') : 'immediate';
            $releaseAt = post('result_release_at') ?: null;
            $download = isset($_POST['allow_marksheet_download']) ? 1 : 0;
            $showRank = isset($_POST['show_rank']) ? 1 : 0;

            if ($testId < 1 || $instituteId < 1) throw new RuntimeException('Select both a test and an institute.');
            $stmt = $conn->prepare('UPDATE mock_tests SET institute_id=?, visibility=?, access_code_hash=?, registration_required=?, restrict_to_enrolled_students=?, maximum_attempts=?, result_release_mode=?, result_release_at=?, allow_marksheet_download=?, show_rank=? WHERE id=?');
            $stmt->bind_param('issiiissiii', $instituteId, $visibility, $accessHash, $registrationRequired, $restrict, $maximumAttempts, $releaseMode, $releaseAt, $download, $showRank, $testId);
            $stmt->execute();
            $message = 'Private test settings saved.';
        }

        if ($action === 'add_student') {
            $instituteId = (int)post('student_institute_id');
            $testId = (int)post('student_test_id');
            $name = post('student_name');
            $roll = post('roll_number');
            $email = post('student_email');
            $mobile = post('student_mobile');
            if ($instituteId < 1 || $testId < 1 || $name === '' || $roll === '') throw new RuntimeException('Institute, test, student name and roll number are required.');

            $conn->begin_transaction();
            $stmt = $conn->prepare('INSERT INTO mock_test_students (institute_id, full_name, roll_number, email, mobile) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), email=VALUES(email), mobile=VALUES(mobile), id=LAST_INSERT_ID(id)');
            $stmt->bind_param('issss', $instituteId, $name, $roll, $email, $mobile);
            $stmt->execute();
            $studentId = (int)$conn->insert_id;
            $stmt = $conn->prepare('INSERT INTO mock_test_student_enrolments (test_id, student_id, allowed_attempts) VALUES (?,?,1) ON DUPLICATE KEY UPDATE status=1');
            $stmt->bind_param('ii', $testId, $studentId);
            $stmt->execute();
            $conn->commit();
            $message = 'Student enrolled successfully.';
        }
    } catch (Throwable $e) {
        if ($conn->errno === 0 && method_exists($conn, 'rollback')) { @ $conn->rollback(); }
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

$institutes = $conn->query('SELECT * FROM mock_test_institutes ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$tests = $conn->query("SELECT id,title,exam_name,visibility,institute_id FROM mock_tests ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$recent = $conn->query("SELECT s.full_name,s.roll_number,i.name institute_name,t.title test_title,e.status FROM mock_test_student_enrolments e JOIN mock_test_students s ON s.id=e.student_id JOIN mock_test_institutes i ON i.id=s.institute_id JOIN mock_tests t ON t.id=e.test_id ORDER BY e.id DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Institution Mock Tests</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-4">
<div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 mb-1">Institution Mock Tests</h1><p class="text-muted mb-0">Create institutes, assign private tests and enrol students.</p></div><a href="index.php" class="btn btn-outline-secondary">Admin Dashboard</a></div>
<?php if ($message !== ''): ?><div class="alert alert-<?=h($messageType)?>"><?=h($message)?></div><?php endif; ?>
<div class="row g-4">
<div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold">Add Institute / Coaching</div><div class="card-body"><form method="post"><input type="hidden" name="action" value="save_institute"><div class="row g-3"><div class="col-md-8"><label class="form-label">Institute name</label><input name="name" class="form-control" required></div><div class="col-md-4"><label class="form-label">Institute code</label><input name="code" class="form-control" required placeholder="ABC123"></div><div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control"></textarea></div><div class="col-md-6"><label class="form-label">Contact person</label><input name="contact_person" class="form-control"></div><div class="col-md-6"><label class="form-label">Mobile</label><input name="mobile" class="form-control"></div><div class="col-12"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div></div><button class="btn btn-primary mt-3">Save Institute</button></form></div></div></div>
<div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold">Configure Private Test</div><div class="card-body"><form method="post"><input type="hidden" name="action" value="configure_test"><div class="mb-3"><label class="form-label">Mock test</label><select name="test_id" class="form-select" required><option value="">Select</option><?php foreach($tests as $t): ?><option value="<?=$t['id']?>"><?=h($t['title'])?></option><?php endforeach;?></select></div><div class="mb-3"><label class="form-label">Institute</label><select name="institute_id" class="form-select" required><option value="">Select</option><?php foreach($institutes as $i): ?><option value="<?=$i['id']?>"><?=h($i['name'])?> (<?=h($i['code'])?>)</option><?php endforeach;?></select></div><div class="row g-3"><div class="col-md-6"><label class="form-label">Visibility</label><select name="visibility" class="form-select"><option value="private">Private</option><option value="public">Public</option></select></div><div class="col-md-6"><label class="form-label">Access code</label><input name="access_code" class="form-control" placeholder="Leave blank for none"></div><div class="col-md-6"><label class="form-label">Maximum attempts</label><input type="number" min="1" name="maximum_attempts" value="1" class="form-control"></div><div class="col-md-6"><label class="form-label">Result release</label><select name="result_release_mode" class="form-select"><option value="immediate">Immediately</option><option value="manual">Manual</option><option value="scheduled">Scheduled</option></select></div><div class="col-12"><label class="form-label">Scheduled release time</label><input type="datetime-local" name="result_release_at" class="form-control"></div></div><div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="registration_required" checked id="reg"><label class="form-check-label" for="reg">Student registration required</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="restrict_to_enrolled_students" checked id="restrict"><label class="form-check-label" for="restrict">Only enrolled students can enter</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="allow_marksheet_download" checked id="pdf"><label class="form-check-label" for="pdf">Allow downloadable marksheet</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="show_rank" checked id="rank"><label class="form-check-label" for="rank">Show institute rank</label></div><button class="btn btn-primary mt-3">Save Test Settings</button></form></div></div></div>
<div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold">Enrol Student</div><div class="card-body"><form method="post"><input type="hidden" name="action" value="add_student"><div class="row g-3"><div class="col-12"><label class="form-label">Institute</label><select name="student_institute_id" class="form-select" required><option value="">Select</option><?php foreach($institutes as $i): ?><option value="<?=$i['id']?>"><?=h($i['name'])?></option><?php endforeach;?></select></div><div class="col-12"><label class="form-label">Test</label><select name="student_test_id" class="form-select" required><option value="">Select</option><?php foreach($tests as $t): ?><option value="<?=$t['id']?>"><?=h($t['title'])?></option><?php endforeach;?></select></div><div class="col-md-6"><label class="form-label">Student name</label><input name="student_name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Roll number</label><input name="roll_number" class="form-control" required></div><div class="col-md-6"><label class="form-label">Email</label><input type="email" name="student_email" class="form-control"></div><div class="col-md-6"><label class="form-label">Mobile</label><input name="student_mobile" class="form-control"></div></div><button class="btn btn-success mt-3">Enrol Student</button></form></div></div></div>
<div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold">Institutes</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Name</th><th>Code</th><th>Status</th></tr></thead><tbody><?php foreach($institutes as $i): ?><tr><td><?=h($i['name'])?></td><td><code><?=h($i['code'])?></code></td><td><?=$i['status']?'Active':'Inactive'?></td></tr><?php endforeach;?></tbody></table></div></div></div></div>
</div>
<div class="card shadow-sm mt-4"><div class="card-header fw-semibold">Recent Enrolments</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Student</th><th>Roll</th><th>Institute</th><th>Test</th><th>Status</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><?=h($r['full_name'])?></td><td><?=h($r['roll_number'])?></td><td><?=h($r['institute_name'])?></td><td><?=h($r['test_title'])?></td><td><?=$r['status']?'Active':'Inactive'?></td></tr><?php endforeach;?></tbody></table></div></div>
</div></body></html>

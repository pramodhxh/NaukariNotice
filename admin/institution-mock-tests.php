<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Online Examination System';

function ieH($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function iePost(string $key, string $default = ''): string { return trim((string) ($_POST[$key] ?? $default)); }

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = iePost('action');
    try {
        if ($action === 'save_institute') {
            $instituteId = (int) iePost('institute_id', '0');
            $name = iePost('name');
            $code = strtoupper((string) preg_replace('/[^A-Z0-9_-]/i', '', iePost('code')));
            $address = iePost('address');
            $contact = iePost('contact_person');
            $email = iePost('email');
            $mobile = iePost('mobile');
            $status = isset($_POST['status']) ? 1 : 0;

            if ($name === '' || $code === '') throw new RuntimeException('Institute name and institute code are required.');

            if ($instituteId > 0) {
                $stmt = $conn->prepare('UPDATE mock_test_institutes SET name=?,code=?,address=?,contact_person=?,email=?,mobile=?,status=? WHERE id=?');
                $stmt->bind_param('ssssssii', $name, $code, $address, $contact, $email, $mobile, $status, $instituteId);
                $stmt->execute();
                $message = 'Institute updated successfully.';
            } else {
                $stmt = $conn->prepare('INSERT INTO mock_test_institutes (name,code,address,contact_person,email,mobile,status) VALUES (?,?,?,?,?,?,1)');
                $stmt->bind_param('ssssss', $name, $code, $address, $contact, $email, $mobile);
                $stmt->execute();
                $message = 'Institute added successfully.';
            }
        }

        if ($action === 'delete_institute') {
            $instituteId = (int) iePost('institute_id', '0');
            if ($instituteId < 1) throw new RuntimeException('Invalid institute selected.');
            $stmt = $conn->prepare('DELETE FROM mock_test_institutes WHERE id=?');
            $stmt->bind_param('i', $instituteId);
            $stmt->execute();
            $message = 'Institute and its enrolled students deleted successfully.';
        }

        if ($action === 'configure_test') {
            $testId = (int) iePost('test_id', '0');
            $instituteId = (int) iePost('institute_id', '0');
            $visibility = iePost('visibility', 'private') === 'public' ? 'public' : 'private';
            $accessCode = iePost('access_code');
            $accessHash = $accessCode !== '' ? password_hash($accessCode, PASSWORD_DEFAULT) : null;
            $registrationRequired = isset($_POST['registration_required']) ? 1 : 0;
            $restrict = isset($_POST['restrict_to_enrolled_students']) ? 1 : 0;
            $maximumAttempts = max(1, (int) iePost('maximum_attempts', '1'));
            $releaseMode = in_array(iePost('result_release_mode'), ['immediate','manual','scheduled'], true) ? iePost('result_release_mode') : 'immediate';
            $releaseAt = iePost('result_release_at') ?: null;
            $download = isset($_POST['allow_marksheet_download']) ? 1 : 0;
            $showRank = isset($_POST['show_rank']) ? 1 : 0;
            if ($testId < 1 || $instituteId < 1) throw new RuntimeException('Select both a mock test and an institute.');
            $stmt = $conn->prepare('UPDATE mock_tests SET institute_id=?,visibility=?,access_code_hash=?,registration_required=?,restrict_to_enrolled_students=?,maximum_attempts=?,result_release_mode=?,result_release_at=?,allow_marksheet_download=?,show_rank=? WHERE id=?');
            $stmt->bind_param('issiiissiii', $instituteId, $visibility, $accessHash, $registrationRequired, $restrict, $maximumAttempts, $releaseMode, $releaseAt, $download, $showRank, $testId);
            $stmt->execute();
            $message = 'Private test settings saved successfully.';
        }

        if ($action === 'save_student') {
            $studentId = (int) iePost('student_id', '0');
            $instituteId = (int) iePost('student_institute_id', '0');
            $testId = (int) iePost('student_test_id', '0');
            $name = iePost('student_name');
            $roll = iePost('roll_number');
            $email = iePost('student_email');
            $mobile = iePost('student_mobile');
            if ($instituteId < 1 || $name === '' || $roll === '') throw new RuntimeException('Institute, student name and roll number are required.');

            $conn->begin_transaction();
            if ($studentId > 0) {
                $stmt = $conn->prepare('UPDATE mock_test_students SET institute_id=?,full_name=?,roll_number=?,email=?,mobile=? WHERE id=?');
                $stmt->bind_param('issssi', $instituteId, $name, $roll, $email, $mobile, $studentId);
                $stmt->execute();
            } else {
                $stmt = $conn->prepare('INSERT INTO mock_test_students (institute_id,full_name,roll_number,email,mobile) VALUES (?,?,?,?,?)');
                $stmt->bind_param('issss', $instituteId, $name, $roll, $email, $mobile);
                $stmt->execute();
                $studentId = (int) $conn->insert_id;
            }
            if ($testId > 0) {
                $stmt = $conn->prepare('INSERT INTO mock_test_student_enrolments (test_id,student_id,allowed_attempts,status) VALUES (?,?,1,1) ON DUPLICATE KEY UPDATE status=1');
                $stmt->bind_param('ii', $testId, $studentId);
                $stmt->execute();
            }
            $conn->commit();
            $message = 'Student saved successfully.';
        }

        if ($action === 'delete_student') {
            $studentId = (int) iePost('student_id', '0');
            if ($studentId < 1) throw new RuntimeException('Invalid student selected.');
            $stmt = $conn->prepare('DELETE FROM mock_test_students WHERE id=?');
            $stmt->bind_param('i', $studentId);
            $stmt->execute();
            $message = 'Student deleted successfully.';
        }
    } catch (Throwable $exception) {
        @ $conn->rollback();
        $message = $exception->getMessage();
        $messageType = 'danger';
    }
}

$institutes = [];
$tests = [];
$studentsByInstitute = [];
if ($result = $conn->query('SELECT * FROM mock_test_institutes ORDER BY name')) $institutes = $result->fetch_all(MYSQLI_ASSOC);
if ($result = $conn->query("SELECT id,title,exam_name,visibility,institute_id,publication_status FROM mock_tests ORDER BY id DESC")) $tests = $result->fetch_all(MYSQLI_ASSOC);

$studentSql = "SELECT s.id,s.institute_id,s.full_name,s.roll_number,s.email,s.mobile,s.status,GROUP_CONCAT(DISTINCT t.title ORDER BY t.title SEPARATOR '||') enrolled_tests FROM mock_test_students s LEFT JOIN mock_test_student_enrolments e ON e.student_id=s.id AND e.status=1 LEFT JOIN mock_tests t ON t.id=e.test_id GROUP BY s.id,s.institute_id,s.full_name,s.roll_number,s.email,s.mobile,s.status ORDER BY s.full_name";
if ($result = $conn->query($studentSql)) while ($student = $result->fetch_assoc()) $studentsByInstitute[(int) $student['institute_id']][] = $student;

$editInstitute = null;
$editInstituteId = isset($_GET['edit_institute']) ? (int) $_GET['edit_institute'] : 0;
if ($editInstituteId > 0) {
    $stmt = $conn->prepare('SELECT * FROM mock_test_institutes WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $editInstituteId); $stmt->execute();
    $editInstitute = $stmt->get_result()->fetch_assoc() ?: null;
}

$editStudent = null;
$editStudentId = isset($_GET['edit_student']) ? (int) $_GET['edit_student'] : 0;
if ($editStudentId > 0) {
    $stmt = $conn->prepare('SELECT * FROM mock_test_students WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $editStudentId); $stmt->execute();
    $editStudent = $stmt->get_result()->fetch_assoc() ?: null;
}
$selectedInstituteId = $editStudent ? (int) $editStudent['institute_id'] : (isset($_GET['institute_id']) ? (int) $_GET['institute_id'] : 0);

$instituteCount = count($institutes);
$studentCount = array_sum(array_map('count', $studentsByInstitute));
$privateTestCount = 0; $attemptCount = 0;
if ($result = $conn->query("SELECT COUNT(*) FROM mock_tests WHERE visibility='private'")) $privateTestCount = (int) ($result->fetch_row()[0] ?? 0);
if ($result = $conn->query('SELECT COUNT(*) FROM mock_test_attempts WHERE student_id IS NOT NULL')) $attemptCount = (int) ($result->fetch_row()[0] ?? 0);

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.exam-stat-card{border:0;border-radius:16px;box-shadow:0 8px 24px rgba(15,23,42,.07)}
.exam-stat-icon{width:46px;height:46px;border-radius:13px;display:grid;place-items:center;font-size:1.25rem;background:#eef4ff;color:#0d6efd}
.exam-panel{border:0;border-radius:16px;box-shadow:0 8px 24px rgba(15,23,42,.07);overflow:hidden}
.exam-panel .card-header{background:#fff;border-bottom:1px solid #edf0f4;padding:1rem 1.2rem}.exam-panel .card-body{padding:1.2rem}.exam-panel .form-label{font-weight:600;font-size:.9rem}
.exam-section-title{display:flex;align-items:center;gap:.65rem}.exam-section-title i{color:#0d6efd}
.institute-student-card{border:1px solid #e7ebf0;border-radius:14px;overflow:hidden;background:#fff}.institute-student-head{padding:1rem 1.1rem;background:#f8fafc;border-bottom:1px solid #e7ebf0}.student-contact{font-size:.82rem;color:#6c757d}
.institute-accordion .accordion-item{border:1px solid #e7ebf0;border-radius:14px!important;overflow:hidden;background:#fff;box-shadow:0 6px 18px rgba(15,23,42,.05)}
.institute-accordion .accordion-button{background:#f8fafc;padding:1rem 1.1rem;box-shadow:none!important}
.institute-accordion .accordion-button:not(.collapsed){background:#eef4ff;color:inherit}
.institute-accordion .accordion-button::after{margin-left:1rem}
.institute-accordion .accordion-body{padding:0}
.institute-actions{position:relative;z-index:3}
@media(max-width:767.98px){.exam-panel .card-body{padding:1rem}.exam-page-head{align-items:flex-start!important;gap:1rem}.student-actions{white-space:nowrap}.institute-actions{width:100%}.institute-actions .btn,.institute-actions form{flex:1}.institute-actions .btn{width:100%}}
</style>
<div class="container-fluid">
<div class="d-flex justify-content-between align-items-center mb-4 exam-page-head"><div><h2 class="mb-1">Online Examination System</h2><p class="text-muted mb-0">Manage institutes, private tests and students institute-wise.</p></div><a href="<?=ieH(SITE_URL)?>/admin/dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-grid-1x2 me-1"></i> Dashboard</a></div>
<?php if($message!==''):?><div class="alert alert-<?=ieH($messageType)?> alert-dismissible fade show"><?=ieH($message)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>

<div class="row g-3 mb-4">
<div class="col-6 col-xl-3"><div class="card exam-stat-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="exam-stat-icon"><i class="bi bi-buildings"></i></div><div><div class="text-muted small">Institutes</div><div class="fs-4 fw-bold"><?=$instituteCount?></div></div></div></div></div>
<div class="col-6 col-xl-3"><div class="card exam-stat-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="exam-stat-icon"><i class="bi bi-person-vcard"></i></div><div><div class="text-muted small">Students</div><div class="fs-4 fw-bold"><?=$studentCount?></div></div></div></div></div>
<div class="col-6 col-xl-3"><div class="card exam-stat-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="exam-stat-icon"><i class="bi bi-shield-lock"></i></div><div><div class="text-muted small">Private Tests</div><div class="fs-4 fw-bold"><?=$privateTestCount?></div></div></div></div></div>
<div class="col-6 col-xl-3"><div class="card exam-stat-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="exam-stat-icon"><i class="bi bi-clipboard-data"></i></div><div><div class="text-muted small">Attempts</div><div class="fs-4 fw-bold"><?=$attemptCount?></div></div></div></div></div>
</div>


<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="h4 mb-1">Add or Update Student</h3>
            <p class="text-muted mb-0">Add a student before opening the institute-wise list below.</p>
        </div>
    </div>
    
<div class="card exam-panel mt-4" id="student-form"><div class="card-header"><div class="exam-section-title"><i class="bi bi-person-plus"></i><div><strong><?=$editStudent?'Edit Student':'Add Student'?></strong><div class="text-muted small">Only student name and roll number are required.</div></div></div></div><div class="card-body"><form method="post"><input type="hidden" name="action" value="save_student"><input type="hidden" name="student_id" value="<?=(int)($editStudent['id']??0)?>"><div class="row g-3"><div class="col-md-4"><label class="form-label">Institute</label><select name="student_institute_id" class="form-select" required><option value="">Select institute</option><?php foreach($institutes as $institute):?><option value="<?=(int)$institute['id']?>" <?=$selectedInstituteId===(int)$institute['id']?'selected':''?>><?=ieH($institute['name'])?></option><?php endforeach;?></select></div><div class="col-md-4"><label class="form-label">Assign test (optional)</label><select name="student_test_id" class="form-select"><option value="">No test assignment</option><?php foreach($tests as $test):?><option value="<?=(int)$test['id']?>"><?=ieH($test['title'])?></option><?php endforeach;?></select></div><div class="col-md-4"><label class="form-label">Student name</label><input name="student_name" class="form-control" required value="<?=ieH($editStudent['full_name']??'')?>"></div><div class="col-md-4"><label class="form-label">Roll number</label><input name="roll_number" class="form-control" required value="<?=ieH($editStudent['roll_number']??'')?>"></div><div class="col-md-4"><label class="form-label">Email (optional)</label><input type="email" name="student_email" class="form-control" value="<?=ieH($editStudent['email']??'')?>"></div><div class="col-md-4"><label class="form-label">Mobile (optional)</label><input name="student_mobile" class="form-control" value="<?=ieH($editStudent['mobile']??'')?>"></div></div><div class="d-flex gap-2 mt-3"><button class="btn btn-success"><i class="bi bi-person-check"></i> <?=$editStudent?'Update Student':'Add Student'?></button><?php if($editStudent):?><a class="btn btn-outline-secondary" href="<?=ieH(SITE_URL)?>/admin/institution-mock-tests.php#student-form">Cancel</a><?php endif;?></div></form></div></div>
</div>

<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="h4 mb-1">Registered Institutes & Enrolled Students</h3>
            <p class="text-muted mb-0">Student lists stay collapsed until you choose to view them.</p>
        </div>
        <a class="btn btn-primary" href="#institute-form"><i class="bi bi-building-add me-1"></i> Add Institute</a>
    </div>

    <?php if(!$institutes): ?>
        <div class="alert alert-info">No institutes registered yet.</div>
    <?php else: ?>
        <div class="accordion institute-accordion d-grid gap-3" id="institutesAccordion">
            <?php foreach($institutes as $institute):
                $instituteStudents = $studentsByInstitute[(int)$institute['id']] ?? [];
                $collapseId = 'instituteStudents' . (int)$institute['id'];
            ?>
                <section class="accordion-item">
                    <div class="d-flex flex-wrap align-items-center gap-2 p-3 bg-light border-bottom">
                        <button
                            class="accordion-button collapsed flex-grow-1 p-0 bg-transparent"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#<?= ieH($collapseId) ?>"
                            aria-expanded="false"
                            aria-controls="<?= ieH($collapseId) ?>"
                        >
                            <span>
                                <span class="d-block fw-semibold fs-5">
                                    <i class="bi bi-building me-2 text-primary"></i><?= ieH($institute['name']) ?>
                                </span>
                                <span class="d-block text-muted small mt-1">
                                    Code: <?= ieH($institute['code']) ?> · <?= count($instituteStudents) ?> student<?= count($instituteStudents) === 1 ? '' : 's' ?>
                                </span>
                            </span>
                        </button>

                        <div class="d-flex flex-wrap gap-2 institute-actions">
                            <a class="btn btn-sm btn-primary" href="<?= ieH(SITE_URL) ?>/admin/institution-mock-tests.php?institute_id=<?= (int)$institute['id'] ?>#student-form">
                                <i class="bi bi-person-plus"></i> Add Student
                            </a>
                            <a class="btn btn-sm btn-outline-primary" href="<?= ieH(SITE_URL) ?>/admin/institution-mock-tests.php?edit_institute=<?= (int)$institute['id'] ?>#institute-form">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this institute, its students and enrolments?');">
                                <input type="hidden" name="action" value="delete_institute">
                                <input type="hidden" name="institute_id" value="<?= (int)$institute['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>

                    <div
                        id="<?= ieH($collapseId) ?>"
                        class="accordion-collapse collapse"
                        data-bs-parent="#institutesAccordion"
                    >
                        <div class="accordion-body">
                            <div class="px-3 py-2 border-bottom bg-white d-flex justify-content-between align-items-center">
                                <strong>Enrolled Students</strong>
                                <span class="badge text-bg-primary"><?= count($instituteStudents) ?></span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student</th>
                                            <th>Roll No.</th>
                                            <th>Contact</th>
                                            <th>Enrolled Tests</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php if(!$instituteStudents): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No students added under this institute.
                                            </td>
                                        </tr>
                                    <?php else: foreach($instituteStudents as $student): ?>
                                        <tr>
                                            <td><strong><?= ieH($student['full_name']) ?></strong></td>
                                            <td><?= ieH($student['roll_number']) ?></td>
                                            <td>
                                                <div class="student-contact">
                                                    <?= ieH($student['email'] ?: '—') ?><br>
                                                    <?= ieH($student['mobile'] ?: '—') ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                $names = $student['enrolled_tests'] ? explode('||', $student['enrolled_tests']) : [];
                                                if(!$names):
                                                ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php else: foreach($names as $n): ?>
                                                    <span class="badge text-bg-light border me-1 mb-1"><?= ieH($n) ?></span>
                                                <?php endforeach; endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $student['status'] ? 'success' : 'secondary' ?>">
                                                    <?= $student['status'] ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </td>
                                            <td class="text-end student-actions">
                                                <a class="btn btn-sm btn-outline-primary" href="<?= ieH(SITE_URL) ?>/admin/institution-mock-tests.php?edit_student=<?= (int)$student['id'] ?>#student-form">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </a>
                                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this student and all test enrolments?');">
                                                    <input type="hidden" name="action" value="delete_student">
                                                    <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
<div class="col-xl-6" id="institute-form"><div class="card exam-panel h-100"><div class="card-header"><div class="exam-section-title"><i class="bi bi-building-add"></i><div><strong><?=$editInstitute?'Edit Institute':'Add Institute / Coaching'?></strong><div class="text-muted small">Create or update an organisation profile.</div></div></div></div><div class="card-body"><form method="post"><input type="hidden" name="action" value="save_institute"><input type="hidden" name="institute_id" value="<?=(int)($editInstitute['id']??0)?>"><div class="row g-3"><div class="col-md-8"><label class="form-label">Institute name</label><input name="name" class="form-control" required value="<?=ieH($editInstitute['name']??'')?>"></div><div class="col-md-4"><label class="form-label">Institute code</label><input name="code" class="form-control text-uppercase" required value="<?=ieH($editInstitute['code']??'')?>"></div><div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?=ieH($editInstitute['address']??'')?></textarea></div><div class="col-md-6"><label class="form-label">Contact person</label><input name="contact_person" class="form-control" value="<?=ieH($editInstitute['contact_person']??'')?>"></div><div class="col-md-6"><label class="form-label">Mobile</label><input name="mobile" class="form-control" value="<?=ieH($editInstitute['mobile']??'')?>"></div><div class="col-12"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?=ieH($editInstitute['email']??'')?>"></div><?php if($editInstitute):?><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="status" id="instStatus" <?=$editInstitute['status']?'checked':''?>><label class="form-check-label" for="instStatus">Institute active</label></div></div><?php endif;?></div><div class="d-flex gap-2 mt-3"><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> <?=$editInstitute?'Update Institute':'Save Institute'?></button><?php if($editInstitute):?><a class="btn btn-outline-secondary" href="<?=ieH(SITE_URL)?>/admin/institution-mock-tests.php#institute-form">Cancel</a><?php endif;?></div></form></div></div></div>

<div class="col-xl-6"><div class="card exam-panel h-100"><div class="card-header"><div class="exam-section-title"><i class="bi bi-sliders"></i><div><strong>Configure Private Test</strong><div class="text-muted small">Assign a test to an institute and control access.</div></div></div></div><div class="card-body"><form method="post"><input type="hidden" name="action" value="configure_test"><div class="row g-3"><div class="col-12"><label class="form-label">Mock test</label><select name="test_id" class="form-select" required><option value="">Select mock test</option><?php foreach($tests as $test):?><option value="<?=(int)$test['id']?>"><?=ieH($test['title'])?></option><?php endforeach;?></select></div><div class="col-12"><label class="form-label">Institute</label><select name="institute_id" class="form-select" required><option value="">Select institute</option><?php foreach($institutes as $institute):?><option value="<?=(int)$institute['id']?>"><?=ieH($institute['name'])?> (<?=ieH($institute['code'])?>)</option><?php endforeach;?></select></div><div class="col-md-6"><label class="form-label">Visibility</label><select name="visibility" class="form-select"><option value="private">Private</option><option value="public">Public</option></select></div><div class="col-md-6"><label class="form-label">Access code</label><input name="access_code" class="form-control"></div><div class="col-md-6"><label class="form-label">Maximum attempts</label><input type="number" min="1" name="maximum_attempts" value="1" class="form-control"></div><div class="col-md-6"><label class="form-label">Result release</label><select name="result_release_mode" class="form-select"><option value="immediate">Immediately</option><option value="manual">Manual</option><option value="scheduled">Scheduled</option></select></div><div class="col-12"><label class="form-label">Scheduled release time</label><input type="datetime-local" name="result_release_at" class="form-control"></div></div><div class="row g-2 mt-2"><div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="registration_required" checked id="reg"><label class="form-check-label" for="reg">Student registration required</label></div></div><div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="restrict_to_enrolled_students" checked id="restrict"><label class="form-check-label" for="restrict">Only enrolled students</label></div></div><div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="allow_marksheet_download" checked id="pdf"><label class="form-check-label" for="pdf">Allow marksheet download</label></div></div><div class="col-md-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="show_rank" checked id="rank"><label class="form-check-label" for="rank">Show institute rank</label></div></div></div><button class="btn btn-primary mt-3"><i class="bi bi-save"></i> Save Test Settings</button></form></div></div></div>
</div>

</div>
<?php include 'includes/footer.php'; ?>
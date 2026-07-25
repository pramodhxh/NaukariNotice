<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Private Institute Mock Tests';

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function postv(string $key, string $default = ''): string {
    return trim((string)($_POST[$key] ?? $default));
}
function hasColumn(mysqli $conn, string $table, string $column): bool {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    } catch (Throwable $e) {
        return false;
    }
}

$message = '';
$messageType = 'success';
$hasAccessCode = hasColumn($conn, 'mock_tests', 'access_code');
$hasClassName = hasColumn($conn, 'mock_test_attempts', 'class_name');
$hasCreatedAt = hasColumn($conn, 'mock_test_attempts', 'created_at');
$hasSubmittedAt = hasColumn($conn, 'mock_test_attempts', 'submitted_at');
$hasAttemptStatus = hasColumn($conn, 'mock_test_attempts', 'status');
$schemaReady = $hasAccessCode && $hasClassName;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postv('action');
    try {
        if ($action === 'save_institute') {
            $id = (int)postv('institute_id', '0');
            $name = postv('name');
            $code = strtoupper((string)preg_replace('/[^A-Z0-9_-]/i', '', postv('code')));
            $address = postv('address');
            $contact = postv('contact_person');
            $email = postv('email');
            $mobile = postv('mobile');
            $status = isset($_POST['status']) ? 1 : 0;

            if ($name === '' || $code === '') {
                throw new RuntimeException('Institute name and internal code are required.');
            }

            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE mock_test_institutes SET name=?,code=?,address=?,contact_person=?,email=?,mobile=?,status=? WHERE id=?');
                $stmt->bind_param('ssssssii', $name, $code, $address, $contact, $email, $mobile, $status, $id);
                $stmt->execute();
                $message = 'Institute updated successfully.';
            } else {
                $stmt = $conn->prepare('INSERT INTO mock_test_institutes(name,code,address,contact_person,email,mobile,status) VALUES(?,?,?,?,?,?,1)');
                $stmt->bind_param('ssssss', $name, $code, $address, $contact, $email, $mobile);
                $stmt->execute();
                $message = 'Institute added successfully.';
            }
        }

        if ($action === 'delete_institute') {
            $id = (int)postv('institute_id', '0');
            if ($id < 1) throw new RuntimeException('Invalid institute.');
            $stmt = $conn->prepare('DELETE FROM mock_test_institutes WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $message = 'Institute deleted successfully.';
        }

        if ($action === 'delete_test') {
            $id = (int)postv('test_id', '0');
            if ($id < 1) throw new RuntimeException('Invalid test.');
            $stmt = $conn->prepare("DELETE FROM mock_tests WHERE id=? AND visibility='private'");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $message = 'Private test deleted successfully.';
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

$institutes = [];
$testsByInstitute = [];
$attemptsByTest = [];

try {
    $result = $conn->query('SELECT * FROM mock_test_institutes ORDER BY name');
    while ($result && $row = $result->fetch_assoc()) $institutes[] = $row;
} catch (Throwable $e) {
    $message = 'Institutes could not be loaded: ' . $e->getMessage();
    $messageType = 'danger';
}

try {
    $accessSelect = $hasAccessCode ? 't.access_code' : 'NULL AS access_code';
    $statusCondition = $hasAttemptStatus ? " AND a.status='submitted'" : '';
    $sql = "SELECT t.id,t.institute_id,t.title,t.slug,t.exam_name,$accessSelect,t.publication_status,t.duration_minutes,t.maximum_attempts,
            (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count,
            (SELECT COUNT(*) FROM mock_test_attempts a WHERE a.test_id=t.id$statusCondition) AS attempt_count
            FROM mock_tests t
            WHERE t.visibility='private' AND t.institute_id IS NOT NULL
            ORDER BY t.updated_at DESC,t.id DESC";
    $result = $conn->query($sql);
    while ($result && $row = $result->fetch_assoc()) {
        $testsByInstitute[(int)$row['institute_id']][] = $row;
    }
} catch (Throwable $e) {
    $message = 'Private tests could not be loaded: ' . $e->getMessage();
    $messageType = 'danger';
}

try {
    $classSelect = $hasClassName ? 'class_name' : 'NULL AS class_name';
    $completedSelect = $hasCreatedAt ? 'created_at AS completed_at' : ($hasSubmittedAt ? 'submitted_at AS completed_at' : 'NULL AS completed_at');
    $whereStatus = $hasAttemptStatus ? "WHERE status='submitted'" : '';
    $orderColumn = $hasCreatedAt ? 'created_at' : ($hasSubmittedAt ? 'submitted_at' : 'id');
    $sql = "SELECT id,test_id,student_name,$classSelect,email,mobile,score,percentage,correct_answers,incorrect_answers,unanswered,time_taken_seconds,$completedSelect
            FROM mock_test_attempts
            $whereStatus
            ORDER BY $orderColumn DESC,id DESC";
    $result = $conn->query($sql);
    while ($result && $row = $result->fetch_assoc()) {
        $attemptsByTest[(int)$row['test_id']][] = $row;
    }
} catch (Throwable $e) {
    $message = 'Completed attempts could not be loaded: ' . $e->getMessage();
    $messageType = 'danger';
}

$edit = null;
$editId = (int)($_GET['edit_institute'] ?? 0);
if ($editId > 0) {
    try {
        $stmt = $conn->prepare('SELECT * FROM mock_test_institutes WHERE id=? LIMIT 1');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.exam-head{padding:22px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#6f2dbd,#4361ee 58%,#00a6a6);box-shadow:0 14px 34px rgba(67,97,238,.22)}
.institute-card{border:0;border-left:7px solid #6f2dbd;border-radius:18px;overflow:hidden;box-shadow:0 10px 28px rgba(15,23,42,.09)}
.test-card{border:1px solid #e7ebf0;border-radius:15px;background:#fff}
.code-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#fff3cd;color:#7a5600;font-weight:700}
.stat-chip{display:inline-flex;gap:6px;padding:5px 9px;border-radius:999px;background:#eef4ff;font-size:.84rem;font-weight:650}
.modal-content{border:0;border-radius:20px;overflow:hidden}.modal-header{color:#fff;background:linear-gradient(135deg,#6f2dbd,#4361ee)}
</style>
<div class="container-fluid">
    <div class="exam-head d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center mb-4">
        <div><h2 class="mb-1">Private Institute Mock Tests</h2><p class="mb-0 opacity-75">Create institutes, then create separate private tests with unique access codes.</p></div>
        <div class="d-flex gap-2"><button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#instituteModal"><i class="bi bi-building-add me-1"></i> Add Institute</button><a class="btn btn-outline-light" href="<?=h(SITE_URL)?>/admin/dashboard.php">Dashboard</a></div>
    </div>

    <?php if (!$schemaReady): ?><div class="alert alert-warning"><strong>Database migration required.</strong> Import <code>migrations/20260725_private_test_access_code.sql</code>.</div><?php endif; ?>
    <?php if ($message !== ''): ?><div class="alert alert-<?=h($messageType)?> alert-dismissible fade show"><?=h($message)?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="d-grid gap-4">
    <?php if (!$institutes): ?><div class="alert alert-info">No institutes registered yet.</div><?php endif; ?>
    <?php foreach ($institutes as $inst): $tests = $testsByInstitute[(int)$inst['id']] ?? []; ?>
        <section class="card institute-card"><div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-3">
                <div><h3 class="h4 mb-1"><i class="bi bi-building text-primary me-2"></i><?=h($inst['name'])?></h3><div class="text-muted small">Internal Code: <?=h($inst['code'])?> · <?=count($tests)?> private test<?=count($tests)===1?'':'s'?></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-success" href="<?=h(SITE_URL)?>/admin/institute-test-builder.php?institute_id=<?=(int)$inst['id']?>"><i class="bi bi-plus-circle me-1"></i> Create Private Test</a>
                    <a class="btn btn-outline-primary" href="?edit_institute=<?=(int)$inst['id']?>"><i class="bi bi-pencil"></i> Edit</a>
                    <form method="post" onsubmit="return confirm('Delete this institute and all its private tests?')"><input type="hidden" name="action" value="delete_institute"><input type="hidden" name="institute_id" value="<?=(int)$inst['id']?>"><button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Delete</button></form>
                </div>
            </div><hr>
            <div class="d-grid gap-3">
            <?php if (!$tests): ?><div class="text-muted py-3">No private mock tests created for this institute.</div><?php endif; ?>
            <?php foreach ($tests as $test): $attempts=$attemptsByTest[(int)$test['id']]??[]; $collapseId='attempts'.$test['id']; ?>
                <article class="test-card p-3">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                        <div><h4 class="h5 mb-2"><?=h($test['title'])?></h4><div class="d-flex flex-wrap gap-2"><span class="code-chip"><i class="bi bi-key-fill"></i><?=h($test['access_code']?:'Code not set')?></span><span class="stat-chip"><?=(int)$test['question_count']?> Questions</span><span class="stat-chip"><?=(int)$test['attempt_count']?> Completed</span><span class="badge bg-<?=$test['publication_status']==='published'?'success':'secondary'?> align-self-center"><?=h(ucfirst($test['publication_status']))?></span></div></div>
                        <div class="d-flex flex-wrap gap-2"><button class="btn btn-sm btn-dark" data-bs-toggle="collapse" data-bs-target="#<?=$collapseId?>">View Results (<?=count($attempts)?>)</button><a class="btn btn-sm btn-warning" href="<?=h(SITE_URL)?>/admin/institute-test-builder.php?institute_id=<?=(int)$inst['id']?>&id=<?=(int)$test['id']?>">Edit Test</a><a class="btn btn-sm btn-outline-primary" target="_blank" href="<?=h(SITE_URL)?>/private-mock-tests.php">Student Login</a><form method="post" onsubmit="return confirm('Delete this private test and all attempts?')"><input type="hidden" name="action" value="delete_test"><input type="hidden" name="test_id" value="<?=(int)$test['id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div>
                    </div>
                    <div class="collapse mt-3" id="<?=$collapseId?>"><div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead class="table-light"><tr><th>Student</th><th>Class</th><th>Contact</th><th>Score</th><th>Correct/Wrong/Blank</th><th>Time</th><th>Completed</th></tr></thead><tbody>
                    <?php if (!$attempts): ?><tr><td colspan="7" class="text-center text-muted py-3">No completed attempts yet.</td></tr><?php endif; ?>
                    <?php foreach ($attempts as $attempt): ?><tr><td><strong><?=h($attempt['student_name']?:'Student')?></strong></td><td><?=h($attempt['class_name']?:'—')?></td><td><?=h($attempt['mobile']?:'—')?><br><small><?=h($attempt['email']?:'—')?></small></td><td><strong><?=number_format((float)$attempt['score'],2)?></strong><br><small><?=number_format((float)$attempt['percentage'],1)?>%</small></td><td><?=(int)$attempt['correct_answers']?> / <?=(int)$attempt['incorrect_answers']?> / <?=(int)$attempt['unanswered']?></td><td><?=gmdate('i:s',max(0,(int)$attempt['time_taken_seconds']))?></td><td><?=h($attempt['completed_at']?:'—')?></td></tr><?php endforeach; ?>
                    </tbody></table></div></div>
                </article>
            <?php endforeach; ?>
            </div>
        </div></section>
    <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="instituteModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"><?=$edit?'Edit Institute':'Add Institute'?></h5><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form method="post"><div class="modal-body"><input type="hidden" name="action" value="save_institute"><input type="hidden" name="institute_id" value="<?=(int)($edit['id']??0)?>"><div class="row g-3"><div class="col-md-8"><label class="form-label">Institute Name *</label><input class="form-control" name="name" required value="<?=h($edit['name']??'')?>"></div><div class="col-md-4"><label class="form-label">Internal Code *</label><input class="form-control text-uppercase" name="code" required value="<?=h($edit['code']??'')?>"><div class="form-text">For admin identification only.</div></div><div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"><?=h($edit['address']??'')?></textarea></div><div class="col-md-4"><label class="form-label">Contact Person</label><input class="form-control" name="contact_person" value="<?=h($edit['contact_person']??'')?>"></div><div class="col-md-4"><label class="form-label">Mobile</label><input class="form-control" name="mobile" value="<?=h($edit['mobile']??'')?>"></div><div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?=h($edit['email']??'')?>"></div><?php if($edit):?><div class="col-12"><label><input type="checkbox" name="status" <?=$edit['status']?'checked':''?>> Institute active</label></div><?php endif;?></div></div><div class="modal-footer"><button class="btn btn-primary"><?=$edit?'Update Institute':'Save Institute'?></button><a class="btn btn-outline-secondary" href="<?=h(SITE_URL)?>/admin/institution-mock-tests.php">Cancel</a></div></form></div></div></div>
<?php if($edit):?><script>document.addEventListener('DOMContentLoaded',()=>new bootstrap.Modal(document.getElementById('instituteModal')).show());</script><?php endif;?>
<?php include 'includes/footer.php'; ?>
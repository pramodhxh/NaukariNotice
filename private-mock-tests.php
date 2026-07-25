<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

function pmtH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$error = '';
$portal = $_SESSION['private_institute_portal'] ?? null;

if (isset($_GET['logout'])) {
    unset($_SESSION['private_institute_portal']);
    header('Location: ' . rtrim(SITE_URL, '/') . '/private-mock-tests.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['institute_login'])) {
    $name = trim((string)($_POST['student_name'] ?? ''));
    $className = trim((string)($_POST['class_name'] ?? ''));
    $mobile = trim((string)($_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $accessCode = strtoupper(trim((string)($_POST['access_code'] ?? '')));

    if ($name === '') {
        $error = 'Student name is required.';
    } elseif ($accessCode === '') {
        $error = 'Institute access code is required.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address or leave it blank.';
    } else {
        $stmt = $conn->prepare('SELECT id,name,code,status FROM mock_test_institutes WHERE UPPER(code)=? AND status=1 LIMIT 1');
        $stmt->bind_param('s', $accessCode);
        $stmt->execute();
        $institute = $stmt->get_result()->fetch_assoc();

        if (!$institute) {
            $error = 'The institute access code is incorrect.';
        } else {
            $portalRoll = 'PORTAL-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $studentStmt = $conn->prepare('INSERT INTO mock_test_students(institute_id,full_name,class_name,roll_number,email,mobile,status) VALUES(?,?,?,?,?,?,1)');
            $studentStmt->bind_param('isssss', $institute['id'], $name, $className, $portalRoll, $email, $mobile);
            $studentStmt->execute();
            $studentId = (int)$conn->insert_id;

            $_SESSION['private_institute_portal'] = [
                'student_id' => $studentId,
                'institute_id' => (int)$institute['id'],
                'institute_name' => (string)$institute['name'],
                'name' => $name,
                'class_name' => $className,
                'mobile' => $mobile,
                'email' => $email,
                'logged_in_at' => time(),
            ];
            header('Location: ' . rtrim(SITE_URL, '/') . '/private-mock-tests.php');
            exit;
        }
    }
}

$pageTitle = 'Institute Mock Test Login - Naukari Notice';
$metaDescription = 'Enter your institute access code to view private mock tests.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/private-mock-tests.php';
include 'includes/header.php';
include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?=pmtH(assetUrl('css/mock-tests.css'))?>">
<style>
.private-portal{min-height:70vh;background:linear-gradient(135deg,#f6f1ff,#eef8ff 55%,#fff7ed);padding:42px 0}.portal-card{border:0;border-radius:22px;box-shadow:0 20px 55px rgba(30,41,59,.13);overflow:hidden}.portal-head{padding:26px;color:#fff;background:linear-gradient(135deg,#6f2dbd,#4361ee 58%,#00a6a6)}.portal-test{border:1px solid #e5e9f2;border-radius:16px;padding:18px;background:#fff;box-shadow:0 7px 18px rgba(15,23,42,.06)}.portal-test h2{font-size:1.12rem}.portal-chip{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:999px;background:#f1f5f9;font-size:.82rem;font-weight:650}.portal-student{padding:12px 15px;border-radius:14px;background:#effaf5;border:1px solid #cceedd}
</style>
<main class="private-portal">
<div class="container" style="max-width:980px">
<?php if (!$portal): ?>
    <div class="card portal-card mx-auto" style="max-width:760px">
        <div class="portal-head text-center">
            <i class="bi bi-buildings fs-1"></i>
            <h1 class="h3 mt-2 mb-1">Institute Mock Test Access</h1>
            <p class="mb-0 opacity-75">Use the access code shared by your institute.</p>
        </div>
        <div class="card-body p-4 p-md-5">
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?=pmtH($error)?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="institute_login" value="1">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Student Name <span class="text-danger">*</span></label><input class="form-control form-control-lg" name="student_name" required value="<?=pmtH($_POST['student_name'] ?? '')?>"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Class</label><input class="form-control form-control-lg" name="class_name" value="<?=pmtH($_POST['class_name'] ?? '')?>" placeholder="Optional"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Mobile Number</label><input class="form-control form-control-lg" name="mobile" inputmode="tel" value="<?=pmtH($_POST['mobile'] ?? '')?>" placeholder="Optional"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Email ID</label><input class="form-control form-control-lg" type="email" name="email" value="<?=pmtH($_POST['email'] ?? '')?>" placeholder="Optional"></div>
                    <div class="col-12"><label class="form-label fw-semibold">Institute Access Code <span class="text-danger">*</span></label><input class="form-control form-control-lg text-uppercase" name="access_code" required autocomplete="off" placeholder="Enter access code shared by your institute"></div>
                </div>
                <button class="btn btn-primary btn-lg w-100 mt-4"><i class="bi bi-unlock me-1"></i> Continue to Private Tests</button>
                <p class="text-muted small text-center mt-3 mb-0">Only your name is mandatory. Class, mobile number and email are optional.</p>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div><div class="text-primary fw-bold"><i class="bi bi-building me-1"></i><?=pmtH($portal['institute_name'])?></div><h1 class="h3 mb-1">Available Private Mock Tests</h1><p class="text-muted mb-0">Choose any published test created for your institute.</p></div>
        <a class="btn btn-outline-danger" href="?logout=1"><i class="bi bi-box-arrow-right me-1"></i> Exit</a>
    </div>
    <div class="portal-student mb-4"><strong><?=pmtH($portal['name'])?></strong><?php if ($portal['class_name'] !== ''): ?> · Class <?=pmtH($portal['class_name'])?><?php endif; ?><?php if ($portal['mobile'] !== ''): ?> · <?=pmtH($portal['mobile'])?><?php endif; ?></div>
    <?php
    $tests = [];
    $stmt = $conn->prepare("SELECT t.*,(SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) question_count,(SELECT COUNT(*) FROM mock_test_attempts a WHERE a.test_id=t.id AND a.student_id=? AND a.status='submitted') used_attempts FROM mock_tests t WHERE t.institute_id=? AND t.visibility='private' AND t.publication_status='published' AND (t.start_at IS NULL OR t.start_at<=NOW()) AND (t.expire_at IS NULL OR t.expire_at>=NOW()) ORDER BY t.updated_at DESC,t.id DESC");
    $stmt->bind_param('ii', $portal['student_id'], $portal['institute_id']);
    $stmt->execute();
    $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    ?>
    <?php if (!$tests): ?><div class="alert alert-info">No private mock tests are currently available for this institute.</div><?php else: ?>
        <div class="row g-3">
        <?php foreach ($tests as $test): $remaining=max(0,(int)$test['maximum_attempts']-(int)$test['used_attempts']); ?>
            <div class="col-md-6"><article class="portal-test h-100 d-flex flex-column">
                <div class="d-flex justify-content-between gap-2"><span class="badge bg-dark">Private</span><span class="badge bg-<?=$test['publication_status']==='published'?'success':'secondary'?>"><?=pmtH(ucfirst($test['publication_status']))?></span></div>
                <h2 class="mt-3 mb-2"><?=pmtH($test['title'])?></h2>
                <?php if ($test['description']): ?><p class="text-muted small"><?=pmtH($test['description'])?></p><?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mb-3"><span class="portal-chip"><i class="bi bi-question-circle"></i><?=(int)$test['question_count']?> Questions</span><span class="portal-chip"><i class="bi bi-clock"></i><?=(int)$test['duration_minutes']?> Minutes</span><span class="portal-chip"><i class="bi bi-arrow-repeat"></i><?=$remaining?> Attempts Left</span></div>
                <?php if ($remaining > 0): ?><a class="btn btn-primary mt-auto" href="<?=pmtH(rtrim(SITE_URL,'/').'/mock-test/'.rawurlencode($test['slug']))?>">Start Test <i class="bi bi-arrow-right ms-1"></i></a><?php else: ?><button class="btn btn-secondary mt-auto" disabled>Attempts Completed</button><?php endif; ?>
            </article></div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
</div>
</main>
<?php include 'includes/footer.php'; ?>

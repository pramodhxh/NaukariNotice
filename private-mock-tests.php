<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

$error = '';
$selectedSlug = trim((string)($_GET['test'] ?? $_POST['test_slug'] ?? ''));
$selectedTest = null;
$institutes = [];

try {
    $sql = "SELECT t.id,t.institute_id,t.title,t.slug,t.exam_name,t.description,t.duration_minutes,
                   t.marks_per_correct,t.passing_percentage,t.language,t.maximum_attempts,
                   t.access_code,t.publication_status,i.name AS institute_name,i.code AS institute_code,
                   (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
            FROM mock_tests t
            INNER JOIN mock_test_institutes i ON i.id=t.institute_id
            WHERE t.visibility='private'
              AND t.publication_status='published'
              AND i.status=1
              AND (t.start_at IS NULL OR t.start_at<=NOW())
              AND (t.expire_at IS NULL OR t.expire_at>=NOW())
            ORDER BY i.name,t.updated_at DESC,t.id DESC";
    $result = $conn->query($sql);
    while ($result && $row = $result->fetch_assoc()) {
        $institutes[(int)$row['institute_id']]['name'] = $row['institute_name'];
        $institutes[(int)$row['institute_id']]['code'] = $row['institute_code'];
        $institutes[(int)$row['institute_id']]['tests'][] = $row;
        if ($selectedSlug !== '' && hash_equals((string)$row['slug'], $selectedSlug)) $selectedTest = $row;
    }
} catch (Throwable $e) {
    $error = 'Private tests could not be loaded at this time.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['private_test_login'])) {
    $name = trim((string)($_POST['student_name'] ?? ''));
    $className = trim((string)($_POST['class_name'] ?? ''));
    $mobile = trim((string)($_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $code = strtoupper(trim((string)($_POST['access_code'] ?? '')));

    if (!$selectedTest) {
        $error = 'The selected private test is not currently available.';
    } elseif ($name === '') {
        $error = 'Student name is required.';
    } elseif ($code === '') {
        $error = 'Private test access code is required.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address or leave it blank.';
    } elseif (strtoupper((string)$selectedTest['access_code']) !== $code) {
        $error = 'The access code is incorrect for this private test.';
    } else {
        try {
            $roll = 'ACCESS-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $studentId = 0;
            $stmt = $conn->prepare('INSERT INTO mock_test_students(institute_id,full_name,class_name,roll_number,email,mobile,status) VALUES(?,?,?,?,?,?,1)');
            if ($stmt) {
                $stmt->bind_param('isssss', $selectedTest['institute_id'], $name, $className, $roll, $email, $mobile);
                $stmt->execute();
                $studentId = (int)$conn->insert_id;
            }

            $_SESSION['private_test_access'] = [
                'test_id' => (int)$selectedTest['id'],
                'student_id' => $studentId,
                'institute_id' => (int)$selectedTest['institute_id'],
                'institute_name' => (string)$selectedTest['institute_name'],
                'name' => $name,
                'class_name' => $className,
                'mobile' => $mobile,
                'email' => $email,
                'logged_in_at' => time(),
            ];
            header('Location:' . rtrim(SITE_URL, '/') . '/mock-test/' . rawurlencode((string)$selectedTest['slug']));
            exit;
        } catch (Throwable $e) {
            $error = 'Student details could not be saved. Please try again.';
        }
    }
}

$pageTitle = $selectedTest ? $selectedTest['title'] . ' - Private Mock Test' : 'Private Mock Tests by Institute - Naukari Notice';
$metaDescription = 'Browse private mock tests institute-wise and verify the test-specific access code to begin.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/private-mock-tests.php' . ($selectedTest ? '?test=' . rawurlencode((string)$selectedTest['slug']) : '');
include 'includes/header.php';
include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?=h(assetUrl('css/mock-tests.css'))?>">
<style>
.private-page{padding:38px 0 55px;background:linear-gradient(135deg,#f7f2ff,#eef8ff 55%,#fff8ef);min-height:72vh}.private-hero{padding:28px;border-radius:22px;color:#fff;background:linear-gradient(135deg,#6f2dbd,#4361ee 58%,#00a6a6);box-shadow:0 16px 42px rgba(67,97,238,.2)}.institute-block{border:0;border-left:7px solid #6f2dbd;border-radius:19px;box-shadow:0 10px 30px rgba(15,23,42,.09);overflow:hidden}.private-test-card{border:1px solid #e5e9f2;border-radius:16px;background:#fff;padding:18px;height:100%;box-shadow:0 7px 20px rgba(15,23,42,.05);display:flex;flex-direction:column}.private-test-card h3{font-size:1.08rem}.test-chip{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #e3e8f0;border-radius:999px;background:linear-gradient(180deg,#fff,#f3f6fa);color:#172033;font-size:.82rem;font-weight:700;box-shadow:0 3px 10px rgba(15,23,42,.04)}
.access-card{border:0;border-radius:24px;overflow:hidden;box-shadow:0 22px 65px rgba(15,23,42,.16);background:#fff}.access-head{position:relative;padding:30px 22px 28px;color:#fff;background:linear-gradient(135deg,#7429c9,#4d4be8 58%,#3268ed);overflow:hidden}.access-head:before,.access-head:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.08)}.access-head:before{width:180px;height:180px;right:-70px;top:-95px}.access-head:after{width:110px;height:110px;left:-45px;bottom:-70px}.access-institute{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;gap:10px;color:#ffd54a;font-size:clamp(1.55rem,4vw,2.15rem);font-weight:800;letter-spacing:.02em;text-transform:uppercase;line-height:1.15}.access-institute i{font-size:.9em;color:#fff}.access-divider{position:relative;z-index:1;width:min(520px,78%);height:1px;margin:14px auto 12px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.72),transparent)}.access-title{position:relative;z-index:1;margin:0;font-size:clamp(1.35rem,3vw,1.8rem);font-weight:750;color:#fff}.access-subtitle{position:relative;z-index:1;margin:10px 0 0;color:rgba(255,255,255,.88);font-size:.94rem}.access-body{padding:28px 30px 32px}.test-facts{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-bottom:28px}.access-form .form-field{margin-bottom:18px}.access-form .form-label{display:flex;align-items:center;gap:9px;margin-bottom:8px;color:#172033;font-weight:700}.access-form .form-label i{width:22px;text-align:center;font-size:1.05rem}.label-name i{color:#7429c9}.label-class i{color:#1677e8}.label-mobile i{color:#26a65b}.label-email i{color:#f59e0b}.label-code i{color:#db2777}.optional-note{margin-left:auto;color:#8490a3;font-size:.72rem;font-weight:600}.access-form .form-control{min-height:54px;border:1px solid #dbe2ec;border-radius:13px;background:#fff;font-size:1rem;box-shadow:0 2px 8px rgba(15,23,42,.025);transition:border-color .2s,box-shadow .2s}.access-form .form-control:focus{border-color:#6f43df;box-shadow:0 0 0 4px rgba(111,67,223,.12)}.access-start-btn{min-height:54px;border:0;border-radius:13px;background:linear-gradient(135deg,#6f2dbd,#4361ee);font-weight:750;box-shadow:0 10px 24px rgba(76,72,222,.25)}.access-start-btn:hover{background:linear-gradient(135deg,#6023aa,#354fda)}.mandatory-note{display:flex;align-items:center;justify-content:center;gap:6px;color:#738095;font-size:.78rem}.back-private-tests{border-radius:11px}
@media(max-width:767.98px){.private-page{padding:18px 0 38px}.private-page>.container{padding-left:8px;padding-right:8px}.back-private-tests{margin-left:6px}.access-card{border-radius:22px}.access-head{padding:24px 15px 23px}.access-institute{font-size:1.48rem}.access-title{font-size:1.35rem}.access-subtitle{font-size:.82rem}.access-body{padding:20px 14px 28px}.test-facts{gap:7px;margin-bottom:24px}.test-chip{font-size:.76rem;padding:6px 9px}.access-form .form-field{margin-bottom:16px}.access-form .form-control{min-height:49px;border-radius:11px}.access-form .form-label{font-size:.88rem}.optional-note{font-size:.67rem}}
</style>
<main class="private-page"><div class="container">
<?php if ($selectedTest): ?>
    <a class="btn btn-outline-secondary mb-3 back-private-tests" href="<?=h(rtrim(SITE_URL,'/').'/private-mock-tests.php')?>"><i class="bi bi-arrow-left me-1"></i> All Private Tests</a>
    <div class="card access-card mx-auto" style="max-width:900px">
        <div class="access-head text-center">
            <div class="access-institute"><i class="bi bi-shield-star"></i><span><?=h($selectedTest['institute_name'])?></span></div>
            <div class="access-divider"></div>
            <h1 class="access-title"><?=h($selectedTest['title'])?></h1>
            <p class="access-subtitle">Enter your details and the access code shared for this test.</p>
        </div>
        <div class="access-body">
            <div class="test-facts">
                <span class="test-chip"><i class="bi bi-question-circle text-primary"></i><?=(int)$selectedTest['question_count']?> Questions</span>
                <span class="test-chip"><i class="bi bi-clock text-primary"></i><?=(int)$selectedTest['duration_minutes']?> Minutes</span>
                <span class="test-chip"><i class="bi bi-award text-success"></i><?=h($selectedTest['passing_percentage'])?>% Passing</span>
                <span class="test-chip"><i class="bi bi-translate text-purple"></i><?=h($selectedTest['language'])?></span>
            </div>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?=h($error)?></div><?php endif; ?>
            <form method="post" class="access-form">
                <input type="hidden" name="private_test_login" value="1">
                <input type="hidden" name="test_slug" value="<?=h($selectedTest['slug'])?>">
                <div class="row g-0 gx-md-4">
                    <div class="col-md-6 form-field">
                        <label class="form-label label-name"><i class="bi bi-person-fill"></i>Student Name <span class="text-danger">*</span></label>
                        <input class="form-control form-control-lg" name="student_name" required autocomplete="name" value="<?=h($_POST['student_name']??'')?>">
                    </div>
                    <div class="col-md-6 form-field">
                        <label class="form-label label-class"><i class="bi bi-mortarboard-fill"></i>Class <span class="optional-note">Optional</span></label>
                        <input class="form-control form-control-lg" name="class_name" value="<?=h($_POST['class_name']??'')?>">
                    </div>
                    <div class="col-md-6 form-field">
                        <label class="form-label label-mobile"><i class="bi bi-telephone-fill"></i>Mobile Number <span class="optional-note">Optional</span></label>
                        <input class="form-control form-control-lg" name="mobile" inputmode="tel" autocomplete="tel" value="<?=h($_POST['mobile']??'')?>">
                    </div>
                    <div class="col-md-6 form-field">
                        <label class="form-label label-email"><i class="bi bi-envelope-fill"></i>Email ID <span class="optional-note">Optional</span></label>
                        <input class="form-control form-control-lg" type="email" name="email" autocomplete="email" value="<?=h($_POST['email']??'')?>">
                    </div>
                    <div class="col-12 form-field mb-0">
                        <label class="form-label label-code"><i class="bi bi-key-fill"></i>Test Access Code <span class="text-danger">*</span></label>
                        <input class="form-control form-control-lg text-uppercase" name="access_code" required autocomplete="off">
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100 mt-4 access-start-btn"><i class="bi bi-unlock-fill me-2"></i>Verify &amp; Start Test</button>
                <p class="mandatory-note mt-3 mb-0"><i class="bi bi-info-circle"></i>Only student name and test access code are mandatory.</p>
            </form>
        </div>
    </div>
<?php else: ?>
    <section class="private-hero mb-4"><h1 class="h2 mb-2"><i class="bi bi-shield-lock me-2"></i>Private Mock Tests</h1><p class="mb-0 opacity-75">Choose your institute, select the assigned test and enter the test-specific access code to begin.</p></section>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?=h($error)?></div><?php endif; ?>
    <?php if (!$institutes): ?><div class="alert alert-info">No private mock tests are currently available.</div><?php endif; ?>
    <div class="d-grid gap-4">
    <?php foreach ($institutes as $institute): ?>
        <section class="card institute-block"><div class="card-body p-3 p-md-4"><div class="d-flex justify-content-between align-items-center gap-3 mb-3"><div><h2 class="h4 mb-1"><i class="bi bi-building text-primary me-2"></i><?=h($institute['name'])?></h2><p class="text-muted mb-0"><?=count($institute['tests'])?> available private test<?=count($institute['tests'])===1?'':'s'?></p></div><span class="badge bg-dark">Private</span></div><div class="row g-3">
        <?php foreach ($institute['tests'] as $test): ?>
            <div class="col-md-6 col-xl-4"><article class="private-test-card"><span class="badge bg-warning text-dark align-self-start mb-2"><i class="bi bi-lock-fill me-1"></i>Access Code Required</span><h3><?=h($test['title'])?></h3><?php if($test['description']):?><p class="small text-muted"><?=h($test['description'])?></p><?php endif;?><div class="d-flex flex-wrap gap-2 mb-3"><span class="test-chip"><?=(int)$test['question_count']?> Questions</span><span class="test-chip"><?=(int)$test['duration_minutes']?> Minutes</span></div><a class="btn btn-dark mt-auto" href="<?=h(rtrim(SITE_URL,'/').'/private-mock-tests.php?test='.rawurlencode($test['slug']))?>">Open Test <i class="bi bi-arrow-right ms-1"></i></a></article></div>
        <?php endforeach; ?>
        </div></div></section>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>
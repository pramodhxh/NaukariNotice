<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$examMode = 'public';
$examSlug = trim((string)($_GET['slug'] ?? ''));

function nnPublicCandidateH($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$states = [
    'Andaman and Nicobar Islands','Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chandigarh',
    'Chhattisgarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Goa','Gujarat','Haryana',
    'Himachal Pradesh','Jammu and Kashmir','Jharkhand','Karnataka','Kerala','Ladakh','Lakshadweep',
    'Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Puducherry',
    'Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal'
];

if ($examSlug === '') {
    http_response_code(400);
    exit('Public mock-test slug is required.');
}

$previewStmt = $conn->prepare("SELECT t.id,t.title,t.slug,t.description,t.duration_minutes,t.marks_per_correct,t.negative_marks,t.passing_percentage,t.language,
    (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
    FROM mock_tests t
    WHERE t.slug=? AND t.publication_status='published'
      AND (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
    LIMIT 1");
$previewStmt->bind_param('s', $examSlug);
$previewStmt->execute();
$publicTest = $previewStmt->get_result()->fetch_assoc();
if (!$publicTest) {
    http_response_code(404);
    exit('Public mock test not found.');
}

$sessionKey = 'public_mock_candidate';
$candidate = $_SESSION[$sessionKey][$examSlug] ?? null;
$formError = '';
$isExamSubmission = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['submit_test'] ?? '') === '1'
    && ($_POST['exam_started'] ?? '') === '1';

if ($isExamSubmission) {
    $postedName = trim((string)($_POST['public_candidate_name'] ?? ''));
    $postedMobile = preg_replace('/\D+/', '', (string)($_POST['public_candidate_mobile'] ?? ''));
    $postedEmail = trim((string)($_POST['public_candidate_email'] ?? ''));
    $postedState = trim((string)($_POST['public_candidate_state'] ?? ''));
    $postedCandidateIsValid = mb_strlen($postedName) >= 2
        && preg_match('/^[6-9][0-9]{9}$/', $postedMobile)
        && filter_var($postedEmail, FILTER_VALIDATE_EMAIL)
        && in_array($postedState, $states, true);
    if ($postedCandidateIsValid) {
        $candidate = [
            'name' => mb_substr($postedName, 0, 120),
            'mobile' => $postedMobile,
            'email' => mb_substr($postedEmail, 0, 190),
            'state' => mb_substr($postedState, 0, 100),
        ];
    }
    if (!$candidate) {
        http_response_code(400);
        exit('Candidate details are missing or invalid. Please reopen the public mock test and enter your details again.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['public_candidate_register'])) {
    $name = trim((string)($_POST['candidate_name'] ?? ''));
    $mobileInput = trim((string)($_POST['candidate_mobile'] ?? ''));
    $mobile = preg_replace('/\D+/', '', $mobileInput);
    if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) $mobile = substr($mobile, 2);
    $email = trim((string)($_POST['candidate_email'] ?? ''));
    $state = trim((string)($_POST['candidate_state'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $formError = 'Enter a valid name.';
    } elseif (!preg_match('/^[6-9][0-9]{9}$/', $mobile)) {
        $formError = 'Enter a valid 10-digit Indian mobile number.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Enter a valid email address.';
    } elseif (!in_array($state, $states, true)) {
        $formError = 'Select your state or union territory.';
    } else {
        $candidate = ['name' => $name, 'mobile' => $mobile, 'email' => $email, 'state' => $state];
        $_SESSION[$sessionKey][$examSlug] = $candidate;
        header('Location: ' . rtrim(SITE_URL, '/') . '/public-test/' . rawurlencode($examSlug));
        exit;
    }
}

if (!$candidate && !$isExamSubmission) {
    $pageTitle = $publicTest['title'] . ' - Candidate Details';
    $metaDescription = 'Enter basic candidate details before starting the public mock test.';
    $canonicalUrl = rtrim(SITE_URL, '/') . '/public-test/' . rawurlencode($examSlug);
    include __DIR__ . '/includes/header.php';
    include __DIR__ . '/includes/navbar.php';
    ?>
    <link rel="stylesheet" href="<?=nnPublicCandidateH(assetUrl('css/mock-tests.css'))?>">
    <style>
    .candidate-page{padding:38px 0 55px;background:linear-gradient(135deg,#eef5ff,#f8f2ff 55%,#fff9ed);min-height:72vh}.candidate-card{max-width:920px;margin:auto;border:0;border-radius:24px;overflow:hidden;box-shadow:0 22px 65px rgba(15,23,42,.15)}.candidate-head{padding:30px 24px;text-align:center;color:#fff;background:linear-gradient(135deg,#173f8c,#245fc8 58%,#11a5bd)}.candidate-head h1{font-size:clamp(1.35rem,3vw,2rem);font-weight:800}.candidate-body{padding:28px 30px 32px}.candidate-facts{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-bottom:26px}.candidate-chip{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #e3e8f0;border-radius:999px;background:#f8fafc;color:#172033;font-size:.82rem;font-weight:700}.candidate-form .form-control,.candidate-form .form-select{min-height:52px;border-radius:13px}.candidate-start{min-height:54px;border:0;border-radius:13px;background:linear-gradient(135deg,#1677e8,#0f9fa8);font-weight:750}.privacy-note{font-size:.8rem;color:#64748b}.required-note{font-size:.78rem;color:#64748b}@media(max-width:767.98px){.candidate-page{padding:18px 0 38px}.candidate-page>.container{padding-left:8px;padding-right:8px}.candidate-body{padding:20px 14px 26px}.candidate-head{padding:24px 15px}.candidate-card{border-radius:20px}}
    </style>
    <main class="candidate-page"><div class="container">
        <section class="card candidate-card">
            <div class="candidate-head">
                <div class="small text-uppercase opacity-75 mb-2">NaukariNotice Public Mock Test</div>
                <h1 class="mb-2"><?=nnPublicCandidateH($publicTest['title'])?></h1>
                <p class="mb-0 opacity-75">Enter your basic details to begin the examination.</p>
            </div>
            <div class="candidate-body">
                <div class="candidate-facts">
                    <span class="candidate-chip"><i class="bi bi-question-circle text-primary"></i><?=(int)$publicTest['question_count']?> Questions</span>
                    <span class="candidate-chip"><i class="bi bi-clock text-primary"></i><?=(int)$publicTest['duration_minutes']?> Minutes</span>
                    <span class="candidate-chip"><i class="bi bi-award text-success"></i><?=nnPublicCandidateH($publicTest['passing_percentage'])?>% Passing</span>
                    <span class="candidate-chip"><i class="bi bi-translate text-info"></i><?=nnPublicCandidateH($publicTest['language'])?></span>
                </div>
                <?php if ($formError !== ''): ?><div class="alert alert-danger"><?=nnPublicCandidateH($formError)?></div><?php endif; ?>
                <form method="post" class="candidate-form" novalidate>
                    <input type="hidden" name="public_candidate_register" value="1">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label><input class="form-control" name="candidate_name" maxlength="120" required autocomplete="name" value="<?=nnPublicCandidateH($_POST['candidate_name'] ?? '')?>"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label><input class="form-control" name="candidate_mobile" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="14" required autocomplete="tel" value="<?=nnPublicCandidateH($_POST['candidate_mobile'] ?? '')?>"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Email ID <span class="text-danger">*</span></label><input class="form-control" type="email" name="candidate_email" maxlength="190" required autocomplete="email" value="<?=nnPublicCandidateH($_POST['candidate_email'] ?? '')?>"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">State / Union Territory <span class="text-danger">*</span></label><select class="form-select" name="candidate_state" required><option value="">Select state</option><?php foreach ($states as $stateOption): ?><option value="<?=nnPublicCandidateH($stateOption)?>" <?=($_POST['candidate_state'] ?? '') === $stateOption ? 'selected' : ''?>><?=nnPublicCandidateH($stateOption)?></option><?php endforeach; ?></select></div>
                    </div>
                    <button class="btn btn-primary btn-lg w-100 mt-4 candidate-start"><i class="bi bi-play-circle-fill me-2"></i>Continue to Test Instructions</button>
                    <p class="privacy-note text-center mt-3 mb-1"><i class="bi bi-shield-check me-1"></i>Your details are recorded with the test result for administration and performance review.</p>
                    <p class="required-note text-center mb-0">All four fields are mandatory.</p>
                </form>
            </div>
        </section>
    </div></main>
    <?php include __DIR__ . '/includes/footer.php';
    exit;
}

ob_start();
require __DIR__ . '/includes/mock-exam-engine.php';
$examHtml = ob_get_clean();

if ($candidate && !empty($examResultData['attemptId'])) {
    $attemptId = (int)$examResultData['attemptId'];
    $name = trim((string)$candidate['name']);
    $mobile = trim((string)$candidate['mobile']);
    $email = trim((string)$candidate['email']);
    $state = trim((string)$candidate['state']);

    $stateCheck = $conn->query("SHOW COLUMNS FROM mock_test_attempts LIKE 'state'");
    $hasStateColumn = $stateCheck && $stateCheck->num_rows > 0;
    if ($hasStateColumn) {
        $stmt = $conn->prepare("UPDATE mock_test_attempts SET student_name=?,class_name='',email=?,mobile=?,state=? WHERE id=? AND test_id=?");
        $stmt->bind_param('ssssii', $name, $email, $mobile, $state, $attemptId, $publicTest['id']);
    } else {
        $stmt = $conn->prepare("UPDATE mock_test_attempts SET student_name=?,class_name=?,email=?,mobile=? WHERE id=? AND test_id=?");
        $stmt->bind_param('ssssii', $name, $state, $email, $mobile, $attemptId, $publicTest['id']);
    }
    $stmt->execute();
    unset($_SESSION[$sessionKey][$examSlug]);
}

$candidateJson = json_encode($candidate ?: ['name'=>'','mobile'=>'','email'=>'','state'=>''], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$examRuntimeUrl = nnPublicCandidateH(assetUrl('js/isolated-mock-exam.js')) . '?v=20260726b';
$enhancementScript = <<<HTML
<script>
(function(){
    const candidate = {$candidateJson};
    const form = document.getElementById('mockTestForm');
    if (form && candidate.name) {
        const fields = {
            public_candidate_name: candidate.name,
            public_candidate_mobile: candidate.mobile,
            public_candidate_email: candidate.email,
            public_candidate_state: candidate.state
        };
        Object.entries(fields).forEach(([name,value]) => {
            let input = form.querySelector('input[name="' + name + '"]');
            if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = name; form.appendChild(input); }
            input.value = value || '';
        });
    }
    const instructionBody = document.querySelector('.mt-instructions-body');
    if (instructionBody && candidate.name && !instructionBody.querySelector('.nn-public-candidate-alert')) {
        const alert = document.createElement('div');
        alert.className = 'alert alert-primary nn-public-candidate-alert';
        alert.textContent = 'Candidate: ' + candidate.name + ' · ' + candidate.state;
        instructionBody.prepend(alert);
    }
    const grid = document.querySelector('.nn-sheet-grid');
    if (grid && candidate.name) {
        const cells = grid.querySelectorAll(':scope > div');
        if (cells[0]) { const strong = cells[0].querySelector('strong'); if (strong) strong.textContent = candidate.name; }
        if (cells[1]) { const small = cells[1].querySelector('small'); const strong = cells[1].querySelector('strong'); if (small) small.textContent = 'State'; if (strong) strong.textContent = candidate.state || '—'; }
    }
})();
</script>
<script src="{$examRuntimeUrl}"></script>
HTML;

if (stripos($examHtml, '</body>') !== false) {
    $examHtml = preg_replace_callback('/<\/body>/i', static fn() => $enhancementScript . '</body>', $examHtml, 1);
} else {
    $examHtml .= $enhancementScript;
}
echo $examHtml;
?>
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

function nnPublicFormatNumber($value): string
{
    $formatted = number_format((float) $value, 2, '.', '');
    return rtrim(rtrim($formatted, '0'), '.');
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

$previewStmt = $conn->prepare("SELECT t.id,t.title,t.slug,t.exam_name,t.description,t.instructions,t.duration_minutes,t.marks_per_correct,t.negative_marks,t.passing_percentage,t.language,
    (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
    FROM mock_tests t
    WHERE t.slug=? AND t.publication_status='published'
      AND (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
      AND (t.start_at IS NULL OR t.start_at<=NOW())
      AND (t.expire_at IS NULL OR t.expire_at>=NOW())
    LIMIT 1");
$previewStmt->bind_param('s', $examSlug);
$previewStmt->execute();
$publicTest = $previewStmt->get_result()->fetch_assoc();
if (!$publicTest) {
    http_response_code(404);
    exit('Public mock test not found.');
}

$examSlug = trim((string) $publicTest['slug']);
$publicTestCanonical = rtrim(SITE_URL, '/') . '/public-test/' . rawurlencode($examSlug);
$requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$canonicalPath = (string) parse_url($publicTestCanonical, PHP_URL_PATH);
$isFriendlyPublicTestEntry = (bool) preg_match('~/public-test/[^/]+/?$~i', $requestPath);
$friendlyPathMismatch = $isFriendlyPublicTestEntry
    && rtrim(rawurldecode($requestPath), '/') !== rtrim(rawurldecode($canonicalPath), '/');
$hasPublicQueryString = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_QUERY)) !== '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && (preg_match('~/public-mock-test\.php$~i', $requestPath)
        || $friendlyPathMismatch
        || $hasPublicQueryString)
    && !headers_sent()) {
    header('Location: ' . $publicTestCanonical, true, 301);
    exit;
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
        && ($postedEmail === '' || filter_var($postedEmail, FILTER_VALIDATE_EMAIL))
        && ($postedState === '' || in_array($postedState, $states, true));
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
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Enter a valid email address or leave it blank.';
    } elseif ($state !== '' && !in_array($state, $states, true)) {
        $formError = 'Select a valid state or leave it blank.';
    } else {
        $candidate = ['name' => $name, 'mobile' => $mobile, 'email' => $email, 'state' => $state];
        $_SESSION[$sessionKey][$examSlug] = $candidate;
        header('Location: ' . $publicTestCanonical);
        exit;
    }
}

if (!$candidate && !$isExamSubmission) {
    $pageTitle = $publicTest['title'] . ' | Free Online Mock Test - Naukari Notice';
    $testDescription = trim((string) ($publicTest['description'] ?? ''));
    $testExamName = trim((string) ($publicTest['exam_name'] ?? ''));
    $testInstructions = trim(strip_tags((string) ($publicTest['instructions'] ?? '')));
    $metaDescription = $testDescription !== ''
        ? $testDescription
        : 'Practice ' . $publicTest['title'] . ' online with ' . (int) $publicTest['question_count']
            . ' questions, a ' . (int) $publicTest['duration_minutes'] . '-minute timer and an instant result.';
    $canonicalUrl = $publicTestCanonical;
    $relatedPublicTests = [];
    $relatedPublicStmt = $conn->prepare("SELECT t.title,t.slug,t.duration_minutes,
        (SELECT COUNT(*) FROM mock_test_questions q WHERE q.test_id=t.id) AS question_count
        FROM mock_tests t
        WHERE t.id<>? AND t.publication_status='published'
          AND (t.visibility='public' OR t.visibility IS NULL OR t.visibility='')
          AND (t.start_at IS NULL OR t.start_at<=NOW())
          AND (t.expire_at IS NULL OR t.expire_at>=NOW())
          AND t.slug IS NOT NULL AND TRIM(t.slug)<>''
        ORDER BY COALESCE(t.updated_at,t.created_at) DESC,t.id DESC
        LIMIT 6");
    if ($relatedPublicStmt) {
        $relatedPublicStmt->bind_param('i', $publicTest['id']);
        $relatedPublicStmt->execute();
        $relatedPublicResult = $relatedPublicStmt->get_result();
        while ($relatedPublicResult && $relatedPublicTest = $relatedPublicResult->fetch_assoc()) {
            $relatedPublicTests[] = $relatedPublicTest;
        }
        $relatedPublicStmt->close();
    }
    $seoBreadcrumbs = [
        ['name' => 'Home', 'url' => rtrim(SITE_URL, '/') . '/'],
        ['name' => 'Mock Tests', 'url' => rtrim(SITE_URL, '/') . '/mock-tests'],
        ['name' => (string) $publicTest['title'], 'url' => $publicTestCanonical],
    ];
    include __DIR__ . '/includes/header.php';
    include __DIR__ . '/includes/navbar.php';
    ?>
    <link rel="stylesheet" href="<?=nnPublicCandidateH(assetUrl('css/mock-tests.css'))?>">
    <style>
    .candidate-page{padding:38px 0 55px;background:linear-gradient(135deg,#eef5ff,#f8f2ff 55%,#fff9ed);min-height:72vh}.candidate-card{max-width:920px;margin:auto;border:0;border-radius:24px;overflow:hidden;box-shadow:0 22px 65px rgba(15,23,42,.15)}.candidate-head{padding:30px 24px;text-align:center;color:#fff;background:linear-gradient(135deg,#173f8c,#245fc8 58%,#11a5bd)}.candidate-head h1{font-size:clamp(1.35rem,3vw,2rem);font-weight:800}.candidate-body{padding:28px 30px 32px}.candidate-facts{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-bottom:26px}.candidate-chip{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #e3e8f0;border-radius:999px;background:#f8fafc;color:#172033;font-size:.82rem;font-weight:700}.candidate-guide{margin-bottom:24px;padding:18px 20px;border:1px solid #dce6f2;border-radius:16px;background:#f8fbff}.candidate-guide h2{font-size:1.08rem;font-weight:800;color:#172033}.candidate-guide p{color:#536176;line-height:1.65}.candidate-rules{margin:0;padding-left:20px;color:#334155;line-height:1.7}.candidate-form .form-control,.candidate-form .form-select{min-height:52px;border-radius:13px}.candidate-start{min-height:54px;border:0;border-radius:13px;background:linear-gradient(135deg,#1677e8,#0f9fa8);font-weight:750}.candidate-related{max-width:920px;margin:22px auto 0;padding:18px 20px;border:1px solid #dce6f2;border-radius:18px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.08)}.candidate-related h2{font-size:1.12rem;font-weight:800}.candidate-related-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.candidate-related a{display:block;padding:12px 13px;border:1px solid #e2e8f0;border-radius:12px;color:#172033;text-decoration:none}.candidate-related a:hover{border-color:#7da7dc;background:#f8fbff}.candidate-related strong{display:block;font-size:.88rem;line-height:1.4}.candidate-related small{display:block;margin-top:4px;color:#64748b}.privacy-note{font-size:.8rem;color:#64748b}.required-note{font-size:.78rem;color:#64748b}.optional-note{font-size:.72rem;color:#7b8798;font-weight:600}@media(max-width:767.98px){.candidate-page{padding:18px 0 38px}.candidate-page>.container{padding-left:8px;padding-right:8px}.candidate-body{padding:20px 14px 26px}.candidate-head{padding:24px 15px}.candidate-card{border-radius:20px}.candidate-guide{padding:15px}.candidate-related{margin-left:0;margin-right:0;padding:15px}.candidate-related-grid{grid-template-columns:1fr}}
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
                    <?php if ($testExamName !== ''): ?><span class="candidate-chip"><i class="bi bi-book text-primary"></i><?=nnPublicCandidateH($testExamName)?></span><?php endif; ?>
                    <span class="candidate-chip"><i class="bi bi-question-circle text-primary"></i><?=(int)$publicTest['question_count']?> Questions</span>
                    <span class="candidate-chip"><i class="bi bi-clock text-primary"></i><?=(int)$publicTest['duration_minutes']?> Minutes</span>
                    <span class="candidate-chip"><i class="bi bi-award text-success"></i><?=nnPublicCandidateH($publicTest['passing_percentage'])?>% Passing</span>
                    <span class="candidate-chip"><i class="bi bi-translate text-info"></i><?=nnPublicCandidateH($publicTest['language'])?></span>
                </div>
                <?php if ($testDescription !== ''): ?>
                <section class="alert alert-light border mb-4" aria-label="About this mock test">
                    <strong class="d-block mb-1">About this mock test</strong>
                    <p class="mb-0 small text-muted"><?=nl2br(nnPublicCandidateH($testDescription))?></p>
                </section>
                <?php endif; ?>
                <section class="candidate-guide" aria-labelledby="publicTestDetailsTitle">
                    <h2 id="publicTestDetailsTitle" class="mb-2">Test details and instructions</h2>
                    <p class="mb-2">This free practice test contains <strong><?=(int)$publicTest['question_count']?> questions</strong> and must be completed within <strong><?=(int)$publicTest['duration_minutes']?> minutes</strong>. It is available in <strong><?=nnPublicCandidateH($publicTest['language'])?></strong> and the passing score is <strong><?=nnPublicCandidateH(nnPublicFormatNumber($publicTest['passing_percentage']))?>%</strong>.</p>
                    <?php if ($testInstructions !== ''): ?><p class="mb-2"><?=nl2br(nnPublicCandidateH($testInstructions))?></p><?php endif; ?>
                    <ul class="candidate-rules">
                        <li>Each correct answer carries <?=nnPublicCandidateH(nnPublicFormatNumber($publicTest['marks_per_correct']))?> mark<?=((float)$publicTest['marks_per_correct'] === 1.0) ? '' : 's'?>.</li>
                        <?php if ((float)$publicTest['negative_marks'] > 0): ?>
                        <li>Each incorrect answer deducts <?=nnPublicCandidateH(nnPublicFormatNumber($publicTest['negative_marks']))?> mark<?=((float)$publicTest['negative_marks'] === 1.0) ? '' : 's'?>.</li>
                        <?php else: ?>
                        <li>No negative marking is configured for this test.</li>
                        <?php endif; ?>
                        <li>Read every question carefully and submit before the timer ends. Answers are not exposed on this landing page.</li>
                    </ul>
                </section>
                <?php if ($formError !== ''): ?><div class="alert alert-danger"><?=nnPublicCandidateH($formError)?></div><?php endif; ?>
                <form method="post" class="candidate-form" novalidate>
                    <input type="hidden" name="public_candidate_register" value="1">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label><input class="form-control" name="candidate_name" maxlength="120" required autocomplete="name" value="<?=nnPublicCandidateH($_POST['candidate_name'] ?? '')?>"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label><input class="form-control" name="candidate_mobile" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="14" required autocomplete="tel" value="<?=nnPublicCandidateH($_POST['candidate_mobile'] ?? '')?>"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Email ID <span class="optional-note">Optional</span></label><input class="form-control" type="email" name="candidate_email" maxlength="190" autocomplete="email" value="<?=nnPublicCandidateH($_POST['candidate_email'] ?? '')?>"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">State / Union Territory <span class="optional-note">Optional</span></label><select class="form-select" name="candidate_state"><option value="">Select state (optional)</option><?php foreach ($states as $stateOption): ?><option value="<?=nnPublicCandidateH($stateOption)?>" <?=($_POST['candidate_state'] ?? '') === $stateOption ? 'selected' : ''?>><?=nnPublicCandidateH($stateOption)?></option><?php endforeach; ?></select></div>
                    </div>
                    <button class="btn btn-primary btn-lg w-100 mt-4 candidate-start"><i class="bi bi-play-circle-fill me-2"></i>Continue to Test Instructions</button>
                    <p class="privacy-note text-center mt-3 mb-1"><i class="bi bi-shield-check me-1"></i>Your details are recorded with the test result for administration and performance review.</p>
                    <p class="required-note text-center mb-0">Only full name and mobile number are mandatory.</p>
                </form>
            </div>
        </section>
        <?php if ($relatedPublicTests !== []): ?>
        <section class="candidate-related" aria-labelledby="relatedPublicTestsTitle">
            <h2 id="relatedPublicTestsTitle" class="mb-3">More free public mock tests</h2>
            <div class="candidate-related-grid">
                <?php foreach ($relatedPublicTests as $relatedPublicTest): ?>
                <a href="<?=nnPublicCandidateH(rtrim(SITE_URL, '/') . '/public-test/' . rawurlencode((string)$relatedPublicTest['slug']))?>">
                    <strong><?=nnPublicCandidateH($relatedPublicTest['title'])?></strong>
                    <small><?=(int)$relatedPublicTest['question_count']?> questions · <?=(int)$relatedPublicTest['duration_minutes']?> minutes</small>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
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
$resultMeta = null;
if ($examResultData) {
    $resultMeta = [
        'title' => (string)$publicTest['title'],
        'candidate' => (string)($candidate['name'] ?? 'Public Candidate'),
        'mobile' => (string)($candidate['mobile'] ?? ''),
        'email' => (string)($candidate['email'] ?? ''),
        'state' => (string)($candidate['state'] ?? ''),
        'score' => (float)$examResultData['score'],
        'maximumScore' => (float)$examResultData['maximumScore'],
        'percentage' => (float)$examResultData['percentage'],
        'correct' => (int)$examResultData['correct'],
        'wrong' => (int)$examResultData['wrong'],
        'blank' => (int)$examResultData['blank'],
        'timeTaken' => (int)$examResultData['timeTaken'],
        'questions' => (int)$publicTest['question_count'],
        'passing' => (float)$publicTest['passing_percentage'],
        'passed' => (float)$examResultData['percentage'] >= (float)$publicTest['passing_percentage'],
        'reference' => (string)$examReference,
        'issuedAt' => date('d M Y, h:i A'),
    ];
}
$resultMetaJson = json_encode($resultMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$examRuntimeUrl = nnPublicCandidateH(assetUrl('js/isolated-mock-exam.js')) . '?v=20260726d';
$enhancementScript = <<<HTML
<style>
.nn-professional-sheet{position:relative;isolation:isolate;border:0!important;border-radius:28px!important;background:#fff!important;box-shadow:0 28px 75px rgba(15,23,42,.18)!important;font-family:Poppins,Arial,sans-serif}.nn-professional-sheet:before{content:"NAUKARI NOTICE";position:absolute;z-index:-1;left:50%;top:58%;transform:translate(-50%,-50%) rotate(-28deg);font-size:clamp(3.4rem,11vw,8rem);font-weight:900;letter-spacing:.08em;color:rgba(30,64,175,.035);white-space:nowrap}.nn-professional-sheet .nn-sheet-brand{padding:20px 28px!important;background:linear-gradient(115deg,#07152c,#0b1f43)!important;border-bottom:3px solid #f7c948!important}.nn-professional-sheet .nn-sheet-brand strong{font-size:1.32rem!important;letter-spacing:-.02em}.nn-professional-sheet .nn-mode-badge{padding:7px 11px;border:1px solid rgba(247,201,72,.45);border-radius:999px;background:rgba(247,201,72,.08);font-weight:800;letter-spacing:.09em}.nn-professional-sheet .nn-sheet-hero{position:relative;overflow:hidden;padding:36px 24px 32px!important;background:linear-gradient(125deg,#173f8c 0%,#245fc8 52%,#0ea5b7 100%)!important}.nn-professional-sheet .nn-sheet-hero:before,.nn-professional-sheet .nn-sheet-hero:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.07)}.nn-professional-sheet .nn-sheet-hero:before{width:230px;height:230px;right:-95px;top:-130px}.nn-professional-sheet .nn-sheet-hero:after{width:155px;height:155px;left:-80px;bottom:-95px}.nn-professional-sheet .nn-sheet-org{position:relative;font-size:clamp(1.8rem,5vw,3rem)!important;letter-spacing:.04em;text-shadow:0 4px 18px rgba(0,0,0,.2)}.nn-professional-sheet .nn-sheet-title{position:relative;max-width:820px;margin:15px auto 0!important;font-size:clamp(1.15rem,3vw,1.78rem)!important;line-height:1.35}.nn-professional-sheet .nn-sheet-hero>.small{position:relative}.nn-result-overview{display:grid;grid-template-columns:minmax(0,1.6fr) auto minmax(185px,.75fr);gap:24px;align-items:center;padding:24px 28px;border-bottom:1px solid #e5edf7;background:linear-gradient(180deg,#fff,#f8fbff)}.nn-candidate-profile{display:flex;align-items:center;gap:16px;min-width:0}.nn-candidate-avatar{width:64px;height:64px;flex:0 0 64px;display:grid;place-items:center;border-radius:18px;background:linear-gradient(145deg,#173f8c,#0ea5b7);color:#fff;font-size:1.3rem;font-weight:900;box-shadow:0 10px 25px rgba(36,95,200,.24)}.nn-candidate-copy{min-width:0}.nn-candidate-copy small,.nn-decision-card small,.nn-verification-copy small{display:block;color:#64748b;font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase}.nn-candidate-copy h2{margin:3px 0 5px;font-size:1.2rem;font-weight:850;color:#0f172a}.nn-contact-line{color:#536176;font-size:.79rem;overflow-wrap:anywhere}.nn-score-ring{--score:0;width:116px;height:116px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(#16a34a calc(var(--score)*1%),#dfe7f1 0);box-shadow:0 10px 26px rgba(15,23,42,.12);position:relative}.nn-score-ring:before{content:"";position:absolute;inset:10px;border-radius:50%;background:#fff}.nn-score-ring>div{position:relative;text-align:center}.nn-score-ring strong{display:block;color:#0f172a;font-size:1.45rem;line-height:1}.nn-score-ring span{display:block;margin-top:4px;color:#64748b;font-size:.66rem;font-weight:700;text-transform:uppercase}.nn-decision-card{padding:17px 18px;border:1px solid #dce6f2;border-radius:17px;background:#fff;box-shadow:0 8px 22px rgba(15,23,42,.06)}.nn-decision-card strong{display:block;margin:5px 0 6px;font-size:1.02rem}.nn-decision-card.passed strong{color:#15803d}.nn-decision-card.failed strong{color:#b45309}.nn-result-score{font-size:.78rem;color:#475569}.nn-professional-sheet .nn-sheet-grid{grid-template-columns:repeat(4,1fr)!important;gap:12px!important;padding:22px 28px 14px!important}.nn-professional-sheet .nn-sheet-grid>div{position:relative;min-height:82px;padding:15px 14px 13px 45px!important;border:1px solid #dfe8f3!important;border-radius:15px!important;background:linear-gradient(180deg,#fff,#f8fbff)!important}.nn-professional-sheet .nn-sheet-grid>div:before{content:"✓";position:absolute;left:14px;top:17px;width:23px;height:23px;display:grid;place-items:center;border-radius:8px;background:#e8f0ff;color:#1d4ed8;font-size:.72rem;font-weight:900}.nn-professional-sheet .nn-sheet-grid small{color:#64748b!important;font-weight:750;letter-spacing:.05em}.nn-professional-sheet .nn-sheet-grid strong{color:#111827!important;font-size:.88rem}.nn-professional-sheet .nn-sheet-stats{grid-template-columns:repeat(5,1fr)!important;gap:12px!important;padding:8px 28px 18px!important}.nn-professional-sheet .nn-sheet-stats>div{padding:16px 10px!important;border:1px solid #dfe8f3!important;border-top:0!important;border-radius:15px!important;background:#fff!important;box-shadow:0 7px 18px rgba(15,23,42,.045)}.nn-professional-sheet .nn-sheet-stats>div:nth-child(1){border-bottom:4px solid #2563eb!important}.nn-professional-sheet .nn-sheet-stats>div:nth-child(2){border-bottom:4px solid #16a34a!important}.nn-professional-sheet .nn-sheet-stats>div:nth-child(3){border-bottom:4px solid #dc2626!important}.nn-professional-sheet .nn-sheet-stats>div:nth-child(4){border-bottom:4px solid #64748b!important}.nn-professional-sheet .nn-sheet-stats>div:nth-child(5){border-bottom:4px solid #7c3aed!important}.nn-professional-sheet .nn-sheet-stats small{font-weight:750;letter-spacing:.06em}.nn-professional-sheet .nn-sheet-stats strong{font-size:1.08rem;color:#0f172a}.nn-performance-label{display:flex;justify-content:space-between;align-items:center;margin:0 28px 7px;color:#475569;font-size:.76rem;font-weight:750}.nn-professional-sheet .nn-sheet-meter{height:10px!important;margin:0 28px 22px!important;background:#e6edf6!important;border-radius:999px!important}.nn-professional-sheet .nn-sheet-meter span{border-radius:999px;background:linear-gradient(90deg,#2563eb,#7c3aed,#0ea5b7)!important}.nn-verification-strip{display:flex;align-items:center;gap:13px;margin:0 28px 22px;padding:15px 17px;border:1px dashed #b8c8dd;border-radius:16px;background:#f8fbff}.nn-verified-seal{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;border:2px solid #16a34a;border-radius:50%;color:#15803d;font-size:1.15rem;font-weight:900}.nn-verification-copy{min-width:0}.nn-verification-copy strong{display:block;margin-top:3px;color:#0f172a;font-size:.83rem;overflow-wrap:anywhere}.nn-issued-copy{margin-left:auto;text-align:right;color:#64748b;font-size:.72rem}.nn-issued-copy strong{display:block;color:#334155}.nn-professional-sheet .nn-sheet-actions{padding:0 28px 25px!important}.nn-professional-sheet .nn-sheet-actions .btn{border-radius:11px;font-weight:700}.nn-professional-sheet .mt-review-item{padding:16px;margin:12px 28px!important;border:1px solid #e2e8f0;border-radius:14px;background:#fff}.nn-certificate-note{padding:0 28px 22px;text-align:center;color:#7b8798;font-size:.68rem}.nn-certificate-note strong{color:#1e3a8a}@media(max-width:767px){.nn-professional-sheet{border-radius:19px!important}.nn-professional-sheet .nn-sheet-brand{padding:16px!important;align-items:flex-start!important;gap:10px}.nn-professional-sheet .nn-mode-badge{font-size:.56rem;text-align:right}.nn-professional-sheet .nn-sheet-hero{padding:28px 15px 25px!important}.nn-result-overview{grid-template-columns:1fr auto;gap:15px;padding:18px 15px}.nn-candidate-avatar{width:52px;height:52px;flex-basis:52px;border-radius:15px}.nn-score-ring{width:90px;height:90px}.nn-score-ring:before{inset:8px}.nn-score-ring strong{font-size:1.13rem}.nn-decision-card{grid-column:1/-1}.nn-professional-sheet .nn-sheet-grid{grid-template-columns:repeat(2,1fr)!important;padding:17px 15px 10px!important}.nn-professional-sheet .nn-sheet-grid>div{padding:12px 10px 11px!important;min-height:75px}.nn-professional-sheet .nn-sheet-grid>div:before{display:none}.nn-professional-sheet .nn-sheet-stats{grid-template-columns:repeat(2,1fr)!important;padding:7px 15px 14px!important}.nn-professional-sheet .nn-sheet-stats>div:first-child{grid-column:1/-1}.nn-performance-label{margin:0 15px 7px}.nn-professional-sheet .nn-sheet-meter{margin:0 15px 18px!important}.nn-verification-strip{margin:0 15px 18px;padding:13px}.nn-issued-copy{display:none}.nn-professional-sheet .nn-sheet-actions{padding:0 15px 20px!important}.nn-professional-sheet .mt-review-item{margin:10px 15px!important}.nn-certificate-note{padding:0 15px 18px}}@media print{body{background:#fff!important}.nn-professional-sheet{box-shadow:none!important;border:1px solid #cbd5e1!important;border-radius:0!important}.nn-professional-sheet:before{color:rgba(30,64,175,.025)!important}.nn-professional-sheet .nn-sheet-actions,#answerReview{display:none!important}.nn-result-overview,.nn-verification-strip,.nn-professional-sheet .nn-sheet-grid,.nn-professional-sheet .nn-sheet-stats{break-inside:avoid}.nn-certificate-note{padding-bottom:12px}}
</style>
<script>
(function(){
    const candidate = {$candidateJson};
    const meta = {$resultMetaJson};
    const escapeHtml = function(value){ return String(value == null ? '' : value).replace(/[&<>"']/g,function(ch){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]; }); };
    const form = document.getElementById('mockTestForm');
    if (form && candidate.name) {
        const fields = {
            public_candidate_name: candidate.name,
            public_candidate_mobile: candidate.mobile,
            public_candidate_email: candidate.email,
            public_candidate_state: candidate.state
        };
        Object.entries(fields).forEach(function(entry) {
            const name = entry[0], value = entry[1];
            let input = form.querySelector('input[name="' + name + '"]');
            if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = name; form.appendChild(input); }
            input.value = value || '';
        });
    }
    const instructionBody = document.querySelector('.mt-instructions-body');
    if (instructionBody && candidate.name && !instructionBody.querySelector('.nn-public-candidate-alert')) {
        const alert = document.createElement('div');
        alert.className = 'alert alert-primary nn-public-candidate-alert';
        alert.textContent = 'Candidate: ' + candidate.name + (candidate.state ? ' · ' + candidate.state : '');
        instructionBody.prepend(alert);
    }
    if (!meta) return;
    const sheet = document.querySelector('.nn-exam-sheet');
    if (!sheet || sheet.dataset.professionalReady === '1') return;
    sheet.dataset.professionalReady = '1';
    sheet.classList.add('nn-professional-sheet');

    const initials = String(meta.candidate || 'NN').trim().split(/\s+/).slice(0,2).map(function(part){ return part.charAt(0).toUpperCase(); }).join('') || 'NN';
    const contactParts = [];
    if (meta.state) contactParts.push(escapeHtml(meta.state));
    if (meta.mobile) contactParts.push(escapeHtml(meta.mobile));
    const contactLine = contactParts.length ? '<div class="nn-contact-line">' + contactParts.join(' · ') + '</div>' : '';
    const emailLine = meta.email ? '<div class="nn-contact-line">' + escapeHtml(meta.email) + '</div>' : '';
    const overview = document.createElement('section');
    overview.className = 'nn-result-overview';
    overview.innerHTML = '<div class="nn-candidate-profile"><div class="nn-candidate-avatar">' + escapeHtml(initials) + '</div><div class="nn-candidate-copy"><small>Candidate</small><h2>' + escapeHtml(meta.candidate) + '</h2>' + contactLine + emailLine + '</div></div>' +
        '<div class="nn-score-ring" style="--score:' + Math.max(0,Math.min(100,Number(meta.percentage)||0)) + '"><div><strong>' + Number(meta.percentage).toFixed(1) + '%</strong><span>Performance</span></div></div>' +
        '<div class="nn-decision-card ' + (meta.passed ? 'passed' : 'failed') + '"><small>Final Result</small><strong>' + (meta.passed ? 'QUALIFIED / PASSED' : 'NEEDS PRACTICE') + '</strong><div class="nn-result-score">Score: ' + Number(meta.score).toFixed(2) + ' out of ' + Number(meta.maximumScore).toFixed(2) + '</div></div>';
    const hero = sheet.querySelector('.nn-sheet-hero');
    if (hero) hero.insertAdjacentElement('afterend', overview);

    const grid = sheet.querySelector('.nn-sheet-grid');
    if (grid) {
        const cells = Array.from(grid.children);
        if (cells[0]) cells[0].remove();
        if (cells[1]) cells[1].remove();
        const remaining = Array.from(grid.children);
        if (remaining[3]) {
            const label = remaining[3].querySelector('small');
            const value = remaining[3].querySelector('strong');
            if (label) label.textContent = 'Total Questions';
            if (value) value.textContent = String(meta.questions);
        }
    }

    const meter = sheet.querySelector('.nn-sheet-meter');
    if (meter) {
        const label = document.createElement('div');
        label.className = 'nn-performance-label';
        label.innerHTML = '<span>Overall performance</span><strong>' + Number(meta.percentage).toFixed(1) + '%</strong>';
        meter.insertAdjacentElement('beforebegin', label);
    }

    const verification = document.createElement('section');
    verification.className = 'nn-verification-strip';
    verification.innerHTML = '<div class="nn-verified-seal">✓</div><div class="nn-verification-copy"><small>Digitally Verified Result</small><strong>' + escapeHtml(meta.reference) + '</strong></div><div class="nn-issued-copy"><span>Issued on</span><strong>' + escapeHtml(meta.issuedAt) + '</strong></div>';
    const actions = sheet.querySelector('.nn-sheet-actions');
    if (actions) actions.insertAdjacentElement('beforebegin', verification);

    const note = document.createElement('div');
    note.className = 'nn-certificate-note';
    note.innerHTML = 'This computer-generated marksheet is issued by <strong>NaukariNotice</strong> and does not require a physical signature.';
    if (actions) actions.insertAdjacentElement('afterend', note);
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

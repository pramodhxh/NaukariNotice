<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/institute-registration.php';

nnEnsureInstituteRegistrationTable($conn);

function rirPost(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}
function rirDigits(string $value): string
{
    return preg_replace('/\D+/', '', $value);
}

$states = [
    'Andaman and Nicobar Islands','Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chandigarh',
    'Chhattisgarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Goa','Gujarat','Haryana',
    'Himachal Pradesh','Jammu and Kashmir','Jharkhand','Karnataka','Kerala','Ladakh','Lakshadweep',
    'Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Puducherry',
    'Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal'
];
$instituteTypes = ['School','College','Coaching Institute','Computer Institute','Training Centre','Other'];
$languages = ['English','Hindi','Bilingual'];

if (empty($_SESSION['institute_registration_csrf'])) {
    $_SESSION['institute_registration_csrf'] = bin2hex(random_bytes(24));
}

$error = '';
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_institute_registration'])) {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $honeypot = rirPost('organisation_url');
    $instituteName = rirPost('institute_name');
    $instituteType = rirPost('institute_type', 'Other');
    $address = rirPost('address');
    $state = rirPost('state');
    $district = rirPost('district');
    $pincode = rirDigits(rirPost('pincode'));
    $website = rirPost('website');
    $contactPerson = rirPost('contact_person');
    $designation = rirPost('designation');
    $mobile = rirDigits(rirPost('mobile'));
    $alternateMobile = rirDigits(rirPost('alternate_mobile'));
    $email = strtolower(rirPost('email'));
    $whatsapp = rirDigits(rirPost('whatsapp'));
    $studentCount = max(0, (int)rirPost('student_count', '0'));
    $subjects = rirPost('subjects');
    $questionPaperDetails = rirPost('question_paper_details');
    $preferredLanguage = rirPost('preferred_language', 'Bilingual');
    $expectedTests = max(1, min(999, (int)rirPost('expected_tests', '1')));
    $expectedStartDate = rirPost('expected_start_date');
    $additionalRequirements = rirPost('additional_requirements');
    $formalitiesAccepted = isset($_POST['formalities_accepted']) ? 1 : 0;
    $informationConfirmed = isset($_POST['information_confirmed']) ? 1 : 0;
    $authorisedConfirmed = isset($_POST['authorised_confirmed']) ? 1 : 0;
    $contactConsent = isset($_POST['contact_consent']) ? 1 : 0;
    $termsAccepted = isset($_POST['terms_accepted']) ? 1 : 0;

    if (!hash_equals((string)$_SESSION['institute_registration_csrf'], $csrf)) {
        $error = 'Your session expired. Please refresh the page and submit again. / आपका सत्र समाप्त हो गया है। पेज रीफ्रेश करके पुनः प्रयास करें।';
    } elseif ($honeypot !== '') {
        $error = 'The request could not be submitted.';
    } elseif (mb_strlen($instituteName) < 3 || mb_strlen($instituteName) > 200) {
        $error = 'Enter a valid institute name. / कृपया संस्थान का सही नाम दर्ज करें।';
    } elseif (!in_array($instituteType, $instituteTypes, true)) {
        $error = 'Select a valid institute type. / संस्थान का सही प्रकार चुनें।';
    } elseif (mb_strlen($address) < 10) {
        $error = 'Enter the complete institute address. / संस्थान का पूरा पता दर्ज करें।';
    } elseif (!in_array($state, $states, true) || $district === '') {
        $error = 'Select the state and enter the district. / राज्य चुनें और जिला दर्ज करें।';
    } elseif ($pincode !== '' && !preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
        $error = 'Enter a valid 6-digit PIN code or leave it blank. / सही 6 अंकों का पिन कोड दर्ज करें या खाली छोड़ें।';
    } elseif ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
        $error = 'Enter a complete website URL or leave it blank. / वेबसाइट का पूरा URL दर्ज करें या खाली छोड़ें।';
    } elseif (mb_strlen($contactPerson) < 2) {
        $error = 'Enter the authorised contact person name. / अधिकृत संपर्क व्यक्ति का नाम दर्ज करें।';
    } elseif (!preg_match('/^[6-9][0-9]{9}$/', $mobile)) {
        $error = 'Enter a valid 10-digit Indian mobile number. / सही 10 अंकों का मोबाइल नंबर दर्ज करें।';
    } elseif ($alternateMobile !== '' && !preg_match('/^[6-9][0-9]{9}$/', $alternateMobile)) {
        $error = 'Enter a valid alternate mobile number or leave it blank. / सही वैकल्पिक मोबाइल नंबर दर्ज करें या खाली छोड़ें।';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address. / सही ईमेल आईडी दर्ज करें।';
    } elseif ($whatsapp !== '' && !preg_match('/^[6-9][0-9]{9}$/', $whatsapp)) {
        $error = 'Enter a valid WhatsApp number or leave it blank. / सही व्हाट्सऐप नंबर दर्ज करें या खाली छोड़ें।';
    } elseif ($studentCount < 1) {
        $error = 'Enter the approximate number of students. / विद्यार्थियों की अनुमानित संख्या दर्ज करें।';
    } elseif (mb_strlen($subjects) < 2 || mb_strlen($questionPaperDetails) < 5) {
        $error = 'Enter the subject and question-paper requirement. / विषय और प्रश्नपत्र की आवश्यकता दर्ज करें।';
    } elseif (!in_array($preferredLanguage, $languages, true)) {
        $error = 'Select a valid preferred language. / सही भाषा चुनें।';
    } elseif ($expectedStartDate !== '' && !DateTime::createFromFormat('Y-m-d', $expectedStartDate)) {
        $error = 'Select a valid expected start date. / सही संभावित प्रारंभ तिथि चुनें।';
    } elseif (!$formalitiesAccepted || !$informationConfirmed || !$authorisedConfirmed || !$contactConsent || !$termsAccepted) {
        $error = 'Please accept all required declarations and registration formalities. / सभी आवश्यक घोषणाएँ और पंजीकरण औपचारिकताएँ स्वीकार करें।';
    } else {
        try {
            $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $recentStmt = $conn->prepare("SELECT id FROM institute_registration_requests WHERE (mobile=? OR email=?) AND created_at>=DATE_SUB(NOW(), INTERVAL 10 MINUTE) LIMIT 1");
            $recentStmt->bind_param('ss', $mobile, $email);
            $recentStmt->execute();
            if ($recentStmt->get_result()->fetch_assoc()) {
                throw new RuntimeException('A request using this mobile number or email was submitted recently. Please wait before submitting again. / इस मोबाइल नंबर या ईमेल से हाल ही में अनुरोध भेजा गया है। कृपया कुछ समय बाद पुनः प्रयास करें।');
            }

            $temporaryCode = 'PENDING-' . bin2hex(random_bytes(8));
            $dateValue = $expectedStartDate !== '' ? $expectedStartDate : null;
            $stmt = $conn->prepare("INSERT INTO institute_registration_requests
                (request_code,institute_name,institute_type,address,state,district,pincode,website,contact_person,designation,mobile,alternate_mobile,email,whatsapp,student_count,subjects,question_paper_details,preferred_language,expected_tests,expected_start_date,additional_requirements,formalities_accepted,information_confirmed,authorised_confirmed,contact_consent,terms_accepted,created_ip,user_agent)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param(
                'ssssssssssssssisssissiiiiiss',
                $temporaryCode,$instituteName,$instituteType,$address,$state,$district,$pincode,$website,$contactPerson,$designation,$mobile,$alternateMobile,$email,$whatsapp,$studentCount,$subjects,$questionPaperDetails,$preferredLanguage,$expectedTests,$dateValue,$additionalRequirements,$formalitiesAccepted,$informationConfirmed,$authorisedConfirmed,$contactConsent,$termsAccepted,$ip,$userAgent
            );
            $stmt->execute();
            $requestId = (int)$conn->insert_id;
            $requestCode = nnInstituteRegistrationCode($requestId);
            $update = $conn->prepare('UPDATE institute_registration_requests SET request_code=? WHERE id=?');
            $update->bind_param('si', $requestCode, $requestId);
            $update->execute();

            $success = [
                'request_code' => $requestCode,
                'institute_name' => $instituteName,
                'mobile' => $mobile,
                'email' => $email,
                'submitted_at' => date('d M Y, h:i A'),
            ];
            $_SESSION['institute_registration_csrf'] = bin2hex(random_bytes(24));
            $_POST = [];
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Register Your Institute - NaukariNotice';
$metaDescription = 'Submit a bilingual registration request for secure private institute mock tests on NaukariNotice.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/register-institute.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>
<style>
.rir-page{padding:32px 0 60px;background:linear-gradient(135deg,#f7f1ff,#edf8ff 55%,#fff9ee);min-height:75vh}.rir-hero{position:relative;overflow:hidden;padding:34px;border-radius:25px;color:#fff;background:linear-gradient(135deg,#6419a6,#4059db 56%,#079aa5);box-shadow:0 18px 48px rgba(64,89,219,.23)}.rir-hero:after{content:"";position:absolute;width:260px;height:260px;border-radius:50%;right:-110px;top:-130px;background:rgba(255,255,255,.08)}.rir-hero h1{font-size:clamp(1.8rem,4vw,2.8rem);font-weight:850}.rir-hi{font-family:Arial,sans-serif}.rir-card{border:0;border-radius:22px;box-shadow:0 12px 36px rgba(15,23,42,.08)}.rir-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:13px}.rir-step{padding:17px;border:1px solid #e2e8f0;border-radius:17px;background:#fff;text-align:center}.rir-step-icon{width:44px;height:44px;margin:0 auto 10px;display:grid;place-items:center;border-radius:14px;background:#eee8ff;color:#6f2dbd;font-weight:900}.rir-formality{border:1px solid #f0c36a;border-left:7px solid #e9a828;border-radius:18px;background:#fffaf0}.rir-formality li{margin-bottom:5px}.rir-section{padding:22px;border-bottom:1px solid #edf0f5}.rir-section:last-child{border-bottom:0}.rir-section-title{display:flex;align-items:center;gap:11px;margin-bottom:18px}.rir-section-title i{width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#eef4ff;color:#275dd8}.rir-section-title h2{font-size:1.16rem;margin:0;font-weight:800}.rir-section-title small{display:block;color:#64748b}.rir-form .form-control,.rir-form .form-select{min-height:50px;border-radius:12px;border-color:#d8e0ea}.rir-form textarea.form-control{min-height:112px}.rir-form .form-label{font-weight:700;color:#253247}.rir-optional{font-size:.7rem;color:#7d899b;font-weight:600}.rir-consent{padding:12px 14px;border:1px solid #e1e8f1;border-radius:12px;background:#fafcff}.rir-submit{min-height:56px;border:0;border-radius:14px;font-weight:800;background:linear-gradient(135deg,#6f2dbd,#4361ee)}.rir-success{max-width:820px;margin:auto;overflow:hidden;border:0;border-radius:25px;box-shadow:0 22px 60px rgba(15,23,42,.14)}.rir-success-head{padding:32px;text-align:center;color:#fff;background:linear-gradient(135deg,#15803d,#16a34a,#0f9f9b)}.rir-request-code{display:inline-block;padding:10px 16px;border-radius:999px;background:#edfdf4;color:#166534;font-weight:900;letter-spacing:.04em}.rir-honeypot{position:absolute!important;left:-9999px!important;width:1px!important;height:1px!important;overflow:hidden!important}@media(max-width:767px){.rir-page{padding:16px 0 40px}.rir-page>.container{padding-left:9px;padding-right:9px}.rir-hero{padding:25px 17px;border-radius:20px}.rir-steps{grid-template-columns:repeat(2,1fr)}.rir-step{padding:13px 9px}.rir-section{padding:18px 14px}.rir-card{border-radius:18px}}
</style>
<main class="rir-page"><div class="container">
<?php if ($success): ?>
    <section class="card rir-success">
        <div class="rir-success-head"><i class="bi bi-check-circle-fill display-4"></i><h1 class="h2 mt-3">Registration Request Submitted</h1><p class="mb-1 rir-hi">पंजीकरण अनुरोध सफलतापूर्वक जमा हो गया है।</p></div>
        <div class="card-body p-4 p-md-5 text-center">
            <p class="text-muted">Our administration team will review the details and contact the authorised representative by mobile or email.<br><span class="rir-hi">हमारी प्रशासनिक टीम जानकारी की जाँच करके मोबाइल या ईमेल के माध्यम से अधिकृत प्रतिनिधि से संपर्क करेगी।</span></p>
            <div class="rir-request-code mb-4"><?=nnInstituteRegistrationH($success['request_code'])?></div>
            <div class="row g-3 text-start mb-4"><div class="col-md-6"><div class="border rounded-3 p-3"><small class="text-muted">Institute / संस्थान</small><strong class="d-block"><?=nnInstituteRegistrationH($success['institute_name'])?></strong></div></div><div class="col-md-6"><div class="border rounded-3 p-3"><small class="text-muted">Current Status / वर्तमान स्थिति</small><strong class="d-block text-warning">Pending Verification</strong></div></div><div class="col-md-6"><div class="border rounded-3 p-3"><small class="text-muted">Mobile</small><strong class="d-block"><?=nnInstituteRegistrationH($success['mobile'])?></strong></div></div><div class="col-md-6"><div class="border rounded-3 p-3"><small class="text-muted">Email</small><strong class="d-block"><?=nnInstituteRegistrationH($success['email'])?></strong></div></div></div>
            <p class="small text-muted">Please save the Request ID for future communication. / भविष्य के संपर्क के लिए अनुरोध क्रमांक सुरक्षित रखें।</p>
            <a class="btn btn-primary" href="<?=nnInstituteRegistrationH(rtrim(SITE_URL,'/').'/private-mock-tests.php')?>">Browse Private Mock Tests</a>
        </div>
    </section>
<?php else: ?>
    <section class="rir-hero mb-4"><div class="position-relative" style="z-index:1"><span class="badge bg-warning text-dark mb-3">PRIVATE MOCK TEST PARTNERSHIP</span><h1 class="mb-2">Register Your Institute</h1><h2 class="h4 fw-normal mb-3 rir-hi">अपने संस्थान का पंजीकरण करें</h2><p class="mb-1">Conduct secure private mock tests, manage examinations and review student performance from one platform.</p><p class="mb-0 opacity-75 rir-hi">अपने विद्यार्थियों के लिए सुरक्षित निजी मॉक टेस्ट आयोजित करें, परीक्षाओं का प्रबंधन करें और प्रदर्शन की समीक्षा करें।</p></div></section>

    <section class="rir-steps mb-4">
        <?php foreach ([['1','Submit Request','अनुरोध भेजें'],['2','Admin Verification','एडमिन सत्यापन'],['3','Complete Formalities','औपचारिकताएँ पूरी करें'],['4','Account Activation','खाता सक्रिय होगा']] as $step): ?>
            <div class="rir-step"><div class="rir-step-icon"><?=$step[0]?></div><strong class="d-block"><?=nnInstituteRegistrationH($step[1])?></strong><small class="text-muted rir-hi"><?=nnInstituteRegistrationH($step[2])?></small></div>
        <?php endforeach; ?>
    </section>

    <section class="rir-formality p-3 p-md-4 mb-4">
        <h2 class="h5 fw-bold"><i class="bi bi-info-circle-fill text-warning me-2"></i>Important Registration Information / <span class="rir-hi">महत्वपूर्ण पंजीकरण जानकारी</span></h2>
        <p>Submitting this form does not automatically activate an institute account. NaukariNotice will verify the submitted information and may contact the authorised representative.</p>
        <p class="rir-hi">इस फॉर्म को जमा करने से संस्थान का खाता स्वतः सक्रिय नहीं होगा। NaukariNotice दी गई जानकारी का सत्यापन करेगा और अधिकृत प्रतिनिधि से संपर्क कर सकता है।</p>
        <div class="row g-3"><div class="col-md-6"><strong>Documents or information that may be required:</strong><ul class="mt-2 mb-0"><li>Institute identity or registration proof</li><li>Authorised representative details</li><li>Address verification</li><li>Student strength and test requirements</li><li>Agreement to examination and data-use terms</li><li>Applicable service charges, where required</li></ul></div><div class="col-md-6 rir-hi"><strong>माँगे जा सकने वाले दस्तावेज या जानकारी:</strong><ul class="mt-2 mb-0"><li>संस्थान की पहचान या पंजीकरण प्रमाण</li><li>अधिकृत प्रतिनिधि की जानकारी</li><li>पते का सत्यापन</li><li>विद्यार्थियों और परीक्षा की आवश्यकता</li><li>परीक्षा एवं डेटा उपयोग की शर्तों पर सहमति</li><li>लागू सेवा शुल्क, जहाँ आवश्यक हो</li></ul></div></div>
        <p class="mt-3 mb-0 fw-semibold">Private mock-test access will be activated only after successful verification and admin approval.<br><span class="rir-hi">सफल सत्यापन और एडमिन स्वीकृति के बाद ही निजी मॉक टेस्ट सुविधा सक्रिय होगी।</span></p>
    </section>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?=nnInstituteRegistrationH($error)?></div><?php endif; ?>

    <form method="post" class="card rir-card rir-form" id="instituteRegistrationForm" novalidate>
        <input type="hidden" name="submit_institute_registration" value="1"><input type="hidden" name="csrf_token" value="<?=nnInstituteRegistrationH($_SESSION['institute_registration_csrf'])?>">
        <div class="rir-honeypot" aria-hidden="true"><label>Organisation URL<input name="organisation_url" tabindex="-1" autocomplete="off"></label></div>
        <section class="rir-section"><div class="rir-section-title"><i class="bi bi-buildings"></i><div><h2>Institute Information</h2><small class="rir-hi">संस्थान की जानकारी</small></div></div><div class="row g-3">
            <div class="col-md-8"><label class="form-label">Institute Name / संस्थान का नाम *</label><input class="form-control" name="institute_name" maxlength="200" required value="<?=nnInstituteRegistrationH(rirPost('institute_name'))?>"></div>
            <div class="col-md-4"><label class="form-label">Institute Type / प्रकार *</label><select class="form-select" name="institute_type" required><?php foreach ($instituteTypes as $type): ?><option value="<?=nnInstituteRegistrationH($type)?>" <?=rirPost('institute_type','Coaching Institute')===$type?'selected':''?>><?=nnInstituteRegistrationH($type)?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label">Complete Address / पूरा पता *</label><textarea class="form-control" name="address" required><?=nnInstituteRegistrationH(rirPost('address'))?></textarea></div>
            <div class="col-md-4"><label class="form-label">State / राज्य *</label><select class="form-select" name="state" required><option value="">Select state</option><?php foreach ($states as $stateOption): ?><option value="<?=nnInstituteRegistrationH($stateOption)?>" <?=rirPost('state')===$stateOption?'selected':''?>><?=nnInstituteRegistrationH($stateOption)?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label">District / जिला *</label><input class="form-control" name="district" maxlength="120" required value="<?=nnInstituteRegistrationH(rirPost('district'))?>"></div>
            <div class="col-md-4"><label class="form-label">PIN Code / पिन कोड <span class="rir-optional">Optional</span></label><input class="form-control" name="pincode" inputmode="numeric" maxlength="6" value="<?=nnInstituteRegistrationH(rirPost('pincode'))?>"></div>
            <div class="col-12"><label class="form-label">Institute Website / वेबसाइट <span class="rir-optional">Optional</span></label><input class="form-control" type="url" name="website" placeholder="https://example.com" value="<?=nnInstituteRegistrationH(rirPost('website'))?>"></div>
        </div></section>

        <section class="rir-section"><div class="rir-section-title"><i class="bi bi-person-vcard"></i><div><h2>Authorised Contact Person</h2><small class="rir-hi">अधिकृत संपर्क व्यक्ति</small></div></div><div class="row g-3">
            <div class="col-md-6"><label class="form-label">Contact Person Name / संपर्क व्यक्ति *</label><input class="form-control" name="contact_person" maxlength="150" required value="<?=nnInstituteRegistrationH(rirPost('contact_person'))?>"></div>
            <div class="col-md-6"><label class="form-label">Designation / पद <span class="rir-optional">Optional</span></label><input class="form-control" name="designation" maxlength="120" value="<?=nnInstituteRegistrationH(rirPost('designation'))?>"></div>
            <div class="col-md-6"><label class="form-label">Mobile Number / मोबाइल नंबर *</label><input class="form-control" name="mobile" inputmode="numeric" maxlength="10" required value="<?=nnInstituteRegistrationH(rirPost('mobile'))?>"></div>
            <div class="col-md-6"><label class="form-label">Email ID / ईमेल आईडी *</label><input class="form-control" type="email" name="email" maxlength="190" required value="<?=nnInstituteRegistrationH(rirPost('email'))?>"></div>
            <div class="col-md-6"><label class="form-label">Alternate Mobile / वैकल्पिक मोबाइल <span class="rir-optional">Optional</span></label><input class="form-control" name="alternate_mobile" inputmode="numeric" maxlength="10" value="<?=nnInstituteRegistrationH(rirPost('alternate_mobile'))?>"></div>
            <div class="col-md-6"><label class="form-label">WhatsApp Number / व्हाट्सऐप <span class="rir-optional">Optional</span></label><input class="form-control" name="whatsapp" inputmode="numeric" maxlength="10" value="<?=nnInstituteRegistrationH(rirPost('whatsapp'))?>"></div>
        </div></section>

        <section class="rir-section"><div class="rir-section-title"><i class="bi bi-journal-check"></i><div><h2>Students and Examination Requirement</h2><small class="rir-hi">विद्यार्थी एवं परीक्षा आवश्यकता</small></div></div><div class="row g-3">
            <div class="col-md-4"><label class="form-label">Approx. Students / अनुमानित विद्यार्थी *</label><input class="form-control" type="number" name="student_count" min="1" max="1000000" required value="<?=nnInstituteRegistrationH(rirPost('student_count'))?>"></div>
            <div class="col-md-4"><label class="form-label">Preferred Language / भाषा *</label><select class="form-select" name="preferred_language" required><?php foreach ($languages as $language): ?><option value="<?=nnInstituteRegistrationH($language)?>" <?=rirPost('preferred_language','Bilingual')===$language?'selected':''?>><?=nnInstituteRegistrationH($language)?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label">Expected Tests / टेस्ट संख्या *</label><input class="form-control" type="number" name="expected_tests" min="1" max="999" required value="<?=nnInstituteRegistrationH(rirPost('expected_tests','1'))?>"></div>
            <div class="col-md-6"><label class="form-label">Subjects / विषय *</label><textarea class="form-control" name="subjects" placeholder="Mathematics, Reasoning, Computer, GK..." required><?=nnInstituteRegistrationH(rirPost('subjects'))?></textarea></div>
            <div class="col-md-6"><label class="form-label">Question Paper Requirement / प्रश्नपत्र विवरण *</label><textarea class="form-control" name="question_paper_details" placeholder="Exam name, syllabus, number of questions, marks, negative marking..." required><?=nnInstituteRegistrationH(rirPost('question_paper_details'))?></textarea></div>
            <div class="col-md-5"><label class="form-label">Expected Start Date / संभावित तिथि <span class="rir-optional">Optional</span></label><input class="form-control" type="date" name="expected_start_date" value="<?=nnInstituteRegistrationH(rirPost('expected_start_date'))?>"></div>
            <div class="col-md-7"><label class="form-label">Additional Requirements / अतिरिक्त आवश्यकता <span class="rir-optional">Optional</span></label><textarea class="form-control" name="additional_requirements" style="min-height:50px"><?=nnInstituteRegistrationH(rirPost('additional_requirements'))?></textarea></div>
        </div></section>

        <section class="rir-section"><div class="rir-section-title"><i class="bi bi-shield-check"></i><div><h2>Formalities and Consent</h2><small class="rir-hi">औपचारिकताएँ एवं सहमति</small></div></div><div class="d-grid gap-3">
            <label class="rir-consent d-flex gap-3"><input class="form-check-input mt-1" type="checkbox" name="formalities_accepted" id="formalitiesAccepted" value="1" <?=isset($_POST['formalities_accepted'])?'checked':''?>><span><strong>I have read and understood the registration formalities.</strong><small class="d-block text-muted rir-hi">मैंने पंजीकरण की औपचारिकताएँ पढ़ और समझ ली हैं।</small></span></label>
            <label class="rir-consent d-flex gap-3"><input class="form-check-input mt-1" type="checkbox" name="information_confirmed" value="1" <?=isset($_POST['information_confirmed'])?'checked':''?>><span>I confirm that the information provided is correct.<small class="d-block text-muted rir-hi">मैं पुष्टि करता/करती हूँ कि दी गई जानकारी सही है।</small></span></label>
            <label class="rir-consent d-flex gap-3"><input class="form-check-input mt-1" type="checkbox" name="authorised_confirmed" value="1" <?=isset($_POST['authorised_confirmed'])?'checked':''?>><span>I am authorised to submit this request for the institute.<small class="d-block text-muted rir-hi">मैं संस्थान की ओर से यह अनुरोध भेजने के लिए अधिकृत हूँ।</small></span></label>
            <label class="rir-consent d-flex gap-3"><input class="form-check-input mt-1" type="checkbox" name="contact_consent" value="1" <?=isset($_POST['contact_consent'])?'checked':''?>><span>I agree to be contacted by the NaukariNotice team.<small class="d-block text-muted rir-hi">मैं NaukariNotice टीम द्वारा संपर्क किए जाने से सहमत हूँ।</small></span></label>
            <label class="rir-consent d-flex gap-3"><input class="form-check-input mt-1" type="checkbox" name="terms_accepted" value="1" <?=isset($_POST['terms_accepted'])?'checked':''?>><span>I accept the Terms and Privacy Policy.<small class="d-block text-muted rir-hi">मैं नियम एवं गोपनीयता नीति स्वीकार करता/करती हूँ।</small></span></label>
        </div><button class="btn btn-primary btn-lg w-100 mt-4 rir-submit" id="submitInstituteRegistration" disabled><i class="bi bi-send-check-fill me-2"></i>Submit Registration Request / पंजीकरण अनुरोध भेजें</button><p class="small text-muted text-center mt-3 mb-0">Submission does not guarantee approval. / अनुरोध जमा करना स्वीकृति की गारंटी नहीं है।</p></section>
    </form>
<?php endif; ?>
</div></main>
<script>
(function(){
 const checkbox=document.getElementById('formalitiesAccepted'),button=document.getElementById('submitInstituteRegistration');
 if(!checkbox||!button)return;
 const sync=()=>button.disabled=!checkbox.checked;
 checkbox.addEventListener('change',sync);sync();
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>

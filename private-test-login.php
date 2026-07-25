<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

function privateLoginFail(string $message, string $slug = ''): void
{
    $_SESSION['private_test_login_error'] = $message;
    $url = rtrim(SITE_URL, '/') . '/private-mock-tests.php';
    if ($slug !== '') {
        $url .= '?test=' . rawurlencode($slug);
    }
    session_write_close();
    header('Location: ' . $url, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . rtrim(SITE_URL, '/') . '/private-mock-tests.php', true, 302);
    exit;
}

$slug = trim((string) ($_POST['test_slug'] ?? ''));
$name = trim((string) ($_POST['student_name'] ?? ''));
$className = trim((string) ($_POST['class_name'] ?? ''));
$mobile = trim((string) ($_POST['mobile'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$code = strtoupper(trim((string) ($_POST['access_code'] ?? '')));

if ($slug === '') privateLoginFail('The selected private test is invalid.');
if ($name === '') privateLoginFail('Student name is required.', $slug);
if ($code === '') privateLoginFail('Private test access code is required.', $slug);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    privateLoginFail('Enter a valid email address or leave it blank.', $slug);
}

try {
    $stmt = $conn->prepare("SELECT t.id,t.institute_id,t.slug,t.access_code,i.name AS institute_name
        FROM mock_tests t
        INNER JOIN mock_test_institutes i ON i.id=t.institute_id
        WHERE t.slug=?
          AND t.visibility='private'
          AND t.publication_status='published'
          AND i.status=1
          AND (t.start_at IS NULL OR t.start_at<=NOW())
          AND (t.expire_at IS NULL OR t.expire_at>=NOW())
        LIMIT 1");
    if (!$stmt) throw new RuntimeException('Could not prepare test lookup.');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $test = $stmt->get_result()->fetch_assoc();
    if (!$test) privateLoginFail('The selected private test is not currently available.', $slug);

    if (!hash_equals(strtoupper(trim((string) $test['access_code'])), $code)) {
        privateLoginFail('The access code is incorrect for this private test.', $slug);
    }

    $roll = 'ACCESS-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $insert = $conn->prepare('INSERT INTO mock_test_students(institute_id,full_name,class_name,roll_number,email,mobile,status) VALUES(?,?,?,?,?,?,1)');
    if (!$insert) throw new RuntimeException('Could not prepare student registration.');

    $instituteId = (int) $test['institute_id'];
    $insert->bind_param('isssss', $instituteId, $name, $className, $roll, $email, $mobile);
    if (!$insert->execute()) throw new RuntimeException('Could not save student registration.');

    $studentId = (int) $conn->insert_id;
    if ($studentId <= 0) throw new RuntimeException('Student registration was not completed.');

    $_SESSION['private_test_access'] = [
        'test_id' => (int) $test['id'],
        'student_id' => $studentId,
        'institute_id' => $instituteId,
        'institute_name' => (string) $test['institute_name'],
        'name' => $name,
        'class_name' => $className,
        'mobile' => $mobile,
        'email' => $email,
        'logged_in_at' => time(),
    ];
    unset($_SESSION['private_test_login_error']);
    session_write_close();

    header('Location: ' . rtrim(SITE_URL, '/') . '/mock-test.php?slug=' . rawurlencode((string) $test['slug']), true, 303);
    exit;
} catch (Throwable $e) {
    error_log('Private test login failed: ' . $e->getMessage());
    privateLoginFail('Student details could not be saved. Please try again.', $slug);
}

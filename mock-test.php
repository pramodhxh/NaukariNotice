<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$slug = trim((string)($_GET['slug'] ?? ''));
if ($slug === '') {
    header('Location: ' . rtrim(SITE_URL, '/') . '/mock-tests.php');
    exit;
}

$stmt = $conn->prepare("SELECT visibility,institute_id FROM mock_tests WHERE slug=? AND publication_status='published' LIMIT 1");
$stmt->bind_param('s', $slug);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
if (!$record) {
    http_response_code(404);
    exit('Mock test not found.');
}

$isPrivate = ($record['visibility'] ?? 'public') === 'private' && (int)($record['institute_id'] ?? 0) > 0;
$target = $isPrivate ? '/private-test/' : '/public-test/';
// Consolidate the retired shared URL into the single public/private canonical URL.
header('Location: ' . rtrim(SITE_URL, '/') . $target . rawurlencode($slug), true, 301);
exit;

<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$slug = trim((string)($_GET['slug'] ?? ''));
if ($slug === '') {
    header('Location: ' . rtrim(SITE_URL, '/') . '/mock-tests', true, 301);
    exit;
}

$stmt = $conn->prepare("SELECT slug,visibility,institute_id FROM mock_tests WHERE slug=? AND publication_status='published' AND (start_at IS NULL OR start_at<=NOW()) AND (expire_at IS NULL OR expire_at>=NOW()) LIMIT 1");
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
header('Location: ' . rtrim(SITE_URL, '/') . $target . rawurlencode((string) $record['slug']), true, 301);
exit;

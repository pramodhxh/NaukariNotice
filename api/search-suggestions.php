<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60');

$query = trim((string) ($_GET['q'] ?? ''));
$queryLength = function_exists('mb_strlen') ? mb_strlen($query) : strlen($query);
if ($queryLength < 2) {
    echo json_encode([]);
    exit;
}

$search = '%' . $query . '%';
$stmt = $conn->prepare(
    "SELECT title, slug, department, location
     FROM jobs
     WHERE publication_status = 'published'
       AND deleted_at IS NULL
       AND (
            title LIKE ?
         OR department LIKE ?
         OR qualification LIKE ?
         OR location LIKE ?
       )
     ORDER BY updated_at DESC, id DESC
     LIMIT 8"
);

if (!$stmt) {
    echo json_encode([]);
    exit;
}

$stmt->bind_param('ssss', $search, $search, $search, $search);
$stmt->execute();
$result = $stmt->get_result();
$suggestions = [];

while ($row = $result->fetch_assoc()) {
    $suggestions[] = [
        'title' => (string) ($row['title'] ?? ''),
        'meta' => trim(implode(' • ', array_filter([
            (string) ($row['department'] ?? ''),
            (string) ($row['location'] ?? ''),
        ]))),
        'url' => !empty($row['slug'])
            ? 'job/' . rawurlencode((string) $row['slug'])
            : 'search.php?q=' . rawurlencode((string) ($row['title'] ?? '')),
    ];
}

echo json_encode($suggestions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

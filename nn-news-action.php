<?php
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow, noarchive');

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/nn-news-functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

function nnNewsJson(bool $ok, string $message, array $extra = []): void
{
    http_response_code($ok ? 200 : 422);
    echo json_encode(['ok' => $ok, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !nnNewsReady($conn)) {
    nnNewsJson(false, 'This request is not available.');
}

$input = $_POST;
if (str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (is_array($decoded)) $input = $decoded;
}
if (!nnNewsVerifyCsrf((string) ($input['csrf'] ?? ''))) nnNewsJson(false, 'Your session expired. Refresh the page and try again.');

$action = (string) ($input['action'] ?? '');
$visitorHash = nnNewsVisitorHash();

if ($action === 'like') {
    $postId = (int) ($input['post_id'] ?? 0);
    $check = $conn->prepare("SELECT id FROM nn_news_posts WHERE id = ? AND publication_status = 'published' LIMIT 1");
    $check->bind_param('i', $postId);
    $check->execute();
    if (!$check->get_result()->fetch_assoc()) nnNewsJson(false, 'News post not found.');

    $existing = $conn->prepare('SELECT id FROM nn_news_likes WHERE post_id = ? AND visitor_hash = ? LIMIT 1');
    $existing->bind_param('is', $postId, $visitorHash);
    $existing->execute();
    $like = $existing->get_result()->fetch_assoc();
    if ($like) {
        $delete = $conn->prepare('DELETE FROM nn_news_likes WHERE id = ?');
        $likeId = (int) $like['id'];
        $delete->bind_param('i', $likeId);
        $delete->execute();
        $liked = false;
    } else {
        $insert = $conn->prepare('INSERT INTO nn_news_likes (post_id, visitor_hash) VALUES (?, ?)');
        $insert->bind_param('is', $postId, $visitorHash);
        $insert->execute();
        $liked = true;
    }
    $count = $conn->query('SELECT COUNT(*) AS total FROM nn_news_likes WHERE post_id = ' . $postId)->fetch_assoc();
    nnNewsJson(true, $liked ? 'Added to your likes.' : 'Like removed.', ['liked' => $liked, 'count' => (int) $count['total']]);
}

if ($action === 'comment') {
    $postId = (int) ($input['post_id'] ?? 0);
    $name = trim(strip_tags((string) ($input['name'] ?? '')));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $comment = trim(strip_tags((string) ($input['comment'] ?? '')));
    if ($postId < 1 || mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($comment) < 5 || mb_strlen($comment) > 2000) {
        nnNewsJson(false, 'Please provide a valid name, email and comment.');
    }
    $postCheck = $conn->prepare("SELECT id FROM nn_news_posts WHERE id = ? AND publication_status = 'published' AND allow_comments = 1 LIMIT 1");
    $postCheck->bind_param('i', $postId);
    $postCheck->execute();
    if (!$postCheck->get_result()->fetch_assoc()) nnNewsJson(false, 'Comments are not available for this post.');

    $rate = $conn->prepare("SELECT COUNT(*) AS total FROM nn_news_comments WHERE visitor_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
    $rate->bind_param('s', $visitorHash);
    $rate->execute();
    if ((int) $rate->get_result()->fetch_assoc()['total'] >= 3) nnNewsJson(false, 'Please wait before submitting another comment.');

    $insert = $conn->prepare("INSERT INTO nn_news_comments (post_id, commenter_name, commenter_email, comment_text, visitor_hash, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $insert->bind_param('issss', $postId, $name, $email, $comment, $visitorHash);
    $insert->execute();
    nnNewsJson(true, 'Thank you. Your comment is waiting for approval.');
}

if ($action === 'subscribe') {
    if (!nnNewsTableExists($conn, 'nn_news_subscribers')) nnNewsJson(false, 'Newsletter subscriptions are not available yet.');
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) nnNewsJson(false, 'Please enter a valid email address.');
    $stmt = $conn->prepare("INSERT INTO nn_news_subscribers (email, status) VALUES (?, 'active') ON DUPLICATE KEY UPDATE status = 'active', updated_at = CURRENT_TIMESTAMP");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    nnNewsJson(true, 'You are subscribed to NN News.');
}

nnNewsJson(false, 'Unknown request.');

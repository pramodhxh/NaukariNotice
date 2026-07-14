<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = '';
$messageType = 'danger';

/* Validate news ID */
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
}

if ($id <= 0) {
    header('Location: manage-news.php');
    exit;
}

/* Update breaking news */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $news = isset($_POST['news'])
        ? trim($_POST['news'])
        : '';

    $newsLink = isset($_POST['news_link'])
        ? trim($_POST['news_link'])
        : '';

    $status = isset($_POST['status']) ? 1 : 0;

    if ($news === '') {
        $message = 'News text is required.';
    } elseif (
        $newsLink !== '' &&
        !filter_var($newsLink, FILTER_VALIDATE_URL)
    ) {
        $message = 'Please enter a valid news link.';
    } else {
        $updateStmt = $conn->prepare(
            'UPDATE breaking_news
             SET news = ?, news_link = ?, status = ?
             WHERE id = ?'
        );

        if (!$updateStmt) {
            die('Update prepare failed: ' . $conn->error);
        }

        $updateStmt->bind_param(
            'ssii',
            $news,
            $newsLink,
            $status,
            $id
        );

        if ($updateStmt->execute()) {
            $updateStmt->close();

            header('Location: manage-news.php?updated=1');
            exit;
        }

        $message = 'Update failed: ' . $updateStmt->error;
        $updateStmt->close();
    }
}

/* Load current breaking news */
$stmt = $conn->prepare(
    'SELECT id, news, news_link, status
     FROM breaking_news
     WHERE id = ?
     LIMIT 1'
);

if (!$stmt) {
    die('Select prepare failed: ' . $conn->error);
}

$stmt->bind_param('i', $id);
$stmt->execute();

$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();

    header('Location: manage-news.php?not_found=1');
    exit;
}

$breakingNews = $result->fetch_assoc();
$stmt->close();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

    <h2 class="mb-4">Edit Breaking News</h2>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="id"
            value="<?php echo (int) $breakingNews['id']; ?>"
        >

        <div class="mb-3">
            <label for="news" class="form-label">
                News Text
            </label>

            <input
                type="text"
                id="news"
                name="news"
                class="form-control"
                value="<?php echo htmlspecialchars(
                    $breakingNews['news'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label for="news_link" class="form-label">
                News Link
            </label>

            <input
                type="url"
                id="news_link"
                name="news_link"
                class="form-control"
                value="<?php echo htmlspecialchars(
                    $breakingNews['news_link'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                placeholder="https://example.com"
            >
        </div>

        <div class="form-check mb-3">
            <input
                class="form-check-input"
                type="checkbox"
                id="status"
                name="status"
                <?php echo !empty($breakingNews['status'])
                    ? 'checked'
                    : ''; ?>
            >

            <label class="form-check-label" for="status">
                Active
            </label>
        </div>

        <button type="submit" class="btn btn-primary">
            Update News
        </button>

        <a href="manage-news.php" class="btn btn-secondary">
            Back
        </a>

    </form>

</div>

<?php include '../includes/footer.php'; ?>
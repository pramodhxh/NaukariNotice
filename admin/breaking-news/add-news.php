<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $news = isset($_POST['news']) ? trim($_POST['news']) : '';
    $news_link = trim($_POST['news_link']);
    $status = isset($_POST['status']) ? 1 : 0;

    $stmt = $conn->prepare("
        INSERT INTO breaking_news
        (news, news_link, status)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param("ssi", $news, $news_link, $status);

    if ($stmt->execute()) {
        $message = "Breaking news added successfully.";
    } else {
        $message = $stmt->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add Breaking News</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="mb-3">
<label>News Text</label>
<input type="text" name="news" class="form-control" required>
</div>

<div class="mb-3">
<label>News Link</label>
<input type="url" name="news_link" class="form-control" placeholder="https://example.com">
</div>

<div class="form-check mb-3">
<input class="form-check-input" type="checkbox" name="status" checked>
<label class="form-check-label">Active</label>
</div>

<button class="btn btn-success">Add News</button>
<a href="manage-news.php" class="btn btn-secondary">Back</a>

</form>

</div>

<?php include '../includes/footer.php'; ?>
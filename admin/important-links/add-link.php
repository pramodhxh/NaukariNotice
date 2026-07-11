<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $link_url = trim($_POST['link_url']);
    $description = trim($_POST['description']);
    $status = isset($_POST['status']) ? 1 : 0;

    $stmt = $conn->prepare("
        INSERT INTO important_links
        (title, link_url, description, status)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sssi",
        $title,
        $link_url,
        $description,
        $status
    );

    if ($stmt->execute()) {
        $message = "Important Link Added Successfully!";
    } else {
        $message = $stmt->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add Important Link</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Link Title</label>
<input type="text" class="form-control" name="title" required>
</div>

<div class="col-md-6 mb-3">
<label>Website URL</label>
<input
    type="url"
    class="form-control"
    name="link_url"
    placeholder="https://example.com"
    required>
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea
    class="form-control"
    rows="4"
    name="description"
    placeholder="Short description about this website or service"></textarea>
</div>

<div class="col-md-12 mb-3">
<div class="form-check">
    <input
        class="form-check-input"
        type="checkbox"
        name="status"
        checked>

    <label class="form-check-label">
        Active
    </label>
</div>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">
    Save Link
</button>

<a href="manage-links.php" class="btn btn-secondary btn-lg">
    Back
</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Link ID");
}

$id = (int)$_GET['id'];
$message = "";

$stmt = $conn->prepare("SELECT * FROM important_links WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Link not found");
}

$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $link_url = trim($_POST['link_url']);
    $description = trim($_POST['description']);
    $status = isset($_POST['status']) ? 1 : 0;

    $update = $conn->prepare("
        UPDATE important_links
        SET title=?, link_url=?, description=?, status=?
        WHERE id=?
    ");

    $update->bind_param("sssii", $title, $link_url, $description, $status, $id);

    if ($update->execute()) {
        $message = "Important Link updated successfully.";

        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
    } else {
        $message = $update->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Edit Important Link</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Link Title</label>
<input type="text" class="form-control" name="title"
value="<?php echo htmlspecialchars($row['title']); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Website URL</label>
<input type="url" class="form-control" name="link_url"
value="<?php echo htmlspecialchars($row['link_url']); ?>" required>
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="4" name="description"><?php echo htmlspecialchars($row['description']); ?></textarea>
</div>

<div class="col-md-12 mb-3">
<div class="form-check">
<input class="form-check-input" type="checkbox" name="status"
<?php echo ($row['status'] == 1) ? 'checked' : ''; ?>>
<label class="form-check-label">Active</label>
</div>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Update Link</button>
<a href="manage-links.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
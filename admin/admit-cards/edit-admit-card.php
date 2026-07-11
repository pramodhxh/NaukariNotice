<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Admit Card ID");
}

$id = (int)$_GET['id'];
$message = "";

$stmt = $conn->prepare("SELECT * FROM admit_cards WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Admit Card not found");
}

$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $department = trim($_POST['department']);
    $download_link = trim($_POST['download_link']);
    $description = trim($_POST['description']);

    $update = $conn->prepare("
        UPDATE admit_cards
        SET title=?, department=?, download_link=?, description=?
        WHERE id=?
    ");

    $update->bind_param(
        "ssssi",
        $title,
        $department,
        $download_link,
        $description,
        $id
    );

    if ($update->execute()) {
        $message = "Admit Card updated successfully.";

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

<h2 class="mb-4">Edit Admit Card</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Admit Card Title</label>
<input type="text" class="form-control" name="title"
value="<?php echo htmlspecialchars($row['title']); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department"
value="<?php echo htmlspecialchars($row['department']); ?>">
</div>

<div class="col-md-12 mb-3">
<label>Download Link</label>
<input type="url" class="form-control" name="download_link"
value="<?php echo htmlspecialchars($row['download_link']); ?>">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"><?php echo htmlspecialchars($row['description']); ?></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Update Admit Card</button>
<a href="manage-admit-cards.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
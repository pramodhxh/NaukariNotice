<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

if (!isset($_GET['id'])) {
    die("Invalid Syllabus ID");
}

$id = (int)$_GET['id'];
$message = "";

$stmt = $conn->prepare("SELECT * FROM syllabus WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Syllabus not found");
}

$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $department = trim($_POST['department']);
    $qualification = trim($_POST['qualification']);
    $syllabus_link = trim($_POST['syllabus_link']);
    $description = trim($_POST['description']);

    $update = $conn->prepare("
        UPDATE syllabus
        SET title=?, department=?, qualification=?, syllabus_link=?, description=?
        WHERE id=?
    ");

    $update->bind_param(
        "sssssi",
        $title,
        $department,
        $qualification,
        $syllabus_link,
        $description,
        $id
    );

    if ($update->execute()) {
        saveContentRevision(
            $conn,
            'syllabus',
            $id,
            'syllabus',
            (string) ($row['title'] ?? $title),
            $row,
            'Before update: ' . $title
        );
        $message = "Syllabus updated successfully.";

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

<h2 class="mb-4">Edit Syllabus</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Syllabus Title</label>
<input type="text" class="form-control" name="title"
value="<?php echo htmlspecialchars($row['title']); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department"
value="<?php echo htmlspecialchars($row['department']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Qualification</label>
<input type="text" class="form-control" name="qualification"
value="<?php echo htmlspecialchars($row['qualification']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Syllabus Link</label>
<input type="url" class="form-control" name="syllabus_link"
value="<?php echo htmlspecialchars($row['syllabus_link']); ?>">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"><?php echo htmlspecialchars($row['description']); ?></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Update Syllabus</button>
<a href="manage-syllabus.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Admission ID");
}

$id = (int)$_GET['id'];
$message = "";

$stmt = $conn->prepare("SELECT * FROM admissions WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Admission not found");
}

$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $institution = trim($_POST['institution']);
    $course = trim($_POST['course']);
    $eligibility = trim($_POST['eligibility']);
    $last_date = $_POST['last_date'];
    $application_link = trim($_POST['application_link']);
    $notification_link = trim($_POST['notification_link']);
    $description = trim($_POST['description']);

    $update = $conn->prepare("
        UPDATE admissions
        SET title=?, institution=?, course=?, eligibility=?, last_date=?, application_link=?, notification_link=?, description=?
        WHERE id=?
    ");

    $update->bind_param(
        "ssssssssi",
        $title,
        $institution,
        $course,
        $eligibility,
        $last_date,
        $application_link,
        $notification_link,
        $description,
        $id
    );

    if ($update->execute()) {
        $message = "Admission updated successfully.";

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

<h2 class="mb-4">Edit Admission</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Admission Title</label>
<input type="text" class="form-control" name="title"
value="<?php echo htmlspecialchars($row['title']); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Institution</label>
<input type="text" class="form-control" name="institution"
value="<?php echo htmlspecialchars($row['institution']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Course</label>
<input type="text" class="form-control" name="course"
value="<?php echo htmlspecialchars($row['course']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Eligibility</label>
<input type="text" class="form-control" name="eligibility"
value="<?php echo htmlspecialchars($row['eligibility']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="date" class="form-control" name="last_date"
value="<?php echo htmlspecialchars($row['last_date']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Application Link</label>
<input type="url" class="form-control" name="application_link"
value="<?php echo htmlspecialchars($row['application_link']); ?>">
</div>

<div class="col-md-12 mb-3">
<label>Notification Link</label>
<input type="url" class="form-control" name="notification_link"
value="<?php echo htmlspecialchars($row['notification_link']); ?>">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"><?php echo htmlspecialchars($row['description']); ?></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Update Admission</button>
<a href="manage-admissions.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
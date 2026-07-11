<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $institution = trim($_POST['institution']);
    $course = trim($_POST['course']);
    $eligibility = trim($_POST['eligibility']);
    $last_date = $_POST['last_date'];
    $application_link = trim($_POST['application_link']);
    $notification_link = trim($_POST['notification_link']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("
        INSERT INTO admissions
        (title, institution, course, eligibility, last_date, application_link, notification_link, description)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssssssss",
        $title,
        $institution,
        $course,
        $eligibility,
        $last_date,
        $application_link,
        $notification_link,
        $description
    );

    if ($stmt->execute()) {
        $message = "Admission Added Successfully!";
    } else {
        $message = $stmt->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add Admission</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Admission Title</label>
<input type="text" class="form-control" name="title" required>
</div>

<div class="col-md-6 mb-3">
<label>Institution</label>
<input type="text" class="form-control" name="institution">
</div>

<div class="col-md-6 mb-3">
<label>Course</label>
<input type="text" class="form-control" name="course">
</div>

<div class="col-md-6 mb-3">
<label>Eligibility</label>
<input type="text" class="form-control" name="eligibility">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="date" class="form-control" name="last_date">
</div>

<div class="col-md-6 mb-3">
<label>Application Link</label>
<input type="url" class="form-control" name="application_link">
</div>

<div class="col-md-12 mb-3">
<label>Notification Link</label>
<input type="url" class="form-control" name="notification_link">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Publish Admission</button>
<a href="manage-admissions.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $department = trim($_POST['department']);
    $eligibility = trim($_POST['eligibility']);
    $benefits = trim($_POST['benefits']);
    $last_date = $_POST['last_date'];
    $apply_link = trim($_POST['apply_link']);
    $official_website = trim($_POST['official_website']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("
        INSERT INTO schemes
        (title, department, eligibility, benefits, last_date, apply_link, official_website, description)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssssssss",
        $title,
        $department,
        $eligibility,
        $benefits,
        $last_date,
        $apply_link,
        $official_website,
        $description
    );

    if ($stmt->execute()) {
        $message = "Government Scheme Added Successfully!";
    } else {
        $message = $stmt->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add Government Scheme</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Scheme Name</label>
<input type="text" class="form-control" name="title" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department">
</div>

<div class="col-md-6 mb-3">
<label>Eligibility</label>
<input type="text" class="form-control" name="eligibility">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="date" class="form-control" name="last_date">
</div>

<div class="col-md-12 mb-3">
<label>Benefits</label>
<textarea class="form-control" rows="4" name="benefits"></textarea>
</div>

<div class="col-md-6 mb-3">
<label>Apply Link</label>
<input type="url" class="form-control" name="apply_link">
</div>

<div class="col-md-6 mb-3">
<label>Official Website</label>
<input type="url" class="form-control" name="official_website">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Publish Scheme</button>
<a href="manage-schemes.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
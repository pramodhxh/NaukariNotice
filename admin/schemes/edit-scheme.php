<?php
include '../../includes/auth.php';
include '../../includes/db.php';

if (!isset($_GET['id'])) {
    die("Invalid Scheme ID");
}

$id = (int)$_GET['id'];
$message = "";

$stmt = $conn->prepare("SELECT * FROM schemes WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Scheme not found");
}

$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $department = trim($_POST['department']);
    $eligibility = trim($_POST['eligibility']);
    $benefits = trim($_POST['benefits']);
    $last_date = $_POST['last_date'];
    $apply_link = trim($_POST['apply_link']);
    $official_website = trim($_POST['official_website']);
    $description = trim($_POST['description']);

    $update = $conn->prepare("
        UPDATE schemes
        SET title=?, department=?, eligibility=?, benefits=?, last_date=?, apply_link=?, official_website=?, description=?
        WHERE id=?
    ");

    $update->bind_param(
        "ssssssssi",
        $title,
        $department,
        $eligibility,
        $benefits,
        $last_date,
        $apply_link,
        $official_website,
        $description,
        $id
    );

    if ($update->execute()) {
        $message = "Scheme updated successfully.";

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

<h2 class="mb-4">Edit Government Scheme</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Scheme Name</label>
<input type="text" class="form-control" name="title"
value="<?php echo htmlspecialchars($row['title']); ?>" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department"
value="<?php echo htmlspecialchars($row['department']); ?>">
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

<div class="col-md-12 mb-3">
<label>Benefits</label>
<textarea class="form-control" rows="4" name="benefits"><?php echo htmlspecialchars($row['benefits']); ?></textarea>
</div>

<div class="col-md-6 mb-3">
<label>Apply Link</label>
<input type="url" class="form-control" name="apply_link"
value="<?php echo htmlspecialchars($row['apply_link']); ?>">
</div>

<div class="col-md-6 mb-3">
<label>Official Website</label>
<input type="url" class="form-control" name="official_website"
value="<?php echo htmlspecialchars($row['official_website']); ?>">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"><?php echo htmlspecialchars($row['description']); ?></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Update Scheme</button>
<a href="manage-schemes.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
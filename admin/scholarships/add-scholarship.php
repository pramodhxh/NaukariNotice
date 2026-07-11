<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $provider = trim($_POST['provider']);
    $eligibility = trim($_POST['eligibility']);
    $amount = trim($_POST['amount']);
    $last_date = $_POST['last_date'];
    $apply_link = trim($_POST['apply_link']);
    $notification_link = trim($_POST['notification_link']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("
        INSERT INTO scholarships
        (title, provider, eligibility, amount, last_date, apply_link, notification_link, description)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssssssss",
        $title,
        $provider,
        $eligibility,
        $amount,
        $last_date,
        $apply_link,
        $notification_link,
        $description
    );

    if ($stmt->execute()) {
        $message = "Scholarship Added Successfully!";
    } else {
        $message = $stmt->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add Scholarship</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Scholarship Title</label>
<input type="text" class="form-control" name="title" required>
</div>

<div class="col-md-6 mb-3">
<label>Provider</label>
<input type="text" class="form-control" name="provider">
</div>

<div class="col-md-6 mb-3">
<label>Eligibility</label>
<input type="text" class="form-control" name="eligibility">
</div>

<div class="col-md-6 mb-3">
<label>Amount</label>
<input type="text" class="form-control" name="amount">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="date" class="form-control" name="last_date">
</div>

<div class="col-md-6 mb-3">
<label>Apply Link</label>
<input type="url" class="form-control" name="apply_link">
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
<button class="btn btn-success btn-lg">Publish Scholarship</button>
<a href="manage-scholarships.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
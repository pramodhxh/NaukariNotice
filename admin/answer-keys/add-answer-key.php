<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $department = trim($_POST['department']);
    $answer_key_link = trim($_POST['answer_key_link']);
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("
        INSERT INTO answer_keys
        (title, department, answer_key_link, description)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param("ssss", $title, $department, $answer_key_link, $description);

    if ($stmt->execute()) {
        $message = "Answer Key Added Successfully!";
    } else {
        $message = $stmt->error;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add Answer Key</h2>

<?php if($message!=""){ ?>
<div class="alert alert-success">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php } ?>

<form method="POST">

<div class="row">

<div class="col-md-6 mb-3">
<label>Answer Key Title</label>
<input type="text" class="form-control" name="title" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department">
</div>

<div class="col-md-12 mb-3">
<label>Answer Key Link</label>
<input type="url" class="form-control" name="answer_key_link">
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="5" name="description"></textarea>
</div>

<div class="col-md-12">
<button class="btn btn-success btn-lg">Publish Answer Key</button>
<a href="manage-answer-keys.php" class="btn btn-secondary btn-lg">Back</a>
</div>

</div>

</form>

</div>

<?php include '../includes/footer.php'; ?>
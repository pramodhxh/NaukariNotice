<?php
include '../includes/auth.php';
include '../includes/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $title = trim($_POST['title']);
    $department = trim($_POST['department']);
    $category = intval($_POST['category']);
    $qualification = trim($_POST['qualification']);
    $vacancies = intval($_POST['vacancies']);
    $location = trim($_POST['location']);
    $salary = trim($_POST['salary']);
    $age_limit = trim($_POST['age_limit']);
    $application_fee = trim($_POST['application_fee']);
    $start_date = $_POST['start_date'];
    $last_date = $_POST['last_date'];
    $official_website = trim($_POST['official_website']);
    $apply_link = trim($_POST['apply_link']);
    $short_description = trim($_POST['short_description']);
    $description = trim($_POST['description']);

    $pdf = "";

    if(isset($_FILES['notification_pdf']) && $_FILES['notification_pdf']['error']==0){

        $pdf = time()."_".basename($_FILES['notification_pdf']['name']);

        move_uploaded_file(
            $_FILES['notification_pdf']['tmp_name'],
            "../uploads/pdf/".$pdf
        );

    }

    $stmt = $conn->prepare("INSERT INTO jobs
    (
        title,
        department,
        category_id,
        qualification,
        vacancies,
        location,
        salary,
        age_limit,
        application_fee,
        start_date,
        last_date,
        official_website,
        apply_link,
        notification_pdf,
        short_description,
        description
    )
    VALUES
    (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

    $stmt->bind_param(
        "ssississssssssss",
        $title,
        $department,
        $category,
        $qualification,
        $vacancies,
        $location,
        $salary,
        $age_limit,
        $application_fee,
        $start_date,
        $last_date,
        $official_website,
        $apply_link,
        $pdf,
        $short_description,
        $description
    );

    if($stmt->execute()){
        $message="Job Added Successfully!";
    }else{
        $message=$stmt->error;
    }

}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container-fluid">

<h2 class="mb-4">Add New Job</h2>

<?php if($message!=""){ ?>

<div class="alert alert-success">

<?php echo htmlspecialchars($message); ?>

</div>

<?php } ?>

<form method="POST" enctype="multipart/form-data">

<div class="row">

<div class="col-md-6 mb-3">
<label>Job Title</label>
<input type="text" class="form-control" name="title" required>
</div>

<div class="col-md-6 mb-3">
<label>Department</label>
<input type="text" class="form-control" name="department">
</div>

<div class="col-md-6 mb-3">
<label>Category</label>

<select class="form-control" name="category">

<?php

$result=$conn->query("SELECT * FROM categories ORDER BY name");

while($cat=$result->fetch_assoc()){

echo "<option value='{$cat['id']}'>".$cat['name']."</option>";

}

?>

</select>

</div>

<div class="col-md-6 mb-3">
<label>Qualification</label>
<input type="text" class="form-control" name="qualification">
</div>

<div class="col-md-4 mb-3">
<label>Vacancies</label>
<input type="number" class="form-control" name="vacancies">
</div>

<div class="col-md-4 mb-3">
<label>Location</label>
<input type="text" class="form-control" name="location">
</div>

<div class="col-md-4 mb-3">
<label>Salary</label>
<input type="text" class="form-control" name="salary">
</div>

<div class="col-md-6 mb-3">
<label>Age Limit</label>
<input type="text" class="form-control" name="age_limit">
</div>

<div class="col-md-6 mb-3">
<label>Application Fee</label>
<input type="text" class="form-control" name="application_fee">
</div>

<div class="col-md-6 mb-3">
<label>Start Date</label>
<input type="date" class="form-control" name="start_date">
</div>

<div class="col-md-6 mb-3">
<label>Last Date</label>
<input type="date" class="form-control" name="last_date">
</div>

<div class="col-md-6 mb-3">
<label>Official Website</label>
<input type="url" class="form-control" name="official_website">
</div>

<div class="col-md-6 mb-3">
<label>Apply Link</label>
<input type="url" class="form-control" name="apply_link">
</div>

<div class="col-md-12 mb-3">
<label>Notification PDF</label>
<input type="file" class="form-control" name="notification_pdf" accept=".pdf">
</div>

<div class="col-md-12 mb-3">
<label>Short Description</label>
<textarea class="form-control" rows="3" name="short_description"></textarea>
</div>

<div class="col-md-12 mb-3">
<label>Description</label>
<textarea class="form-control" rows="8" name="description"></textarea>
</div>

<div class="col-md-12">

<button class="btn btn-success btn-lg">

Publish Job

</button>

</div>

</div>

</form>

</div>

<?php include 'includes/footer.php'; ?>
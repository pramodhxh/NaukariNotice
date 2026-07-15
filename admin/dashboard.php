<?php

include '../includes/auth.php';
include '../includes/db.php';

include 'includes/header.php';
include 'includes/sidebar.php';

// Dashboard Statistics
$totalJobs = $conn->query("SELECT COUNT(*) AS total FROM jobs")->fetch_assoc()['total'];

$totalCategories = $conn->query("SELECT COUNT(*) AS total FROM categories")->fetch_assoc()['total'];

$totalResults = $conn->query("SELECT COUNT(*) AS total FROM results")->fetch_assoc()['total'];

$totalAdmitCards = $conn->query("SELECT COUNT(*) AS total FROM admit_cards")->fetch_assoc()['total'];

$totalVisitors = $conn->query("SELECT COUNT(*) AS total FROM visitors")->fetch_assoc()['total'];

?>

<div class="container-fluid">

<h2 class="mb-4">Dashboard</h2>

<div class="row">

<div class="col-md-3">
<div class="card shadow text-center mb-3">
<div class="card-body">
<h1><?= $totalJobs ?></h1>
<p>Total Jobs</p>
</div>
</div>
</div>

<div class="col-md-3">
<div class="card shadow text-center mb-3">
<div class="card-body">
<h1><?= $totalCategories ?></h1>
<p>Categories</p>
</div>
</div>
</div>

<div class="col-md-3">
<div class="card shadow text-center mb-3">
<div class="card-body">
<h1><?= $totalResults ?></h1>
<p>Results</p>
</div>
</div>
</div>

<div class="col-md-3">
<div class="card shadow text-center mb-3">
<div class="card-body">
<h1><?= $totalAdmitCards ?></h1>
<p>Admit Cards</p>
</div>
</div>
</div>

</div>

<div class="card shadow mt-4">

<div class="card-header">
Recent Jobs
</div>

<div class="card-body">

<table class="table table-hover">

<thead>

<tr>

<th>Title</th>
<th>Department</th>
<th>Last Date</th>

</tr>

</thead>

<tbody>

<?php

$recent=$conn->query("SELECT * FROM jobs ORDER BY id DESC LIMIT 5");

while($job=$recent->fetch_assoc()){

?>

<tr>

<td><?= htmlspecialchars($job['title']) ?></td>
<td><?= htmlspecialchars($job['department']) ?></td>
<td><?= $job['last_date'] ?></td>

</tr>

<?php } ?>

</tbody>

</table>

</div>

</div>

</div>

<?php include 'includes/footer.php'; ?>
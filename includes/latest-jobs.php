<?php
include_once __DIR__ . '/db.php';
include_once __DIR__ . '/functions.php';
include_once __DIR__ . '/job-type.php';

$governmentJobCondition = jobTypeSqlCondition($conn, 'jobs', 'government');
?>

<section class="section-space">

<div class="container">

<h2 class="section-title">
Latest Government Jobs
</h2>

<div class="row">

<?php

$sql = "SELECT
            id,
            title,
            department,
            qualification,
            vacancies,
            last_date,
            status
        FROM jobs
        WHERE status='Active'
          AND {$governmentJobCondition}
        ORDER BY id DESC
        LIMIT 6";

$result = $conn->query($sql);

if($result && $result->num_rows > 0){

while($job = $result->fetch_assoc()){

?>

<div class="col-lg-4 mb-4">

<div class="card top-card shadow-sm border-0 h-100">

<div class="card-body">

<h5>

<?php echo htmlspecialchars($job['title']); ?>

</h5>

<hr>

<p>

<strong>Department:</strong>

<?php echo htmlspecialchars($job['department']); ?>

</p>

<p>

<strong>Qualification:</strong>

<?php echo htmlspecialchars($job['qualification']); ?>

</p>

<p>

<strong>Vacancies:</strong>

<?php echo htmlspecialchars($job['vacancies']); ?>

</p>

<p>

<strong>Last Date:</strong>

<?php
echo ($job['last_date'] != "0000-00-00" && !empty($job['last_date']))
        ? date("d M Y", strtotime($job['last_date']))
        : "Not Available";
?>

</p>

<span class="badge bg-success">

<?php echo htmlspecialchars($job['status']); ?>

</span>

<a
href="job-details.php?id=<?php echo $job['id']; ?>"
class="btn btn-primary float-end">

Read More

</a>

</div>

</div>

</div>

<?php

}

}else{

?>

<div class="col-12">

<div class="alert alert-warning">

No jobs available.

</div>

</div>

<?php

}

?>

</div>

</div>

</section>
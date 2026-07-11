
<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$search = "";

if(isset($_GET['search'])){
    $search = trim($_GET['search']);
}

$sql = "
SELECT jobs.*, categories.name AS category_name
FROM jobs
LEFT JOIN categories
ON jobs.category_id = categories.id
WHERE jobs.title LIKE ?
ORDER BY jobs.id DESC
";

$stmt = $conn->prepare($sql);

$like = "%".$search."%";

$stmt->bind_param("s",$like);

$stmt->execute();

$result = $stmt->get_result();
?>

<h2 class="mb-4">Manage Jobs</h2>

<form method="GET" class="mb-3">

<div class="input-group">

<input
type="text"
name="search"
class="form-control"
placeholder="Search Job..."
value="<?php echo htmlspecialchars($search); ?>">

<button class="btn btn-primary">

Search

</button>

</div>

</form>

<div class="table-responsive">

<table class="table table-bordered table-hover align-middle">

<thead class="table-dark">

<tr>

<th>ID</th>

<th>Title</th>

<th>Department</th>

<th>Category</th>

<th>Vacancies</th>

<th>Last Date</th>

<th>Status</th>

<th width="180">Action</th>

</tr>

</thead>

<tbody>

<?php

while($row = $result->fetch_assoc()){

?>

<tr>

<td><?php echo $row['id']; ?></td>

<td><?php echo htmlspecialchars($row['title']); ?></td>

<td><?php echo htmlspecialchars($row['department']); ?></td>

<td><?php echo htmlspecialchars($row['category_name']); ?></td>

<td><?php echo $row['vacancies']; ?></td>

<td><?php echo $row['last_date']; ?></td>

<td>

<span class="badge bg-success">

<?php echo htmlspecialchars($row['status']); ?>

</span>

</td>

<td>

<a
href="edit-job.php?id=<?php echo $row['id']; ?>"
class="btn btn-warning btn-sm">

Edit

</a>

<a
href="delete-job.php?id=<?php echo $row['id']; ?>"
class="btn btn-danger btn-sm"
onclick="return confirm('Delete this job?')">

Delete

</a>

</td>

</tr>

<?php

}

?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
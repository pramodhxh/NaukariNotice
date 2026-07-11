<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM admissions ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Admissions</h2>

<a href="add-admission.php" class="btn btn-primary mb-3">
    + Add Admission
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Institution</th>
    <th>Course</th>
    <th>Eligibility</th>
    <th>Last Date</th>
    <th width="180">Action</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo htmlspecialchars($row['title']); ?></td>
    <td><?php echo htmlspecialchars($row['institution']); ?></td>
    <td><?php echo htmlspecialchars($row['course']); ?></td>
    <td><?php echo htmlspecialchars($row['eligibility']); ?></td>
    <td><?php echo $row['last_date']; ?></td>

    <td>
        <a href="edit-admission.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
            Edit
        </a>

        <a href="delete-admission.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this admission?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
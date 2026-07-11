<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM scholarships ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Scholarships</h2>

<a href="add-scholarship.php" class="btn btn-primary mb-3">
    + Add Scholarship
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Provider</th>
    <th>Eligibility</th>
    <th>Amount</th>
    <th>Last Date</th>
    <th width="180">Action</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo htmlspecialchars($row['title']); ?></td>
    <td><?php echo htmlspecialchars($row['provider']); ?></td>
    <td><?php echo htmlspecialchars($row['eligibility']); ?></td>
    <td><?php echo htmlspecialchars($row['amount']); ?></td>
    <td><?php echo $row['last_date']; ?></td>

    <td>
        <a href="edit-scholarship.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>

        <a href="delete-scholarship.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this scholarship?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>
</table>

</div>

<?php include '../includes/footer.php'; ?>
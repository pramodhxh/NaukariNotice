<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM schemes ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Government Schemes</h2>

<a href="add-scheme.php" class="btn btn-primary mb-3">
    + Add Scheme
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Scheme Name</th>
    <th>Department</th>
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
    <td><?php echo htmlspecialchars($row['department']); ?></td>
    <td><?php echo htmlspecialchars($row['eligibility']); ?></td>
    <td><?php echo $row['last_date']; ?></td>

    <td>
        <a href="edit-scheme.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>

        <a href="delete-scheme.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this scheme?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>
</table>

</div>

<?php include '../includes/footer.php'; ?>
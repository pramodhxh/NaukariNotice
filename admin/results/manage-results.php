<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM results ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Results</h2>

<a href="add-result.php" class="btn btn-primary mb-3">
    + Add Result
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Department</th>
    <th>Result Link</th>
    <th>Created</th>
    <th width="180">Action</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?php echo $row['id']; ?></td>

    <td><?php echo htmlspecialchars($row['title']); ?></td>

    <td><?php echo htmlspecialchars($row['department']); ?></td>

    <td>
        <?php if(!empty($row['result_link'])) { ?>
            <a href="<?php echo htmlspecialchars($row['result_link']); ?>" target="_blank">
                Open
            </a>
        <?php } else { ?>
            N/A
        <?php } ?>
    </td>

    <td><?php echo $row['created_at']; ?></td>

    <td>
        <a href="edit-result.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
            Edit
        </a>

        <a href="delete-result.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this result?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
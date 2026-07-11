<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM syllabus ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Syllabus</h2>

<a href="add-syllabus.php" class="btn btn-primary mb-3">
    + Add Syllabus
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Department</th>
    <th>Qualification</th>
    <th>Syllabus Link</th>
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
    <td><?php echo htmlspecialchars($row['qualification']); ?></td>

    <td>
        <?php if(!empty($row['syllabus_link'])) { ?>
            <a href="<?php echo htmlspecialchars($row['syllabus_link']); ?>" target="_blank">Open</a>
        <?php } else { ?>
            N/A
        <?php } ?>
    </td>

    <td><?php echo $row['created_at']; ?></td>

    <td>
        <a href="edit-syllabus.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
            Edit
        </a>

        <a href="delete-syllabus.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this syllabus?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
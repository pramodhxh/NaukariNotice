<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM categories ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Categories</h2>

<a href="add-category.php" class="btn btn-primary mb-3">
    + Add Category
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Category Name</th>
    <th>Slug</th>
    <th>Status</th>
    <th width="180">Action</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?php echo $row['id']; ?></td>

    <td><?php echo htmlspecialchars($row['name']); ?></td>

    <td><?php echo htmlspecialchars($row['slug']); ?></td>

    <td>
        <?php if($row['status'] == 1) { ?>
            <span class="badge bg-success">Active</span>
        <?php } else { ?>
            <span class="badge bg-danger">Inactive</span>
        <?php } ?>
    </td>

    <td>
        <a href="edit-category.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
            Edit
        </a>

        <a href="delete-category.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Are you sure you want to delete this category?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
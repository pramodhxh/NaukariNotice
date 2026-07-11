<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM breaking_news ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Breaking News</h2>

<a href="add-news.php" class="btn btn-primary mb-3">
    + Add News
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>News Title</th>
    <th>News Link</th>
    <th>Status</th>
    <th>Created</th>
    <th width="180">Action</th>
</tr>
</thead>

<tbody>

<?php while($row = $result->fetch_assoc()) { ?>

<tr>
    <td><?= $row['id']; ?></td>

    <td><?= htmlspecialchars($row['news']); ?></td>

    <td>
        <?php if(!empty($row['news_link'])) { ?>
            <a href="<?= htmlspecialchars($row['news_link']); ?>" target="_blank">
                Open
            </a>
        <?php } else { ?>
            N/A
        <?php } ?>
    </td>

    <td>
        <?php if($row['status']) { ?>
            <span class="badge bg-success">Active</span>
        <?php } else { ?>
            <span class="badge bg-danger">Inactive</span>
        <?php } ?>
    </td>

    <td><?= $row['created_at']; ?></td>

    <td>
        <a href="edit-news.php?id=<?= $row['id']; ?>"
           class="btn btn-warning btn-sm">
            Edit
        </a>

        <a href="delete-news.php?id=<?= $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this news item?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
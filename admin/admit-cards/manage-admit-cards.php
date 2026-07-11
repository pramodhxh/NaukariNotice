<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$result = $conn->query("SELECT * FROM admit_cards ORDER BY id DESC");
?>

<div class="container-fluid">

<h2 class="mb-4">Manage Admit Cards</h2>

<a href="add-admit-card.php" class="btn btn-primary mb-3">
    + Add Admit Card
</a>

<table class="table table-bordered table-hover bg-white">

<thead class="table-dark">
<tr>
    <th>ID</th>
    <th>Title</th>
    <th>Department</th>
    <th>Download Link</th>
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
        <?php if(!empty($row['download_link'])) { ?>
            <a href="<?php echo htmlspecialchars($row['download_link']); ?>" target="_blank">
                Open
            </a>
        <?php } else { ?>
            N/A
        <?php } ?>
    </td>

    <td><?php echo $row['created_at']; ?></td>

    <td>
        <a href="edit-admit-card.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
            Edit
        </a>

        <a href="delete-admit-card.php?id=<?php echo $row['id']; ?>"
           class="btn btn-danger btn-sm"
           onclick="return confirm('Delete this admit card?')">
            Delete
        </a>
    </td>
</tr>

<?php } ?>

</tbody>

</table>

</div>

<?php include '../includes/footer.php'; ?>
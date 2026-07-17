<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$status = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'draft', 'published'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$where = "WHERE content_type = 'admit_card'";
$params = [];
$types = '';

if ($status !== 'all') {
    $where .= " AND publication_status = ?";
    $params[] = $status;
    $types .= 's';
}

$sql = "
    SELECT
        id,
        legacy_id,
        title,
        department,
        slug,
        publication_status,
        published_at,
        created_at,
        updated_at,
        download_link
    FROM manual_contents
    {$where}
    ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Unable to load Admit Cards: ' . htmlspecialchars($conn->error));
}

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total_count,
        SUM(publication_status = 'draft') AS draft_count,
        SUM(publication_status = 'published') AS published_count
    FROM manual_contents
    WHERE content_type = 'admit_card'
");

$counts = [
    'total_count' => 0,
    'draft_count' => 0,
    'published_count' => 0,
];

if ($countResult) {
    $row = $countResult->fetch_assoc();
    $counts['total_count'] = (int)($row['total_count'] ?? 0);
    $counts['draft_count'] = (int)($row['draft_count'] ?? 0);
    $counts['published_count'] = (int)($row['published_count'] ?? 0);
}
?>

<style>
.cms-stat-card{
    border:1px solid #dde4ee;
    border-radius:12px;
    background:#fff;
    padding:16px;
    box-shadow:0 5px 18px rgba(22,34,52,.06);
}
.cms-stat-card strong{
    display:block;
    font-size:1.65rem;
    color:#172033;
}
.cms-status-badge{
    display:inline-flex;
    align-items:center;
    padding:5px 10px;
    border-radius:999px;
    font-size:.78rem;
    font-weight:700;
}
.cms-status-draft{background:#fff3cd;color:#7a5200;}
.cms-status-published{background:#d1e7dd;color:#0f5132;}
.cms-title-link{font-weight:700;text-decoration:none;}
</style>

<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Manage Manual Admit Cards</h2>
            <p class="text-muted mb-0">View drafts and published Admit Cards created with the new CMS editor.</p>
        </div>
        <a href="add-admit-card.php" class="btn btn-primary">
            + Add Admit Card
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="cms-stat-card">
                <span class="text-muted">All Manual Admit Cards</span>
                <strong><?php echo $counts['total_count']; ?></strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="cms-stat-card">
                <span class="text-muted">Drafts</span>
                <strong><?php echo $counts['draft_count']; ?></strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="cms-stat-card">
                <span class="text-muted">Published</span>
                <strong><?php echo $counts['published_count']; ?></strong>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="?status=all"
           class="btn <?php echo $status === 'all' ? 'btn-dark' : 'btn-outline-dark'; ?>">
            All (<?php echo $counts['total_count']; ?>)
        </a>

        <a href="?status=draft"
           class="btn <?php echo $status === 'draft' ? 'btn-warning' : 'btn-outline-warning'; ?>">
            Drafts (<?php echo $counts['draft_count']; ?>)
        </a>

        <a href="?status=published"
           class="btn <?php echo $status === 'published' ? 'btn-success' : 'btn-outline-success'; ?>">
            Published (<?php echo $counts['published_count']; ?>)
        </a>
    </div>

    <div class="table-responsive bg-white border rounded">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th width="70">ID</th>
                    <th>Title</th>
                    <th>Department</th>
                    <th width="120">Status</th>
                    <th width="165">Last Updated</th>
                    <th width="250">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $isPublished = ($row['publication_status'] ?? '') === 'published';
                    $dateValue = $row['updated_at'] ?: $row['created_at'];
                    ?>
                    <tr>
                        <td><?php echo (int)$row['id']; ?></td>

                        <td>
                            <div class="cms-title-link">
                                <?php echo htmlspecialchars($row['title']); ?>
                            </div>

                            <?php if (!empty($row['slug'])): ?>
                                <small class="text-muted">
                                    Slug: <?php echo htmlspecialchars($row['slug']); ?>
                                </small>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php echo !empty($row['department'])
                                ? htmlspecialchars($row['department'])
                                : '<span class="text-muted">Not filled</span>'; ?>
                        </td>

                        <td>
                            <?php if ($isPublished): ?>
                                <span class="cms-status-badge cms-status-published">Published</span>
                            <?php else: ?>
                                <span class="cms-status-badge cms-status-draft">Draft</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php
                            if (!empty($dateValue) && strtotime($dateValue) !== false) {
                                echo date('d M Y, h:i A', strtotime($dateValue));
                            } else {
                                echo '<span class="text-muted">Not available</span>';
                            }
                            ?>
                        </td>

                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <a href="../content/edit-content.php?id=<?php echo (int)$row['id']; ?>"
                                   class="btn btn-warning btn-sm">
                                    Edit
                                </a>

                                <?php if ($isPublished): ?>
                                    <a href="../../content-details.php?id=<?php echo (int)$row['id']; ?>"
                                       class="btn btn-primary btn-sm"
                                       target="_blank">
                                        View
                                    </a>
                                <?php else: ?>
                                    <a href="../../content-details.php?id=<?php echo (int)$row['id']; ?>&preview=1"
                                       class="btn btn-outline-primary btn-sm"
                                       target="_blank">
                                        Preview Draft
                                    </a>
                                <?php endif; ?>

                                <a href="../content/delete-content.php?id=<?php echo (int)$row['id']; ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete this manual Admit Card?');">
                                    Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">
                        No manual Admit Cards found for this filter.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php
$stmt->close();
include '../includes/footer.php';
?>

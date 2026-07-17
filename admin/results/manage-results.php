<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'draft', 'published'], true)) {
    $status = 'all';
}

$where = "WHERE content_type = 'result'";
$params = [];
$types = '';

if ($status !== 'all') {
    $where .= " AND publication_status = ?";
    $params[] = $status;
    $types .= 's';
}

$stmt = $conn->prepare("
    SELECT id, legacy_id, title, department, slug, publication_status,
           published_at, created_at, updated_at, download_link,
           result_link_2, result_link_3
    FROM manual_contents
    {$where}
    ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
");

if (!$stmt) {
    die('Unable to load Results: ' . htmlspecialchars($conn->error));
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
    WHERE content_type = 'result'
");

$counts = ['total_count' => 0, 'draft_count' => 0, 'published_count' => 0];

if ($countResult) {
    $countRow = $countResult->fetch_assoc();
    foreach ($counts as $key => $value) {
        $counts[$key] = (int)($countRow[$key] ?? 0);
    }
}
?>
<style>
.cms-stat-card{border:1px solid #dde4ee;border-radius:12px;background:#fff;padding:16px;box-shadow:0 5px 18px rgba(22,34,52,.06)}
.cms-stat-card strong{display:block;font-size:1.65rem;color:#172033}
.cms-status-badge{display:inline-flex;padding:5px 10px;border-radius:999px;font-size:.78rem;font-weight:700}
.cms-status-draft{background:#fff3cd;color:#7a5200}
.cms-status-published{background:#d1e7dd;color:#0f5132}
</style>

<div class="container-fluid">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="mb-1">Manage Manual Results</h2>
        <p class="text-muted mb-0">View drafts and published Results created through the CMS.</p>
    </div>
    <a href="add-result.php" class="btn btn-primary">+ Add Result</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="cms-stat-card"><span class="text-muted">All</span><strong><?php echo $counts['total_count']; ?></strong></div></div>
    <div class="col-md-4"><div class="cms-stat-card"><span class="text-muted">Drafts</span><strong><?php echo $counts['draft_count']; ?></strong></div></div>
    <div class="col-md-4"><div class="cms-stat-card"><span class="text-muted">Published</span><strong><?php echo $counts['published_count']; ?></strong></div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="?status=all" class="btn <?php echo $status === 'all' ? 'btn-dark' : 'btn-outline-dark'; ?>">All (<?php echo $counts['total_count']; ?>)</a>
    <a href="?status=draft" class="btn <?php echo $status === 'draft' ? 'btn-warning' : 'btn-outline-warning'; ?>">Drafts (<?php echo $counts['draft_count']; ?>)</a>
    <a href="?status=published" class="btn <?php echo $status === 'published' ? 'btn-success' : 'btn-outline-success'; ?>">Published (<?php echo $counts['published_count']; ?>)</a>
</div>

<div class="table-responsive bg-white border rounded">
<table class="table table-bordered table-hover align-middle mb-0">
<thead class="table-dark">
<tr>
    <th width="70">ID</th>
    <th>Title</th>
    <th>Department</th>
    <th width="120">Status</th>
    <th width="170">Updated</th>
    <th width="260">Action</th>
</tr>
</thead>
<tbody>
<?php if ($result && $result->num_rows > 0): ?>
<?php while ($row = $result->fetch_assoc()): ?>
<?php $isPublished = ($row['publication_status'] ?? '') === 'published'; ?>
<tr>
    <td><?php echo (int)$row['id']; ?></td>
    <td>
        <strong><?php echo htmlspecialchars($row['title']); ?></strong>
        <?php if (!empty($row['slug'])): ?><br><small class="text-muted">Slug: <?php echo htmlspecialchars($row['slug']); ?></small><?php endif; ?>
    </td>
    <td><?php echo !empty($row['department']) ? htmlspecialchars($row['department']) : '<span class="text-muted">Not filled</span>'; ?></td>
    <td>
        <span class="cms-status-badge <?php echo $isPublished ? 'cms-status-published' : 'cms-status-draft'; ?>">
            <?php echo $isPublished ? 'Published' : 'Draft'; ?>
        </span>
    </td>
    <td>
        <?php
        $dateValue = $row['updated_at'] ?: $row['created_at'];
        echo (!empty($dateValue) && strtotime($dateValue) !== false)
            ? date('d M Y, h:i A', strtotime($dateValue))
            : '<span class="text-muted">Not available</span>';
        ?>
    </td>
    <td>
        <div class="d-flex flex-wrap gap-1">
            <a href="../content/edit-result-content.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
            <a href="../../content-details.php?id=<?php echo (int)$row['id']; ?><?php echo $isPublished ? '' : '&preview=1'; ?>"
               class="btn btn-<?php echo $isPublished ? 'primary' : 'outline-primary'; ?> btn-sm"
               target="_blank">
                <?php echo $isPublished ? 'View' : 'Preview Draft'; ?>
            </a>
            <a href="../content/delete-result-content.php?id=<?php echo (int)$row['id']; ?>"
               class="btn btn-danger btn-sm"
               onclick="return confirm('Delete this manual Result?');">
               Delete
            </a>
        </div>
    </td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="6" class="text-center py-4 text-muted">No manual Results found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

<?php
$stmt->close();
include '../includes/footer.php';
?>
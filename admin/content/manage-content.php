<?php
include '../../includes/auth.php';
include '../../includes/db.php';

include '../includes/header.php';
include '../includes/sidebar.php';

$type = $_GET['type'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$search = trim((string)($_GET['q'] ?? ''));

$allowedTypes = ['all', 'admit_card', 'result', 'syllabus', 'answer_key', 'admission', 'scholarship', 'scheme', 'important_link'];
$allowedStatuses = ['all', 'draft', 'published'];

if (!in_array($type, $allowedTypes, true)) {
    $type = 'all';
}

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$where = [];
$params = [];
$types = '';

if ($type !== 'all') {
    $where[] = 'content_type = ?';
    $params[] = $type;
    $types .= 's';
} else {
    $where[] = "content_type IN ('admit_card','result','syllabus','answer_key','admission','scholarship','scheme','important_link')";
}

if ($status !== 'all') {
    $where[] = 'publication_status = ?';
    $params[] = $status;
    $types .= 's';
}

if ($search !== '') {
    $where[] = '(title LIKE ? OR department LIKE ? OR slug LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $conn->prepare("
    SELECT
        id,
        legacy_id,
        content_type,
        title,
        department,
        slug,
        publication_status,
        published_at,
        created_at,
        updated_at
    FROM manual_contents
    {$whereSql}
    ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
");

if (!$stmt) {
    die('Unable to load content: ' . htmlspecialchars($conn->error));
}

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$countsResult = $conn->query("
    SELECT
        COUNT(*) AS total_count,
        SUM(publication_status = 'draft') AS draft_count,
        SUM(publication_status = 'published') AS published_count,
        SUM(content_type = 'admit_card') AS admit_card_count,
        SUM(content_type = 'result') AS result_count
    FROM manual_contents
    WHERE content_type IN ('admit_card','result','syllabus','answer_key','admission','scholarship','scheme','important_link')
");

$counts = [
    'total_count' => 0,
    'draft_count' => 0,
    'published_count' => 0,
    'admit_card_count' => 0,
    'result_count' => 0,
];

if ($countsResult) {
    $countRow = $countsResult->fetch_assoc();

    foreach ($counts as $key => $value) {
        $counts[$key] = (int)($countRow[$key] ?? 0);
    }
}

function cmTypeLabel(string $type): string {
    return match ($type) {
        'admit_card' => 'Admit Card',
        'result' => 'Result',
        'syllabus' => 'Syllabus',
        'answer_key' => 'Answer Key',
        'admission' => 'Admission',
        'scholarship' => 'Scholarship',
        'scheme' => 'Government Scheme',
        'important_link' => 'Important Link',
        default => ucwords(str_replace('_', ' ', $type)),
    };
}

function cmEditUrl(array $row): string {
    return match ($row['content_type'] ?? '') {
        'admit_card' => 'edit-content.php?id=' . (int)$row['id'],
        'result' => 'edit-result-content.php?id=' . (int)$row['id'],
        default => 'edit-universal-content.php?id=' . (int)$row['id'],
    };
}

function cmDeleteUrl(array $row): string {
    return match ($row['content_type'] ?? '') {
        'admit_card' => 'delete-content.php?id=' . (int)$row['id'],
        'result' => 'delete-result-content.php?id=' . (int)$row['id'],
        default => 'delete-universal-content.php?id=' . (int)$row['id'],
    };
}
?>

<style>
.cm-page-title{
    font-weight:800;
    color:#172033;
}
.cm-subtitle{
    color:#687386;
}
.cm-stat-card{
    border:1px solid #dde4ee;
    border-radius:14px;
    background:#fff;
    padding:17px;
    box-shadow:0 6px 20px rgba(22,34,52,.065);
    height:100%;
}
.cm-stat-card span{
    color:#687386;
    font-size:.9rem;
}
.cm-stat-card strong{
    display:block;
    margin-top:4px;
    font-size:1.7rem;
    color:#172033;
}
.cm-filter-card{
    border:1px solid #dde4ee;
    border-radius:14px;
    background:#fff;
    padding:18px;
    box-shadow:0 6px 20px rgba(22,34,52,.055);
}
.cm-type-badge,
.cm-status-badge{
    display:inline-flex;
    align-items:center;
    padding:5px 10px;
    border-radius:999px;
    font-size:.78rem;
    font-weight:800;
}
.cm-type-admit-card{
    background:#fff3cd;
    color:#7a5200;
}
.cm-type-result{
    background:#d1e7dd;
    color:#0f5132;
}
.cm-status-draft{
    background:#e2e3e5;
    color:#41464b;
}
.cm-status-published{
    background:#cfe2ff;
    color:#084298;
}
.cm-title{
    font-weight:800;
    color:#172033;
}
.cm-table-wrap{
    border:1px solid #dde4ee;
    border-radius:14px;
    overflow:hidden;
    background:#fff;
}
</style>

<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h2 class="cm-page-title mb-1">Content Manager</h2>
            <p class="cm-subtitle mb-0">
                Manage all manual CMS content from one place.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="add-content.php" class="btn btn-primary">+ Add Content</a>
            <a href="add-content.php?type=admit_card" class="btn btn-outline-warning">+ Admit Card</a>
            <a href="add-content.php?type=result" class="btn btn-outline-success">+ Result</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4 col-xl">
            <div class="cm-stat-card">
                <span>All Content</span>
                <strong><?php echo $counts['total_count']; ?></strong>
            </div>
        </div>

        <div class="col-md-4 col-xl">
            <div class="cm-stat-card">
                <span>Drafts</span>
                <strong><?php echo $counts['draft_count']; ?></strong>
            </div>
        </div>

        <div class="col-md-4 col-xl">
            <div class="cm-stat-card">
                <span>Published</span>
                <strong><?php echo $counts['published_count']; ?></strong>
            </div>
        </div>

        <div class="col-md-6 col-xl">
            <div class="cm-stat-card">
                <span>Admit Cards</span>
                <strong><?php echo $counts['admit_card_count']; ?></strong>
            </div>
        </div>

        <div class="col-md-6 col-xl">
            <div class="cm-stat-card">
                <span>Results</span>
                <strong><?php echo $counts['result_count']; ?></strong>
            </div>
        </div>
    </div>

    <div class="cm-filter-card mb-4">
        <form method="GET" class="row g-3 align-items-end">

            <div class="col-md-4">
                <label class="form-label fw-bold">Search</label>
                <input
                    type="search"
                    class="form-control"
                    name="q"
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Title, department or slug"
                >
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold">Content Type</label>
                <select class="form-select" name="type">
                    <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>
                        All Types
                    </option>

                    <option value="admit_card" <?php echo $type === 'admit_card' ? 'selected' : ''; ?>>
                        Admit Card
                    </option>

                    <option value="result" <?php echo $type === 'result' ? 'selected' : ''; ?>>
                        Result
                    </option>
                    <option value="syllabus" <?php echo $type === 'syllabus' ? 'selected' : ''; ?>>Syllabus</option>
                    <option value="answer_key" <?php echo $type === 'answer_key' ? 'selected' : ''; ?>>Answer Key</option>
                    <option value="admission" <?php echo $type === 'admission' ? 'selected' : ''; ?>>Admission</option>
                    <option value="scholarship" <?php echo $type === 'scholarship' ? 'selected' : ''; ?>>Scholarship</option>
                    <option value="scheme" <?php echo $type === 'scheme' ? 'selected' : ''; ?>>Government Scheme</option>
                    <option value="important_link" <?php echo $type === 'important_link' ? 'selected' : ''; ?>>Important Link</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold">Status</label>
                <select class="form-select" name="status">
                    <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>
                        All Statuses
                    </option>

                    <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>
                        Draft
                    </option>

                    <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>
                        Published
                    </option>
                </select>
            </div>

            <div class="col-md-2">
                <div class="d-grid gap-2">
                    <button class="btn btn-primary">Apply Filters</button>
                    <a href="manage-content.php" class="btn btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </div>

        </form>
    </div>

    <div class="cm-table-wrap">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">

                <thead class="table-dark">
                    <tr>
                        <th width="70">ID</th>
                        <th>Title</th>
                        <th width="130">Type</th>
                        <th>Department</th>
                        <th width="120">Status</th>
                        <th width="175">Updated</th>
                        <th width="275">Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <?php
                        $isPublished = ($row['publication_status'] ?? '') === 'published';
                        $dateValue = $row['updated_at'] ?: $row['created_at'];
                        $typeClass = str_replace('_', '-', (string)$row['content_type']);
                        ?>

                        <tr>

                            <td><?php echo (int)$row['id']; ?></td>

                            <td>
                                <div class="cm-title">
                                    <?php echo htmlspecialchars($row['title']); ?>
                                </div>

                                <?php if (!empty($row['slug'])): ?>
                                    <small class="text-muted">
                                        Slug: <?php echo htmlspecialchars($row['slug']); ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="cm-type-badge cm-type-<?php echo htmlspecialchars($typeClass); ?>">
                                    <?php echo htmlspecialchars(cmTypeLabel((string)$row['content_type'])); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo !empty($row['department'])
                                    ? htmlspecialchars($row['department'])
                                    : '<span class="text-muted">Not filled</span>'; ?>
                            </td>

                            <td>
                                <span class="cm-status-badge <?php echo $isPublished ? 'cm-status-published' : 'cm-status-draft'; ?>">
                                    <?php echo $isPublished ? 'Published' : 'Draft'; ?>
                                </span>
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

                                    <a
                                        href="<?php echo htmlspecialchars(cmEditUrl($row)); ?>"
                                        class="btn btn-warning btn-sm"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="../../content-details.php?id=<?php echo (int)$row['id']; ?><?php echo $isPublished ? '' : '&preview=1'; ?>"
                                        class="btn btn-<?php echo $isPublished ? 'primary' : 'outline-primary'; ?> btn-sm"
                                        target="_blank"
                                    >
                                        <?php echo $isPublished ? 'View' : 'Preview'; ?>
                                    </a>

                                    <a
                                        href="<?php echo htmlspecialchars(cmDeleteUrl($row)); ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Delete this content permanently?');"
                                    >
                                        Delete
                                    </a>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            No content matches the selected filters.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>
        </div>
    </div>

</div>

<?php
$stmt->close();
include '../includes/footer.php';
?>

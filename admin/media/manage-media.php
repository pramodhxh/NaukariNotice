<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$type = (string) ($_GET['type'] ?? '');
$mediaReady = ensureMediaFilesTable($conn);
$result = false;

if ($mediaReady) {
    if (in_array($type, ['image', 'pdf'], true)) {
        $stmt = $conn->prepare('SELECT * FROM media_files WHERE file_type = ? ORDER BY id DESC');
        if ($stmt) {
            $stmt->bind_param('s', $type);
            $stmt->execute();
            $result = $stmt->get_result();
        }
    } else {
        $result = $conn->query('SELECT * FROM media_files ORDER BY id DESC');
    }
}

$pageTitle = 'Media Manager';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<?php if (!empty($_GET['message'])): ?>
    <div class="alert alert-<?= htmlspecialchars((string) ($_GET['type'] ?? 'info')) ?>">
        <?= htmlspecialchars((string) $_GET['message']) ?>
    </div>
<?php endif; ?>

<?php if (!$mediaReady || !($result instanceof mysqli_result)): ?>
    <div class="alert alert-danger">
        The media library database could not be initialized. Please check the database user's CREATE TABLE permission or the server error log.
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between mb-3">
    <div>
        <h2>Image / PDF Manager</h2>
        <p class="text-muted mb-0">Upload, preview and copy reusable file URLs.</p>
    </div>
</div>

<div class="card card-body mb-3">
    <form action="upload-media.php" method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="col-md-7">
            <label class="form-label">Select image or PDF</label>
            <input class="form-control" type="file" name="media" accept=".pdf,.jpg,.jpeg,.png,.webp" required <?= $mediaReady ? '' : 'disabled' ?>>
        </div>
        <div class="col-md-3">
            <label class="form-label">Alt title / description</label>
            <input class="form-control" name="alt_text" <?= $mediaReady ? '' : 'disabled' ?>>
        </div>
        <div class="col-md-2">
            <button class="btn btn-success w-100" <?= $mediaReady ? '' : 'disabled' ?>>Upload</button>
        </div>
    </form>
</div>

<div class="mb-3">
    <a class="btn btn-sm btn-outline-dark" href="manage-media.php">All</a>
    <a class="btn btn-sm btn-outline-dark" href="?type=image">Images</a>
    <a class="btn btn-sm btn-outline-dark" href="?type=pdf">PDFs</a>
</div>

<div class="row g-3">
<?php if ($result instanceof mysqli_result): ?>
    <?php while ($media = $result->fetch_assoc()):
        $url = rtrim(SITE_URL, '/') . '/' . ltrim((string) $media['file_path'], '/');
    ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <?php if ($media['file_type'] === 'image'): ?>
                        <img src="<?= htmlspecialchars($url) ?>" class="img-fluid rounded mb-2" style="height:150px;width:100%;object-fit:contain" alt="<?= htmlspecialchars((string) ($media['alt_text'] ?? '')) ?>">
                    <?php else: ?>
                        <div class="text-center py-4"><i class="bi bi-file-earmark-pdf fs-1 text-danger"></i></div>
                    <?php endif; ?>
                    <div class="fw-semibold text-truncate"><?= htmlspecialchars((string) $media['original_name']) ?></div>
                    <div class="small text-muted mb-2">
                        <?= number_format(((int) $media['file_size']) / 1024, 1) ?> KB ·
                        <?= htmlspecialchars((string) $media['created_at']) ?>
                    </div>
                    <div class="input-group input-group-sm">
                        <input class="form-control" readonly value="<?= htmlspecialchars($url) ?>">
                        <button type="button" class="btn btn-outline-secondary copy-url" data-url="<?= htmlspecialchars($url, ENT_QUOTES) ?>">Copy</button>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between">
                    <a target="_blank" rel="noopener noreferrer" href="<?= htmlspecialchars($url) ?>">Open</a>
                    <form action="delete-media.php" method="post" class="m-0" onsubmit="return confirm('Delete this media file?');">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= (int) $media['id'] ?>">
                        <button type="submit" class="btn btn-link text-danger p-0 border-0 text-decoration-none">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php endif; ?>
</div>

<script>
document.querySelectorAll('.copy-url').forEach((button) => {
    button.addEventListener('click', () => {
        navigator.clipboard.writeText(button.dataset.url).then(() => {
            button.textContent = 'Copied';
        });
    });
});
</script>
<?php include '../includes/footer.php'; ?>

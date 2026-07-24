<?php
include '../includes/auth.php';
include '../includes/db.php';
require_once '../includes/backup-manager.php';

if (($_SESSION['admin_role'] ?? '') !== 'super_admin') {
    http_response_code(403);
    exit('Access denied. Super Admin permission is required.');
}

$pageTitle = 'Backup & Restore';
$message = '';
$messageType = 'success';
$downloadFile = '';

try {
    nnBackupEnsureStorage();
} catch (Throwable $e) {
    $message = $e->getMessage();
    $messageType = 'danger';
}

if (isset($_GET['download'])) {
    try {
        $path = nnBackupFilePath((string) $_GET['download']);
        if (!is_file($path)) throw new RuntimeException('Backup file was not found.');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($path);
        exit;
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminVerifyCsrf($_POST['csrf_token'] ?? null)) {
        $message = 'Security token expired. Refresh and try again.';
        $messageType = 'danger';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'create') {
                $type = (string) ($_POST['backup_type'] ?? 'full');
                $label = (string) ($_POST['backup_label'] ?? '');
                $result = nnBackupCreate($conn, $type, $label);
                $downloadFile = $result['file'];
                $message = 'Backup created successfully: ' . $result['file'];
            } elseif ($action === 'delete') {
                $path = nnBackupFilePath((string) ($_POST['file'] ?? ''));
                if (!is_file($path) || !unlink($path)) throw new RuntimeException('Backup could not be deleted.');
                $message = 'Backup deleted successfully.';
            } elseif ($action === 'upload') {
                if (empty($_FILES['backup_file']['tmp_name']) || !is_uploaded_file($_FILES['backup_file']['tmp_name'])) {
                    throw new RuntimeException('Choose a ZIP backup to upload.');
                }
                if ((int) ($_FILES['backup_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Backup upload failed.');
                }
                $originalName = nnBackupSafeName((string) ($_FILES['backup_file']['name'] ?? 'backup.zip'));
                if (!str_ends_with(strtolower($originalName), '.zip')) throw new RuntimeException('Only ZIP backup files are accepted.');
                $targetName = 'Uploaded_' . date('Y-m-d_H-i-s') . '_' . $originalName;
                $targetPath = nnBackupRoot() . '/' . $targetName;
                if (!move_uploaded_file($_FILES['backup_file']['tmp_name'], $targetPath)) {
                    throw new RuntimeException('Uploaded backup could not be saved.');
                }
                try {
                    nnBackupValidateArchive($targetPath);
                } catch (Throwable $e) {
                    @unlink($targetPath);
                    throw $e;
                }
                $message = 'Backup uploaded and verified successfully.';
            } elseif ($action === 'restore') {
                $confirmation = trim((string) ($_POST['restore_confirmation'] ?? ''));
                if ($confirmation !== 'RESTORE') {
                    throw new RuntimeException('Type RESTORE exactly to confirm the operation.');
                }
                $path = nnBackupFilePath((string) ($_POST['file'] ?? ''));
                $result = nnBackupRestore($conn, $path);
                $message = 'Restore completed. Safety backup created: ' . $result['pre_restore_backup'] . '. Sign in again if your session closes.';
            }
        } catch (Throwable $e) {
            $message = $e->getMessage();
            $messageType = 'danger';
        }
    }
}

$backups = [];
try {
    $backups = nnBackupList();
} catch (Throwable $e) {
    if ($message === '') {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

$csrfToken = adminCsrfToken();
$zipAvailable = class_exists('ZipArchive');
$uploadMax = ini_get('upload_max_filesize');
$postMax = ini_get('post_max_size');

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h2 class="mb-1">Backup &amp; Restore Center</h2>
            <p class="text-muted mb-0">Download a protected copy of your website files and database, or restore a verified NaukariNotice backup.</p>
        </div>
        <span class="badge <?= $zipAvailable ? 'text-bg-success' : 'text-bg-danger' ?> fs-6">
            <i class="bi <?= $zipAvailable ? 'bi-check-circle' : 'bi-exclamation-triangle' ?> me-1"></i>
            ZipArchive <?= $zipAvailable ? 'Available' : 'Missing' ?>
        </span>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            <?php if ($downloadFile !== ''): ?>
                <a class="btn btn-sm btn-success ms-2" href="?download=<?= rawurlencode($downloadFile) ?>"><i class="bi bi-download me-1"></i>Download Now</a>
            <?php endif; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-cloud-arrow-down me-1"></i>Create Backup</div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="create">
                        <div class="col-md-7">
                            <label class="form-label">Backup Type</label>
                            <select class="form-select" name="backup_type" required>
                                <option value="full">Full Backup — Website Files + Database</option>
                                <option value="database">Database Only</option>
                                <option value="files">Website Files Only</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Optional Label</label>
                            <input class="form-control" type="text" name="backup_label" maxlength="50" placeholder="Before major update">
                        </div>
                        <div class="col-12">
                            <div class="alert alert-light border small mb-0">
                                <strong>Protected:</strong> database credentials and the backup directory are excluded. Restoring will preserve <code>includes/config.php</code> and <code>includes/db.php</code> on the destination server.
                            </div>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary" type="submit" <?= !$zipAvailable ? 'disabled' : '' ?> onclick="this.disabled=true;this.form.submit();">
                                <i class="bi bi-archive me-1"></i>Create Backup
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-cloud-arrow-up me-1"></i>Upload Existing Backup</div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data" class="vstack gap-3">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="upload">
                        <input class="form-control" type="file" name="backup_file" accept=".zip,application/zip" required>
                        <div class="small text-muted">Server upload limit: <?= htmlspecialchars((string) $uploadMax, ENT_QUOTES, 'UTF-8') ?>; POST limit: <?= htmlspecialchars((string) $postMax, ENT_QUOTES, 'UTF-8') ?>. Only backups generated by this system are accepted.</div>
                        <button class="btn btn-outline-primary" type="submit" <?= !$zipAvailable ? 'disabled' : '' ?>><i class="bi bi-upload me-1"></i>Upload &amp; Verify</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-1"></i>Available Backups</span>
            <span class="badge text-bg-secondary"><?= count($backups) ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Backup</th><th>Type</th><th>Created</th><th>Size</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if (!$backups): ?>
                        <tr><td colspan="6" class="text-center text-muted py-5">No backups have been created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($backups as $backup): ?>
                            <tr>
                                <td><div class="fw-semibold text-break"><?= htmlspecialchars($backup['file'], ENT_QUOTES, 'UTF-8') ?></div></td>
                                <td><span class="badge text-bg-info"><?= htmlspecialchars(ucfirst((string) $backup['type']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= date('d M Y, h:i A', (int) $backup['created_at']) ?></td>
                                <td><?= htmlspecialchars(nnBackupHumanSize((int) $backup['size']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge <?= $backup['valid'] ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $backup['valid'] ? 'Verified' : 'Invalid' ?></span></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-success" href="?download=<?= rawurlencode($backup['file']) ?>" title="Download"><i class="bi bi-download"></i></a>
                                    <?php if ($backup['valid']): ?>
                                        <button class="btn btn-sm btn-outline-warning" type="button" data-bs-toggle="modal" data-bs-target="#restoreModal" data-backup-file="<?= htmlspecialchars($backup['file'], ENT_QUOTES, 'UTF-8') ?>" title="Restore"><i class="bi bi-arrow-counterclockwise"></i></button>
                                    <?php endif; ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this backup permanently?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="file" value="<?= htmlspecialchars($backup['file'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="restoreModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header bg-warning-subtle">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-1"></i>Restore Backup</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="restore">
                    <input type="hidden" name="file" id="restoreBackupFile">
                    <p>This will replace database content and website files included in the selected backup. A complete safety backup is created automatically before restoration.</p>
                    <div class="alert alert-warning small">Do not close the browser or refresh the page during restoration.</div>
                    <label class="form-label" for="restoreConfirmation">Type <strong>RESTORE</strong> to continue</label>
                    <input class="form-control" id="restoreConfirmation" name="restore_confirmation" autocomplete="off" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" onclick="this.disabled=true;this.form.submit();"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('restoreModal')?.addEventListener('show.bs.modal', event => {
    const button = event.relatedTarget;
    document.getElementById('restoreBackupFile').value = button?.getAttribute('data-backup-file') || '';
    document.getElementById('restoreConfirmation').value = '';
});
</script>

<?php include 'includes/footer.php'; ?>

<?php
include '../includes/auth.php';
include '../includes/db.php';

if (($_SESSION['admin_role'] ?? '') !== 'super_admin') {
    http_response_code(403);
    exit('Access denied. Super Admin permission is required.');
}

$pageTitle = 'Admin Users';
$message = '';
$messageType = 'success';
$editUser = null;

function adminUsersTableExists(mysqli $conn): bool
{
    $result = $conn->query("SHOW TABLES LIKE 'admin_users'");
    return $result && $result->num_rows > 0;
}

if (!adminUsersTableExists($conn)) {
    $message = 'Please import migrations/20260724_create_admin_users.sql first.';
    $messageType = 'warning';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminUsersTableExists($conn)) {
    if (!adminVerifyCsrf($_POST['csrf_token'] ?? null)) {
        $message = 'Security token expired. Refresh and try again.';
        $messageType = 'danger';
    } else {
        $action = (string) ($_POST['action'] ?? 'save');
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM admin_users WHERE id = ? AND id <> ?");
            $currentId = (int) ($_SESSION['admin_id'] ?? 0);
            $stmt->bind_param('ii', $id, $currentId);
            $stmt->execute();
            $message = $stmt->affected_rows ? 'Admin deleted.' : 'Admin could not be deleted.';
            $messageType = $stmt->affected_rows ? 'success' : 'warning';
            $stmt->close();
        } else {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role = (string) ($_POST['role'] ?? 'admin');
            $status = isset($_POST['status']) ? 1 : 0;

            if ($fullName === '' || $username === '') {
                $message = 'Full name and username are required.';
                $messageType = 'danger';
            } elseif (!preg_match('/^[A-Za-z0-9._-]{4,100}$/', $username)) {
                $message = 'Username must be 4-100 characters and use only letters, numbers, dot, underscore or hyphen.';
                $messageType = 'danger';
            } elseif (!in_array($role, ['super_admin', 'admin', 'editor'], true)) {
                $message = 'Invalid role selected.';
                $messageType = 'danger';
            } elseif ($id === 0 && strlen($password) < 10) {
                $message = 'New admin password must contain at least 10 characters.';
                $messageType = 'danger';
            } elseif ($password !== '' && strlen($password) < 10) {
                $message = 'Password must contain at least 10 characters.';
                $messageType = 'danger';
            } else {
                try {
                    if ($id > 0) {
                        if ($password !== '') {
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $conn->prepare('UPDATE admin_users SET full_name=?, username=?, password_hash=?, role=?, status=? WHERE id=?');
                            $stmt->bind_param('ssssii', $fullName, $username, $hash, $role, $status, $id);
                        } else {
                            $stmt = $conn->prepare('UPDATE admin_users SET full_name=?, username=?, role=?, status=? WHERE id=?');
                            $stmt->bind_param('sssii', $fullName, $username, $role, $status, $id);
                        }
                        $stmt->execute();
                        $stmt->close();
                        $message = 'Admin account updated.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $createdBy = (int) ($_SESSION['admin_id'] ?? 0);
                        $stmt = $conn->prepare('INSERT INTO admin_users (full_name, username, password_hash, role, status, created_by) VALUES (?, ?, ?, ?, ?, ?)');
                        $stmt->bind_param('ssssii', $fullName, $username, $hash, $role, $status, $createdBy);
                        $stmt->execute();
                        $stmt->close();
                        $message = 'New admin account created.';
                    }
                } catch (mysqli_sql_exception $exception) {
                    $message = $exception->getCode() === 1062 ? 'That username already exists.' : 'Unable to save the admin account.';
                    $messageType = 'danger';
                }
            }
        }
    }
}

if (isset($_GET['edit']) && adminUsersTableExists($conn)) {
    $editId = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT id, full_name, username, role, status FROM admin_users WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$users = adminUsersTableExists($conn)
    ? $conn->query('SELECT id, full_name, username, role, status, last_login_at, created_at FROM admin_users ORDER BY id ASC')
    : false;

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h2 class="mb-1">Admin Users</h2><p class="text-muted mb-0">Create admins and securely change usernames, roles, status or passwords.</p></div>
        <?php if ($editUser): ?><a class="btn btn-outline-secondary" href="admin-users.php">Add New Admin</a><?php endif; ?>
    </div>

    <?php if ($message !== ''): ?><div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card"><div class="card-header fw-semibold"><?= $editUser ? 'Edit Admin' : 'Create Admin' ?></div><div class="card-body">
                <form method="post" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" value="<?= (int) ($editUser['id'] ?? 0) ?>">
                    <div class="mb-3"><label class="form-label">Full Name</label><input class="form-control" name="full_name" maxlength="150" required value="<?= htmlspecialchars($editUser['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" maxlength="100" required autocomplete="off" value="<?= htmlspecialchars($editUser['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
                    <div class="mb-3"><label class="form-label">Password <?= $editUser ? '(leave blank to keep current)' : '' ?></label><input class="form-control" type="password" name="password" minlength="10" autocomplete="new-password" <?= $editUser ? '' : 'required' ?>></div>
                    <div class="mb-3"><label class="form-label">Role</label><select class="form-select" name="role"><option value="admin" <?= (($editUser['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option><option value="editor" <?= (($editUser['role'] ?? '') === 'editor') ? 'selected' : '' ?>>Editor</option><option value="super_admin" <?= (($editUser['role'] ?? '') === 'super_admin') ? 'selected' : '' ?>>Super Admin</option></select></div>
                    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="status" id="status" <?= !isset($editUser['status']) || (int) $editUser['status'] === 1 ? 'checked' : '' ?>><label class="form-check-label" for="status">Active account</label></div>
                    <button class="btn btn-primary w-100" type="submit"><?= $editUser ? 'Update Admin' : 'Create Admin' ?></button>
                </form>
            </div></div>
        </div>

        <div class="col-xl-8"><div class="card"><div class="card-header fw-semibold">Existing Admins</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Last Login</th><th></th></tr></thead><tbody>
        <?php if ($users && $users->num_rows): while ($user = $users->fetch_assoc()): ?>
            <tr><td><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(str_replace('_', ' ', ucfirst($user['role'])), ENT_QUOTES, 'UTF-8') ?></td><td><span class="badge <?= (int) $user['status'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= (int) $user['status'] === 1 ? 'Active' : 'Inactive' ?></span></td><td><?= htmlspecialchars($user['last_login_at'] ?? 'Never', ENT_QUOTES, 'UTF-8') ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $user['id'] ?>">Edit</a><?php if ((int) $user['id'] !== (int) ($_SESSION['admin_id'] ?? 0)): ?><form method="post" class="d-inline" onsubmit="return confirm('Delete this admin?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php endif; ?></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6" class="text-center text-muted py-4">No managed administrators found.</td></tr><?php endif; ?>
        </tbody></table></div></div></div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/admin-security.php';
require_once __DIR__ . '/../includes/db.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . adminDashboardUrl());
    exit;
}

$error = '';
$notice = '';

if (($_GET['reason'] ?? '') === 'expired') {
    $notice = 'Your session expired after 30 minutes of inactivity. Please sign in again.';
} elseif (($_GET['reason'] ?? '') === 'security') {
    $notice = 'Your session was closed for security. Please sign in again.';
} elseif (($_GET['logout'] ?? '') === '1') {
    $notice = 'You have been signed out securely.';
}

function adminManagedUsersAvailable(mysqli $conn): bool
{
    $result = $conn->query("SHOW TABLES LIKE 'admin_users'");
    return $result && $result->num_rows > 0;
}

function adminFindAccount(mysqli $conn, string $username): ?array
{
    if (adminManagedUsersAvailable($conn)) {
        $stmt = $conn->prepare(
            'SELECT id, full_name, username, password_hash AS password, role, status, "admin_users" AS account_source
             FROM admin_users
             WHERE username = ?
             LIMIT 1'
        );
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $account = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (is_array($account)) return $account;
        }
    }

    $stmt = $conn->prepare(
        'SELECT id, full_name, username, password, role, status, "admins" AS account_source
         FROM admins
         WHERE username = ?
         LIMIT 1'
    );
    if (!$stmt) return null;
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return is_array($account) ? $account : null;
}

/**
 * admin_login_history was originally linked to the legacy admins table.
 * Managed accounts live in admin_users and can have IDs that do not exist in
 * admins, so their history must be stored without the legacy foreign-key ID.
 * The username and account source remain available in the session/history.
 */
function adminLoginHistoryId(?array $account): ?int
{
    if (!is_array($account) || ($account['account_source'] ?? '') !== 'admins') {
        return null;
    }

    $id = (int) ($account['id'] ?? 0);
    return $id > 0 ? $id : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? null;
    $clientIp = adminClientIp();

    if (!adminVerifyCsrf(is_string($csrfToken) ? $csrfToken : null)) {
        $error = 'The login request expired. Please refresh the page and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Invalid username or password.';
    } else {
        $throttle = adminThrottleStatus($conn, $username, $clientIp);

        if ($throttle['blocked']) {
            adminRecordLoginHistory($conn, null, $username, $clientIp, false, 'temporarily_blocked');
            $error = 'Too many unsuccessful attempts. Try again in ' . adminFormatWaitTime($throttle['seconds_remaining']) . '.';
        } else {
            $admin = adminFindAccount($conn, $username);
            $accountExists = is_array($admin);
            $accountActive = $accountExists && (int) ($admin['status'] ?? 0) === 1;
            $passwordCorrect = $accountExists && password_verify($password, (string) ($admin['password'] ?? ''));

            if ($accountActive && $passwordCorrect) {
                $adminId = (int) $admin['id'];
                adminClearThrottle($conn, $username, $clientIp);
                adminRecordLoginHistory($conn, adminLoginHistoryId($admin), $username, $clientIp, true, '');
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $adminId;
                $_SESSION['admin_name'] = (string) $admin['full_name'];
                $_SESSION['admin_role'] = (string) $admin['role'];
                $_SESSION['admin_account_source'] = (string) $admin['account_source'];
                $_SESSION['admin_login_time'] = time();
                $_SESSION['admin_last_activity'] = time();
                $_SESSION['admin_ip'] = $clientIp;
                $_SESSION['admin_user_agent'] = adminUserAgentFingerprint();

                unset($_SESSION['admin_csrf_token']);
                adminCsrfToken();

                if ($admin['account_source'] === 'admin_users') {
                    $update = $conn->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?');
                    if ($update) {
                        $update->bind_param('i', $adminId);
                        $update->execute();
                        $update->close();
                    }
                } else {
                    $update = $conn->prepare('UPDATE admins SET last_login = NOW(), last_login_ip = ? WHERE id = ?');
                    if ($update) {
                        $update->bind_param('si', $clientIp, $adminId);
                        $update->execute();
                        $update->close();
                    }
                }

                header('Location: ' . adminDashboardUrl());
                exit;
            }

            $failureReason = !$accountExists ? 'unknown_username' : (!$accountActive ? 'inactive_account' : 'incorrect_password');
            adminRecordLoginHistory($conn, adminLoginHistoryId($admin), $username, $clientIp, false, $failureReason);
            $newThrottle = adminRegisterFailedAttempt($conn, $username, $clientIp);

            if ($newThrottle['blocked']) {
                $error = 'Too many unsuccessful attempts. Try again in 15 minutes.';
            } else {
                usleep(350000);
                $remaining = max(0, ADMIN_MAX_FAILED_ATTEMPTS - $newThrottle['failed_attempts']);
                $error = 'Invalid username or password.';
                if ($remaining > 0 && $remaining <= 2) {
                    $error .= ' ' . $remaining . ($remaining === 1 ? ' attempt remains.' : ' attempts remain.');
                }
            }
        }
    }
}

$csrfToken = adminCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Secure Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: #eef2f7; }
        .login-shell { width: 100%; max-width: 430px; }
        .security-note { font-size: 13px; color: #64748b; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
<div class="login-shell">
    <div class="card border-0 shadow-lg">
        <div class="card-header bg-dark text-white text-center py-3">
            <h1 class="h4 mb-1">NaukariNotice</h1>
            <div class="small">Secure Administration</div>
        </div>
        <div class="card-body p-4">
            <?php if ($notice !== ''): ?><div class="alert alert-info"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3"><label for="username" class="form-label">Username</label><input id="username" type="text" name="username" class="form-control" maxlength="100" autocomplete="username" required autofocus></div>
                <div class="mb-3"><label for="password" class="form-label">Password</label><input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required></div>
                <button type="submit" class="btn btn-dark w-100">Sign in securely</button>
            </form>
            <p class="security-note text-center mt-3 mb-0">Five failed attempts trigger a temporary 15-minute lock.</p>
        </div>
    </div>
</div>
</body>
</html>

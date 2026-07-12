<?php
/**
 * NaukariNotice Admin Security - Phase 2
 *
 * Phase 1:
 * - Secure sessions, CSRF, hidden login URL, inactivity timeout.
 *
 * Phase 2:
 * - Login throttling, temporary lockouts and login history.
 */

if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}

const ADMIN_SESSION_TIMEOUT = 1800;          // 30 minutes
const ADMIN_LOGIN_FILE = 'nn-control-portal.php';
const ADMIN_MAX_FAILED_ATTEMPTS = 5;
const ADMIN_ATTEMPT_WINDOW_SECONDS = 900;    // 15 minutes
const ADMIN_LOCK_SECONDS = 900;              // 15 minutes

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    session_start();
}

function adminLoginUrl(array $query = []): string
{
    $url = rtrim(SITE_URL, '/') . '/admin/' . ADMIN_LOGIN_FILE;

    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }

    return $url;
}

function adminDashboardUrl(): string
{
    return rtrim(SITE_URL, '/') . '/admin/dashboard.php';
}

function adminSecurityLogUrl(): string
{
    return rtrim(SITE_URL, '/') . '/admin/security-log.php';
}

function adminClientIp(): string
{
    /*
     * Do not trust forwarded headers unless a trusted reverse proxy
     * is configured. REMOTE_ADDR cannot be supplied directly by a client.
     */
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function adminUserAgent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 500);
}

function adminUserAgentFingerprint(): string
{
    return hash('sha256', adminUserAgent());
}

function adminCsrfToken(): string
{
    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

function adminVerifyCsrf(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['admin_csrf_token'])
        && hash_equals($_SESSION['admin_csrf_token'], $token);
}

function adminDestroySession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?? '',
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => (bool) ($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Strict',
        ]);
    }

    session_destroy();
}

function adminRequireAuth(): void
{
    if (empty($_SESSION['admin_id'])) {
        adminDestroySession();
        header('Location: ' . adminLoginUrl());
        exit;
    }

    $lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);

    if ($lastActivity === 0 || (time() - $lastActivity) > ADMIN_SESSION_TIMEOUT) {
        adminDestroySession();
        header('Location: ' . adminLoginUrl(['reason' => 'expired']));
        exit;
    }

    $storedFingerprint = (string) ($_SESSION['admin_user_agent'] ?? '');

    if (
        $storedFingerprint === ''
        || !hash_equals($storedFingerprint, adminUserAgentFingerprint())
    ) {
        adminDestroySession();
        header('Location: ' . adminLoginUrl(['reason' => 'security']));
        exit;
    }

    $_SESSION['admin_last_activity'] = time();
}

/**
 * Normalize a username without storing it in the throttling table.
 */
function adminUsernameHash(string $username): string
{
    return hash('sha256', strtolower(trim($username)));
}

/**
 * The lock applies to a username + IP pair.
 *
 * This slows automated guessing while reducing the risk that one attacker
 * can lock the administrator out from every other network.
 */
function adminThrottleKey(string $username, string $ipAddress): string
{
    return hash(
        'sha256',
        strtolower(trim($username)) . '|' . trim($ipAddress)
    );
}

/**
 * Return throttle status for the submitted username/IP pair.
 *
 * @return array{blocked: bool, seconds_remaining: int, failed_attempts: int}
 */
function adminThrottleStatus(mysqli $conn, string $username, string $ipAddress): array
{
    $key = adminThrottleKey($username, $ipAddress);

    $stmt = $conn->prepare(
        'SELECT failed_attempts, first_failed_at, blocked_until
         FROM admin_login_throttles
         WHERE identifier_hash = ?
         LIMIT 1'
    );

    if (!$stmt) {
        return [
            'blocked' => false,
            'seconds_remaining' => 0,
            'failed_attempts' => 0,
        ];
    }

    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return [
            'blocked' => false,
            'seconds_remaining' => 0,
            'failed_attempts' => 0,
        ];
    }

    $now = time();
    $blockedUntil = !empty($row['blocked_until'])
        ? strtotime((string) $row['blocked_until'])
        : false;

    if ($blockedUntil !== false && $blockedUntil > $now) {
        return [
            'blocked' => true,
            'seconds_remaining' => $blockedUntil - $now,
            'failed_attempts' => (int) $row['failed_attempts'],
        ];
    }

    /*
     * If the attempt window expired, remove stale throttle state.
     * History remains preserved in admin_login_history.
     */
    $firstFailedAt = !empty($row['first_failed_at'])
        ? strtotime((string) $row['first_failed_at'])
        : false;

    if (
        ($blockedUntil !== false && $blockedUntil <= $now)
        || ($firstFailedAt !== false
            && ($now - $firstFailedAt) > ADMIN_ATTEMPT_WINDOW_SECONDS)
    ) {
        adminClearThrottle($conn, $username, $ipAddress);

        return [
            'blocked' => false,
            'seconds_remaining' => 0,
            'failed_attempts' => 0,
        ];
    }

    return [
        'blocked' => false,
        'seconds_remaining' => 0,
        'failed_attempts' => (int) $row['failed_attempts'],
    ];
}

/**
 * Record a failed attempt and create a 15-minute lock after five failures.
 *
 * @return array{blocked: bool, seconds_remaining: int, failed_attempts: int}
 */
function adminRegisterFailedAttempt(
    mysqli $conn,
    string $username,
    string $ipAddress
): array {
    $key = adminThrottleKey($username, $ipAddress);
    $usernameHash = adminUsernameHash($username);

    $existing = adminThrottleStatus($conn, $username, $ipAddress);

    if ($existing['blocked']) {
        return $existing;
    }

    $failedAttempts = $existing['failed_attempts'] + 1;
    $blockedUntil = null;

    if ($failedAttempts >= ADMIN_MAX_FAILED_ATTEMPTS) {
        $blockedUntil = date(
            'Y-m-d H:i:s',
            time() + ADMIN_LOCK_SECONDS
        );
    }

    $stmt = $conn->prepare(
        'INSERT INTO admin_login_throttles
            (
                identifier_hash,
                username_hash,
                ip_address,
                failed_attempts,
                first_failed_at,
                last_failed_at,
                blocked_until
            )
         VALUES (?, ?, ?, ?, NOW(), NOW(), ?)
         ON DUPLICATE KEY UPDATE
            failed_attempts = VALUES(failed_attempts),
            last_failed_at = NOW(),
            blocked_until = VALUES(blocked_until),
            updated_at = NOW()'
    );

    if ($stmt) {
        $stmt->bind_param(
            'sssis',
            $key,
            $usernameHash,
            $ipAddress,
            $failedAttempts,
            $blockedUntil
        );
        $stmt->execute();
        $stmt->close();
    }

    return [
        'blocked' => $blockedUntil !== null,
        'seconds_remaining' => $blockedUntil !== null
            ? ADMIN_LOCK_SECONDS
            : 0,
        'failed_attempts' => $failedAttempts,
    ];
}

function adminClearThrottle(
    mysqli $conn,
    string $username,
    string $ipAddress
): void {
    $key = adminThrottleKey($username, $ipAddress);

    $stmt = $conn->prepare(
        'DELETE FROM admin_login_throttles
         WHERE identifier_hash = ?'
    );

    if ($stmt) {
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $stmt->close();
    }
}

function adminRecordLoginHistory(
    mysqli $conn,
    ?int $adminId,
    string $username,
    string $ipAddress,
    bool $success,
    string $reason
): void {
    $userAgent = adminUserAgent();
    $successValue = $success ? 1 : 0;
    $safeUsername = substr(trim($username), 0, 100);
    $safeReason = substr(trim($reason), 0, 100);

    $stmt = $conn->prepare(
        'INSERT INTO admin_login_history
            (
                admin_id,
                username_entered,
                ip_address,
                user_agent,
                success,
                failure_reason,
                attempted_at
            )
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );

    if ($stmt) {
        $stmt->bind_param(
            'isssis',
            $adminId,
            $safeUsername,
            $ipAddress,
            $userAgent,
            $successValue,
            $safeReason
        );
        $stmt->execute();
        $stmt->close();
    }

    /*
     * Light housekeeping: approximately 1% of requests remove history
     * older than 90 days, avoiding a cleanup query on every login.
     */
    try {
        if (random_int(1, 100) === 1) {
            $conn->query(
                'DELETE FROM admin_login_history
                 WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 90 DAY)'
            );

            $conn->query(
                'DELETE FROM admin_login_throttles
                 WHERE updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY)'
            );
        }
    } catch (Throwable $exception) {
        // Authentication must continue even if random_int is unavailable.
    }
}

function adminFormatWaitTime(int $seconds): string
{
    $minutes = max(1, (int) ceil($seconds / 60));

    return $minutes === 1 ? '1 minute' : $minutes . ' minutes';
}

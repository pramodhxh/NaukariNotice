<?php
/**
 * NaukariNotice Admin Security - Phase 1
 */

if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}

const ADMIN_SESSION_TIMEOUT = 1800; // 30 minutes
const ADMIN_LOGIN_FILE = 'nn-control-portal.php';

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

function adminClientIp(): string
{
    /*
     * REMOTE_ADDR is intentionally used instead of trusting spoofable
     * forwarding headers. If Cloudflare is added later, this can be
     * updated using a trusted-proxy configuration.
     */
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function adminUserAgentFingerprint(): string
{
    return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));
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

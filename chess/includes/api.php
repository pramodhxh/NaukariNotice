<?php
declare(strict_types=1);

const CHESS_API_MAX_BODY_BYTES = 16384;

function chessApiRequestId(): string
{
    static $requestId = null;
    if ($requestId === null) {
        $requestId = bin2hex(random_bytes(8));
    }

    return $requestId;
}

function chessApiBootstrapHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Request-Id: ' . chessApiRequestId());
}

function chessApiLoadConfig(): array
{
    $configCandidates = [
        dirname(__DIR__, 3) . '/private/nn-chess-config.php',
        __DIR__ . '/config.local.php',
    ];
    $configFile = null;
    foreach ($configCandidates as $candidate) {
        if (is_file($candidate) && is_readable($candidate)) {
            $configFile = $candidate;
            break;
        }
    }
    if ($configFile === null) {
        throw new RuntimeException('Chess backend configuration is missing.');
    }

    $config = require $configFile;
    if (!is_array($config)) {
        throw new RuntimeException('Chess backend configuration is invalid.');
    }

    return $config;
}

function chessApiIsHttps(): bool
{
    if (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function chessApiStartSession(array $config): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($config['session_name'] ?? 'nn_chess_session'));
    if ($sessionName === '') {
        $sessionName = 'nn_chess_session';
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/chess/',
        'secure' => chessApiIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Unable to start the chess session.');
    }

    if (!isset($_SESSION['created_at'])) {
        $_SESSION['created_at'] = time();
    }
}

function chessApiCsrfToken(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function chessApiRotateCsrfToken(): string
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function chessApiRequireCsrf(): void
{
    $provided = trim((string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $expected = chessApiCsrfToken();
    if ($provided === '' || !hash_equals($expected, $provided)) {
        chessApiError('csrf_failed', 'The security token is missing or expired.', 403);
    }
}

function chessApiJsonBody(): array
{
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > CHESS_API_MAX_BODY_BYTES) {
        chessApiError('payload_too_large', 'The request body is too large.', 413);
    }

    $raw = file_get_contents('php://input', false, null, 0, CHESS_API_MAX_BODY_BYTES + 1);
    if ($raw === false || $raw === '') {
        return [];
    }
    if (strlen($raw) > CHESS_API_MAX_BODY_BYTES) {
        chessApiError('payload_too_large', 'The request body is too large.', 413);
    }

    try {
        $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        chessApiError('invalid_json', 'The request body must contain valid JSON.', 400);
    }

    if (!is_array($data)) {
        chessApiError('invalid_payload', 'The JSON body must be an object.', 400);
    }

    return $data;
}

function chessApiSuccess(array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode([
        'ok' => true,
        'data' => $data,
        'meta' => ['requestId' => chessApiRequestId()],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function chessApiError(string $code, string $message, int $status, array $details = []): never
{
    http_response_code($status);
    $error = ['code' => $code, 'message' => $message];
    if ($details !== []) {
        $error['details'] = $details;
    }

    echo json_encode([
        'ok' => false,
        'error' => $error,
        'meta' => ['requestId' => chessApiRequestId()],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function chessApiRequireMethod(string ...$allowed): string
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        chessApiError('method_not_allowed', 'This request method is not allowed.', 405);
    }

    return $method;
}

chessApiBootstrapHeaders();


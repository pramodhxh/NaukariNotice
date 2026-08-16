<?php
header('X-Robots-Tag: noindex, nofollow, noarchive');

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        return;
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<div style="max-width:900px;margin:30px auto;padding:20px;border:2px solid #dc3545;border-radius:12px;background:#fff5f5;color:#721c24;font-family:Arial,sans-serif">';
    echo '<h2 style="margin-top:0">Mock Test PHP Error</h2>';
    echo '<p><strong>Message:</strong> ' . htmlspecialchars((string)$error['message'], ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><strong>File:</strong> ' . htmlspecialchars((string)$error['file'], ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><strong>Line:</strong> ' . (int)$error['line'] . '</p>';
    echo '</div>';
});

require __DIR__ . '/mock-test.php';

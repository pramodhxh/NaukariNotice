<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__) . '/includes/db.php';
    require_once dirname(__DIR__) . '/includes/auth.php';
    require_once dirname(__DIR__) . '/includes/oauth.php';

    if (isset($_GET['code']) || isset($_GET['error'])) {
        chessOauthComplete('google', $chessDb, $config);
    }
    chessOauthBegin('google', $chessDb, $config);
} catch (Throwable $error) {
    error_log('[NN Chess OAuth][google] ' . $error->getMessage());
    $fallback = isset($config) && is_array($config)
        ? rtrim((string) ($config['app_url'] ?? 'https://www.naukarinotice.in/chess'), '/')
        : 'https://www.naukarinotice.in/chess';
    header('Location: ' . $fallback . '/?login=failed&provider=google', true, 303);
    exit;
}

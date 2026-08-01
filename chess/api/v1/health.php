<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

chessApiRequireMethod('GET');

try {
    require dirname(__DIR__, 2) . '/includes/db.php';
    $result = $chessDb->query('SELECT 1 AS healthy');
    $healthy = (int) ($result->fetch_assoc()['healthy'] ?? 0) === 1;
    if (!$healthy) {
        throw new RuntimeException('Database health check failed.');
    }

    chessApiSuccess([
        'status' => 'ready',
        'database' => 'connected',
        'time' => gmdate(DATE_ATOM),
    ]);
} catch (Throwable $error) {
    error_log('[NN Chess API][' . chessApiRequestId() . '] Health check failed: ' . $error->getMessage());
    chessApiError('service_unavailable', 'The chess backend is not ready.', 503);
}


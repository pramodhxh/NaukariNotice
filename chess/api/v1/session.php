<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    $method = chessApiRequireMethod('GET', 'POST', 'DELETE');
    if ($method === 'GET') {
        $player = chessCurrentPlayer($chessDb);
        chessApiSuccess([
            'authenticated' => $player !== null,
            'player' => $player,
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    if ($method === 'POST') {
        $payload = chessApiJsonBody();
        $action = (string) ($payload['action'] ?? 'create_guest');
        if ($action !== 'create_guest') {
            chessApiError('unsupported_action', 'This session action is not supported.', 422);
        }

        $existing = chessCurrentPlayer($chessDb);
        if ($existing !== null) {
            chessApiSuccess([
                'authenticated' => true,
                'player' => $existing,
                'csrfToken' => chessApiCsrfToken(),
            ]);
        }

        $player = chessCreateGuestPlayer($chessDb, $config, $payload);
        chessApiSuccess([
            'authenticated' => true,
            'player' => $player,
            'csrfToken' => chessApiCsrfToken(),
        ], 201);
    }

    chessLogoutPlayer();
    chessApiSuccess(['authenticated' => false, 'player' => null]);
} catch (Throwable $error) {
    error_log('[NN Chess API][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The player service is temporarily unavailable.', 503);
}


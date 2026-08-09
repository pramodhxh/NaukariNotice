<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';
require_once dirname(__DIR__, 2) . '/includes/game-presence.php';

/**
 * Keep session bootstrap on the same non-rotating resolver used by every API.
 * A valid remember cookie is the browser-level guest identity; PHP session state
 * is only a cache of that identity.
 */
function chessSessionResolvePlayer(mysqli $database, array $config): ?array
{
    return chessResolvePlayer($database, $config);
}

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    require_once dirname(__DIR__, 2) . '/includes/oauth.php';
    require_once dirname(__DIR__, 2) . '/includes/google-id-token.php';
    $loginProviders = [
        'google' => chessOauthConfigReady($config, 'google'),
        'facebook' => chessOauthConfigReady($config, 'facebook'),
    ];
    $googleServerClientId = chessGoogleIdTokenConfigReady($config)
        ? trim((string) $config['google_client_id'])
        : '';
    $androidAuth = [
        'googleCredentialManager' => $googleServerClientId !== '',
        'googleServerClientId' => $googleServerClientId,
    ];

    $method = chessApiRequireMethod('GET', 'POST', 'DELETE');
    if ($method === 'GET') {
        $player = chessSessionResolvePlayer($chessDb, $config);
        if ($player !== null) {
            $player['activeMatch'] = chessGamePresenceActiveMatch($chessDb, (int) ($_SESSION['chess_user_id'] ?? 0));
        }
        chessApiSuccess([
            'authenticated' => $player !== null,
            'player' => $player,
            'csrfToken' => chessApiCsrfToken(),
            'loginProviders' => $loginProviders,
            'androidAuth' => $androidAuth,
        ]);
    }

    chessApiRequireCsrf();
    if ($method === 'POST') {
        $payload = chessApiJsonBody();
        $action = (string) ($payload['action'] ?? 'create_guest');
        if ($action !== 'create_guest') {
            chessApiError('unsupported_action', 'This session action is not supported.', 422);
        }

        $existing = chessSessionResolvePlayer($chessDb, $config);
        if ($existing !== null) {
            $existing['activeMatch'] = chessGamePresenceActiveMatch($chessDb, (int) ($_SESSION['chess_user_id'] ?? 0));
            chessApiSuccess([
                'authenticated' => true,
                'player' => $existing,
                'csrfToken' => chessApiCsrfToken(),
                'loginProviders' => $loginProviders,
                'androidAuth' => $androidAuth,
            ]);
        }

        $player = chessCreateGuestPlayer($chessDb, $config, $payload);
        $player['activeMatch'] = chessGamePresenceActiveMatch($chessDb, (int) ($_SESSION['chess_user_id'] ?? 0));
        chessApiSuccess([
            'authenticated' => true,
            'player' => $player,
            'csrfToken' => chessApiCsrfToken(),
            'loginProviders' => $loginProviders,
            'androidAuth' => $androidAuth,
        ], 201);
    }

    chessLogoutPlayer($chessDb, $config);
    chessApiSuccess(['authenticated' => false, 'player' => null]);
} catch (Throwable $error) {
    error_log('[NN Chess API][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The player service is temporarily unavailable.', 503);
}

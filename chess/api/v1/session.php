<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

/**
 * Restore a remembered chess player without rotating the validator token.
 *
 * The general auth helper rotates validators on restore, which is safe for a
 * single request stream but can race when two browser tabs restore the same
 * shared cookie at nearly the same time. One tab can rotate the token while
 * the other is still presenting the previous value, causing the second tab to
 * lose the remembered identity and create a new guest.
 *
 * Session bootstrap instead keeps the validated selector/validator stable and
 * only extends its expiry. Logout and explicit token issuance still revoke or
 * replace tokens normally.
 */
function chessSessionResolvePlayer(mysqli $database, array $config): ?array
{
    $current = chessCurrentPlayer($database);
    if ($current !== null) {
        if (empty($_SESSION['chess_remember_ready'])) {
            $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
            if ($userId > 0) {
                chessIssueRememberToken($database, $config, $userId);
            }
        }
        return $current;
    }

    $parts = chessRememberCookieParts($config);
    if ($parts === null) {
        return null;
    }

    $selector = (string) $parts['selector'];
    $statement = $database->prepare(
        'SELECT t.user_id, t.token_hash, u.status, u.session_version '
        . 'FROM chess_remember_tokens t '
        . 'INNER JOIN chess_users u ON u.id = t.user_id '
        . 'WHERE t.selector = ? AND t.expires_at > UTC_TIMESTAMP() LIMIT 1'
    );
    $statement->bind_param('s', $selector);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    $providedHash = hash('sha256', (string) $parts['validator'], true);
    if (!$row || $row['status'] !== 'active' || !hash_equals((string) $row['token_hash'], $providedHash)) {
        return null;
    }

    $userId = (int) $row['user_id'];
    $sessionVersion = (int) $row['session_version'];
    chessEstablishPlayerSession($userId, $sessionVersion);
    $_SESSION['chess_remember_ready'] = true;

    $expiresAt = time() + chessRememberLifetime($config);
    $expiresAtSql = gmdate('Y-m-d H:i:s', $expiresAt);
    $statement = $database->prepare(
        'UPDATE chess_remember_tokens '
        . 'SET last_used_at = UTC_TIMESTAMP(), expires_at = ? WHERE selector = ?'
    );
    $statement->bind_param('ss', $expiresAtSql, $selector);
    $statement->execute();
    $statement->close();

    $statement = $database->prepare(
        'UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP(), last_login_at = UTC_TIMESTAMP() WHERE id = ?'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $statement->close();

    chessSetRememberCookie($config, (string) $parts['value'], $expiresAt);
    return chessCurrentPlayer($database);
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
            chessApiSuccess([
                'authenticated' => true,
                'player' => $existing,
                'csrfToken' => chessApiCsrfToken(),
                'loginProviders' => $loginProviders,
                'androidAuth' => $androidAuth,
            ]);
        }

        $player = chessCreateGuestPlayer($chessDb, $config, $payload);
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

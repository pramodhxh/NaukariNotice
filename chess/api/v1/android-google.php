<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';
    require_once dirname(__DIR__, 2) . '/includes/oauth.php';
    require_once dirname(__DIR__, 2) . '/includes/google-id-token.php';

    chessApiRequireMethod('POST');
    chessApiRequireCsrf();

    if (!chessGoogleIdTokenConfigReady($config)) {
        chessApiError('google_mobile_unavailable', 'Google login for the Android app is not configured.', 503);
    }

    $payload = chessApiJsonBody();
    if (($payload['action'] ?? 'google_sign_in') !== 'google_sign_in') {
        chessApiError('unsupported_action', 'This Android login action is not supported.', 422);
    }

    $idToken = trim((string) ($payload['idToken'] ?? ''));
    $nonce = trim((string) ($payload['nonce'] ?? ''));

    // Restore the temporary player from the WebView session/remember cookie so
    // the verified Google identity inherits the same coins, rating and profile.
    chessResolvePlayer($chessDb, $config);

    $profile = chessGoogleVerifyIdToken($config, $idToken, $nonce);
    $player = chessOauthLinkPlayer($chessDb, $config, $profile);

    chessApiSuccess([
        'authenticated' => true,
        'player' => $player,
        'csrfToken' => chessApiRotateCsrfToken(),
    ]);
} catch (UnexpectedValueException $error) {
    error_log('[NN Chess Android Google][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('invalid_google_token', 'Google could not verify this sign-in. Please try again.', 401);
} catch (Throwable $error) {
    error_log('[NN Chess Android Google][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'Google login is temporarily unavailable.', 503);
}

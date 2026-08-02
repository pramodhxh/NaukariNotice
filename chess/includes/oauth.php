<?php
declare(strict_types=1);

const CHESS_OAUTH_STATE_TTL = 600;

function chessOauthAppUrl(array $config): string
{
    return rtrim((string) ($config['app_url'] ?? 'https://www.naukarinotice.in/chess'), '/');
}

function chessOauthRedirectUri(array $config, string $provider): string
{
    $key = $provider . '_redirect_uri';
    $configured = trim((string) ($config[$key] ?? ''));
    return $configured !== ''
        ? $configured
        : chessOauthAppUrl($config) . '/auth/' . $provider . '.php';
}

function chessOauthConfigReady(array $config, string $provider): bool
{
    if ($provider === 'google') {
        return chessOauthSecretReady($config['google_client_id'] ?? null)
            && chessOauthSecretReady($config['google_client_secret'] ?? null);
    }

    return chessOauthSecretReady($config['facebook_app_id'] ?? null)
        && chessOauthSecretReady($config['facebook_app_secret'] ?? null)
        && preg_match('/\Av\d+\.\d+\z/D', trim((string) ($config['facebook_graph_version'] ?? ''))) === 1;
}

function chessOauthSecretReady(mixed $value): bool
{
    $value = trim(is_string($value) ? $value : '');
    return $value !== '' && !str_contains($value, 'REPLACE_');
}

function chessOauthSafeSource(mixed $source): string
{
    $source = is_string($source) ? strtolower(trim($source)) : '';
    return in_array($source, ['facebook_page', 'lobby'], true) ? $source : 'lobby';
}

function chessOauthLobbyRedirect(array $config, string $result, string $provider = ''): never
{
    $query = ['login' => $result];
    if (in_array($provider, ['google', 'facebook'], true)) {
        $query['provider'] = $provider;
    }
    header('Cache-Control: no-store');
    header('Location: ' . chessOauthAppUrl($config) . '/?' . http_build_query($query), true, 303);
    exit;
}

function chessOauthOpenLobby(array $config, string $source = 'lobby'): never
{
    $query = $source === 'facebook_page' ? '?source=facebook_page' : '';
    header('Cache-Control: no-store');
    header('Location: ' . chessOauthAppUrl($config) . '/' . $query, true, 303);
    exit;
}

function chessOauthBegin(string $provider, mysqli $database, array $config): never
{
    if (!chessOauthConfigReady($config, $provider)) {
        chessOauthLobbyRedirect($config, 'unavailable', $provider);
    }

    // Restore an existing player before leaving the site. Facebook Page links
    // must not restart OAuth every time when this in-app browser already has a
    // valid permanent session/remember cookie.
    $source = chessOauthSafeSource($_GET['source'] ?? null);
    $existingPlayer = chessResolvePlayer($database, $config);
    if ($source === 'facebook_page'
        && $existingPlayer !== null
        && (string) ($existingPlayer['accountType'] ?? 'guest') !== 'guest') {
        chessOauthOpenLobby($config, $source);
    }

    $state = bin2hex(random_bytes(32));
    $attempt = [
        'state_hash' => hash('sha256', $state),
        'expires_at' => time() + CHESS_OAUTH_STATE_TTL,
        'source' => $source,
    ];

    if ($provider === 'google') {
        $verifier = chessOauthBase64Url(random_bytes(64));
        $attempt['pkce_verifier'] = $verifier;
        $params = [
            'client_id' => trim((string) $config['google_client_id']),
            'redirect_uri' => chessOauthRedirectUri($config, 'google'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => chessOauthBase64Url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
            'include_granted_scopes' => 'true',
            'prompt' => 'select_account',
        ];
        $_SESSION['chess_oauth_google'] = $attempt;
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params), true, 302);
        exit;
    }

    $version = trim((string) $config['facebook_graph_version']);
    $params = [
        'client_id' => trim((string) $config['facebook_app_id']),
        'redirect_uri' => chessOauthRedirectUri($config, 'facebook'),
        'response_type' => 'code',
        'scope' => 'public_profile,email',
        'state' => $state,
    ];
    $_SESSION['chess_oauth_facebook'] = $attempt;
    header('Location: https://www.facebook.com/' . rawurlencode($version) . '/dialog/oauth?' . http_build_query($params), true, 302);
    exit;
}

function chessOauthBase64Url(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function chessOauthConsumeAttempt(string $provider, array $config): array
{
    $key = 'chess_oauth_' . $provider;
    $attempt = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);

    $state = trim((string) ($_GET['state'] ?? ''));
    if (!is_array($attempt)
        || (int) ($attempt['expires_at'] ?? 0) < time()
        || $state === ''
        || !hash_equals((string) ($attempt['state_hash'] ?? ''), hash('sha256', $state))) {
        chessOauthLobbyRedirect($config, 'state_failed', $provider);
    }

    return $attempt;
}

function chessOauthHttpJson(string $url, string $method = 'GET', array $form = [], array $headers = []): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The OAuth HTTP client is unavailable.');
    }

    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Unable to initialize the OAuth request.');
    }

    $requestHeaders = array_merge(['Accept: application/json'], $headers);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => $requestHeaders,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form));
        curl_setopt($curl, CURLOPT_HTTPHEADER, array_merge($requestHeaders, [
            'Content-Type: application/x-www-form-urlencoded',
        ]));
    }

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $transportError = curl_error($curl);
    curl_close($curl);

    if (!is_string($body) || $body === '' || $transportError !== '' || $status < 200 || $status >= 300) {
        throw new RuntimeException('The OAuth provider request failed with status ' . $status . '.');
    }

    try {
        $decoded = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('The OAuth provider returned invalid JSON.', 0, $error);
    }
    if (!is_array($decoded)) {
        throw new RuntimeException('The OAuth provider returned an invalid response.');
    }

    return $decoded;
}

function chessOauthGoogleProfile(array $config, array $attempt, string $code): array
{
    $token = chessOauthHttpJson('https://oauth2.googleapis.com/token', 'POST', [
        'code' => $code,
        'client_id' => trim((string) $config['google_client_id']),
        'client_secret' => trim((string) $config['google_client_secret']),
        'redirect_uri' => chessOauthRedirectUri($config, 'google'),
        'grant_type' => 'authorization_code',
        'code_verifier' => (string) ($attempt['pkce_verifier'] ?? ''),
    ]);
    $accessToken = trim((string) ($token['access_token'] ?? ''));
    if ($accessToken === '') {
        throw new RuntimeException('Google did not return an access token.');
    }

    $profile = chessOauthHttpJson(
        'https://openidconnect.googleapis.com/v1/userinfo',
        'GET',
        [],
        ['Authorization: Bearer ' . $accessToken]
    );

    return [
        'providerUserId' => (string) ($profile['sub'] ?? ''),
        'name' => (string) ($profile['name'] ?? ''),
        'email' => (string) ($profile['email'] ?? ''),
        'emailVerified' => ($profile['email_verified'] ?? false) === true,
        'avatarUrl' => (string) ($profile['picture'] ?? ''),
    ];
}

function chessOauthFacebookProfile(array $config, string $code): array
{
    $version = trim((string) $config['facebook_graph_version']);
    $tokenUrl = 'https://graph.facebook.com/' . rawurlencode($version) . '/oauth/access_token';
    $token = chessOauthHttpJson($tokenUrl, 'POST', [
        'client_id' => trim((string) $config['facebook_app_id']),
        'client_secret' => trim((string) $config['facebook_app_secret']),
        'redirect_uri' => chessOauthRedirectUri($config, 'facebook'),
        'code' => $code,
    ]);
    $accessToken = trim((string) ($token['access_token'] ?? ''));
    if ($accessToken === '') {
        throw new RuntimeException('Facebook did not return an access token.');
    }

    $profileUrl = 'https://graph.facebook.com/' . rawurlencode($version) . '/me?'
        . http_build_query(['fields' => 'id,name,email,picture.width(512).height(512)']);
    $profile = chessOauthHttpJson($profileUrl, 'GET', [], ['Authorization: Bearer ' . $accessToken]);

    return [
        'providerUserId' => (string) ($profile['id'] ?? ''),
        'name' => (string) ($profile['name'] ?? ''),
        'email' => (string) ($profile['email'] ?? ''),
        'emailVerified' => false,
        'avatarUrl' => (string) ($profile['picture']['data']['url'] ?? ''),
    ];
}

function chessOauthCleanText(mixed $value, int $maximum): string
{
    $value = trim(preg_replace('/\s+/u', ' ', is_string($value) ? $value : '') ?? '');
    return function_exists('mb_substr') ? mb_substr($value, 0, $maximum) : substr($value, 0, $maximum);
}

function chessOauthCleanProfile(string $provider, array $profile): array
{
    $providerUserId = trim((string) ($profile['providerUserId'] ?? ''));
    if (!preg_match('/\A[A-Za-z0-9._:-]{1,255}\z/D', $providerUserId)) {
        throw new RuntimeException('The provider account ID is invalid.');
    }

    $email = strtolower(trim((string) ($profile['email'] ?? '')));
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $email = '';
    }
    $avatar = trim((string) ($profile['avatarUrl'] ?? ''));
    if ($avatar !== '' && (filter_var($avatar, FILTER_VALIDATE_URL) === false || !str_starts_with($avatar, 'https://'))) {
        $avatar = '';
    }

    return [
        'provider' => $provider,
        'providerUserId' => $providerUserId,
        'name' => chessOauthCleanText($profile['name'] ?? '', 80),
        'email' => chessOauthCleanText($email, 190),
        'emailVerified' => !empty($profile['emailVerified']),
        'avatarUrl' => chessOauthCleanText($avatar, 500),
    ];
}

function chessOauthEmailAvailable(mysqli $database, string $email, int $userId): bool
{
    if ($email === '') {
        return false;
    }
    $statement = $database->prepare('SELECT id FROM chess_users WHERE email = ? AND id <> ? LIMIT 1');
    $statement->bind_param('si', $email, $userId);
    $statement->execute();
    $used = $statement->get_result()->fetch_assoc() !== null;
    $statement->close();
    return !$used;
}

function chessOauthCreatePlayer(mysqli $database, array $config, array $profile): int
{
    $publicId = chessUuidV4();
    $displayName = $profile['name'] !== '' ? $profile['name'] : chessGuestDisplayName(null, $publicId);
    $provider = $profile['provider'];
    $openingBonus = max(0, (int) ($config['opening_bonus_coins'] ?? 1000));

    $statement = $database->prepare(
        'INSERT INTO chess_users (public_id, display_name, account_type, last_seen_at, last_login_at) '
        . 'VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $statement->bind_param('sss', $publicId, $displayName, $provider);
    $statement->execute();
    $userId = (int) $database->insert_id;
    $statement->close();

    $statement = $database->prepare(
        'INSERT INTO chess_coin_accounts (user_id, balance, lifetime_earned) VALUES (?, ?, ?)'
    );
    $statement->bind_param('iii', $userId, $openingBonus, $openingBonus);
    $statement->execute();
    $statement->close();

    if ($openingBonus > 0) {
        $type = 'opening_bonus';
        $reference = 'opening_bonus:' . $publicId;
        $notes = 'Opening bonus for a verified social player';
        $statement = $database->prepare(
            'INSERT INTO chess_coin_transactions '
            . '(user_id, transaction_type, amount, balance_after, reference_key, notes) '
            . 'VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->bind_param('isiiss', $userId, $type, $openingBonus, $openingBonus, $reference, $notes);
        $statement->execute();
        $statement->close();
    }

    return $userId;
}

function chessOauthLinkPlayer(mysqli $database, array $config, array $rawProfile): array
{
    $profile = chessOauthCleanProfile((string) $rawProfile['provider'], $rawProfile);
    $provider = $profile['provider'];
    $providerUserId = $profile['providerUserId'];

    $database->begin_transaction();
    try {
        $statement = $database->prepare(
            "SELECT i.user_id FROM chess_auth_identities i "
            . "INNER JOIN chess_users u ON u.id = i.user_id "
            . "WHERE i.provider = ? AND i.provider_user_id = ? AND u.status = 'active' LIMIT 1 FOR UPDATE"
        );
        $statement->bind_param('ss', $provider, $providerUserId);
        $statement->execute();
        $identity = $statement->get_result()->fetch_assoc();
        $statement->close();

        if ($identity !== null) {
            $userId = (int) $identity['user_id'];
        } else {
            $sessionUserId = filter_var($_SESSION['chess_user_id'] ?? null, FILTER_VALIDATE_INT);
            $userId = ($sessionUserId !== false && $sessionUserId !== null) ? (int) $sessionUserId : 0;
            if ($userId > 0) {
                $statement = $database->prepare("SELECT id FROM chess_users WHERE id = ? AND status = 'active' LIMIT 1 FOR UPDATE");
                $statement->bind_param('i', $userId);
                $statement->execute();
                $exists = $statement->get_result()->fetch_assoc() !== null;
                $statement->close();
                if (!$exists) {
                    $userId = 0;
                }
            }
            if ($userId === 0) {
                $userId = chessOauthCreatePlayer($database, $config, $profile);
            }

            $statement = $database->prepare(
                "INSERT INTO chess_auth_identities "
                . "(user_id, provider, provider_user_id, provider_email, provider_email_verified, "
                . "provider_name, provider_avatar_url, last_login_at) "
                . "VALUES (?, ?, ?, NULLIF(?, ''), ?, NULLIF(?, ''), NULLIF(?, ''), UTC_TIMESTAMP())"
            );
            $verified = $profile['emailVerified'] ? 1 : 0;
            $statement->bind_param(
                'isssiss',
                $userId,
                $provider,
                $providerUserId,
                $profile['email'],
                $verified,
                $profile['name'],
                $profile['avatarUrl']
            );
            $statement->execute();
            $statement->close();
        }

        $statement = $database->prepare(
            'SELECT display_name, email, avatar_url, display_name_customized_at, avatar_customized_at '
            . 'FROM chess_users WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->bind_param('i', $userId);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        $statement->close();
        if ($user === null) {
            throw new RuntimeException('The linked player account no longer exists.');
        }

        $name = (string) $user['display_name'];
        if ($user['display_name_customized_at'] === null && $profile['name'] !== '') {
            $name = $profile['name'];
        }
        $email = (string) ($user['email'] ?? '');
        if ($email === '' && chessOauthEmailAvailable($database, $profile['email'], $userId)) {
            $email = $profile['email'];
        }
        $avatar = (string) ($user['avatar_url'] ?? '');
        if ($user['avatar_customized_at'] === null && $profile['avatarUrl'] !== '') {
            $avatar = $profile['avatarUrl'];
        }
        $verifiedAt = ($profile['emailVerified'] && $email !== '') ? gmdate('Y-m-d H:i:s') : null;

        $statement = $database->prepare(
            "UPDATE chess_users SET display_name = ?, email = NULLIF(?, ''), avatar_url = NULLIF(?, ''), "
            . "email_verified_at = COALESCE(email_verified_at, ?), account_type = ?, "
            . "last_seen_at = UTC_TIMESTAMP(), last_login_at = UTC_TIMESTAMP() WHERE id = ?"
        );
        $statement->bind_param('sssssi', $name, $email, $avatar, $verifiedAt, $provider, $userId);
        $statement->execute();
        $statement->close();

        $verified = $profile['emailVerified'] ? 1 : 0;
        $statement = $database->prepare(
            "UPDATE chess_auth_identities SET provider_email = NULLIF(?, ''), "
            . "provider_email_verified = ?, provider_name = NULLIF(?, ''), "
            . "provider_avatar_url = NULLIF(?, ''), last_login_at = UTC_TIMESTAMP() "
            . "WHERE provider = ? AND provider_user_id = ?"
        );
        $statement->bind_param(
            'sissss',
            $profile['email'],
            $verified,
            $profile['name'],
            $profile['avatarUrl'],
            $provider,
            $providerUserId
        );
        $statement->execute();
        $statement->close();

        $statement = $database->prepare('SELECT session_version FROM chess_users WHERE id = ? LIMIT 1');
        $statement->bind_param('i', $userId);
        $statement->execute();
        $sessionVersion = (int) ($statement->get_result()->fetch_assoc()['session_version'] ?? 1);
        $statement->close();

        $database->commit();
    } catch (Throwable $error) {
        $database->rollback();
        throw $error;
    }

    chessEstablishPlayerSession($userId, $sessionVersion);
    chessIssueRememberToken($database, $config, $userId);
    $_SESSION['chess_remember_ready'] = true;

    $player = chessCurrentPlayer($database);
    if ($player === null) {
        throw new RuntimeException('The social player could not be loaded.');
    }
    return $player;
}

function chessOauthComplete(string $provider, mysqli $database, array $config): never
{
    if (!chessOauthConfigReady($config, $provider)) {
        chessOauthLobbyRedirect($config, 'unavailable', $provider);
    }
    if (isset($_GET['error'])) {
        unset($_SESSION['chess_oauth_' . $provider]);
        chessOauthLobbyRedirect($config, 'cancelled', $provider);
    }

    $attempt = chessOauthConsumeAttempt($provider, $config);
    $code = trim((string) ($_GET['code'] ?? ''));
    if ($code === '' || strlen($code) > 4096) {
        chessOauthLobbyRedirect($config, 'failed', $provider);
    }

    try {
        $providerProfile = $provider === 'google'
            ? chessOauthGoogleProfile($config, $attempt, $code)
            : chessOauthFacebookProfile($config, $code);
        $providerProfile['provider'] = $provider;
        chessOauthLinkPlayer($database, $config, $providerProfile);
        chessOauthLobbyRedirect($config, 'success', $provider);
    } catch (Throwable $error) {
        error_log('[NN Chess OAuth][' . $provider . '][' . chessApiRequestId() . '] ' . $error->getMessage());
        chessOauthLobbyRedirect($config, 'failed', $provider);
    }
}

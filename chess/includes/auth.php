<?php
declare(strict_types=1);

function chessUuidV4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);

    return substr($hex, 0, 8) . '-'
        . substr($hex, 8, 4) . '-'
        . substr($hex, 12, 4) . '-'
        . substr($hex, 16, 4) . '-'
        . substr($hex, 20, 12);
}

function chessGuestDisplayName(mixed $requestedName, string $publicId): string
{
    $name = is_string($requestedName) ? trim(preg_replace('/\s+/u', ' ', $requestedName) ?? '') : '';
    if ($name !== '') {
        $length = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
        if ($length < 3 || $length > 32 || !preg_match('/^[\p{L}\p{N} ._-]+$/u', $name)) {
            chessApiError('invalid_display_name', 'Display name must be 3–32 letters, numbers, spaces, dots, underscores or hyphens.', 422);
        }

        return $name;
    }

    return 'Guest ' . strtoupper(substr(str_replace('-', '', $publicId), -6));
}

function chessRememberCookieName(array $config): string
{
    $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($config['remember_cookie_name'] ?? 'nn_chess_remember'));
    return $name !== '' ? $name : 'nn_chess_remember';
}

function chessRememberLifetime(array $config, string $accountType = ''): int
{
    $isGuest = strtolower(trim($accountType)) === 'guest';
    $configKey = $isGuest ? 'guest_remember_days' : 'remember_days';
    $fallbackDays = $isGuest ? 730 : 90;
    $days = (int) ($config[$configKey] ?? $fallbackDays);
    if ($days < 1) {
        $days = $fallbackDays;
    }

    return max(1, min(730, $days)) * 86400;
}

function chessRememberCookieParts(array $config): ?array
{
    $value = (string) ($_COOKIE[chessRememberCookieName($config)] ?? '');
    if (!preg_match('/\A([a-f0-9]{32})\.([a-f0-9]{64})\z/D', $value, $matches)) {
        return null;
    }

    return ['selector' => $matches[1], 'validator' => $matches[2], 'value' => $value];
}

function chessSetRememberCookie(array $config, string $value, int $expiresAt): void
{
    $name = chessRememberCookieName($config);
    setcookie($name, $value, [
        'expires' => $expiresAt,
        'path' => '/chess/',
        'secure' => chessApiIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[$name] = $value;
}

function chessClearRememberCookie(array $config): void
{
    $name = chessRememberCookieName($config);
    setcookie($name, '', [
        'expires' => time() - 42000,
        'path' => '/chess/',
        'secure' => chessApiIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[$name]);
}

function chessEstablishPlayerSession(int $userId, int $sessionVersion): void
{
    session_regenerate_id(true);
    $_SESSION['chess_user_id'] = $userId;
    $_SESSION['chess_session_version'] = $sessionVersion;
    $_SESSION['authenticated_at'] = time();
    chessApiRotateCsrfToken();
}

function chessCurrentPlayer(mysqli $database): ?array
{
    $userId = filter_var($_SESSION['chess_user_id'] ?? null, FILTER_VALIDATE_INT);
    $sessionVersion = filter_var($_SESSION['chess_session_version'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null || $sessionVersion === false || $sessionVersion === null) {
        return null;
    }

    $statement = $database->prepare(
        'SELECT u.id, u.public_id, u.display_name, u.account_type, u.rating, u.games_played, '
        . 'u.games_won, u.games_drawn, u.games_lost, u.gender, u.birth_date, u.profile_status, '
        . 'u.status, u.session_version, u.avatar_url, u.player_title, COALESCE(a.balance, 0) AS coin_balance '
        . 'FROM chess_users u '
        . 'LEFT JOIN chess_coin_accounts a ON a.user_id = u.id '
        . 'WHERE u.id = ? LIMIT 1'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $player = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$player || $player['status'] !== 'active' || (int) $player['session_version'] !== (int) $sessionVersion) {
        unset(
            $_SESSION['chess_user_id'],
            $_SESSION['chess_session_version'],
            $_SESSION['chess_remember_ready']
        );
        return null;
    }

    return [
        'id' => (string) $player['public_id'],
        'displayName' => (string) $player['display_name'],
        'accountType' => (string) $player['account_type'],
        'avatarUrl' => (string) ($player['avatar_url'] ?? ''),
        'title' => (string) ($player['player_title'] ?? 'Rookie'),
        'rating' => (int) $player['rating'],
        'gamesPlayed' => (int) $player['games_played'],
        'gamesWon' => (int) $player['games_won'],
        'gamesDrawn' => (int) $player['games_drawn'],
        'gamesLost' => (int) $player['games_lost'],
        'gender' => (string) ($player['gender'] ?? ''),
        'birthDate' => (string) ($player['birth_date'] ?? ''),
        'profileStatus' => (string) ($player['profile_status'] ?? ''),
        'coinBalance' => (int) $player['coin_balance'],
    ];
}

function chessDeleteRememberSelector(mysqli $database, string $selector): void
{
    $statement = $database->prepare('DELETE FROM chess_remember_tokens WHERE selector = ?');
    $statement->bind_param('s', $selector);
    $statement->execute();
    $statement->close();
}

function chessReadRememberedToken(mysqli $database, array $config): ?array
{
    $parts = chessRememberCookieParts($config);
    if ($parts === null) {
        if (isset($_COOKIE[chessRememberCookieName($config)])) {
            chessClearRememberCookie($config);
        }
        return null;
    }

    $selector = $parts['selector'];
    $statement = $database->prepare(
        'SELECT t.user_id, t.token_hash, u.status, u.session_version, u.account_type '
        . 'FROM chess_remember_tokens t '
        . 'INNER JOIN chess_users u ON u.id = t.user_id '
        . 'WHERE t.selector = ? AND t.expires_at > UTC_TIMESTAMP() LIMIT 1'
    );
    $statement->bind_param('s', $selector);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    $providedHash = hash('sha256', $parts['validator'], true);
    if (!$row || $row['status'] !== 'active' || !hash_equals((string) $row['token_hash'], $providedHash)) {
        chessDeleteRememberSelector($database, $selector);
        chessClearRememberCookie($config);
        return null;
    }

    return [
        'parts' => $parts,
        'userId' => (int) $row['user_id'],
        'tokenHash' => $providedHash,
        'sessionVersion' => (int) $row['session_version'],
        'accountType' => (string) ($row['account_type'] ?? ''),
    ];
}

function chessTouchRememberedToken(mysqli $database, array $config, array $token): bool
{
    $expiresAt = time() + chessRememberLifetime($config, (string) ($token['accountType'] ?? ''));
    $expiresAtSql = gmdate('Y-m-d H:i:s', $expiresAt);
    $selector = (string) ($token['parts']['selector'] ?? '');
    $userId = (int) ($token['userId'] ?? 0);
    $tokenHash = (string) ($token['tokenHash'] ?? '');

    $statement = $database->prepare(
        'UPDATE chess_remember_tokens '
        . 'SET last_used_at = UTC_TIMESTAMP(), expires_at = ? '
        . 'WHERE selector = ? AND user_id = ? AND token_hash = ?'
    );
    $statement->bind_param('ssis', $expiresAtSql, $selector, $userId, $tokenHash);
    $statement->execute();
    $updated = $statement->affected_rows > 0;
    $statement->close();

    if (!$updated) {
        $statement = $database->prepare(
            'SELECT 1 FROM chess_remember_tokens '
            . 'WHERE selector = ? AND user_id = ? AND token_hash = ? AND expires_at > UTC_TIMESTAMP() LIMIT 1'
        );
        $statement->bind_param('sis', $selector, $userId, $tokenHash);
        $statement->execute();
        $updated = $statement->get_result()->num_rows > 0;
        $statement->close();
    }

    if ($updated) {
        chessSetRememberCookie($config, (string) $token['parts']['value'], $expiresAt);
    }

    return $updated;
}

function chessIssueRememberToken(mysqli $database, array $config, int $userId): void
{
    $existing = chessRememberCookieParts($config);
    if ($existing !== null) {
        chessDeleteRememberSelector($database, $existing['selector']);
    }

    $database->query('DELETE FROM chess_remember_tokens WHERE expires_at <= UTC_TIMESTAMP()');

    $accountType = 'email';
    $typeStatement = $database->prepare('SELECT account_type FROM chess_users WHERE id = ? LIMIT 1');
    $typeStatement->bind_param('i', $userId);
    $typeStatement->execute();
    $typeRow = $typeStatement->get_result()->fetch_assoc();
    $typeStatement->close();
    if ($typeRow && isset($typeRow['account_type'])) {
        $accountType = (string) $typeRow['account_type'];
    }

    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $validator, true);
    $expiresAt = time() + chessRememberLifetime($config, $accountType);
    $expiresAtSql = gmdate('Y-m-d H:i:s', $expiresAt);

    $statement = $database->prepare(
        'INSERT INTO chess_remember_tokens (selector, user_id, token_hash, expires_at) '
        . 'VALUES (?, ?, ?, ?)'
    );
    $statement->bind_param('siss', $selector, $userId, $tokenHash, $expiresAtSql);
    $statement->execute();
    $statement->close();

    chessSetRememberCookie($config, $selector . '.' . $validator, $expiresAt);
    $_SESSION['chess_remember_ready'] = true;
}

function chessRestoreRememberedPlayer(mysqli $database, array $config): ?array
{
    $token = chessReadRememberedToken($database, $config);
    if ($token === null || !chessTouchRememberedToken($database, $config, $token)) {
        return null;
    }

    chessEstablishPlayerSession((int) $token['userId'], (int) $token['sessionVersion']);
    $_SESSION['chess_remember_ready'] = true;

    $statement = $database->prepare(
        'UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP(), last_login_at = UTC_TIMESTAMP() WHERE id = ?'
    );
    $userId = (int) $token['userId'];
    $statement->bind_param('i', $userId);
    $statement->execute();
    $statement->close();

    return chessCurrentPlayer($database);
}
function chessResolvePlayer(mysqli $database, array $config): ?array
{
    $player = chessCurrentPlayer($database);
    if ($player === null) {
        return chessRestoreRememberedPlayer($database, $config);
    }

    if (empty($_SESSION['chess_remember_ready'])) {
        $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
        if ($userId > 0) {
            $token = chessReadRememberedToken($database, $config);
            if ($token !== null && (int) $token['userId'] === $userId) {
                if (chessTouchRememberedToken($database, $config, $token)) {
                    $_SESSION['chess_remember_ready'] = true;
                }
            } else {
                chessIssueRememberToken($database, $config, $userId);
            }
        }
    }

    return $player;
}

function chessLimitGuestCreation(mysqli $database, array $config): void
{
    $appKey = trim((string) ($config['app_key'] ?? ''));
    if (strlen($appKey) < 32) {
        throw new RuntimeException('Chess app_key must contain at least 32 characters.');
    }

    $limit = max(1, min(100, (int) ($config['guest_creations_per_day'] ?? 5)));
    $clientAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $keyHash = hash_hmac('sha256', 'guest_create|' . $clientAddress, $appKey, true);
    $scope = 'guest_create';
    $windowStart = gmdate('Y-m-d 00:00:00');

    $statement = $database->prepare(
        'INSERT INTO chess_api_rate_limits '
        . '(rate_scope, key_hash, window_start, request_count, updated_at) '
        . 'VALUES (?, ?, ?, 1, UTC_TIMESTAMP()) '
        . 'ON DUPLICATE KEY UPDATE request_count = request_count + 1, updated_at = UTC_TIMESTAMP()'
    );
    $statement->bind_param('sss', $scope, $keyHash, $windowStart);
    $statement->execute();
    $statement->close();

    $statement = $database->prepare(
        'SELECT request_count FROM chess_api_rate_limits '
        . 'WHERE rate_scope = ? AND key_hash = ? AND window_start = ? LIMIT 1'
    );
    $statement->bind_param('sss', $scope, $keyHash, $windowStart);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    if ((int) ($row['request_count'] ?? 0) > $limit) {
        chessApiError('guest_limit_reached', 'Guest account limit reached. Sign in to continue.', 429);
    }
}

function chessCreateGuestPlayer(mysqli $database, array $config, array $payload): array
{
    $existing = chessResolvePlayer($database, $config);
    if ($existing !== null) {
        return $existing;
    }

    $lastAttempt = (int) ($_SESSION['guest_create_attempt_at'] ?? 0);
    if ($lastAttempt > 0 && time() - $lastAttempt < 3) {
        chessApiError('rate_limited', 'Please wait a moment before trying again.', 429);
    }
    $_SESSION['guest_create_attempt_at'] = time();

    chessLimitGuestCreation($database, $config);

    $openingBonus = max(0, (int) ($config['opening_bonus_coins'] ?? 1000));
    $publicId = chessUuidV4();
    $displayName = chessGuestDisplayName($payload['displayName'] ?? null, $publicId);
    $referenceKey = 'opening_bonus:' . $publicId;

    $database->begin_transaction();
    try {
        $accountType = 'guest';
        $statement = $database->prepare(
            'INSERT INTO chess_users '
            . '(public_id, display_name, account_type, last_seen_at, last_login_at) '
            . 'VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );
        $statement->bind_param('sss', $publicId, $displayName, $accountType);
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
            $transactionType = 'opening_bonus';
            $notes = 'Opening bonus for a new guest player';
            $statement = $database->prepare(
                'INSERT INTO chess_coin_transactions '
                . '(user_id, transaction_type, amount, balance_after, reference_key, notes) '
                . 'VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->bind_param(
                'isiiss',
                $userId,
                $transactionType,
                $openingBonus,
                $openingBonus,
                $referenceKey,
                $notes
            );
            $statement->execute();
            $statement->close();
        }

        chessIssueRememberToken($database, $config, $userId);
        $database->commit();
    } catch (Throwable $error) {
        $database->rollback();
        throw $error;
    }

    chessEstablishPlayerSession($userId, 1);
    $_SESSION['chess_remember_ready'] = true;

    $player = chessCurrentPlayer($database);
    if ($player === null) {
        throw new RuntimeException('The guest player could not be loaded after creation.');
    }

    return $player;
}

function chessLogoutPlayer(mysqli $database, array $config): void
{
    $parts = chessRememberCookieParts($config);
    if ($parts !== null) {
        chessDeleteRememberSelector($database, $parts['selector']);
    }
    chessClearRememberCookie($config);

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

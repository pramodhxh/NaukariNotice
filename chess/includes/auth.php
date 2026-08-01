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

function chessCurrentPlayer(mysqli $database): ?array
{
    $userId = filter_var($_SESSION['chess_user_id'] ?? null, FILTER_VALIDATE_INT);
    $sessionVersion = filter_var($_SESSION['chess_session_version'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null || $sessionVersion === false || $sessionVersion === null) {
        return null;
    }

    $statement = $database->prepare(
        'SELECT u.id, u.public_id, u.display_name, u.account_type, u.rating, u.games_played, '
        . 'u.status, u.session_version, COALESCE(a.balance, 0) AS coin_balance '
        . 'FROM chess_users u '
        . 'LEFT JOIN chess_coin_accounts a ON a.user_id = u.id '
        . 'WHERE u.id = ? LIMIT 1'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $player = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$player || $player['status'] !== 'active' || (int) $player['session_version'] !== (int) $sessionVersion) {
        unset($_SESSION['chess_user_id'], $_SESSION['chess_session_version']);
        return null;
    }

    return [
        'id' => (string) $player['public_id'],
        'displayName' => (string) $player['display_name'],
        'accountType' => (string) $player['account_type'],
        'rating' => (int) $player['rating'],
        'gamesPlayed' => (int) $player['games_played'],
        'coinBalance' => (int) $player['coin_balance'],
    ];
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
    $existing = chessCurrentPlayer($database);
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

        $database->commit();
    } catch (Throwable $error) {
        $database->rollback();
        throw $error;
    }

    session_regenerate_id(true);
    $_SESSION['chess_user_id'] = $userId;
    $_SESSION['chess_session_version'] = 1;
    $_SESSION['authenticated_at'] = time();
    chessApiRotateCsrfToken();

    $player = chessCurrentPlayer($database);
    if ($player === null) {
        throw new RuntimeException('The guest player could not be loaded after creation.');
    }

    return $player;
}

function chessLogoutPlayer(): void
{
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

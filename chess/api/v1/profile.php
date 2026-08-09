<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';
require_once dirname(__DIR__, 2) . '/includes/game-presence.php';

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    $method = chessApiRequireMethod('GET', 'PATCH');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($player === null || $userId < 1) {
        chessApiError('authentication_required', 'Open a chess player session to view your profile.', 401);
    }

    if ($method === 'GET') {
        $player['activeMatch'] = chessGamePresenceActiveMatch($chessDb, $userId);
        chessApiSuccess(['player' => $player, 'csrfToken' => chessApiCsrfToken()]);
    }

    chessApiRequireCsrf();

    $payload = chessApiJsonBody();
    $displayName = trim(preg_replace('/\s+/u', ' ', (string) ($payload['displayName'] ?? '')) ?? '');
    $nameLength = function_exists('mb_strlen') ? mb_strlen($displayName) : strlen($displayName);
    if ($nameLength < 3 || $nameLength > 32 || !preg_match('/^[\p{L}\p{N} ._-]+$/u', $displayName)) {
        chessApiError('invalid_display_name', 'Name must contain 3–32 letters, numbers, spaces, dots, underscores or hyphens.', 422);
    }

    $gender = strtolower(trim((string) ($payload['gender'] ?? '')));
    $allowedGenders = ['', 'male', 'female', 'other', 'prefer_not_to_say'];
    if (!in_array($gender, $allowedGenders, true)) {
        chessApiError('invalid_gender', 'Please choose a valid gender option.', 422);
    }

    $birthDate = trim((string) ($payload['birthDate'] ?? ''));
    if ($birthDate !== '') {
        $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, new DateTimeZone('UTC'));
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        if (!$birth || $birth->format('Y-m-d') !== $birthDate || $birth > $today || $birth < $today->modify('-120 years')) {
            chessApiError('invalid_birth_date', 'Please enter a valid birthday.', 422);
        }
    }

    $profileStatus = trim(preg_replace('/\s+/u', ' ', (string) ($payload['profileStatus'] ?? '')) ?? '');
    $statusLength = function_exists('mb_strlen') ? mb_strlen($profileStatus) : strlen($profileStatus);
    if ($statusLength > 160 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $profileStatus)) {
        chessApiError('invalid_profile_status', 'Status can contain up to 160 characters.', 422);
    }

    $avatarChoice = trim((string) ($payload['avatarChoice'] ?? ''));
    $avatarUrl = null;
    $avatarCustomized = false;
    if ($avatarChoice !== '') {
        if (preg_match('/\Aroyal-(0[0-9])\z/', $avatarChoice, $match)) {
            $avatarUrl = 'assets/avatars/royal-' . $match[1] . '.svg';
            $avatarCustomized = true;
        } elseif ($avatarChoice === 'provider') {
            $identity = $chessDb->prepare(
                'SELECT provider_avatar_url FROM chess_auth_identities '
                . 'WHERE user_id = ? AND provider_avatar_url IS NOT NULL AND provider_avatar_url <> \'\' '
                . 'ORDER BY last_login_at DESC, id DESC LIMIT 1'
            );
            $identity->bind_param('i', $userId);
            $identity->execute();
            $identityRow = $identity->get_result()->fetch_assoc();
            $identity->close();
            $avatarUrl = trim((string) ($identityRow['provider_avatar_url'] ?? ''));
            if ($avatarUrl === '') {
                chessApiError('provider_avatar_unavailable', 'No Facebook or Google profile picture is available.', 422);
            }
        } else {
            chessApiError('invalid_avatar', 'Please select a valid profile avatar.', 422);
        }
    }

    $statement = $chessDb->prepare(
        'UPDATE chess_users SET display_name = ?, gender = NULLIF(?, \'\'), '
        . 'birth_date = NULLIF(?, \'\'), profile_status = NULLIF(?, \'\'), '
        . 'display_name_customized_at = UTC_TIMESTAMP() WHERE id = ?'
    );
    $statement->bind_param('ssssi', $displayName, $gender, $birthDate, $profileStatus, $userId);
    $statement->execute();
    $statement->close();

    if ($avatarUrl !== null) {
        $statement = $chessDb->prepare(
            $avatarCustomized
                ? 'UPDATE chess_users SET avatar_url = ?, avatar_customized_at = UTC_TIMESTAMP() WHERE id = ?'
                : 'UPDATE chess_users SET avatar_url = ?, avatar_customized_at = NULL WHERE id = ?'
        );
        $statement->bind_param('si', $avatarUrl, $userId);
        $statement->execute();
        $statement->close();

        $previousAvatarPath = (string) parse_url((string) ($player['avatarUrl'] ?? ''), PHP_URL_PATH);
        if (str_starts_with($previousAvatarPath, 'uploads/avatars/')) {
            $previousFile = basename($previousAvatarPath);
            if (preg_match('/\A[a-f0-9-]{36}\.webp\z/i', $previousFile)) {
                $previousAbsolutePath = dirname(__DIR__, 2) . '/uploads/avatars/' . $previousFile;
                if (is_file($previousAbsolutePath)) {
                    @unlink($previousAbsolutePath);
                }
            }
        }
    }

    $updated = chessCurrentPlayer($chessDb);
    $updated['activeMatch'] = chessGamePresenceActiveMatch($chessDb, $userId);
    chessApiSuccess(['player' => $updated, 'csrfToken' => chessApiCsrfToken()]);
} catch (Throwable $error) {
    error_log('[NN Chess Profile][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'The profile service is temporarily unavailable.', 503);
}
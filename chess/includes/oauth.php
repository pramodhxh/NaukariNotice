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

function chessOauthRepointUserColumn(
    mysqli $database,
    string $table,
    string $column,
    int $sourceUserId,
    int $targetUserId
): void {
    $allowed = [
        'chess_games' => ['white_user_id', 'black_user_id'],
        'chess_moves' => ['player_id'],
        'chess_rooms' => ['created_by'],
        'chess_game_invites' => ['sender_id', 'recipient_id'],
        'chess_room_join_requests' => ['owner_id', 'joiner_id'],
        'chess_table_invites' => ['sender_id', 'recipient_id'],
        'chess_public_chat_messages' => ['user_id'],
        'chess_game_coin_escrows' => ['winner_user_id'],
        'chess_coin_transactions' => ['user_id'],
    ];
    if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true)) {
        throw new InvalidArgumentException('Invalid account merge reference.');
    }

    $statement = $database->prepare(
        'UPDATE `' . $table . '` SET `' . $column . '` = ? WHERE `' . $column . '` = ?'
    );
    $statement->bind_param('ii', $targetUserId, $sourceUserId);
    $statement->execute();
    $statement->close();
}

function chessOauthMergeFriendships(
    mysqli $database,
    int $sourceUserId,
    int $targetUserId
): void {
    $statement = $database->prepare(
        'SELECT id, requester_id, addressee_id FROM chess_friendships '
        . 'WHERE requester_id = ? OR addressee_id = ? ORDER BY id FOR UPDATE'
    );
    $statement->bind_param('ii', $sourceUserId, $sourceUserId);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();

    foreach ($rows as $row) {
        $friendshipId = (int) $row['id'];
        $requesterId = (int) $row['requester_id'] === $sourceUserId
            ? $targetUserId
            : (int) $row['requester_id'];
        $addresseeId = (int) $row['addressee_id'] === $sourceUserId
            ? $targetUserId
            : (int) $row['addressee_id'];

        if ($requesterId === $addresseeId) {
            $delete = $database->prepare('DELETE FROM chess_friendships WHERE id = ?');
            $delete->bind_param('i', $friendshipId);
            $delete->execute();
            $delete->close();
            continue;
        }

        $existing = $database->prepare(
            'SELECT id FROM chess_friendships '
            . 'WHERE requester_id = ? AND addressee_id = ? AND id <> ? LIMIT 1 FOR UPDATE'
        );
        $existing->bind_param('iii', $requesterId, $addresseeId, $friendshipId);
        $existing->execute();
        $duplicate = $existing->get_result()->fetch_assoc();
        $existing->close();

        if ($duplicate !== null) {
            $delete = $database->prepare('DELETE FROM chess_friendships WHERE id = ?');
            $delete->bind_param('i', $friendshipId);
            $delete->execute();
            $delete->close();
            continue;
        }

        $update = $database->prepare(
            'UPDATE chess_friendships SET requester_id = ?, addressee_id = ? WHERE id = ?'
        );
        $update->bind_param('iii', $requesterId, $addresseeId, $friendshipId);
        $update->execute();
        $update->close();
    }
}

function chessOauthMergeGuestIntoPlayer(
    mysqli $database,
    int $sourceUserId,
    int $targetUserId,
    string $provider
): void {
    if ($sourceUserId < 1 || $targetUserId < 1 || $sourceUserId === $targetUserId) {
        return;
    }

    $low = min($sourceUserId, $targetUserId);
    $high = max($sourceUserId, $targetUserId);
    $usersStatement = $database->prepare(
        'SELECT id, status, account_type, rating, games_played, games_won, games_drawn, games_lost '
        . 'FROM chess_users WHERE id IN (?, ?) ORDER BY id FOR UPDATE'
    );
    $usersStatement->bind_param('ii', $low, $high);
    $usersStatement->execute();
    $usersResult = $usersStatement->get_result();
    $users = [];
    while ($row = $usersResult->fetch_assoc()) {
        $users[(int) $row['id']] = $row;
    }
    $usersStatement->close();

    $source = $users[$sourceUserId] ?? null;
    $target = $users[$targetUserId] ?? null;
    if ($source === null || $target === null || (string) $target['status'] !== 'active') {
        throw new RuntimeException('The social account is not available for linking.');
    }

    $existingMerge = $database->prepare(
        'SELECT target_user_id FROM chess_account_merges WHERE source_user_id = ? LIMIT 1 FOR UPDATE'
    );
    $existingMerge->bind_param('i', $sourceUserId);
    $existingMerge->execute();
    $mergeRow = $existingMerge->get_result()->fetch_assoc();
    $existingMerge->close();
    if ($mergeRow !== null) {
        if ((int) $mergeRow['target_user_id'] !== $targetUserId) {
            throw new RuntimeException('This guest account was already linked to a different player.');
        }
        return;
    }

    if ((string) $source['status'] !== 'active' || (string) $source['account_type'] !== 'guest') {
        throw new RuntimeException('Only an active guest profile can be merged during social login.');
    }

    $activeGame = $database->prepare(
        "SELECT id FROM chess_games WHERE status IN ('waiting','active') "
        . 'AND (white_user_id IN (?, ?) OR black_user_id IN (?, ?)) LIMIT 1 FOR UPDATE'
    );
    $activeGame->bind_param(
        'iiii',
        $sourceUserId,
        $targetUserId,
        $sourceUserId,
        $targetUserId
    );
    $activeGame->execute();
    $activeGameRow = $activeGame->get_result()->fetch_assoc();
    $activeGame->close();
    if ($activeGameRow !== null) {
        throw new RuntimeException('Finish the active chess match before linking this account.');
    }

    $countdown = $database->prepare(
        "SELECT id FROM chess_room_join_requests WHERE status = 'countdown' "
        . 'AND (owner_id IN (?, ?) OR joiner_id IN (?, ?)) LIMIT 1 FOR UPDATE'
    );
    $countdown->bind_param(
        'iiii',
        $sourceUserId,
        $targetUserId,
        $sourceUserId,
        $targetUserId
    );
    $countdown->execute();
    $countdownRow = $countdown->get_result()->fetch_assoc();
    $countdown->close();
    if ($countdownRow !== null) {
        throw new RuntimeException('Finish the Quick Play countdown before linking this account.');
    }

    // If both accounts already appear in one game, changing one side would
    // make the history look like a player played both colours. Abort safely.
    $overlap = $database->prepare(
        'SELECT id FROM chess_games '
        . 'WHERE (white_user_id = ? OR black_user_id = ?) '
        . 'AND (white_user_id = ? OR black_user_id = ?) LIMIT 1 FOR UPDATE'
    );
    $overlap->bind_param(
        'iiii',
        $sourceUserId,
        $sourceUserId,
        $targetUserId,
        $targetUserId
    );
    $overlap->execute();
    $overlapRow = $overlap->get_result()->fetch_assoc();
    $overlap->close();
    if ($overlapRow !== null) {
        throw new RuntimeException('These accounts already share a match history and cannot be merged automatically.');
    }

    $sourceBalance = 0;
    $sourceLifetimeEarned = 0;
    $targetBalance = 0;
    $targetLifetimeEarned = 0;
    $wallet = $database->prepare(
        'SELECT user_id, balance, lifetime_earned FROM chess_coin_accounts '
        . 'WHERE user_id IN (?, ?) ORDER BY user_id FOR UPDATE'
    );
    $wallet->bind_param('ii', $low, $high);
    $wallet->execute();
    $walletResult = $wallet->get_result();
    while ($row = $walletResult->fetch_assoc()) {
        if ((int) $row['user_id'] === $sourceUserId) {
            $sourceBalance = (int) $row['balance'];
            $sourceLifetimeEarned = (int) $row['lifetime_earned'];
        } else {
            $targetBalance = (int) $row['balance'];
            $targetLifetimeEarned = (int) $row['lifetime_earned'];
        }
    }
    $wallet->close();

    $hasTargetWallet = $targetBalance > 0 || $targetLifetimeEarned > 0;
    if (!$hasTargetWallet) {
        $targetWalletCheck = $database->prepare(
            'SELECT user_id FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE'
        );
        $targetWalletCheck->bind_param('i', $targetUserId);
        $targetWalletCheck->execute();
        $hasTargetWallet = $targetWalletCheck->get_result()->fetch_assoc() !== null;
        $targetWalletCheck->close();
    }
    if (!$hasTargetWallet) {
        $createWallet = $database->prepare(
            'INSERT INTO chess_coin_accounts (user_id, balance, lifetime_earned) VALUES (?, 0, 0)'
        );
        $createWallet->bind_param('i', $targetUserId);
        $createWallet->execute();
        $createWallet->close();
    }

    $mergedBalance = $targetBalance + $sourceBalance;
    $mergedLifetimeEarned = $targetLifetimeEarned + $sourceLifetimeEarned;
    $updateWallet = $database->prepare(
        'UPDATE chess_coin_accounts SET balance = ?, lifetime_earned = ? WHERE user_id = ?'
    );
    $updateWallet->bind_param('iii', $mergedBalance, $mergedLifetimeEarned, $targetUserId);
    $updateWallet->execute();
    $updateWallet->close();

    chessOauthRepointUserColumn($database, 'chess_games', 'white_user_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_games', 'black_user_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_moves', 'player_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_rooms', 'created_by', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_game_invites', 'sender_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_game_invites', 'recipient_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_table_invites', 'sender_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_table_invites', 'recipient_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_room_join_requests', 'owner_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_room_join_requests', 'joiner_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_public_chat_messages', 'user_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_game_coin_escrows', 'winner_user_id', $sourceUserId, $targetUserId);
    chessOauthRepointUserColumn($database, 'chess_coin_transactions', 'user_id', $sourceUserId, $targetUserId);
    chessOauthMergeFriendships($database, $sourceUserId, $targetUserId);

    $spectators = $database->prepare(
        'SELECT game_id FROM chess_spectators WHERE user_id = ? ORDER BY game_id FOR UPDATE'
    );
    $spectators->bind_param('i', $sourceUserId);
    $spectators->execute();
    $spectatorRows = $spectators->get_result()->fetch_all(MYSQLI_ASSOC);
    $spectators->close();
    foreach ($spectatorRows as $row) {
        $gameId = (int) $row['game_id'];
        $existingSpectator = $database->prepare(
            'SELECT 1 FROM chess_spectators WHERE game_id = ? AND user_id = ? LIMIT 1 FOR UPDATE'
        );
        $existingSpectator->bind_param('ii', $gameId, $targetUserId);
        $existingSpectator->execute();
        $duplicate = $existingSpectator->get_result()->fetch_assoc() !== null;
        $existingSpectator->close();
        if ($duplicate) {
            $deleteSpectator = $database->prepare(
                'DELETE FROM chess_spectators WHERE game_id = ? AND user_id = ?'
            );
            $deleteSpectator->bind_param('ii', $gameId, $sourceUserId);
            $deleteSpectator->execute();
            $deleteSpectator->close();
        } else {
            $updateSpectator = $database->prepare(
                'UPDATE chess_spectators SET user_id = ? WHERE game_id = ? AND user_id = ?'
            );
            $updateSpectator->bind_param('iii', $targetUserId, $gameId, $sourceUserId);
            $updateSpectator->execute();
            $updateSpectator->close();
        }
    }

    $leaderboard = $database->prepare(
        'SELECT period_key, rating, wins, draws, losses, points FROM chess_leaderboard '
        . 'WHERE user_id = ? ORDER BY period_key FOR UPDATE'
    );
    $leaderboard->bind_param('i', $sourceUserId);
    $leaderboard->execute();
    $leaderboardRows = $leaderboard->get_result()->fetch_all(MYSQLI_ASSOC);
    $leaderboard->close();
    foreach ($leaderboardRows as $row) {
        $period = (string) $row['period_key'];
        $rowRating = (int) $row['rating'];
        $wins = (int) $row['wins'];
        $draws = (int) $row['draws'];
        $losses = (int) $row['losses'];
        $points = (int) $row['points'];
        $upsertLeaderboard = $database->prepare(
            'INSERT INTO chess_leaderboard '
            . '(user_id, period_key, rating, wins, draws, losses, points) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE rating = GREATEST(rating, VALUES(rating)), '
            . 'wins = wins + VALUES(wins), draws = draws + VALUES(draws), '
            . 'losses = losses + VALUES(losses), points = points + VALUES(points)'
        );
        $upsertLeaderboard->bind_param(
            'isiiiii',
            $targetUserId,
            $period,
            $rowRating,
            $wins,
            $draws,
            $losses,
            $points
        );
        $upsertLeaderboard->execute();
        $upsertLeaderboard->close();
    }
    $deleteLeaderboard = $database->prepare('DELETE FROM chess_leaderboard WHERE user_id = ?');
    $deleteLeaderboard->bind_param('i', $sourceUserId);
    $deleteLeaderboard->execute();
    $deleteLeaderboard->close();

    $sourceGames = (int) $source['games_played'];
    $targetGames = (int) $target['games_played'];
    $mergedRating = $targetGames > 0 ? (int) $target['rating'] : (int) $source['rating'];
    $mergedGames = $targetGames + $sourceGames;
    $mergedWins = (int) $target['games_won'] + (int) $source['games_won'];
    $mergedDraws = (int) $target['games_drawn'] + (int) $source['games_drawn'];
    $mergedLosses = (int) $target['games_lost'] + (int) $source['games_lost'];
    $updateTarget = $database->prepare(
        'UPDATE chess_users SET rating = ?, games_played = ?, games_won = ?, '
        . 'games_drawn = ?, games_lost = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
    );
    $updateTarget->bind_param(
        'iiiiii',
        $mergedRating,
        $mergedGames,
        $mergedWins,
        $mergedDraws,
        $mergedLosses,
        $targetUserId
    );
    $updateTarget->execute();
    $updateTarget->close();

    $syncLeaderboard = $database->prepare(
        'UPDATE chess_leaderboard SET rating = ? WHERE user_id = ?'
    );
    $syncLeaderboard->bind_param('ii', $mergedRating, $targetUserId);
    $syncLeaderboard->execute();
    $syncLeaderboard->close();

    $merge = $database->prepare(
        'INSERT INTO chess_account_merges (source_user_id, target_user_id, provider) VALUES (?, ?, ?)'
    );
    $merge->bind_param('iis', $sourceUserId, $targetUserId, $provider);
    $merge->execute();
    $merge->close();

    $deleteTokens = $database->prepare('DELETE FROM chess_remember_tokens WHERE user_id = ?');
    $deleteTokens->bind_param('i', $sourceUserId);
    $deleteTokens->execute();
    $deleteTokens->close();

    $zeroSourceWallet = $database->prepare(
        'UPDATE chess_coin_accounts SET balance = 0, lifetime_earned = 0 WHERE user_id = ?'
    );
    $zeroSourceWallet->bind_param('i', $sourceUserId);
    $zeroSourceWallet->execute();
    $zeroSourceWallet->close();

    $retire = $database->prepare(
        "UPDATE chess_users SET status = 'deleted', session_version = session_version + 1, "
        . 'last_seen_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?'
    );
    $retire->bind_param('i', $sourceUserId);
    $retire->execute();
    $retire->close();
}

function chessOauthLinkPlayer(mysqli $database, array $config, array $rawProfile): array
{
    $profile = chessOauthCleanProfile((string) $rawProfile['provider'], $rawProfile);
    $provider = $profile['provider'];
    $providerUserId = $profile['providerUserId'];

    $database->begin_transaction();
    try {
        $sessionUserId = filter_var($_SESSION['chess_user_id'] ?? null, FILTER_VALIDATE_INT);
        $sessionUserId = ($sessionUserId === false || $sessionUserId === null)
            ? 0
            : (int) $sessionUserId;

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
            if ($sessionUserId > 0 && $sessionUserId !== $userId) {
                $sessionPlayer = $database->prepare(
                    'SELECT status, account_type FROM chess_users WHERE id = ? LIMIT 1 FOR UPDATE'
                );
                $sessionPlayer->bind_param('i', $sessionUserId);
                $sessionPlayer->execute();
                $sessionRow = $sessionPlayer->get_result()->fetch_assoc();
                $sessionPlayer->close();

                if ($sessionRow !== null && (string) $sessionRow['status'] === 'active') {
                    if ((string) $sessionRow['account_type'] !== 'guest') {
                        throw new RuntimeException(
                            'This provider account is linked to another player. Log out before switching accounts.'
                        );
                    }
                    chessOauthMergeGuestIntoPlayer(
                        $database,
                        $sessionUserId,
                        $userId,
                        $provider
                    );
                }
            }
        } else {
            $userId = $sessionUserId;
            if ($userId > 0) {
                $statement = $database->prepare(
                    "SELECT id FROM chess_users WHERE id = ? AND status = 'active' LIMIT 1 FOR UPDATE"
                );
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

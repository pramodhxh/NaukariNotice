<?php
declare(strict_types=1);

const CHESS_FRIEND_COUNTDOWN_SECONDS = 5;
const CHESS_FRIEND_PRESENCE_GRACE_SECONDS = 12;
const CHESS_FRIEND_STALE_WAITING_SECONDS = 30;
const CHESS_FRIEND_PRESENCE_WRITE_SECONDS = 8;
const CHESS_FRIEND_PRUNE_INTERVAL_SECONDS = 30;
const CHESS_FRIEND_PRUNE_LOCK_NAME = 'nn_chess_waiting_room_prune';

function chessFriendTouchPresence(mysqli $database, int $userId): void
{
    if ($userId < 1) {
        return;
    }

    $user = $database->prepare(
        'UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() '
        . 'WHERE id = ? AND (last_seen_at IS NULL OR last_seen_at < UTC_TIMESTAMP() - INTERVAL '
        . CHESS_FRIEND_PRESENCE_WRITE_SECONDS . ' SECOND)'
    );
    $user->bind_param('i', $userId);
    $user->execute();
    $user->close();

    $rooms = $database->prepare(
        "UPDATE chess_rooms SET updated_at = UTC_TIMESTAMP() WHERE created_by = ? AND status = 'waiting' "
        . "AND updated_at < UTC_TIMESTAMP() - INTERVAL " . CHESS_FRIEND_PRESENCE_WRITE_SECONDS . " SECOND"
    );
    $rooms->bind_param('i', $userId);
    $rooms->execute();
    $rooms->close();
}

function chessFriendWaitingRoomFreshCondition(string $roomAlias = 'r', string $userAlias = 'u'): string
{
    $staleSeconds = CHESS_FRIEND_STALE_WAITING_SECONDS;
    return $roomAlias . ".status = 'waiting' AND "
        . $roomAlias . '.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $staleSeconds . ' SECOND) AND '
        . $userAlias . '.last_seen_at IS NOT NULL AND '
        . $userAlias . '.last_seen_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $staleSeconds . ' SECOND)';
}

function chessFriendPruneOfflineWaitingRooms(mysqli $database): void
{
    $lockName = CHESS_FRIEND_PRUNE_LOCK_NAME;
    $lock = $database->prepare('SELECT GET_LOCK(?, 0) AS acquired');
    $lock->bind_param('s', $lockName);
    $lock->execute();
    $acquired = (int) ($lock->get_result()->fetch_assoc()['acquired'] ?? 0) === 1;
    $lock->close();
    if (!$acquired) {
        return;
    }

    try {
        $fresh = chessFriendWaitingRoomFreshCondition('r', 'u');
        $stale = "r.status = 'waiting' AND NOT (" . $fresh . ')';
        $database->query(
            "UPDATE chess_room_join_requests j "
            . "INNER JOIN chess_rooms r ON r.id = j.room_id "
            . "INNER JOIN chess_users u ON u.id = r.created_by "
            . "SET j.status = 'failed', j.resolved_at = COALESCE(j.resolved_at, UTC_TIMESTAMP(3)) "
            . "WHERE j.status = 'countdown' AND " . $stale
        );
        $database->query(
            "UPDATE chess_rooms r INNER JOIN chess_users u ON u.id = r.created_by "
            . "SET r.status = 'closed', r.table_code = NULL, r.access_code_hash = NULL, r.updated_at = UTC_TIMESTAMP() "
            . 'WHERE ' . $stale
        );
    } finally {
        $release = $database->prepare('SELECT RELEASE_LOCK(?)');
        $release->bind_param('s', $lockName);
        $release->execute();
        $release->close();
    }
}

function chessFriendPresenceIsFresh(array $user): bool
{
    $age = $user['presence_age_seconds'] ?? null;
    if ($age === null) {
        return false;
    }

    $seconds = (int) $age;
    return $seconds >= -1 && $seconds <= CHESS_FRIEND_PRESENCE_GRACE_SECONDS;
}

$chessFriendPresenceUserId = (int) ($_SESSION['chess_user_id'] ?? 0);
if (isset($chessDb) && $chessDb instanceof mysqli) {
    if ($chessFriendPresenceUserId > 0
        && (!defined('CHESS_FRIEND_AUTO_PRESENCE') || CHESS_FRIEND_AUTO_PRESENCE === true)) {
        chessFriendTouchPresence($chessDb, $chessFriendPresenceUserId);
    }
    $lastPrune = (int) ($_SESSION['chess_friend_last_prune_at'] ?? 0);
    if ($lastPrune < time() - CHESS_FRIEND_PRUNE_INTERVAL_SECONDS) {
        chessFriendPruneOfflineWaitingRooms($chessDb);
        $_SESSION['chess_friend_last_prune_at'] = time();
    }
}
unset($chessFriendPresenceUserId);

function chessFriendLobbies(): array
{
    return [
        'awadh' => ['name' => 'Awadh', 'icon' => '🏰'],
        'kashmir' => ['name' => 'Kashmir', 'icon' => '🏔️'],
        'bengal' => ['name' => 'Bengal', 'icon' => '⛺'],
        'jaipur' => ['name' => 'Jaipur', 'icon' => '🏯'],
        'delhi' => ['name' => 'Delhi', 'icon' => '🏙️'],
        'lucknow' => ['name' => 'Lucknow', 'icon' => '🕌'],
        'goa' => ['name' => 'Goa', 'icon' => '🏛️'],
        'london' => ['name' => 'London', 'icon' => '🏰'],
    ];
}

function chessFriendLobbyKey(mixed $value): string
{
    $key = strtolower(trim((string) $value));
    if (!array_key_exists($key, chessFriendLobbies())) {
        chessApiError('invalid_lobby', 'Please choose a valid chess lobby.', 422);
    }

    return $key;
}

function chessFriendTableVisibility(mixed $value): string
{
    $visibility = strtolower(trim((string) $value));
    if (!in_array($visibility, ['public', 'private'], true)) {
        chessApiError('invalid_table_type', 'Choose a public or private table.', 422);
    }

    return $visibility;
}

function chessFriendTableCode(mysqli $database): string
{
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $code = (string) random_int(100000, 999999);
        $statement = $database->prepare(
            "SELECT 1 FROM chess_rooms WHERE table_code = ? AND status IN ('waiting','playing') LIMIT 1"
        );
        $statement->bind_param('s', $code);
        $statement->execute();
        $exists = $statement->get_result()->fetch_row() !== null;
        $statement->close();
        if (!$exists) {
            return $code;
        }
    }

    throw new RuntimeException('Unable to generate a unique table code.');
}

function chessFriendTableFind(mysqli $database, string $publicId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT r.*, u.public_id AS owner_public_id, u.display_name AS owner_display_name, '
        . 'u.rating AS owner_rating, u.avatar_url AS owner_avatar_url, u.account_type AS owner_account_type, '
        . 'u.status AS owner_status, u.last_seen_at AS owner_last_seen_at, '
        . 'COALESCE(a.balance, 0) AS owner_coin_balance '
        . 'FROM chess_rooms r '
        . 'INNER JOIN chess_users u ON u.id = r.created_by '
        . 'LEFT JOIN chess_coin_accounts a ON a.user_id = u.id '
        . 'WHERE r.public_id = ? LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $database->prepare($sql);
    $statement->bind_param('s', $publicId);
    $statement->execute();
    $room = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();

    return $room;
}

function chessFriendTableFindByCode(mysqli $database, string $tableCode, bool $forUpdate = false): ?array
{
    if (!preg_match('/\A\d{6}\z/', $tableCode)) {
        chessApiError('invalid_table_code', 'Enter a valid 6-digit table code.', 422);
    }

    $sql = 'SELECT r.*, u.public_id AS owner_public_id, u.display_name AS owner_display_name, '
        . 'u.rating AS owner_rating, u.avatar_url AS owner_avatar_url, u.account_type AS owner_account_type, '
        . 'u.status AS owner_status, u.last_seen_at AS owner_last_seen_at, '
        . 'COALESCE(a.balance, 0) AS owner_coin_balance '
        . 'FROM chess_rooms r '
        . 'INNER JOIN chess_users u ON u.id = r.created_by '
        . 'LEFT JOIN chess_coin_accounts a ON a.user_id = u.id '
        . "WHERE r.table_code = ? AND r.visibility = 'private' LIMIT 1";
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $database->prepare($sql);
    $statement->bind_param('s', $tableCode);
    $statement->execute();
    $room = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();

    return $room;
}

function chessFriendTableSerialize(array $room, int $viewerId = 0): array
{
    $lobbies = chessFriendLobbies();
    $lobbyKey = (string) ($room['lobby_key'] ?? 'awadh');
    $isOwner = $viewerId > 0 && (int) $room['created_by'] === $viewerId;
    $visibility = (string) $room['visibility'];

    $data = [
        'id' => (string) $room['public_id'],
        'name' => (string) $room['room_name'],
        'lobby' => [
            'key' => $lobbyKey,
            'name' => (string) ($lobbies[$lobbyKey]['name'] ?? ucfirst($lobbyKey)),
            'icon' => (string) ($lobbies[$lobbyKey]['icon'] ?? '♟️'),
        ],
        'visibility' => $visibility,
        'isPrivate' => $visibility === 'private',
        'requiresCode' => $visibility === 'private',
        'entryCoins' => (int) $room['entry_coins'],
        'baseMinutes' => (int) $room['base_minutes'],
        'moveTimeSeconds' => (int) ($room['move_time_seconds'] ?? 90),
        'incrementSeconds' => (int) $room['increment_seconds'],
        'allowVisitors' => (bool) $room['allow_spectators'],
        'allowChat' => (bool) ($room['allow_chat'] ?? true),
        'status' => (string) $room['status'],
        'createdAt' => (string) $room['created_at'],
        'isMine' => $isOwner,
        'owner' => [
            'id' => (string) $room['owner_public_id'],
            'displayName' => (string) $room['owner_display_name'],
            'rating' => (int) $room['owner_rating'],
            'avatarUrl' => (string) ($room['owner_avatar_url'] ?? ''),
        ],
    ];

    if ($isOwner && $visibility === 'private') {
        $data['tableCode'] = (string) ($room['table_code'] ?? '');
    }

    return $data;
}

function chessFriendJoinRequestFind(mysqli $database, string $publicId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT j.*, g.public_id AS game_public_id, '
        . 'o.public_id AS owner_public_id, o.display_name AS owner_display_name, o.rating AS owner_rating, '
        . 'o.avatar_url AS owner_avatar_url, '
        . 'p.public_id AS joiner_public_id, p.display_name AS joiner_display_name, p.rating AS joiner_rating, '
        . 'p.avatar_url AS joiner_avatar_url '
        . 'FROM chess_room_join_requests j '
        . 'INNER JOIN chess_users o ON o.id = j.owner_id '
        . 'INNER JOIN chess_users p ON p.id = j.joiner_id '
        . 'LEFT JOIN chess_games g ON g.id = j.game_id '
        . 'WHERE j.public_id = ? LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $database->prepare($sql);
    $statement->bind_param('s', $publicId);
    $statement->execute();
    $request = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();

    return $request;
}

function chessFriendActiveJoinForRoom(mysqli $database, int $roomId): ?array
{
    $statement = $database->prepare(
        "SELECT public_id FROM chess_room_join_requests "
        . "WHERE room_id = ? AND status = 'countdown' ORDER BY id DESC LIMIT 1"
    );
    $statement->bind_param('i', $roomId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    return $row ? chessFriendJoinRequestFind($database, (string) $row['public_id']) : null;
}

function chessFriendJoinSerialize(array $request, int $viewerId): array
{
    $role = $viewerId === (int) $request['owner_id'] ? 'owner' : 'joiner';
    $opponent = $role === 'owner'
        ? [
            'id' => (string) $request['joiner_public_id'],
            'displayName' => (string) $request['joiner_display_name'],
            'rating' => (int) $request['joiner_rating'],
            'avatarUrl' => (string) ($request['joiner_avatar_url'] ?? ''),
        ]
        : [
            'id' => (string) $request['owner_public_id'],
            'displayName' => (string) $request['owner_display_name'],
            'rating' => (int) $request['owner_rating'],
            'avatarUrl' => (string) ($request['owner_avatar_url'] ?? ''),
        ];

    return [
        'id' => (string) $request['public_id'],
        'roomId' => (string) ($request['room_public_id'] ?? ''),
        'status' => (string) $request['status'],
        'role' => $role,
        'opponent' => $opponent,
        'countdownStartedAt' => (string) $request['countdown_started_at'],
        'countdownEndsAt' => (string) $request['countdown_ends_at'],
        'gameId' => (string) ($request['game_public_id'] ?? ''),
    ];
}

function chessFriendRequestWithRoom(mysqli $database, string $requestId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT j.*, r.public_id AS room_public_id, r.status AS room_status, r.entry_coins, '
        . 'r.base_minutes, r.increment_seconds, r.move_time_seconds, r.allow_spectators, r.allow_chat, '
        . 'g.public_id AS game_public_id, '
        . 'o.public_id AS owner_public_id, o.display_name AS owner_display_name, o.rating AS owner_rating, '
        . 'o.avatar_url AS owner_avatar_url, '
        . 'p.public_id AS joiner_public_id, p.display_name AS joiner_display_name, p.rating AS joiner_rating, '
        . 'p.avatar_url AS joiner_avatar_url '
        . 'FROM chess_room_join_requests j '
        . 'INNER JOIN chess_rooms r ON r.id = j.room_id '
        . 'INNER JOIN chess_users o ON o.id = j.owner_id '
        . 'INNER JOIN chess_users p ON p.id = j.joiner_id '
        . 'LEFT JOIN chess_games g ON g.id = j.game_id '
        . 'WHERE j.public_id = ? LIMIT 1';
    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $database->prepare($sql);
    $statement->bind_param('s', $requestId);
    $statement->execute();
    $request = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();

    return $request;
}

function chessFriendFinalizeCountdown(mysqli $database, string $requestId): array
{
    $database->begin_transaction();
    try {
        $request = chessFriendRequestWithRoom($database, $requestId, true);
        if ($request === null) {
            $database->rollback();
            chessApiError('join_request_not_found', 'The match countdown no longer exists.', 404);
        }
        if ((string) $request['status'] !== 'countdown') {
            $database->commit();
            return $request;
        }

        $endsAt = strtotime((string) $request['countdown_ends_at'] . ' UTC');
        if ($endsAt !== false && microtime(true) < $endsAt) {
            $database->commit();
            return $request;
        }

        $roomId = (int) $request['room_id'];
        $ownerId = (int) $request['owner_id'];
        $joinerId = (int) $request['joiner_id'];

        $roomLock = $database->prepare('SELECT status FROM chess_rooms WHERE id = ? LIMIT 1 FOR UPDATE');
        $roomLock->bind_param('i', $roomId);
        $roomLock->execute();
        $roomRow = $roomLock->get_result()->fetch_assoc();
        $roomLock->close();
        if (!$roomRow || (string) $roomRow['status'] !== 'waiting') {
            $fail = $database->prepare(
                "UPDATE chess_room_join_requests SET status = 'failed', resolved_at = UTC_TIMESTAMP(3) WHERE id = ?"
            );
            $joinRequestId = (int) $request['id'];
            $fail->bind_param('i', $joinRequestId);
            $fail->execute();
            $fail->close();
            $database->commit();
            return chessFriendRequestWithRoom($database, $requestId) ?? $request;
        }

        $lowUserId = min($ownerId, $joinerId);
        $highUserId = max($ownerId, $joinerId);
        $users = $database->prepare(
            'SELECT id, status, account_type, last_seen_at, '
            . 'TIMESTAMPDIFF(SECOND, last_seen_at, UTC_TIMESTAMP()) AS presence_age_seconds '
            . 'FROM chess_users WHERE id IN (?, ?) ORDER BY id FOR UPDATE'
        );
        $users->bind_param('ii', $lowUserId, $highUserId);
        $users->execute();
        $userResult = $users->get_result();
        $lockedUsers = [];
        while ($row = $userResult->fetch_assoc()) {
            $lockedUsers[(int) $row['id']] = $row;
        }
        $users->close();
        if (count($lockedUsers) !== 2
            || ($lockedUsers[$ownerId]['status'] ?? '') !== 'active'
            || ($lockedUsers[$joinerId]['status'] ?? '') !== 'active'
            || ($lockedUsers[$ownerId]['account_type'] ?? 'guest') === 'guest'
            || ($lockedUsers[$joinerId]['account_type'] ?? 'guest') === 'guest') {
            throw new RuntimeException('A countdown player is no longer available.');
        }

        $ownerIsLive = chessFriendPresenceIsFresh($lockedUsers[$ownerId]);
        $joinerIsLive = chessFriendPresenceIsFresh($lockedUsers[$joinerId]);
        if (!$ownerIsLive || !$joinerIsLive) {
            $joinRequestId = (int) $request['id'];
            $failed = $database->prepare(
                "UPDATE chess_room_join_requests SET status = 'failed', resolved_at = UTC_TIMESTAMP(3) "
                . "WHERE id = ? AND status = 'countdown'"
            );
            $failed->bind_param('i', $joinRequestId);
            $failed->execute();
            $failed->close();

            if (!$ownerIsLive) {
                $closeRoom = $database->prepare(
                    "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
                    . "updated_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'waiting'"
                );
                $closeRoom->bind_param('i', $roomId);
                $closeRoom->execute();
                $closeRoom->close();
            }

            $database->commit();
            return chessFriendRequestWithRoom($database, $requestId) ?? $request;
        }

        if (chessRoomUserHasOpenGame($database, $ownerId) || chessRoomUserHasOpenGame($database, $joinerId)) {
            throw new RuntimeException('A countdown player already has an open game.');
        }

        $balances = chessRoomBalancesForUpdate($database, $ownerId, $joinerId);
        $stake = (int) $request['entry_coins'];
        if (($balances[$ownerId] ?? 0) < $stake || ($balances[$joinerId] ?? 0) < $stake) {
            throw new RuntimeException('A countdown player no longer has enough coins.');
        }

        $hostIsWhite = random_int(0, 1) === 1;
        $whiteUserId = $hostIsWhite ? $ownerId : $joinerId;
        $blackUserId = $hostIsWhite ? $joinerId : $ownerId;
        $gamePublicId = chessUuidV4();
        $baseMinutes = (int) $request['base_minutes'];
        $incrementSeconds = (int) $request['increment_seconds'];
        $clockMs = $baseMinutes * 60 * 1000;

        $game = $database->prepare(
            "INSERT INTO chess_games "
            . '(public_id, room_id, white_user_id, black_user_id, initial_fen, current_fen, turn, status, '
            . 'base_minutes, increment_seconds, white_time_ms, black_time_ms, coin_stake, started_at) '
            . "VALUES (?, ?, ?, ?, 'start', 'start', 'white', 'active', ?, ?, ?, ?, ?, UTC_TIMESTAMP())"
        );
        $game->bind_param(
            'siiiiiiii',
            $gamePublicId,
            $roomId,
            $whiteUserId,
            $blackUserId,
            $baseMinutes,
            $incrementSeconds,
            $clockMs,
            $clockMs,
            $stake
        );
        $game->execute();
        $gameId = (int) $database->insert_id;
        $game->close();

        if ($stake > 0) {
            foreach ([$ownerId, $joinerId] as $playerId) {
                $newBalance = (int) $balances[$playerId] - $stake;
                $wallet = $database->prepare('UPDATE chess_coin_accounts SET balance = ? WHERE user_id = ?');
                $wallet->bind_param('ii', $newBalance, $playerId);
                $wallet->execute();
                $wallet->close();

                $amount = -$stake;
                $reference = 'friend:' . $gamePublicId . ':' . $playerId;
                $note = 'Play With Friend match stake reserved';
                $transaction = $database->prepare(
                    "INSERT INTO chess_coin_transactions "
                    . '(user_id, game_id, transaction_type, amount, balance_after, reference_key, notes) '
                    . "VALUES (?, ?, 'game_entry', ?, ?, ?, ?)"
                );
                $transaction->bind_param(
                    'iiiiss',
                    $playerId,
                    $gameId,
                    $amount,
                    $newBalance,
                    $reference,
                    $note
                );
                $transaction->execute();
                $transaction->close();
            }

            $totalHeld = $stake * 2;
            $escrow = $database->prepare(
                'INSERT INTO chess_game_coin_escrows (game_id, stake_per_player, total_held) VALUES (?, ?, ?)'
            );
            $escrow->bind_param('iii', $gameId, $stake, $totalHeld);
            $escrow->execute();
            $escrow->close();
        }

        $room = $database->prepare(
            "UPDATE chess_rooms SET status = 'playing', updated_at = UTC_TIMESTAMP() WHERE id = ?"
        );
        $room->bind_param('i', $roomId);
        $room->execute();
        $room->close();

        $started = $database->prepare(
            "UPDATE chess_room_join_requests SET status = 'started', game_id = ?, resolved_at = UTC_TIMESTAMP(3) "
            . 'WHERE id = ?'
        );
        $joinRequestId = (int) $request['id'];
        $started->bind_param('ii', $gameId, $joinRequestId);
        $started->execute();
        $started->close();

        $database->commit();
        return chessFriendRequestWithRoom($database, $requestId) ?? $request;
    } catch (Throwable $error) {
        try {
            $database->rollback();
        } catch (Throwable) {
        }

        try {
            $failed = $database->prepare(
                "UPDATE chess_room_join_requests SET status = 'failed', resolved_at = UTC_TIMESTAMP(3) "
                . "WHERE public_id = ? AND status = 'countdown'"
            );
            $failed->bind_param('s', $requestId);
            $failed->execute();
            $failed->close();
        } catch (Throwable) {
        }
        throw $error;
    }
}

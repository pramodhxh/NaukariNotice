<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

function chessQuickPlaySerializeRequest(array $request, int $viewerId): array
{
    $data = chessFriendJoinSerialize($request, $viewerId);
    $data['entryCoins'] = (int) ($request['entry_coins'] ?? 0);
    $data['baseMinutes'] = (int) ($request['base_minutes'] ?? 10);
    $data['moveTimeSeconds'] = (int) ($request['move_time_seconds'] ?? 90);
    $data['incrementSeconds'] = (int) ($request['increment_seconds'] ?? 0);
    return $data;
}

function chessQuickPlayRequest(mysqli $database, string $publicId, int $viewerId): ?array
{
    $request = chessFriendRequestWithRoom($database, $publicId);
    if ($request === null) {
        return null;
    }
    if ($viewerId !== (int) $request['owner_id'] && $viewerId !== (int) $request['joiner_id']) {
        chessApiError('quick_request_forbidden', 'You are not part of this Quick Play request.', 403);
    }

    if ((string) $request['status'] === 'countdown') {
        try {
            $request = chessFriendFinalizeCountdown($database, $publicId);
        } catch (Throwable $error) {
            error_log('[NN Chess Quick Play finalize][' . chessApiRequestId() . '] ' . $error->getMessage());
            $request = chessFriendRequestWithRoom($database, $publicId) ?? $request;
        }
    }

    return $request;
}

function chessQuickPlayActiveRequest(mysqli $database, int $userId): ?array
{
    $statement = $database->prepare(
        "SELECT public_id FROM chess_room_join_requests "
        . "WHERE status = 'countdown' AND (owner_id = ? OR joiner_id = ?) "
        . 'ORDER BY id DESC LIMIT 1'
    );
    $statement->bind_param('ii', $userId, $userId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    return $row ? chessQuickPlayRequest($database, (string) $row['public_id'], $userId) : null;
}

function chessQuickPlayStartedRequest(mysqli $database, int $userId): ?array
{
    $statement = $database->prepare(
        "SELECT j.public_id FROM chess_room_join_requests j "
        . "INNER JOIN chess_games g ON g.id = j.game_id AND g.status = 'active' "
        . "WHERE j.status = 'started' AND (j.owner_id = ? OR j.joiner_id = ?) "
        . 'ORDER BY j.id DESC LIMIT 1'
    );
    $statement->bind_param('ii', $userId, $userId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    return $row ? chessQuickPlayRequest($database, (string) $row['public_id'], $userId) : null;
}

function chessQuickPlayOwnWaitingRoom(mysqli $database, int $userId): ?array
{
    $statement = $database->prepare(
        "SELECT public_id FROM chess_rooms WHERE created_by = ? AND status = 'waiting' "
        . 'ORDER BY id DESC LIMIT 1'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    return $row ? chessFriendTableFind($database, (string) $row['public_id']) : null;
}

function chessQuickPlayHeartbeat(mysqli $database, int $userId): void
{
    $room = $database->prepare(
        "UPDATE chess_rooms SET updated_at = UTC_TIMESTAMP() "
        . "WHERE created_by = ? AND status = 'waiting'"
    );
    $room->bind_param('i', $userId);
    $room->execute();
    $room->close();

    $user = $database->prepare('UPDATE chess_users SET last_seen_at = UTC_TIMESTAMP() WHERE id = ?');
    $user->bind_param('i', $userId);
    $user->execute();
    $user->close();
}

function chessQuickPlayFallbackStake(int $balance): int
{
    return $balance >= 100 ? 100 : 50;
}

function chessQuickPlayLobby(mysqli $database): string
{
    $counts = [];
    $result = $database->query(
        "SELECT lobby_key, COUNT(*) AS total FROM chess_rooms "
        . "WHERE status = 'waiting' GROUP BY lobby_key"
    );
    while ($row = $result->fetch_assoc()) {
        $counts[(string) $row['lobby_key']] = (int) $row['total'];
    }

    $selected = 'awadh';
    $selectedCount = PHP_INT_MAX;
    foreach (array_keys(chessFriendLobbies()) as $lobbyKey) {
        $count = (int) ($counts[$lobbyKey] ?? 0);
        if ($count < $selectedCount) {
            $selected = $lobbyKey;
            $selectedCount = $count;
        }
    }
    return $selected;
}

function chessQuickPlaySkippedRooms(mixed $value): array
{
    if (!is_array($value)) {
        return [];
    }

    $rooms = [];
    foreach (array_slice($value, 0, 20) as $roomId) {
        $roomId = strtolower(trim((string) $roomId));
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $roomId)) {
            $rooms[$roomId] = true;
        }
    }
    return $rooms;
}

function chessQuickPlayResponse(mysqli $database, int $userId, ?array $request = null, ?array $room = null, bool $created = false): never
{
    chessApiSuccess([
        'mode' => $request !== null ? 'countdown' : ($room !== null ? 'waiting' : 'idle'),
        'joinRequest' => $request === null ? null : chessQuickPlaySerializeRequest($request, $userId),
        'room' => $room === null ? null : chessFriendTableSerialize($room, $userId),
        'created' => $created,
        'serverTime' => gmdate(DATE_ATOM),
        'csrfToken' => chessApiCsrfToken(),
    ]);
}

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';
    require_once dirname(__DIR__, 2) . '/includes/rooms.php';
    require_once dirname(__DIR__, 2) . '/includes/friend-tables.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($userId < 1 || $player === null) {
        chessApiError('authentication_required', 'Please sign in before using Quick Play.', 401);
    }
    chessRoomRequirePermanentAccount($player);

    if ($method === 'GET') {
        chessQuickPlayHeartbeat($chessDb, $userId);
        $requestId = strtolower(trim((string) ($_GET['requestId'] ?? '')));
        if ($requestId !== '') {
            $requestId = chessRoomValidatePublicId($requestId);
            $request = chessQuickPlayRequest($chessDb, $requestId, $userId);
            if ($request === null) {
                chessApiError('quick_request_not_found', 'This Quick Play request no longer exists.', 404);
            }
            chessQuickPlayResponse($chessDb, $userId, $request);
        }

        $request = chessQuickPlayActiveRequest($chessDb, $userId);
        if ($request !== null) {
            chessQuickPlayResponse($chessDb, $userId, $request);
        }
        $started = chessQuickPlayStartedRequest($chessDb, $userId);
        if ($started !== null) {
            chessQuickPlayResponse($chessDb, $userId, $started);
        }
        chessQuickPlayResponse($chessDb, $userId, null, chessQuickPlayOwnWaitingRoom($chessDb, $userId));
    }

    chessApiRequireCsrf();
    chessRoomRateLimit('quick_play_action', 1);
    $payload = chessApiJsonBody();
    $action = strtolower(trim((string) ($payload['action'] ?? 'start')));

    if ($action === 'start') {
        // A previous countdown can leave an untouched placeholder game marked
        // active. Clean and refund that handoff before looking for a started
        // request, otherwise Quick Play keeps reopening the same old match.
        $chessDb->begin_transaction();
        try {
            $hasOpenGame = chessRoomUserHasOpenGame($chessDb, $userId);
            $chessDb->commit();
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }

        if ($hasOpenGame) {
            $started = chessQuickPlayStartedRequest($chessDb, $userId);
            if ($started !== null) {
                chessQuickPlayResponse($chessDb, $userId, $started);
            }
            chessApiError('active_game_exists', 'Finish your current online game before starting Quick Play.', 409);
        }

        $active = chessQuickPlayActiveRequest($chessDb, $userId);
        if ($active !== null) {
            chessQuickPlayResponse($chessDb, $userId, $active);
        }

        $existingRoom = chessQuickPlayOwnWaitingRoom($chessDb, $userId);
        if ($existingRoom !== null) {
            if ((string) $existingRoom['visibility'] !== 'public') {
                chessApiError('private_table_exists', 'Close your private table before starting Quick Play.', 409);
            }
            chessQuickPlayHeartbeat($chessDb, $userId);
            chessQuickPlayResponse($chessDb, $userId, null, $existingRoom, false);
        }

        $wallet = $chessDb->prepare('SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1');
        $wallet->bind_param('i', $userId);
        $wallet->execute();
        $balance = (int) ($wallet->get_result()->fetch_assoc()['balance'] ?? 0);
        $wallet->close();
        if ($balance < 50) {
            chessApiError('insufficient_coins', 'Quick Play requires at least 50 coins.', 409, [
                'balance' => $balance,
                'required' => 50,
            ]);
        }

        $skippedRooms = chessQuickPlaySkippedRooms($payload['skipRoomIds'] ?? []);
        $lockName = 'nn_chess_quick_play_match';
        $lock = $chessDb->prepare('SELECT GET_LOCK(?, 3) AS acquired');
        $lock->bind_param('s', $lockName);
        $lock->execute();
        $acquired = (int) ($lock->get_result()->fetch_assoc()['acquired'] ?? 0) === 1;
        $lock->close();
        if (!$acquired) {
            chessApiError('quick_play_busy', 'Quick Play is matching other players. Please try again.', 409);
        }

        try {
            $chessDb->begin_transaction();
            $wallet = $chessDb->prepare('SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE');
            $wallet->bind_param('i', $userId);
            $wallet->execute();
            $balance = (int) ($wallet->get_result()->fetch_assoc()['balance'] ?? 0);
            $wallet->close();
            if ($balance < 50) {
                chessApiError('insufficient_coins', 'Quick Play requires at least 50 coins.', 409);
            }

            $candidates = $chessDb->prepare(
                'SELECT r.public_id FROM chess_rooms r '
                . 'INNER JOIN chess_users u ON u.id = r.created_by '
                . 'LEFT JOIN chess_coin_accounts a ON a.user_id = r.created_by '
                . "WHERE r.status = 'waiting' AND r.visibility = 'public' AND r.created_by <> ? "
                . 'AND r.entry_coins <= ? AND COALESCE(a.balance, 0) >= r.entry_coins '
                . "AND u.status = 'active' AND u.account_type <> 'guest' "
                . 'AND r.updated_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 SECOND) '
                . "AND NOT EXISTS (SELECT 1 FROM chess_room_join_requests j WHERE j.room_id = r.id AND j.status = 'countdown') "
                . "AND NOT EXISTS (SELECT 1 FROM chess_games g WHERE g.status = 'active' "
                . 'AND (g.white_user_id = r.created_by OR g.black_user_id = r.created_by)) '
                . 'ORDER BY r.created_at ASC LIMIT 25 FOR UPDATE'
            );
            $candidates->bind_param('ii', $userId, $balance);
            $candidates->execute();
            $candidateResult = $candidates->get_result();
            $selectedPublicId = '';
            while ($candidate = $candidateResult->fetch_assoc()) {
                $candidateId = (string) $candidate['public_id'];
                if (!isset($skippedRooms[$candidateId])) {
                    $selectedPublicId = $candidateId;
                    break;
                }
            }
            $candidates->close();

            if ($selectedPublicId !== '') {
                $room = chessFriendTableFind($chessDb, $selectedPublicId, true);
                if ($room === null || (string) $room['status'] !== 'waiting') {
                    throw new RuntimeException('The selected Quick Play table became unavailable.');
                }
                $requestPublicId = chessUuidV4();
                $roomId = (int) $room['id'];
                $ownerId = (int) $room['created_by'];
                $insert = $chessDb->prepare(
                    'INSERT INTO chess_room_join_requests '
                    . '(public_id, room_id, owner_id, joiner_id, countdown_started_at, countdown_ends_at) '
                    . 'VALUES (?, ?, ?, ?, UTC_TIMESTAMP(3), DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 5 SECOND))'
                );
                $insert->bind_param('siii', $requestPublicId, $roomId, $ownerId, $userId);
                $insert->execute();
                $insert->close();
                $chessDb->commit();
                $request = chessFriendRequestWithRoom($chessDb, $requestPublicId);
                if ($request === null) {
                    throw new RuntimeException('The Quick Play countdown could not be loaded.');
                }
                chessQuickPlayResponse($chessDb, $userId, $request);
            }

            $publicId = chessUuidV4();
            $lobbyKey = chessQuickPlayLobby($chessDb);
            $stake = chessQuickPlayFallbackStake($balance);
            $displayName = trim((string) ($player['displayName'] ?? 'Player'));
            $roomName = substr($displayName, 0, 48) . "'s Quick Table";
            $visibility = 'public';
            $baseMinutes = 10;
            $incrementSeconds = 0;
            $moveTimeSeconds = 90;
            $allowVisitors = 1;
            $allowChat = 1;
            $tableCode = null;
            $codeHash = null;
            $insert = $chessDb->prepare(
                'INSERT INTO chess_rooms '
                . '(public_id, created_by, room_name, lobby_key, visibility, access_code_hash, table_code, '
                . 'entry_coins, base_minutes, increment_seconds, move_time_seconds, allow_spectators, allow_chat) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->bind_param(
                'sisssssiiiiii',
                $publicId,
                $userId,
                $roomName,
                $lobbyKey,
                $visibility,
                $codeHash,
                $tableCode,
                $stake,
                $baseMinutes,
                $incrementSeconds,
                $moveTimeSeconds,
                $allowVisitors,
                $allowChat
            );
            $insert->execute();
            $insert->close();
            $chessDb->commit();
            $room = chessFriendTableFind($chessDb, $publicId);
            if ($room === null) {
                throw new RuntimeException('The Quick Play waiting table could not be loaded.');
            }
            chessQuickPlayResponse($chessDb, $userId, null, $room, true);
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        } finally {
            try {
                $release = $chessDb->prepare('SELECT RELEASE_LOCK(?)');
                $release->bind_param('s', $lockName);
                $release->execute();
                $release->close();
            } catch (Throwable) {
            }
        }
    }

    if (in_array($action, ['reject', 'cancel_request'], true)) {
        $requestId = chessRoomValidatePublicId($payload['requestId'] ?? '');
        $chessDb->begin_transaction();
        try {
            $request = chessFriendRequestWithRoom($chessDb, $requestId, true);
            if ($request === null) {
                chessApiError('quick_request_not_found', 'This Quick Play request no longer exists.', 404);
            }
            $isOwner = $userId === (int) $request['owner_id'];
            $isJoiner = $userId === (int) $request['joiner_id'];
            if (!$isOwner && !$isJoiner) {
                chessApiError('quick_request_forbidden', 'You are not part of this Quick Play request.', 403);
            }
            if ($action === 'reject' && !$isOwner) {
                chessApiError('table_owner_required', 'Only the table owner can reject this opponent.', 403);
            }
            if ($action === 'cancel_request' && !$isJoiner) {
                chessApiError('joining_player_required', 'Only the joining player can cancel this search.', 403);
            }
            if ((string) $request['status'] === 'countdown') {
                $status = $isOwner ? 'rejected' : 'cancelled';
                $update = $chessDb->prepare(
                    'UPDATE chess_room_join_requests SET status = ?, resolved_at = UTC_TIMESTAMP(3) WHERE id = ?'
                );
                $requestIdInternal = (int) $request['id'];
                $update->bind_param('si', $status, $requestIdInternal);
                $update->execute();
                $update->close();
            }
            $chessDb->commit();
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }
        $request = chessFriendRequestWithRoom($chessDb, $requestId);
        chessQuickPlayResponse($chessDb, $userId, $request);
    }

    if ($action === 'close_room') {
        $roomPublicId = chessRoomValidatePublicId($payload['roomId'] ?? '');
        $chessDb->begin_transaction();
        try {
            $room = chessFriendTableFind($chessDb, $roomPublicId, true);
            if ($room === null) {
                chessApiError('room_not_found', 'This Quick Play table no longer exists.', 404);
            }
            if ((int) $room['created_by'] !== $userId) {
                chessApiError('table_owner_required', 'Only the table owner can close it.', 403);
            }
            if ((string) $room['status'] === 'waiting') {
                $roomId = (int) $room['id'];
                $cancel = $chessDb->prepare(
                    "UPDATE chess_room_join_requests SET status = 'cancelled', resolved_at = UTC_TIMESTAMP(3) "
                    . "WHERE room_id = ? AND status = 'countdown'"
                );
                $cancel->bind_param('i', $roomId);
                $cancel->execute();
                $cancel->close();

                $close = $chessDb->prepare(
                    "UPDATE chess_rooms SET status = 'closed', table_code = NULL, access_code_hash = NULL, "
                    . 'updated_at = UTC_TIMESTAMP() WHERE id = ?'
                );
                $close->bind_param('i', $roomId);
                $close->execute();
                $close->close();
            }
            $chessDb->commit();
        } catch (Throwable $error) {
            try {
                $chessDb->rollback();
            } catch (Throwable) {
            }
            throw $error;
        }
        chessQuickPlayResponse($chessDb, $userId);
    }

    chessApiError('invalid_action', 'Choose a valid Quick Play action.', 422);
} catch (Throwable $error) {
    error_log('[NN Chess Quick Play][' . chessApiRequestId() . '] ' . $error->getMessage());
    chessApiError('service_unavailable', 'Quick Play is temporarily unavailable.', 503);
}

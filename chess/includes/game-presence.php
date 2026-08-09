<?php
declare(strict_types=1);

/**
 * Authoritative online-table presence and match chat helpers.
 *
 * Presence is unique per game/user, so opening multiple tabs never inflates
 * the table count. Rows expire naturally when a tab stops polling.
 */
const CHESS_GAME_PRESENCE_TTL_SECONDS = 20;
const CHESS_GAME_CHAT_MAX_LENGTH = 300;
const CHESS_GAME_CHAT_PAGE_SIZE = 50;

function chessGamePresenceSchemaReady(mysqli $database): bool
{
    static $ready = [];
    $key = spl_object_id($database);
    if (array_key_exists($key, $ready)) {
        return $ready[$key];
    }

    try {
        $statement = $database->prepare('SELECT game_id FROM chess_game_presence LIMIT 0');
        $statement->execute();
        $statement->close();
        $statement = $database->prepare('SELECT id FROM chess_game_chat_messages LIMIT 0');
        $statement->execute();
        $statement->close();
        return $ready[$key] = true;
    } catch (Throwable) {
        return $ready[$key] = false;
    }
}

function chessGamePresenceRequireSchema(mysqli $database): void
{
    if (!chessGamePresenceSchemaReady($database)) {
        chessApiError(
            'game_presence_unavailable',
            'Table presence is temporarily unavailable. Please try again shortly.',
            503
        );
    }
}

function chessGamePresenceRole(string $role): string
{
    return $role === 'player' ? 'player' : 'spectator';
}

function chessGamePresenceTouch(mysqli $database, int $gameId, int $userId, string $role): bool
{
    if ($gameId < 1 || $userId < 1 || !chessGamePresenceSchemaReady($database)) {
        return false;
    }

    $role = chessGamePresenceRole($role);
    $insert = $database->prepare(
        'INSERT IGNORE INTO chess_game_presence '
        . '(game_id, user_id, role, joined_at, last_seen_at) '
        . 'VALUES (?, ?, ?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3))'
    );
    $insert->bind_param('iis', $gameId, $userId, $role);
    $insert->execute();
    $isNew = $insert->affected_rows === 1;
    $insert->close();

    $update = $database->prepare(
        'UPDATE chess_game_presence SET role = ?, last_seen_at = UTC_TIMESTAMP(3) '
        . 'WHERE game_id = ? AND user_id = ?'
    );
    $update->bind_param('sii', $role, $gameId, $userId);
    $update->execute();
    $update->close();

    if ($isNew) {
        $name = chessGamePresenceUserName($database, $userId);
        if ($name !== '') {
            chessGameChatInsert($database, $gameId, $userId, $name . ' joined the table', true);
        }
    }

    return $isNew;
}

function chessGamePresenceLeave(mysqli $database, int $gameId, int $userId): void
{
    if ($gameId < 1 || $userId < 1 || !chessGamePresenceSchemaReady($database)) {
        return;
    }
    $statement = $database->prepare(
        'DELETE FROM chess_game_presence WHERE game_id = ? AND user_id = ?'
    );
    $statement->bind_param('ii', $gameId, $userId);
    $statement->execute();
    $statement->close();
}

function chessGamePresenceUserName(mysqli $database, int $userId): string
{
    $statement = $database->prepare('SELECT display_name FROM chess_users WHERE id = ? LIMIT 1');
    $statement->bind_param('i', $userId);
    $statement->execute();
    $name = (string) ($statement->get_result()->fetch_assoc()['display_name'] ?? '');
    $statement->close();
    return trim($name);
}

function chessGamePresenceList(mysqli $database, int $gameId): array
{
    if ($gameId < 1 || !chessGamePresenceSchemaReady($database)) {
        return [];
    }

    $statement = $database->prepare(
        'SELECT p.role, p.last_seen_at, u.public_id, u.display_name, u.avatar_url, '
        . 'u.player_title, u.account_type '
        . 'FROM chess_game_presence p '
        . 'INNER JOIN chess_users u ON u.id = p.user_id '
        . 'WHERE p.game_id = ? '
        . 'AND p.last_seen_at >= UTC_TIMESTAMP(3) - INTERVAL '
        . CHESS_GAME_PRESENCE_TTL_SECONDS . ' SECOND '
        . "AND u.status = 'active' "
        . "ORDER BY CASE WHEN p.role = 'player' THEN 0 ELSE 1 END, p.joined_at ASC"
    );
    $statement->bind_param('i', $gameId);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();

    return array_map(static fn(array $row): array => [
        'id' => (string) $row['public_id'],
        'displayName' => (string) $row['display_name'],
        'avatarUrl' => (string) ($row['avatar_url'] ?? ''),
        'title' => (string) ($row['player_title'] ?? 'Rookie'),
        'accountType' => (string) ($row['account_type'] ?? 'guest'),
        'role' => (string) $row['role'],
        'isSpectator' => (string) $row['role'] === 'spectator',
        'lastSeenAt' => (string) $row['last_seen_at'],
    ], $rows);
}

function chessGamePresenceActiveMatch(mysqli $database, int $userId): ?array
{
    if ($userId < 1) {
        return null;
    }
    $statement = $database->prepare(
        'SELECT g.public_id, g.status, g.white_user_id, g.black_user_id, '
        . 'g.room_id, r.allow_spectators '
        . 'FROM chess_games g '
        . 'LEFT JOIN chess_rooms r ON r.id = g.room_id '
        . "WHERE g.status = 'active' AND (g.white_user_id = ? OR g.black_user_id = ?) "
        . 'ORDER BY g.started_at DESC, g.id DESC LIMIT 1'
    );
    $statement->bind_param('ii', $userId, $userId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
    if ($row === null) {
        return null;
    }

    return [
        'gameId' => (string) $row['public_id'],
        'status' => (string) $row['status'],
        'role' => (int) $row['white_user_id'] === $userId || (int) $row['black_user_id'] === $userId
            ? 'player'
            : 'spectator',
        'allowSpectators' => $row['allow_spectators'] === null || (bool) $row['allow_spectators'],
    ];
}

function chessGamePresenceIsPlayer(array $game, int $userId): bool
{
    return $userId > 0
        && ($userId === (int) ($game['white_user_id'] ?? 0)
            || $userId === (int) ($game['black_user_id'] ?? 0));
}

function chessGamePresenceCanSpectate(array $game): bool
{
    return $game['allow_spectators'] === null || (bool) ($game['allow_spectators'] ?? true);
}

function chessGameChatNormalize(mixed $value): string
{
    $message = trim(preg_replace('/\\s+/u', ' ', (string) $value) ?? '');
    $length = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
    if ($message === '' || $length > CHESS_GAME_CHAT_MAX_LENGTH) {
        chessApiError('invalid_table_message', 'Enter a message up to 300 characters.', 422);
    }
    return $message;
}

function chessGameChatInsert(
    mysqli $database,
    int $gameId,
    int $userId,
    string $message,
    bool $system = false
): int {
    if ($gameId < 1 || $userId < 1 || !chessGamePresenceSchemaReady($database)) {
        return 0;
    }
    $statement = $database->prepare(
        'INSERT INTO chess_game_chat_messages '
        . '(game_id, user_id, message, is_system, created_at) '
        . 'VALUES (?, ?, ?, ?, UTC_TIMESTAMP(3))'
    );
    $isSystem = $system ? 1 : 0;
    $statement->bind_param('iisi', $gameId, $userId, $message, $isSystem);
    $statement->execute();
    $id = (int) $statement->insert_id;
    $statement->close();
    return $id;
}

function chessGameChatList(mysqli $database, int $gameId, int $afterId = 0): array
{
    chessGamePresenceRequireSchema($database);
    $limit = CHESS_GAME_CHAT_PAGE_SIZE;
    if ($afterId > 0) {
        $statement = $database->prepare(
            'SELECT c.id, c.message, c.is_system, c.created_at, u.public_id, '
            . 'u.display_name, u.avatar_url, u.player_title, u.account_type '
            . 'FROM chess_game_chat_messages c INNER JOIN chess_users u ON u.id = c.user_id '
            . 'WHERE c.game_id = ? AND c.id > ? ORDER BY c.id ASC LIMIT ' . $limit
        );
        $statement->bind_param('ii', $gameId, $afterId);
    } else {
        $statement = $database->prepare(
            'SELECT c.id, c.message, c.is_system, c.created_at, u.public_id, '
            . 'u.display_name, u.avatar_url, u.player_title, u.account_type '
            . 'FROM chess_game_chat_messages c INNER JOIN chess_users u ON u.id = c.user_id '
            . 'WHERE c.game_id = ? ORDER BY c.id DESC LIMIT ' . $limit
        );
        $statement->bind_param('i', $gameId);
    }
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    if ($afterId === 0) {
        $rows = array_reverse($rows);
    }

    return array_map(static fn(array $row): array => [
        'id' => (int) $row['id'],
        'message' => (string) $row['message'],
        'isSystem' => (bool) $row['is_system'],
        'createdAt' => (string) $row['created_at'],
        'player' => [
            'id' => (string) $row['public_id'],
            'displayName' => (string) $row['display_name'],
            'avatarUrl' => (string) ($row['avatar_url'] ?? ''),
            'title' => (string) ($row['player_title'] ?? 'Rookie'),
            'accountType' => (string) ($row['account_type'] ?? 'guest'),
        ],
    ], $rows);
}

function chessGameChatSend(mysqli $database, array $game, int $userId, mixed $value): array
{
    chessGamePresenceRequireSchema($database);
    $message = chessGameChatNormalize($value);
    if (!chessGamePresenceIsPlayer($game, $userId) && !chessGamePresenceCanSpectate($game)) {
        chessApiError('spectators_not_allowed', 'Spectators are not allowed at this table.', 403);
    }
    if ((int) ($game['allow_chat'] ?? 1) !== 1) {
        chessApiError('chat_disabled', 'Table chat is disabled for this match.', 403);
    }
    $gameId = (int) $game['id'];
    $rate = $database->prepare(
        'SELECT COUNT(*) AS recent_count FROM chess_game_chat_messages '
        . 'WHERE game_id = ? AND user_id = ? AND is_system = 0 '
        . 'AND created_at >= UTC_TIMESTAMP(3) - INTERVAL 10 SECOND'
    );
    $rate->bind_param('ii', $gameId, $userId);
    $rate->execute();
    $recent = (int) ($rate->get_result()->fetch_assoc()['recent_count'] ?? 0);
    $rate->close();
    if ($recent >= 10) {
        chessApiError('table_message_rate_limited', 'You are sending messages too quickly. Please wait a moment.', 429);
    }

    chessGamePresenceTouch(
        $database,
        $gameId,
        $userId,
        chessGamePresenceIsPlayer($game, $userId) ? 'player' : 'spectator'
    );
    chessGameChatInsert($database, $gameId, $userId, $message, false);
    return chessGameChatList($database, (int) $game['id']);
}

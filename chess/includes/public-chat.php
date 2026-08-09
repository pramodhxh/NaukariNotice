<?php
declare(strict_types=1);

const CHESS_PUBLIC_CHAT_MAX_LENGTH = 300;
const CHESS_PUBLIC_CHAT_PAGE_SIZE = 10;
const CHESS_PUBLIC_CHAT_RATE_WINDOW_SECONDS = 10;

function chessEnsurePublicChatSchema(mysqli $database): void
{
    $database->query(
        "CREATE TABLE IF NOT EXISTS chess_public_chat_messages ("
        . "id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, "
        . "user_id BIGINT UNSIGNED NOT NULL, "
        . "message VARCHAR(300) NOT NULL, "
        . "created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3), "
        . "deleted_at DATETIME(3) NULL DEFAULT NULL, "
        . "PRIMARY KEY (id), "
        . "KEY idx_public_chat_created (created_at, id), "
        . "KEY idx_public_chat_user_created (user_id, created_at), "
        . "CONSTRAINT fk_public_chat_user FOREIGN KEY (user_id) REFERENCES chess_users(id) ON DELETE CASCADE"
        . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function chessPublicChatNormalizeMessage(mixed $value): string
{
    if (!is_string($value)) {
        chessApiError('invalid_message', 'Enter a valid chat message.', 422);
    }

    $message = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    if ($message === '') {
        chessApiError('empty_message', 'Message cannot be empty.', 422);
    }

    $length = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
    if ($length > CHESS_PUBLIC_CHAT_MAX_LENGTH) {
        chessApiError('message_too_long', 'Message must be 300 characters or fewer.', 422);
    }

    return $message;
}

function chessPublicChatMessageRow(array $row): array
{
    return [
        'id' => (string) $row['id'],
        'player' => [
            'id' => (string) $row['public_id'],
            'displayName' => (string) $row['display_name'],
            'avatarUrl' => (string) ($row['avatar_url'] ?? ''),
            'title' => (string) ($row['player_title'] ?? 'Rookie'),
            'rating' => (int) ($row['rating'] ?? 1200),
        ],
        'message' => (string) $row['message'],
        'createdAt' => gmdate(DATE_ATOM, strtotime((string) $row['created_at'] . ' UTC')),
    ];
}

function chessPublicChatList(mysqli $database, int $afterId = 0, int $beforeId = 0): array
{
    chessEnsurePublicChatSchema($database);
    $afterId = max(0, $afterId);
    $beforeId = max(0, $beforeId);
    $reverse = false;

    if ($afterId > 0) {
        $statement = $database->prepare(
            'SELECT m.id, m.message, m.created_at, u.public_id, u.display_name, u.avatar_url, u.player_title, u.rating '
            . 'FROM chess_public_chat_messages m '
            . 'INNER JOIN chess_users u ON u.id = m.user_id '
            . 'WHERE m.deleted_at IS NULL AND m.id > ? '
            . 'ORDER BY m.id ASC LIMIT 100'
        );
        $statement->bind_param('i', $afterId);
    } elseif ($beforeId > 0) {
        $statement = $database->prepare(
            'SELECT m.id, m.message, m.created_at, u.public_id, u.display_name, u.avatar_url, u.player_title, u.rating '
            . 'FROM chess_public_chat_messages m '
            . 'INNER JOIN chess_users u ON u.id = m.user_id '
            . 'WHERE m.deleted_at IS NULL AND m.id < ? '
            . 'ORDER BY m.id DESC LIMIT ?'
        );
        $limit = CHESS_PUBLIC_CHAT_PAGE_SIZE;
        $statement->bind_param('ii', $beforeId, $limit);
        $reverse = true;
    } else {
        $statement = $database->prepare(
            'SELECT * FROM ('
            . 'SELECT m.id, m.message, m.created_at, u.public_id, u.display_name, u.avatar_url, u.player_title, u.rating '
            . 'FROM chess_public_chat_messages m '
            . 'INNER JOIN chess_users u ON u.id = m.user_id '
            . 'WHERE m.deleted_at IS NULL ORDER BY m.id DESC LIMIT ?'
            . ') recent ORDER BY id ASC'
        );
        $limit = CHESS_PUBLIC_CHAT_PAGE_SIZE;
        $statement->bind_param('i', $limit);
    }

    $statement->execute();
    $result = $statement->get_result();
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = chessPublicChatMessageRow($row);
    }
    $statement->close();

    if ($reverse) {
        $messages = array_reverse($messages);
    }

    return $messages;
}

function chessPublicChatSend(mysqli $database, int $userId, string $message): array
{
    chessEnsurePublicChatSchema($database);

    $cutoff = gmdate('Y-m-d H:i:s', time() - CHESS_PUBLIC_CHAT_RATE_WINDOW_SECONDS);
    $rate = $database->prepare(
        'SELECT COUNT(*) AS recent_count FROM chess_public_chat_messages '
        . 'WHERE user_id = ? AND deleted_at IS NULL AND created_at >= ?'
    );
    $rate->bind_param('is', $userId, $cutoff);
    $rate->execute();
    $recent = (int) ($rate->get_result()->fetch_assoc()['recent_count'] ?? 0);
    $rate->close();
    if ($recent >= 3) {
        chessApiError('chat_rate_limited', 'You are sending messages too quickly. Please wait a moment.', 429);
    }

    $statement = $database->prepare(
        'INSERT INTO chess_public_chat_messages (user_id, message, created_at) VALUES (?, ?, UTC_TIMESTAMP(3))'
    );
    $statement->bind_param('is', $userId, $message);
    $statement->execute();
    $messageId = (int) $statement->insert_id;
    $statement->close();

    $statement = $database->prepare(
        'SELECT m.id, m.message, m.created_at, u.public_id, u.display_name, u.avatar_url, u.player_title, u.rating '
        . 'FROM chess_public_chat_messages m '
        . 'INNER JOIN chess_users u ON u.id = m.user_id WHERE m.id = ? LIMIT 1'
    );
    $statement->bind_param('i', $messageId);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$row) {
        throw new RuntimeException('The new public chat message could not be loaded.');
    }

    return chessPublicChatMessageRow($row);
}

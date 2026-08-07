-- NN Chess Arena universal player profile social actions
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_friend_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_id BIGINT UNSIGNED NOT NULL,
    recipient_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    responded_at DATETIME(3) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_friend_request_pair (sender_id, recipient_id),
    KEY idx_chess_friend_recipient_status (recipient_id, status, created_at),
    CONSTRAINT fk_chess_friend_sender FOREIGN KEY (sender_id) REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_friend_recipient FOREIGN KEY (recipient_id) REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_private_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_id BIGINT UNSIGNED NOT NULL,
    recipient_id BIGINT UNSIGNED NOT NULL,
    message VARCHAR(500) NOT NULL,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    read_at DATETIME(3) NULL,
    deleted_by_sender_at DATETIME(3) NULL,
    deleted_by_recipient_at DATETIME(3) NULL,
    PRIMARY KEY (id),
    KEY idx_chess_pm_recipient_created (recipient_id, created_at, id),
    KEY idx_chess_pm_conversation_a (sender_id, recipient_id, created_at, id),
    KEY idx_chess_pm_conversation_b (recipient_id, sender_id, created_at, id),
    CONSTRAINT fk_chess_pm_sender FOREIGN KEY (sender_id) REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_pm_recipient FOREIGN KEY (recipient_id) REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

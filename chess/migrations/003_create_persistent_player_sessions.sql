-- NN Chess Arena: persistent player sessions
-- Run after 002_create_player_session_foundation.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_remember_tokens (
    selector CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash BINARY(32) NOT NULL,
    expires_at DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (selector),
    KEY idx_chess_remember_user (user_id, expires_at),
    KEY idx_chess_remember_expiry (expires_at),
    CONSTRAINT fk_chess_remember_user FOREIGN KEY (user_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

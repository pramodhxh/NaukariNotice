-- NN Chess Arena: authoritative table presence and match chat
-- Run after 009_timer_and_guest_account_merge.sql.
-- Backward-compatible: no existing game/player rows are deleted.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_game_presence (
    game_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role ENUM('player', 'spectator') NOT NULL DEFAULT 'spectator',
    joined_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    last_seen_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (game_id, user_id),
    KEY idx_chess_game_presence_live (game_id, last_seen_at),
    CONSTRAINT fk_chess_game_presence_game
        FOREIGN KEY (game_id) REFERENCES chess_games(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_game_presence_user
        FOREIGN KEY (user_id) REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_game_chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    message VARCHAR(300) NOT NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_chess_game_chat_game (game_id, id),
    CONSTRAINT fk_chess_game_chat_game
        FOREIGN KEY (game_id) REFERENCES chess_games(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_game_chat_user
        FOREIGN KEY (user_id) REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

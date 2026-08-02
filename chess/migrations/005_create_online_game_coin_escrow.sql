-- NN Chess Arena: online game coin escrow
-- Run after 004_add_social_login_profile_foundation.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_game_coin_escrows (
    game_id BIGINT UNSIGNED NOT NULL,
    stake_per_player BIGINT UNSIGNED NOT NULL DEFAULT 0,
    total_held BIGINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('held','settled','refunded') NOT NULL DEFAULT 'held',
    winner_user_id BIGINT UNSIGNED NULL,
    held_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    settled_at DATETIME NULL,
    PRIMARY KEY (game_id),
    KEY idx_chess_game_escrow_status (status, held_at),
    KEY idx_chess_game_escrow_winner (winner_user_id),
    CONSTRAINT fk_chess_game_escrow_game FOREIGN KEY (game_id)
        REFERENCES chess_games(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_game_escrow_winner FOREIGN KEY (winner_user_id)
        REFERENCES chess_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

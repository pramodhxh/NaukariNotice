-- NN Chess Arena: timer repair and safe guest-to-social account merge
-- Run after 008_add_public_chat.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.
--
-- This migration does not delete guest rows. A merged guest is retained as a
-- deleted/audit record while its playable data is moved to the social account.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_account_merges (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_user_id BIGINT UNSIGNED NOT NULL,
    target_user_id BIGINT UNSIGNED NOT NULL,
    provider ENUM('google', 'facebook') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_account_merge_source (source_user_id),
    KEY idx_chess_account_merge_target (target_user_id, created_at),
    CONSTRAINT fk_chess_account_merge_source FOREIGN KEY (source_user_id)
        REFERENCES chess_users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_chess_account_merge_target FOREIGN KEY (target_user_id)
        REFERENCES chess_users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 007 seeded clock_started_at from started_at for every active game.
-- A zero-move game must be frozen; a game with moves resumes from its last
-- committed move timestamp. Stored white_time_ms/black_time_ms remain the
-- authoritative clock snapshots.
UPDATE chess_game_runtime AS rt
INNER JOIN chess_games AS g ON g.id = rt.game_id
LEFT JOIN (
    SELECT game_id, MAX(created_at) AS last_move_at
    FROM chess_moves
    GROUP BY game_id
) AS latest ON latest.game_id = g.id
SET rt.clock_started_at = latest.last_move_at
WHERE g.status = 'active';

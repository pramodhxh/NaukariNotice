-- NN Chess Arena: complete server-authoritative online gameplay runtime
-- Run after 006_add_friend_table_workflow.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_game_runtime (
    game_id BIGINT UNSIGNED NOT NULL,
    clock_started_at DATETIME(3) NULL,
    state_version INT UNSIGNED NOT NULL DEFAULT 1,
    white_last_seen_at DATETIME(3) NULL,
    black_last_seen_at DATETIME(3) NULL,
    draw_offer_by BIGINT UNSIGNED NULL,
    draw_offer_at DATETIME(3) NULL,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (game_id),
    KEY idx_chess_game_runtime_presence (white_last_seen_at, black_last_seen_at),
    KEY idx_chess_game_runtime_draw (draw_offer_by, draw_offer_at),
    CONSTRAINT fk_chess_game_runtime_game FOREIGN KEY (game_id)
        REFERENCES chess_games(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_game_runtime_draw_user FOREIGN KEY (draw_offer_by)
        REFERENCES chess_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chess_game_runtime (game_id, clock_started_at)
SELECT id, COALESCE(started_at, created_at)
FROM chess_games
WHERE status = 'active'
ON DUPLICATE KEY UPDATE game_id = VALUES(game_id);

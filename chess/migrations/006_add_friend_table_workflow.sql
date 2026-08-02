-- NN Chess Arena: Play With Friend workflow
-- Run after 005_create_online_game_coin_escrow.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

SET @schema_name = DATABASE();

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_rooms'
          AND COLUMN_NAME = 'lobby_key'
    ),
    'SELECT 1',
    'ALTER TABLE chess_rooms ADD COLUMN lobby_key VARCHAR(32) NOT NULL DEFAULT ''awadh'' AFTER room_name'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_rooms'
          AND COLUMN_NAME = 'table_code'
    ),
    'SELECT 1',
    'ALTER TABLE chess_rooms ADD COLUMN table_code CHAR(6) NULL AFTER access_code_hash'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_rooms'
          AND COLUMN_NAME = 'move_time_seconds'
    ),
    'SELECT 1',
    'ALTER TABLE chess_rooms ADD COLUMN move_time_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 90 AFTER increment_seconds'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_rooms'
          AND COLUMN_NAME = 'allow_chat'
    ),
    'SELECT 1',
    'ALTER TABLE chess_rooms ADD COLUMN allow_chat TINYINT(1) NOT NULL DEFAULT 1 AFTER allow_spectators'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_rooms'
          AND INDEX_NAME = 'uq_chess_rooms_table_code'
    ),
    'SELECT 1',
    'ALTER TABLE chess_rooms ADD UNIQUE KEY uq_chess_rooms_table_code (table_code)'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_rooms'
          AND INDEX_NAME = 'idx_chess_rooms_lobby_status'
    ),
    'SELECT 1',
    'ALTER TABLE chess_rooms ADD KEY idx_chess_rooms_lobby_status (lobby_key, status, created_at)'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

CREATE TABLE IF NOT EXISTS chess_room_join_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    room_id BIGINT UNSIGNED NOT NULL,
    owner_id BIGINT UNSIGNED NOT NULL,
    joiner_id BIGINT UNSIGNED NOT NULL,
    status ENUM('countdown','cancelled','rejected','started','expired','failed') NOT NULL DEFAULT 'countdown',
    countdown_started_at DATETIME(3) NOT NULL,
    countdown_ends_at DATETIME(3) NOT NULL,
    game_id BIGINT UNSIGNED NULL,
    resolved_at DATETIME(3) NULL,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_room_join_request_public (public_id),
    KEY idx_chess_room_join_active (room_id, status, countdown_ends_at),
    KEY idx_chess_room_join_owner (owner_id, status, created_at),
    KEY idx_chess_room_join_joiner (joiner_id, status, created_at),
    CONSTRAINT fk_chess_room_join_room FOREIGN KEY (room_id)
        REFERENCES chess_rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_room_join_owner FOREIGN KEY (owner_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_room_join_joiner FOREIGN KEY (joiner_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_room_join_game FOREIGN KEY (game_id)
        REFERENCES chess_games(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_friendships (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    requester_id BIGINT UNSIGNED NOT NULL,
    addressee_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','accepted','blocked') NOT NULL DEFAULT 'pending',
    responded_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_friendship_pair (requester_id, addressee_id),
    KEY idx_chess_friendship_addressee (addressee_id, status),
    CONSTRAINT fk_chess_friendship_requester FOREIGN KEY (requester_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_friendship_addressee FOREIGN KEY (addressee_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_table_invites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    room_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    recipient_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','opened','accepted','declined','expired','cancelled') NOT NULL DEFAULT 'pending',
    expires_at DATETIME NOT NULL,
    opened_at DATETIME NULL,
    responded_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_table_invite_public (public_id),
    KEY idx_chess_table_invite_recipient (recipient_id, status, expires_at),
    KEY idx_chess_table_invite_room (room_id, status),
    CONSTRAINT fk_chess_table_invite_room FOREIGN KEY (room_id)
        REFERENCES chess_rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_table_invite_sender FOREIGN KEY (sender_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_table_invite_recipient FOREIGN KEY (recipient_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

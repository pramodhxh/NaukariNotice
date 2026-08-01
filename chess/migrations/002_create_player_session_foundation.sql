-- NN Chess Arena: player/session foundation
-- Run after 001_create_chess_core.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

SET @schema_name = DATABASE();

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'account_type'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN account_type ENUM(''guest'',''email'',''facebook'') NOT NULL DEFAULT ''guest'' AFTER password_hash'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

CREATE TABLE IF NOT EXISTS chess_api_rate_limits (
    rate_scope VARCHAR(50) NOT NULL,
    key_hash BINARY(32) NOT NULL,
    window_start DATETIME NOT NULL,
    request_count INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (rate_scope, key_hash, window_start),
    KEY idx_chess_rate_limits_cleanup (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'session_version'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER status'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'last_login_at'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN last_login_at DATETIME NULL AFTER last_seen_at'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

-- NN Chess Arena: social login and optional profile foundation
-- Run after 003_create_persistent_player_sessions.sql.
-- Compatible with MySQL 8 and MariaDB 10.4+.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

SET @schema_name = DATABASE();

-- Google is a first-class account type. The identity table below remains the
-- source of truth when one player links more than one provider.
SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'account_type'
          AND COLUMN_TYPE LIKE '%google%'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users MODIFY COLUMN account_type ENUM(''guest'',''email'',''facebook'',''google'') NOT NULL DEFAULT ''guest'''
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'gender'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN gender VARCHAR(30) NULL AFTER display_name'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'birth_date'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN birth_date DATE NULL AFTER gender'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'profile_status'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN profile_status VARCHAR(160) NULL AFTER birth_date'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'player_title'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN player_title VARCHAR(50) NOT NULL DEFAULT ''Rookie'' AFTER profile_status'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'email_verified_at'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN email_verified_at DATETIME NULL AFTER email'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'profile_prompt_completed_at'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN profile_prompt_completed_at DATETIME NULL AFTER last_login_at'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'recovery_warning_acknowledged_at'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN recovery_warning_acknowledged_at DATETIME NULL AFTER profile_prompt_completed_at'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

-- These timestamps ensure a later provider login never overwrites a name or
-- avatar that the player deliberately edited inside the game.
SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'display_name_customized_at'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN display_name_customized_at DATETIME NULL AFTER recovery_warning_acknowledged_at'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @statement = IF(
    EXISTS(
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = @schema_name
          AND TABLE_NAME = 'chess_users'
          AND COLUMN_NAME = 'avatar_customized_at'
    ),
    'SELECT 1',
    'ALTER TABLE chess_users ADD COLUMN avatar_customized_at DATETIME NULL AFTER display_name_customized_at'
);
PREPARE migration_statement FROM @statement;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

-- A provider user ID, not an email address, is the permanent login key.
-- This also lets one chess player safely link both Google and Facebook.
CREATE TABLE IF NOT EXISTS chess_auth_identities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    provider ENUM('google', 'facebook') NOT NULL,
    provider_user_id VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    provider_email VARCHAR(190) NULL,
    provider_email_verified TINYINT(1) NOT NULL DEFAULT 0,
    provider_name VARCHAR(120) NULL,
    provider_avatar_url VARCHAR(500) NULL,
    linked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_identity_provider_user (provider, provider_user_id),
    UNIQUE KEY uq_chess_identity_user_provider (user_id, provider),
    KEY idx_chess_identity_email (provider_email),
    CONSTRAINT fk_chess_identity_user FOREIGN KEY (user_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

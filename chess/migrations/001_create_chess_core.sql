-- NN Chess Arena core database
-- Target database: u968242288_nn_chess
-- MySQL 8 / MariaDB compatible

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS chess_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    display_name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NULL,
    password_hash VARCHAR(255) NULL,
    facebook_user_id VARCHAR(100) NULL,
    avatar_url VARCHAR(500) NULL,
    country_code CHAR(2) NULL,
    city VARCHAR(100) NULL,
    rating INT UNSIGNED NOT NULL DEFAULT 1200,
    games_played INT UNSIGNED NOT NULL DEFAULT 0,
    games_won INT UNSIGNED NOT NULL DEFAULT 0,
    games_drawn INT UNSIGNED NOT NULL DEFAULT 0,
    games_lost INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('active','suspended','deleted') NOT NULL DEFAULT 'active',
    last_seen_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_users_public_id (public_id),
    UNIQUE KEY uq_chess_users_email (email),
    UNIQUE KEY uq_chess_users_facebook (facebook_user_id),
    KEY idx_chess_users_rating (rating),
    KEY idx_chess_users_status_seen (status, last_seen_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_rooms (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    room_name VARCHAR(100) NOT NULL,
    visibility ENUM('public','friends','private') NOT NULL DEFAULT 'public',
    access_code_hash VARCHAR(255) NULL,
    entry_coins BIGINT UNSIGNED NOT NULL DEFAULT 0,
    base_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    increment_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    allow_spectators TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('waiting','playing','closed') NOT NULL DEFAULT 'waiting',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_rooms_public_id (public_id),
    KEY idx_chess_rooms_status_created (status, created_at),
    CONSTRAINT fk_chess_rooms_creator FOREIGN KEY (created_by)
        REFERENCES chess_users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_games (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    room_id BIGINT UNSIGNED NULL,
    white_user_id BIGINT UNSIGNED NOT NULL,
    black_user_id BIGINT UNSIGNED NOT NULL,
    initial_fen VARCHAR(100) NOT NULL DEFAULT 'start',
    current_fen VARCHAR(100) NOT NULL,
    pgn MEDIUMTEXT NULL,
    turn ENUM('white','black') NOT NULL DEFAULT 'white',
    status ENUM('waiting','active','completed','abandoned') NOT NULL DEFAULT 'waiting',
    result ENUM('white_win','black_win','draw','none') NOT NULL DEFAULT 'none',
    termination VARCHAR(50) NULL,
    base_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    increment_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    white_time_ms INT UNSIGNED NOT NULL DEFAULT 600000,
    black_time_ms INT UNSIGNED NOT NULL DEFAULT 600000,
    coin_stake BIGINT UNSIGNED NOT NULL DEFAULT 0,
    started_at DATETIME NULL,
    ended_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_games_public_id (public_id),
    KEY idx_chess_games_white (white_user_id, created_at),
    KEY idx_chess_games_black (black_user_id, created_at),
    KEY idx_chess_games_status (status, updated_at),
    CONSTRAINT fk_chess_games_room FOREIGN KEY (room_id)
        REFERENCES chess_rooms(id) ON DELETE SET NULL,
    CONSTRAINT fk_chess_games_white FOREIGN KEY (white_user_id)
        REFERENCES chess_users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_chess_games_black FOREIGN KEY (black_user_id)
        REFERENCES chess_users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_moves (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id BIGINT UNSIGNED NOT NULL,
    ply_number INT UNSIGNED NOT NULL,
    player_id BIGINT UNSIGNED NOT NULL,
    from_square CHAR(2) NOT NULL,
    to_square CHAR(2) NOT NULL,
    promotion CHAR(1) NULL,
    san VARCHAR(20) NOT NULL,
    fen_after VARCHAR(100) NOT NULL,
    white_time_ms INT UNSIGNED NULL,
    black_time_ms INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_moves_game_ply (game_id, ply_number),
    KEY idx_chess_moves_player (player_id),
    CONSTRAINT fk_chess_moves_game FOREIGN KEY (game_id)
        REFERENCES chess_games(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_moves_player FOREIGN KEY (player_id)
        REFERENCES chess_users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_game_invites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    recipient_id BIGINT UNSIGNED NULL,
    room_id BIGINT UNSIGNED NULL,
    invite_token_hash CHAR(64) NULL,
    status ENUM('pending','accepted','declined','expired','cancelled') NOT NULL DEFAULT 'pending',
    expires_at DATETIME NOT NULL,
    responded_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_invites_public_id (public_id),
    UNIQUE KEY uq_chess_invites_token (invite_token_hash),
    KEY idx_chess_invites_recipient_status (recipient_id, status, expires_at),
    CONSTRAINT fk_chess_invites_sender FOREIGN KEY (sender_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_invites_recipient FOREIGN KEY (recipient_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_invites_room FOREIGN KEY (room_id)
        REFERENCES chess_rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_spectators (
    game_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    kicked_at DATETIME NULL,
    PRIMARY KEY (game_id, user_id),
    CONSTRAINT fk_chess_spectators_game FOREIGN KEY (game_id)
        REFERENCES chess_games(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_spectators_user FOREIGN KEY (user_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_coin_accounts (
    user_id BIGINT UNSIGNED NOT NULL,
    balance BIGINT UNSIGNED NOT NULL DEFAULT 0,
    lifetime_earned BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_chess_coin_accounts_user FOREIGN KEY (user_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_coin_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    game_id BIGINT UNSIGNED NULL,
    transaction_type ENUM(
        'opening_bonus','daily_login','lucky_wheel','rewarded_video',
        'game_entry','game_win','game_refund','admin_adjustment'
    ) NOT NULL,
    amount BIGINT NOT NULL,
    balance_after BIGINT UNSIGNED NOT NULL,
    reference_key VARCHAR(100) NULL,
    notes VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chess_coin_reference (reference_key),
    KEY idx_chess_coin_user_created (user_id, created_at),
    CONSTRAINT fk_chess_coin_transactions_user FOREIGN KEY (user_id)
        REFERENCES chess_users(id) ON DELETE CASCADE,
    CONSTRAINT fk_chess_coin_transactions_game FOREIGN KEY (game_id)
        REFERENCES chess_games(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chess_leaderboard (
    user_id BIGINT UNSIGNED NOT NULL,
    period_key VARCHAR(20) NOT NULL DEFAULT 'all_time',
    rating INT UNSIGNED NOT NULL DEFAULT 1200,
    wins INT UNSIGNED NOT NULL DEFAULT 0,
    draws INT UNSIGNED NOT NULL DEFAULT 0,
    losses INT UNSIGNED NOT NULL DEFAULT 0,
    points INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, period_key),
    KEY idx_chess_leaderboard_period_rank (period_key, rating, points),
    CONSTRAINT fk_chess_leaderboard_user FOREIGN KEY (user_id)
        REFERENCES chess_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

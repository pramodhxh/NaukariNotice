CREATE TABLE IF NOT EXISTS chess_public_chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    message VARCHAR(300) NOT NULL,
    created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    deleted_at DATETIME(3) NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_public_chat_created (created_at, id),
    KEY idx_public_chat_user_created (user_id, created_at),
    CONSTRAINT fk_public_chat_user
        FOREIGN KEY (user_id) REFERENCES chess_users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

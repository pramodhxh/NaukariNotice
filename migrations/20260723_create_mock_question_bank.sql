CREATE TABLE IF NOT EXISTS mock_question_bank (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_tag VARCHAR(120) DEFAULT NULL,
    subject VARCHAR(120) DEFAULT NULL,
    topic VARCHAR(120) DEFAULT NULL,
    difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    question_text TEXT NOT NULL,
    explanation TEXT DEFAULT NULL,
    marks DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    negative_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_mqb_filters (status, exam_tag, subject, difficulty),
    INDEX idx_mqb_topic (topic)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_question_bank_options (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id BIGINT UNSIGNED NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_mqb_options_question FOREIGN KEY (question_id) REFERENCES mock_question_bank(id) ON DELETE CASCADE,
    INDEX idx_mqb_options_question (question_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
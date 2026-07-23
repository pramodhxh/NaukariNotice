CREATE TABLE IF NOT EXISTS mock_question_bank (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_tag VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    topic VARCHAR(150) DEFAULT NULL,
    difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    question_en TEXT NOT NULL,
    question_hi TEXT NOT NULL,
    explanation_en TEXT DEFAULT NULL,
    explanation_hi TEXT DEFAULT NULL,
    marks DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    negative_marks DECIMAL(6,2) NOT NULL DEFAULT 0.25,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_exam (exam_tag),
    INDEX idx_subject (subject),
    INDEX idx_topic (topic),
    INDEX idx_difficulty (difficulty)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_question_bank_options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    option_key ENUM('A','B','C','D') NOT NULL,
    option_en TEXT NOT NULL,
    option_hi TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_qb_option_question FOREIGN KEY (question_id) REFERENCES mock_question_bank(id) ON DELETE CASCADE,
    UNIQUE KEY uq_question_option (question_id, option_key),
    INDEX idx_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

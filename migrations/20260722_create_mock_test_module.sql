CREATE TABLE IF NOT EXISTS mock_test_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_tests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    exam_name VARCHAR(180) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    instructions TEXT DEFAULT NULL,
    duration_minutes INT UNSIGNED NOT NULL DEFAULT 30,
    marks_per_correct DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    negative_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    passing_percentage DECIMAL(5,2) NOT NULL DEFAULT 40.00,
    language VARCHAR(40) NOT NULL DEFAULT 'English',
    randomize_questions TINYINT(1) NOT NULL DEFAULT 0,
    randomize_options TINYINT(1) NOT NULL DEFAULT 0,
    show_answers TINYINT(1) NOT NULL DEFAULT 1,
    publication_status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    start_at DATETIME NULL,
    expire_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mock_tests_category FOREIGN KEY (category_id) REFERENCES mock_test_categories(id) ON DELETE SET NULL,
    INDEX idx_mock_tests_status (publication_status),
    INDEX idx_mock_tests_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_test_questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_id INT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    explanation TEXT DEFAULT NULL,
    subject VARCHAR(120) DEFAULT NULL,
    topic VARCHAR(120) DEFAULT NULL,
    difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
    marks DECIMAL(6,2) NULL,
    negative_marks DECIMAL(6,2) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mock_questions_test FOREIGN KEY (test_id) REFERENCES mock_tests(id) ON DELETE CASCADE,
    INDEX idx_mock_questions_test (test_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_test_options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id INT UNSIGNED NOT NULL,
    option_text TEXT NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_mock_options_question FOREIGN KEY (question_id) REFERENCES mock_test_questions(id) ON DELETE CASCADE,
    INDEX idx_mock_options_question (question_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_test_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_id INT UNSIGNED NOT NULL,
    session_token VARCHAR(80) NOT NULL,
    total_questions INT UNSIGNED NOT NULL DEFAULT 0,
    correct_answers INT UNSIGNED NOT NULL DEFAULT 0,
    incorrect_answers INT UNSIGNED NOT NULL DEFAULT 0,
    unanswered INT UNSIGNED NOT NULL DEFAULT 0,
    score DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    percentage DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    time_taken_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mock_attempts_test FOREIGN KEY (test_id) REFERENCES mock_tests(id) ON DELETE CASCADE,
    INDEX idx_mock_attempts_test (test_id),
    INDEX idx_mock_attempts_session (session_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_test_answers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    selected_option_id INT UNSIGNED NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    marks_awarded DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT fk_mock_answers_attempt FOREIGN KEY (attempt_id) REFERENCES mock_test_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_mock_answers_question FOREIGN KEY (question_id) REFERENCES mock_test_questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_mock_answers_option FOREIGN KEY (selected_option_id) REFERENCES mock_test_options(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_attempt_question (attempt_id, question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO mock_test_categories (name, slug) VALUES
('General Knowledge', 'general-knowledge'),
('Current Affairs', 'current-affairs'),
('SSC', 'ssc'),
('Railway', 'railway'),
('Banking', 'banking');
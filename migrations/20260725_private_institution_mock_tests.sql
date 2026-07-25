-- Private institution mock tests, student identity, enrolment and detailed result support.
-- Run once on the live database after deployment.

CREATE TABLE IF NOT EXISTS mock_test_institutes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    code VARCHAR(40) NOT NULL UNIQUE,
    logo_path VARCHAR(255) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    contact_person VARCHAR(150) DEFAULT NULL,
    email VARCHAR(190) DEFAULT NULL,
    mobile VARCHAR(20) DEFAULT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_test_students (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institute_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(180) NOT NULL,
    roll_number VARCHAR(80) NOT NULL,
    email VARCHAR(190) DEFAULT NULL,
    mobile VARCHAR(20) DEFAULT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mock_students_institute FOREIGN KEY (institute_id)
        REFERENCES mock_test_institutes(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_institute_roll (institute_id, roll_number),
    INDEX idx_mock_students_email (email),
    INDEX idx_mock_students_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mock_test_student_enrolments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    test_id INT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    allowed_attempts INT UNSIGNED NOT NULL DEFAULT 1,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mock_enrolment_test FOREIGN KEY (test_id)
        REFERENCES mock_tests(id) ON DELETE CASCADE,
    CONSTRAINT fk_mock_enrolment_student FOREIGN KEY (student_id)
        REFERENCES mock_test_students(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_test_student (test_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE mock_tests
    ADD COLUMN IF NOT EXISTS institute_id INT UNSIGNED NULL AFTER category_id,
    ADD COLUMN IF NOT EXISTS visibility ENUM('public','private') NOT NULL DEFAULT 'public' AFTER language,
    ADD COLUMN IF NOT EXISTS access_code_hash VARCHAR(255) DEFAULT NULL AFTER visibility,
    ADD COLUMN IF NOT EXISTS registration_required TINYINT(1) NOT NULL DEFAULT 0 AFTER access_code_hash,
    ADD COLUMN IF NOT EXISTS restrict_to_enrolled_students TINYINT(1) NOT NULL DEFAULT 0 AFTER registration_required,
    ADD COLUMN IF NOT EXISTS maximum_attempts INT UNSIGNED NOT NULL DEFAULT 1 AFTER restrict_to_enrolled_students,
    ADD COLUMN IF NOT EXISTS result_release_mode ENUM('immediate','manual','scheduled') NOT NULL DEFAULT 'immediate' AFTER maximum_attempts,
    ADD COLUMN IF NOT EXISTS result_release_at DATETIME NULL AFTER result_release_mode,
    ADD COLUMN IF NOT EXISTS allow_marksheet_download TINYINT(1) NOT NULL DEFAULT 1 AFTER result_release_at,
    ADD COLUMN IF NOT EXISTS show_rank TINYINT(1) NOT NULL DEFAULT 1 AFTER allow_marksheet_download,
    ADD INDEX IF NOT EXISTS idx_mock_tests_institute (institute_id),
    ADD CONSTRAINT fk_mock_tests_institute FOREIGN KEY (institute_id)
        REFERENCES mock_test_institutes(id) ON DELETE SET NULL;

ALTER TABLE mock_test_attempts
    ADD COLUMN IF NOT EXISTS student_id BIGINT UNSIGNED NULL AFTER test_id,
    ADD COLUMN IF NOT EXISTS student_name VARCHAR(180) DEFAULT NULL AFTER student_id,
    ADD COLUMN IF NOT EXISTS roll_number VARCHAR(80) DEFAULT NULL AFTER student_name,
    ADD COLUMN IF NOT EXISTS email VARCHAR(190) DEFAULT NULL AFTER roll_number,
    ADD COLUMN IF NOT EXISTS mobile VARCHAR(20) DEFAULT NULL AFTER email,
    ADD COLUMN IF NOT EXISTS started_at DATETIME NULL AFTER mobile,
    ADD COLUMN IF NOT EXISTS status ENUM('in_progress','submitted','expired') NOT NULL DEFAULT 'submitted' AFTER started_at,
    ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL AFTER status,
    ADD COLUMN IF NOT EXISTS user_agent VARCHAR(255) DEFAULT NULL AFTER ip_address,
    ADD COLUMN IF NOT EXISTS rank_position INT UNSIGNED NULL AFTER percentage,
    ADD INDEX IF NOT EXISTS idx_mock_attempts_student_test (student_id, test_id),
    ADD CONSTRAINT fk_mock_attempts_student FOREIGN KEY (student_id)
        REFERENCES mock_test_students(id) ON DELETE SET NULL;

ALTER TABLE mock_test_answers
    ADD COLUMN IF NOT EXISTS answered_at DATETIME NULL AFTER marks_awarded,
    ADD COLUMN IF NOT EXISTS time_spent_seconds INT UNSIGNED NOT NULL DEFAULT 0 AFTER answered_at,
    ADD COLUMN IF NOT EXISTS marked_for_review TINYINT(1) NOT NULL DEFAULT 0 AFTER time_spent_seconds;

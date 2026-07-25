-- Per-test access code workflow for private institute mock tests.
-- Run once on the live database after deployment.

ALTER TABLE mock_tests
    ADD COLUMN IF NOT EXISTS access_code VARCHAR(80) DEFAULT NULL AFTER visibility;

CREATE UNIQUE INDEX IF NOT EXISTS uniq_mock_test_access_code ON mock_tests (access_code);

ALTER TABLE mock_test_students
    ADD COLUMN IF NOT EXISTS class_name VARCHAR(120) DEFAULT NULL AFTER full_name,
    MODIFY COLUMN roll_number VARCHAR(80) DEFAULT NULL;

ALTER TABLE mock_test_attempts
    ADD COLUMN IF NOT EXISTS class_name VARCHAR(120) DEFAULT NULL AFTER student_name;

-- Institute access portal workflow.
-- Run once on the live database after deployment.

ALTER TABLE mock_test_students
    ADD COLUMN IF NOT EXISTS class_name VARCHAR(120) DEFAULT NULL AFTER full_name,
    MODIFY COLUMN roll_number VARCHAR(80) DEFAULT NULL;

ALTER TABLE mock_test_attempts
    ADD COLUMN IF NOT EXISTS class_name VARCHAR(120) DEFAULT NULL AFTER student_name;

-- Existing institute `code` becomes the student access code.
-- It is already unique, so no additional access-code column is required.

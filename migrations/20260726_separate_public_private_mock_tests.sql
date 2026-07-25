-- Strictly separate public mock tests from institute-private mock tests.
-- This migration preserves tests, questions, answers and attempts.

START TRANSACTION;

-- Legacy blank visibility records belong to the public module.
UPDATE mock_tests
SET visibility = 'public'
WHERE visibility IS NULL OR TRIM(visibility) = '';

-- Public tests must never inherit an institute or private access credentials.
UPDATE mock_tests
SET institute_id = NULL,
    access_code = NULL,
    access_code_hash = NULL,
    registration_required = 0,
    restrict_to_enrolled_students = 0
WHERE visibility = 'public';

-- Private tests without an institute cannot be safely exposed. Keep their data,
-- but move them to draft until an institute is assigned in the private module.
UPDATE mock_tests
SET publication_status = 'draft'
WHERE visibility = 'private'
  AND (institute_id IS NULL OR institute_id = 0);

COMMIT;

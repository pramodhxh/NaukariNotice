-- Store the state/UT selected by candidates taking public mock tests.
-- Safe to run more than once on MySQL/MariaDB.

SET @state_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'mock_test_attempts'
      AND COLUMN_NAME = 'state'
);

SET @state_column_sql := IF(
    @state_column_exists = 0,
    'ALTER TABLE mock_test_attempts ADD COLUMN state VARCHAR(100) NULL AFTER mobile',
    'SELECT 1'
);

PREPARE nn_state_stmt FROM @state_column_sql;
EXECUTE nn_state_stmt;
DEALLOCATE PREPARE nn_state_stmt;

-- Backfill any public attempts captured before this migration, when state was
-- temporarily stored in class_name for backward compatibility.
UPDATE mock_test_attempts a
JOIN mock_tests t ON t.id = a.test_id
SET a.state = NULLIF(TRIM(a.class_name), '')
WHERE (t.visibility = 'public' OR t.visibility IS NULL OR t.visibility = '')
  AND (a.state IS NULL OR TRIM(a.state) = '')
  AND a.class_name IS NOT NULL
  AND TRIM(a.class_name) <> '';

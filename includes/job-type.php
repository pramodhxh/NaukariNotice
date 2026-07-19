<?php

/**
 * Normalize a stored or submitted job type.
 */
function normalizeJobType($value): string
{
    return strtolower(trim((string) $value)) === 'private'
        ? 'private'
        : 'government';
}

/**
 * Check whether the jobs table supports public/private separation.
 */
function jobTypeColumnExists(mysqli $conn): bool
{
    try {
        $result = $conn->query("SHOW COLUMNS FROM `jobs` LIKE 'job_type'");
        return $result instanceof mysqli_result && $result->num_rows > 0;
    } catch (Throwable $exception) {
        error_log('Job type column check failed: ' . $exception->getMessage());
        return false;
    }
}

/**
 * Install the backwards-compatible job_type column from an authenticated
 * admin workflow. Existing records remain government jobs.
 */
function ensureJobTypeColumn(mysqli $conn): bool
{
    if (jobTypeColumnExists($conn)) {
        return true;
    }

    try {
        $created = $conn->query(
            "ALTER TABLE `jobs`
             ADD COLUMN `job_type` ENUM('government','private')
             NOT NULL DEFAULT 'government'
             AFTER `slug`"
        );

        if ($created) {
            return true;
        }

        error_log('Job type migration failed: ' . $conn->error);
    } catch (Throwable $exception) {
        error_log('Job type migration failed: ' . $exception->getMessage());
    }

    return jobTypeColumnExists($conn);
}

/**
 * Return a safe SQL condition for a requested job type. Public pages remain
 * backwards compatible before the authenticated admin migration is run.
 */
function jobTypeSqlCondition(
    mysqli $conn,
    string $alias,
    string $jobType
): string {
    $alias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias);
    $jobType = normalizeJobType($jobType);

    if (!jobTypeColumnExists($conn)) {
        return $jobType === 'government' ? '1=1' : '1=0';
    }

    if ($jobType === 'private') {
        return "COALESCE(NULLIF({$alias}.job_type, ''), 'government') = 'private'";
    }

    return "COALESCE(NULLIF({$alias}.job_type, ''), 'government') = 'government'";
}

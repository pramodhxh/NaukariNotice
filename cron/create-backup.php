<?php
/**
 * CLI-only scheduled backup entrypoint.
 * Usage: php cron/create-backup.php full
 *        php cron/create-backup.php database
 *        php cron/create-backup.php files
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/backup-manager.php';

$type = strtolower((string) ($argv[1] ?? 'database'));
if (!in_array($type, ['full', 'database', 'files'], true)) {
    fwrite(STDERR, "Invalid backup type. Use full, database or files.\n");
    exit(1);
}

try {
    $result = nnBackupCreate($conn, $type, 'scheduled');
    fwrite(STDOUT, "Backup created: {$result['file']}\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Backup failed: {$e->getMessage()}\n");
    exit(1);
}

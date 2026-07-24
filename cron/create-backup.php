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
require_once dirname(__DIR__) . '/includes/backup-policy.php';

$type = strtolower((string) ($argv[1] ?? 'database'));
if (!in_array($type, ['full', 'database', 'files'], true)) {
    fwrite(STDERR, "Invalid backup type. Use full, database or files.\n");
    exit(1);
}

try {
    $settings = nnBackupPolicyLoad();
    $result = nnBackupCreate($conn, $type, 'scheduled');
    if (!empty($settings['verify_after_creation'])) nnBackupVerifyFile($result['file']);
    $cleanup = nnBackupRunCleanup($settings);
    fwrite(STDOUT, "Backup created: {$result['file']}\n");
    if (!empty($cleanup['deleted'])) {
        fwrite(STDOUT, 'Cleanup removed ' . count($cleanup['deleted']) . ' backup(s) and freed ' . nnBackupHumanSize((int) $cleanup['freed_bytes']) . ".\n");
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Backup failed: {$e->getMessage()}\n");
    exit(1);
}

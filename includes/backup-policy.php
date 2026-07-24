<?php
/**
 * Backup retention, storage statistics and cleanup policy.
 * Settings are stored outside the public web root controls in storage/backups.
 */

function nnBackupPolicyDefaults(): array
{
    return [
        'cleanup_enabled' => true,
        'keep_latest' => 5,
        'delete_older_days' => 30,
        'max_folder_mb' => 2048,
        'keep_latest_full' => true,
        'keep_latest_database' => true,
        'verify_after_creation' => true,
        'delete_temp_files' => true,
    ];
}

function nnBackupPolicyFile(): string
{
    return nnBackupRoot() . '/settings.json';
}

function nnBackupPolicyLoad(): array
{
    nnBackupEnsureStorage();
    $defaults = nnBackupPolicyDefaults();
    $path = nnBackupPolicyFile();
    if (!is_file($path)) return $defaults;

    $decoded = json_decode((string) file_get_contents($path), true);
    return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
}

function nnBackupPolicySave(array $input): array
{
    $settings = [
        'cleanup_enabled' => !empty($input['cleanup_enabled']),
        'keep_latest' => max(1, min(100, (int) ($input['keep_latest'] ?? 5))),
        'delete_older_days' => max(0, min(3650, (int) ($input['delete_older_days'] ?? 30))),
        'max_folder_mb' => max(100, min(102400, (int) ($input['max_folder_mb'] ?? 2048))),
        'keep_latest_full' => !empty($input['keep_latest_full']),
        'keep_latest_database' => !empty($input['keep_latest_database']),
        'verify_after_creation' => !empty($input['verify_after_creation']),
        'delete_temp_files' => !empty($input['delete_temp_files']),
    ];

    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if (!is_string($json) || file_put_contents(nnBackupPolicyFile(), $json, LOCK_EX) === false) {
        throw new RuntimeException('Backup settings could not be saved.');
    }
    return $settings;
}

function nnBackupProtectedFiles(array $backups, array $settings): array
{
    $protected = [];
    if (!empty($settings['keep_latest_full'])) {
        foreach ($backups as $backup) {
            if (($backup['type'] ?? '') === 'full') { $protected[$backup['file']] = true; break; }
        }
    }
    if (!empty($settings['keep_latest_database'])) {
        foreach ($backups as $backup) {
            if (($backup['type'] ?? '') === 'database') { $protected[$backup['file']] = true; break; }
        }
    }
    return $protected;
}

function nnBackupCleanupTemp(): int
{
    $removed = 0;
    foreach (glob(nnBackupRoot() . '/tmp-*') ?: [] as $path) {
        if (is_dir($path)) { nnBackupDeleteTree($path); $removed++; }
    }
    return $removed;
}

function nnBackupRunCleanup(?array $settings = null, bool $force = false): array
{
    $settings ??= nnBackupPolicyLoad();
    if (!$force && empty($settings['cleanup_enabled'])) {
        return ['deleted' => [], 'freed_bytes' => 0, 'temp_removed' => 0, 'skipped' => true];
    }

    $backups = nnBackupList();
    $protected = nnBackupProtectedFiles($backups, $settings);
    $deleted = [];
    $freed = 0;
    $now = time();
    $keepLatest = max(1, (int) $settings['keep_latest']);
    $ageSeconds = max(0, (int) $settings['delete_older_days']) * 86400;

    foreach ($backups as $index => $backup) {
        $file = (string) $backup['file'];
        if (isset($protected[$file])) continue;
        $tooOld = $ageSeconds > 0 && ($now - (int) $backup['created_at']) > $ageSeconds;
        $beyondCount = $index >= $keepLatest;
        if (!$tooOld && !$beyondCount) continue;

        $path = nnBackupFilePath($file);
        $size = is_file($path) ? (int) filesize($path) : 0;
        if (is_file($path) && @unlink($path)) {
            $deleted[] = $file;
            $freed += $size;
        }
    }

    $remaining = nnBackupList();
    $maxBytes = max(100, (int) $settings['max_folder_mb']) * 1024 * 1024;
    $totalBytes = array_sum(array_map(static fn(array $b): int => (int) $b['size'], $remaining));
    if ($totalBytes > $maxBytes) {
        $protected = nnBackupProtectedFiles($remaining, $settings);
        foreach (array_reverse($remaining) as $backup) {
            if ($totalBytes <= $maxBytes) break;
            $file = (string) $backup['file'];
            if (isset($protected[$file])) continue;
            $path = nnBackupFilePath($file);
            $size = is_file($path) ? (int) filesize($path) : 0;
            if (is_file($path) && @unlink($path)) {
                $deleted[] = $file;
                $freed += $size;
                $totalBytes -= $size;
            }
        }
    }

    $tempRemoved = !empty($settings['delete_temp_files']) ? nnBackupCleanupTemp() : 0;
    return ['deleted' => $deleted, 'freed_bytes' => $freed, 'temp_removed' => $tempRemoved, 'skipped' => false];
}

function nnBackupStorageStats(): array
{
    $backups = nnBackupList();
    $total = array_sum(array_map(static fn(array $b): int => (int) $b['size'], $backups));
    return [
        'count' => count($backups),
        'total_bytes' => $total,
        'latest_at' => $backups[0]['created_at'] ?? null,
        'oldest_at' => $backups ? $backups[count($backups) - 1]['created_at'] : null,
        'verified' => count(array_filter($backups, static fn(array $b): bool => !empty($b['valid']))),
        'invalid' => count(array_filter($backups, static fn(array $b): bool => empty($b['valid']))),
    ];
}

function nnBackupVerifyFile(string $file): array
{
    $path = nnBackupFilePath($file);
    return nnBackupValidateArchive($path);
}

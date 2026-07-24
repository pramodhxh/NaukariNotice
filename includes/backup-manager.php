<?php
/**
 * NaukariNotice Backup Manager
 * Creates and restores application-generated ZIP backups without exposing them publicly.
 */

function nnBackupRoot(): string
{
    return dirname(__DIR__) . '/storage/backups';
}

function nnBackupProjectRoot(): string
{
    return dirname(__DIR__);
}

function nnBackupEnsureStorage(): void
{
    $root = nnBackupRoot();
    if (!is_dir($root) && !mkdir($root, 0750, true) && !is_dir($root)) {
        throw new RuntimeException('Backup storage directory could not be created.');
    }

    $denyFile = $root . '/.htaccess';
    if (!is_file($denyFile)) {
        @file_put_contents($denyFile, "Require all denied\nDeny from all\n");
    }

    $indexFile = $root . '/index.php';
    if (!is_file($indexFile)) {
        @file_put_contents($indexFile, "<?php http_response_code(404);\n");
    }
}

function nnBackupSafeName(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($name));
    return trim((string) $name, '-._');
}

function nnBackupFilePath(string $fileName): string
{
    $safe = nnBackupSafeName(basename($fileName));
    if ($safe === '' || !str_ends_with(strtolower($safe), '.zip')) {
        throw new RuntimeException('Invalid backup file name.');
    }

    $path = nnBackupRoot() . '/' . $safe;
    $root = realpath(nnBackupRoot());
    $parent = realpath(dirname($path));
    if ($root === false || $parent === false || $root !== $parent) {
        throw new RuntimeException('Invalid backup path.');
    }

    return $path;
}

function nnBackupExclusions(): array
{
    return [
        '.git',
        'storage/backups',
        'storage/backup-temp',
        'node_modules',
        '.idea',
        '.vscode',
        'includes/config.php',
        'includes/db.php',
        'error_log',
    ];
}

function nnBackupIsExcluded(string $relativePath): bool
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    foreach (nnBackupExclusions() as $excluded) {
        if ($relativePath === $excluded || str_starts_with($relativePath, $excluded . '/')) {
            return true;
        }
    }
    return false;
}

function nnBackupSqlValue(mysqli $conn, mixed $value): string
{
    if ($value === null) return 'NULL';
    return "'" . $conn->real_escape_string((string) $value) . "'";
}

function nnBackupWriteDatabase(mysqli $conn, string $targetFile): array
{
    $handle = fopen($targetFile, 'wb');
    if (!$handle) throw new RuntimeException('Database export file could not be created.');

    fwrite($handle, "-- NaukariNotice database backup\n");
    fwrite($handle, '-- Generated: ' . date(DATE_ATOM) . "\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

    $tablesResult = $conn->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'');
    if (!$tablesResult) {
        fclose($handle);
        throw new RuntimeException('Unable to read database tables.');
    }

    $tableCount = 0;
    $rowCount = 0;
    while ($tableRow = $tablesResult->fetch_row()) {
        $table = (string) $tableRow[0];
        $safeTable = str_replace('`', '``', $table);
        $createResult = $conn->query("SHOW CREATE TABLE `{$safeTable}`");
        $createRow = $createResult ? $createResult->fetch_assoc() : null;
        $createSql = $createRow['Create Table'] ?? null;
        if (!$createSql) continue;

        fwrite($handle, "DROP TABLE IF EXISTS `{$safeTable}`;\n{$createSql};\n\n");
        $tableCount++;

        $dataResult = $conn->query("SELECT * FROM `{$safeTable}`", MYSQLI_USE_RESULT);
        if (!$dataResult) continue;

        $fields = [];
        foreach ($dataResult->fetch_fields() as $field) {
            $fields[] = '`' . str_replace('`', '``', $field->name) . '`';
        }
        $fieldList = implode(',', $fields);
        $batch = [];
        $batchSize = 100;

        while ($row = $dataResult->fetch_assoc()) {
            $values = [];
            foreach ($row as $value) $values[] = nnBackupSqlValue($conn, $value);
            $batch[] = '(' . implode(',', $values) . ')';
            $rowCount++;

            if (count($batch) >= $batchSize) {
                fwrite($handle, "INSERT INTO `{$safeTable}` ({$fieldList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch) {
            fwrite($handle, "INSERT INTO `{$safeTable}` ({$fieldList}) VALUES\n" . implode(",\n", $batch) . ";\n");
        }
        fwrite($handle, "\n");
        $dataResult->free();
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);
    return ['tables' => $tableCount, 'rows' => $rowCount, 'bytes' => filesize($targetFile) ?: 0];
}

function nnBackupAddFiles(ZipArchive $zip, string $root, string $prefix = 'site-files'): array
{
    $count = 0;
    $bytes = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        $absolute = $item->getPathname();
        $relative = ltrim(str_replace('\\', '/', substr($absolute, strlen($root))), '/');
        if ($relative === '' || nnBackupIsExcluded($relative)) continue;

        $archivePath = $prefix . '/' . $relative;
        if ($item->isDir()) {
            $zip->addEmptyDir($archivePath);
            continue;
        }
        if (!$item->isFile() || !$item->isReadable()) continue;

        if (!$zip->addFile($absolute, $archivePath)) {
            throw new RuntimeException('Could not add file to backup: ' . $relative);
        }
        $count++;
        $bytes += (int) $item->getSize();
    }

    return ['files' => $count, 'bytes' => $bytes];
}

function nnBackupCreate(mysqli $conn, string $type = 'full', string $label = ''): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP ZipArchive extension is required.');
    }
    if (!in_array($type, ['full', 'database', 'files'], true)) {
        throw new RuntimeException('Invalid backup type.');
    }

    nnBackupEnsureStorage();
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');

    $stamp = date('Y-m-d_H-i-s');
    $labelPart = nnBackupSafeName($label);
    $fileName = 'NaukariNotice_' . ucfirst($type) . '_Backup_' . $stamp . ($labelPart !== '' ? '_' . $labelPart : '') . '.zip';
    $finalPath = nnBackupRoot() . '/' . $fileName;
    $tempDir = nnBackupRoot() . '/tmp-' . bin2hex(random_bytes(6));
    if (!mkdir($tempDir, 0750, true) && !is_dir($tempDir)) {
        throw new RuntimeException('Temporary backup directory could not be created.');
    }

    $databaseStats = null;
    $fileStats = null;
    try {
        $zip = new ZipArchive();
        if ($zip->open($finalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Backup ZIP could not be created.');
        }

        if ($type === 'full' || $type === 'database') {
            $sqlPath = $tempDir . '/database.sql';
            $databaseStats = nnBackupWriteDatabase($conn, $sqlPath);
            $zip->addFile($sqlPath, 'database.sql');
        }
        if ($type === 'full' || $type === 'files') {
            $fileStats = nnBackupAddFiles($zip, nnBackupProjectRoot());
        }

        $manifest = [
            'format' => 'naukarinotice-backup-v1',
            'site' => 'NaukariNotice',
            'type' => $type,
            'created_at' => date(DATE_ATOM),
            'php_version' => PHP_VERSION,
            'database' => $databaseStats,
            'files' => $fileStats,
            'excluded' => nnBackupExclusions(),
            'environment_files_preserved_on_restore' => ['includes/config.php', 'includes/db.php'],
        ];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();

        if (!is_file($finalPath) || filesize($finalPath) === 0) {
            throw new RuntimeException('Backup archive is empty.');
        }
    } catch (Throwable $e) {
        @unlink($finalPath);
        throw $e;
    } finally {
        nnBackupDeleteTree($tempDir);
    }

    return [
        'file' => $fileName,
        'path' => $finalPath,
        'size' => filesize($finalPath) ?: 0,
        'type' => $type,
        'database' => $databaseStats,
        'files' => $fileStats,
    ];
}

function nnBackupList(): array
{
    nnBackupEnsureStorage();
    $items = [];
    foreach (glob(nnBackupRoot() . '/*.zip') ?: [] as $path) {
        $manifest = nnBackupReadManifest($path);
        $items[] = [
            'file' => basename($path),
            'size' => filesize($path) ?: 0,
            'created_at' => filemtime($path) ?: 0,
            'type' => $manifest['type'] ?? 'unknown',
            'valid' => ($manifest['format'] ?? '') === 'naukarinotice-backup-v1',
        ];
    }
    usort($items, static fn(array $a, array $b): int => $b['created_at'] <=> $a['created_at']);
    return $items;
}

function nnBackupReadManifest(string $path): array
{
    if (!class_exists('ZipArchive') || !is_file($path)) return [];
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return [];
    $json = $zip->getFromName('manifest.json');
    $zip->close();
    if (!is_string($json)) return [];
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function nnBackupValidateArchive(string $path): array
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('PHP ZipArchive extension is required.');
    if (!is_file($path)) throw new RuntimeException('Backup file does not exist.');

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('Backup ZIP could not be opened.');
    $manifestJson = $zip->getFromName('manifest.json');
    if (!is_string($manifestJson)) {
        $zip->close();
        throw new RuntimeException('Backup manifest is missing.');
    }
    $manifest = json_decode($manifestJson, true);
    if (!is_array($manifest) || ($manifest['format'] ?? '') !== 'naukarinotice-backup-v1') {
        $zip->close();
        throw new RuntimeException('This is not a compatible NaukariNotice backup.');
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        $normalized = str_replace('\\', '/', $name);
        if ($normalized === '' || str_starts_with($normalized, '/') || preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
            $zip->close();
            throw new RuntimeException('Unsafe path found inside backup.');
        }
    }
    $zip->close();
    return $manifest;
}

function nnBackupRestoreDatabase(mysqli $conn, string $sqlFile): void
{
    $sql = file_get_contents($sqlFile);
    if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Database SQL is missing or empty.');

    if (!$conn->multi_query($sql)) {
        throw new RuntimeException('Database restore failed: ' . $conn->error);
    }
    do {
        if ($result = $conn->store_result()) $result->free();
        if (!$conn->more_results()) break;
        if (!$conn->next_result()) {
            throw new RuntimeException('Database restore failed: ' . $conn->error);
        }
    } while (true);
}

function nnBackupCopyTree(string $source, string $destination): void
{
    if (!is_dir($source)) return;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $item) {
        $relative = ltrim(str_replace('\\', '/', substr($item->getPathname(), strlen($source))), '/');
        if ($relative === '' || nnBackupIsExcluded($relative)) continue;
        $target = $destination . '/' . $relative;
        if ($item->isDir()) {
            if (!is_dir($target) && !mkdir($target, 0755, true) && !is_dir($target)) {
                throw new RuntimeException('Could not create restore directory: ' . $relative);
            }
        } else {
            $parent = dirname($target);
            if (!is_dir($parent) && !mkdir($parent, 0755, true) && !is_dir($parent)) {
                throw new RuntimeException('Could not create restore directory.');
            }
            if (!copy($item->getPathname(), $target)) {
                throw new RuntimeException('Could not restore file: ' . $relative);
            }
        }
    }
}

function nnBackupRestore(mysqli $conn, string $path): array
{
    $manifest = nnBackupValidateArchive($path);
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');

    $preRestore = nnBackupCreate($conn, 'full', 'before-restore');
    $tempDir = nnBackupRoot() . '/restore-' . bin2hex(random_bytes(6));
    if (!mkdir($tempDir, 0750, true) && !is_dir($tempDir)) {
        throw new RuntimeException('Restore staging directory could not be created.');
    }

    try {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true || !$zip->extractTo($tempDir)) {
            throw new RuntimeException('Backup could not be extracted.');
        }
        $zip->close();

        if (is_file($tempDir . '/database.sql')) {
            nnBackupRestoreDatabase($conn, $tempDir . '/database.sql');
        }
        if (is_dir($tempDir . '/site-files')) {
            nnBackupCopyTree($tempDir . '/site-files', nnBackupProjectRoot());
        }
    } finally {
        nnBackupDeleteTree($tempDir);
    }

    return ['manifest' => $manifest, 'pre_restore_backup' => $preRestore['file']];
}

function nnBackupDeleteTree(string $path): void
{
    if (!file_exists($path)) return;
    if (is_file($path) || is_link($path)) {
        @unlink($path);
        return;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($path);
}

function nnBackupHumanSize(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $value = max(0, $bytes);
    $index = 0;
    while ($value >= 1024 && $index < count($units) - 1) {
        $value /= 1024;
        $index++;
    }
    return number_format($value, $index === 0 ? 0 : 2) . ' ' . $units[$index];
}

<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

function adminId(): ?int {
    foreach (['admin_id','user_id','id'] as $key) {
        if (isset($_SESSION[$key]) && (int)$_SESSION[$key] > 0) return (int)$_SESSION[$key];
    }
    return null;
}

function adminName(): string {
    foreach (['admin_name','full_name','username'] as $key) {
        if (!empty($_SESSION[$key])) return (string)$_SESSION[$key];
    }
    return 'Administrator';
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = (string)($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(419); exit('Invalid or expired request token. Please reload the page.');
    }
}

function logAdminActivity(mysqli $conn, string $action, string $module='system', ?int $recordId=null, string $description=''): void {
    $stmt = null;

    try {
        $adminId = adminId();
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $agent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
        $stmt = $conn->prepare(
            'INSERT INTO admin_activity_logs
                (admin_id, action, module, record_id, description, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        if (!$stmt) {
            error_log('Admin activity logging unavailable: ' . $conn->error);
            return;
        }

        $stmt->bind_param(
            'ississs',
            $adminId,
            $action,
            $module,
            $recordId,
            $description,
            $ip,
            $agent
        );
        $stmt->execute();
    } catch (Throwable $exception) {
        // Audit logging must never break the administrator's primary action.
        error_log('Admin activity logging failed: ' . $exception->getMessage());
    } finally {
        if ($stmt instanceof mysqli_stmt) {
            $stmt->close();
        }
    }
}

function cleanPosition($value): ?int {
    if ($value === '' || $value === null) return null;
    $n=(int)$value; return ($n>=1 && $n<=10) ? $n : null;
}

function positionSelect(string $name, $selected=null): string {
    $selected=cleanPosition($selected);
    $html='<select name="'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'" class="form-select"><option value="">Automatic</option>';
    for($i=1;$i<=10;$i++) $html.='<option value="'.$i.'"'.($selected===$i?' selected':'').'>Position '.$i.'</option>';
    return $html.'</select>';
}

function clearDuplicateJobPosition(mysqli $conn, string $column, ?int $position, int $excludeId=0): void {
    $allowed=['latest_job_position','admit_card_position','result_position','answer_key_position','syllabus_position'];
    if (!$position || !in_array($column,$allowed,true)) return;
    $sql="UPDATE jobs SET {$column}=NULL WHERE {$column}=? AND id<>?";
    $stmt=$conn->prepare($sql); if($stmt){$stmt->bind_param('ii',$position,$excludeId);$stmt->execute();$stmt->close();}
}

function redirectWithMessage(string $url, string $message, string $type='success'): void {
    $separator = str_contains($url, '?') ? '&' : '?';
    $location = $url . $separator . http_build_query([
        'message' => $message,
        'type' => $type,
    ]);

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    header('Location: ' . $location, true, 303);
    exit;
}

function ensureJobRevisionsTable(mysqli $conn): bool {
    $sql = "CREATE TABLE IF NOT EXISTS job_revisions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        job_id INT NOT NULL,
        admin_id INT NULL,
        snapshot LONGTEXT NOT NULL,
        change_summary VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_revision_job_created (job_id, created_at),
        KEY idx_revision_admin (admin_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        return $conn->query($sql) === true;
    } catch (Throwable $exception) {
        error_log('Unable to initialize job_revisions table: ' . $exception->getMessage());
        return false;
    }
}

function saveJobRevision(mysqli $conn, int $jobId, array $snapshot, string $summary = 'Job updated'): void {
    if ($jobId <= 0 || !ensureJobRevisionsTable($conn)) {
        return;
    }

    try {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            throw new RuntimeException('Could not encode the job snapshot.');
        }

        $adminId = adminId();
        $summary = substr(trim($summary), 0, 255);
        $stmt = $conn->prepare(
            'INSERT INTO job_revisions (job_id, admin_id, snapshot, change_summary)
             VALUES (?, ?, ?, ?)'
        );

        if (!$stmt) {
            throw new RuntimeException($conn->error);
        }

        $stmt->bind_param('iiss', $jobId, $adminId, $json, $summary);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $exception) {
        // Revision history is useful, but must not break a successful job update.
        error_log('Saving job revision failed: ' . $exception->getMessage());
    }
}

function ensureContentRevisionsTable(mysqli $conn): bool {
    $sql = "CREATE TABLE IF NOT EXISTS content_revisions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        source_table VARCHAR(64) NOT NULL,
        source_id INT NOT NULL,
        content_type VARCHAR(64) NOT NULL,
        content_title VARCHAR(255) NOT NULL,
        admin_id INT NULL,
        snapshot LONGTEXT NOT NULL,
        change_summary VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_content_revision_source (source_table, source_id, created_at),
        KEY idx_content_revision_type (content_type, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        return $conn->query($sql) === true;
    } catch (Throwable $exception) {
        error_log('Unable to initialize content_revisions table: ' . $exception->getMessage());
        return false;
    }
}

function saveContentRevision(
    mysqli $conn,
    string $sourceTable,
    int $sourceId,
    string $contentType,
    string $title,
    array $snapshot,
    string $summary = 'Content updated'
): void {
    $allowedTables = ['manual_contents', 'syllabus'];

    if (
        $sourceId <= 0
        || !in_array($sourceTable, $allowedTables, true)
        || !ensureContentRevisionsTable($conn)
    ) {
        return;
    }

    try {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Could not encode the content snapshot.');
        }

        $adminId = adminId();
        $contentType = substr(trim($contentType), 0, 64);
        $title = substr(trim($title), 0, 255);
        $summary = substr(trim($summary), 0, 255);
        $stmt = $conn->prepare(
            'INSERT INTO content_revisions
                (source_table, source_id, content_type, content_title, admin_id, snapshot, change_summary)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        if (!$stmt) {
            throw new RuntimeException($conn->error);
        }

        $stmt->bind_param(
            'sississ',
            $sourceTable,
            $sourceId,
            $contentType,
            $title,
            $adminId,
            $json,
            $summary
        );
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $exception) {
        error_log('Saving content revision failed: ' . $exception->getMessage());
    }
}

function ensureMediaFilesTable(mysqli $conn): bool {
    $sql = "CREATE TABLE IF NOT EXISTS media_files (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        file_name VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        file_type ENUM('image','pdf') NOT NULL,
        mime_type VARCHAR(100) NOT NULL,
        file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
        alt_text VARCHAR(500) NOT NULL DEFAULT '',
        uploaded_by INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_media_type_created (file_type, created_at),
        KEY idx_media_uploaded_by (uploaded_by)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if ($conn->query($sql)) {
        return true;
    }

    error_log('Unable to initialize media_files table: ' . $conn->error);
    return false;
}

?>
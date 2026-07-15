<?php
function nnVisitorHash(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return hash('sha256', $ip . '|' . $ua . '|' . date('Y-m-d'));
}
function nnTrackPageView(mysqli $conn, string $type, ?int $recordId = null): void {
    $path = substr($_SERVER['REQUEST_URI'] ?? '', 0, 500);
    $ref = substr($_SERVER['HTTP_REFERER'] ?? '', 0, 500);
    $hash = nnVisitorHash();
    $stmt = $conn->prepare('INSERT INTO site_page_views(page_type,record_id,path,referrer,visitor_hash) VALUES(?,?,?,?,?)');
    if ($stmt) { $stmt->bind_param('sisss',$type,$recordId,$path,$ref,$hash); $stmt->execute(); $stmt->close(); }
    if ($type === 'job' && $recordId) {
        $u = $conn->prepare('UPDATE jobs SET view_count=view_count+1 WHERE id=?');
        if ($u) { $u->bind_param('i',$recordId); $u->execute(); $u->close(); }
    }
}
function nnSeoScore(array $job): int {
    $checks = [
        !empty($job['title']), !empty($job['slug']), !empty($job['qualification']),
        !empty($job['age_limit']), !empty($job['important_dates']),
        !empty($job['notification_link']) || !empty($job['notification_pdf']),
        !empty($job['official_website']), !empty($job['apply_link']),
        !empty($job['meta_description'] ?? ''), !empty($job['vacancy_details'] ?? '')
    ];
    return (int) round(array_sum(array_map(fn($v)=>(int)$v,$checks)) / count($checks) * 100);
}
function nnCreateRevision(mysqli $conn, int $jobId, array $snapshot, ?int $adminId, string $summary='Job updated'): void {
    $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $stmt = $conn->prepare('INSERT INTO job_revisions(job_id,admin_id,snapshot,change_summary) VALUES(?,?,?,?)');
    if (!$stmt) return;
    $stmt->bind_param('iiss',$jobId,$adminId,$json,$summary);
    $stmt->execute();
    $rid = $stmt->insert_id;
    $stmt->close();
    $u=$conn->prepare('UPDATE jobs SET last_revision_id=? WHERE id=?');
    if($u){$u->bind_param('ii',$rid,$jobId);$u->execute();$u->close();}
}
function nnPublishScheduled(mysqli $conn): int {
    $sql="UPDATE jobs SET publication_status='published', published_at=NOW(), scheduled_at=NULL WHERE publication_status='draft' AND scheduled_at IS NOT NULL AND scheduled_at<=NOW() AND deleted_at IS NULL";
    return $conn->query($sql) ? $conn->affected_rows : 0;
}

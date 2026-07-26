<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$pageTitle = 'Content Link Audit';

function claH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function claTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    try {
        $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
        return $result instanceof mysqli_result && $result->num_rows > 0;
    } catch (Throwable $exception) {
        return false;
    }
}

function claColumns(mysqli $conn, string $table): array
{
    if (!claTableExists($conn, $table)) return [];
    $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $columns = [];
    try {
        $result = $conn->query("SHOW COLUMNS FROM `{$safe}`");
        while ($result instanceof mysqli_result && $row = $result->fetch_assoc()) {
            $columns[] = (string) ($row['Field'] ?? '');
        }
    } catch (Throwable $exception) {
        return [];
    }
    return $columns;
}

function claTypeLabel(string $type): string
{
    return match ($type) {
        'admit_card' => 'Admit Card',
        'result' => 'Result',
        'syllabus' => 'Syllabus',
        'answer_key' => 'Answer Key',
        'admission' => 'Admission',
        'scholarship' => 'Scholarship',
        'scheme' => 'Government Scheme',
        'important_link' => 'Important Link',
        default => ucwords(str_replace('_', ' ', $type)),
    };
}

function claEditUrl(array $row): string
{
    $type = (string) ($row['content_type'] ?? '');
    $file = match ($type) {
        'admit_card' => 'edit-content.php',
        'result' => 'edit-result-content.php',
        default => 'edit-universal-content.php',
    };
    return rtrim(SITE_URL, '/') . '/admin/content/' . $file . '?id=' . (int) ($row['id'] ?? 0);
}

function claIsPlaceholder(string $value): bool
{
    $normal = strtolower(trim($value));
    $normal = rtrim($normal, '/');
    if ($normal === '') return false;

    $exact = [
        '#', 'javascript:void(0)', 'javascript:void(0);', 'javascript:;',
        'http:', 'https:', 'http://', 'https://', 'www.',
        'n/a', 'na', 'none', 'null', 'coming soon', 'update soon',
        'available soon', 'link', 'url', 'test', 'demo', 'sample'
    ];
    if (in_array($normal, $exact, true)) return true;

    return (bool) preg_match('~^(?:https?://)?(?:www\.)?(?:example\.com|example\.org|official-site\.gov\.in)(?:/.*)?$~i', $normal);
}

function claUrlIssue(string $value): string
{
    $value = trim($value);
    if ($value === '') return '';
    if (claIsPlaceholder($value)) return 'Placeholder value is saved instead of a working link.';
    if (preg_match('/^javascript:/i', $value)) return 'Unsafe JavaScript URL is not allowed.';
    if (preg_match('/\s/', $value)) return 'URL contains spaces.';
    if (str_starts_with(strtolower($value), 'www.')) return 'URL is missing https:// at the beginning.';
    if (str_starts_with($value, '/') || str_starts_with($value, 'uploads/')) return '';

    if (!filter_var($value, FILTER_VALIDATE_URL)) return 'URL format is invalid.';
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) return 'Only http:// or https:// links should be used.';
    return '';
}

function claAddIssue(array &$issues, array $row, string $field, string $value, string $message, string $severity = 'warning'): void
{
    $issues[] = [
        'content_id' => (int) ($row['id'] ?? 0),
        'content_type' => (string) ($row['content_type'] ?? ''),
        'title' => (string) ($row['title'] ?? 'Untitled content'),
        'status' => (string) ($row['publication_status'] ?? ''),
        'field' => $field,
        'value' => $value,
        'message' => $message,
        'severity' => $severity,
        'edit_url' => claEditUrl($row),
    ];
}

$statusFilter = (string) ($_GET['status'] ?? 'published');
if (!in_array($statusFilter, ['all', 'published', 'draft'], true)) $statusFilter = 'published';
$typeFilter = (string) ($_GET['type'] ?? 'all');
$allowedTypes = ['all','admit_card','result','syllabus','answer_key','admission','scholarship','scheme','important_link'];
if (!in_array($typeFilter, $allowedTypes, true)) $typeFilter = 'all';

$issues = [];
$pagesScanned = 0;
$linksChecked = 0;
$cleanPages = 0;
$scanError = '';

try {
    $columns = claColumns($conn, 'manual_contents');
    if ($columns === []) throw new RuntimeException('manual_contents table is unavailable.');

    $wanted = ['id','content_type','title','publication_status','download_link','result_link_2','result_link_3','apply_link','notification_link','notification_pdf','official_website'];
    $selected = array_values(array_intersect($wanted, $columns));
    $sql = 'SELECT ' . implode(', ', array_map(static fn($column) => '`' . $column . '`', $selected)) . ' FROM manual_contents';
    $where = [];
    if ($statusFilter !== 'all' && in_array('publication_status', $columns, true)) {
        $where[] = "publication_status='" . $conn->real_escape_string($statusFilter) . "'";
    }
    if ($typeFilter !== 'all' && in_array('content_type', $columns, true)) {
        $where[] = "content_type='" . $conn->real_escape_string($typeFilter) . "'";
    }
    if ($where !== []) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY id DESC';

    $result = $conn->query($sql);
    while ($result instanceof mysqli_result && $row = $result->fetch_assoc()) {
        $pagesScanned++;
        $before = count($issues);
        $standardFields = [
            'download_link' => 'Primary / Download Link',
            'result_link_2' => 'Result Server 2',
            'result_link_3' => 'Result Server 3',
            'apply_link' => 'Apply Link',
            'notification_link' => 'Notification Direct Link',
            'official_website' => 'Official Website',
        ];

        $seenUrls = [];
        foreach ($standardFields as $field => $label) {
            if (!array_key_exists($field, $row)) continue;
            $value = trim((string) ($row[$field] ?? ''));
            if ($value === '') continue;
            $linksChecked++;
            $problem = claUrlIssue($value);
            if ($problem !== '') claAddIssue($issues, $row, $label, $value, $problem, 'urgent');
            $key = strtolower(rtrim($value, '/'));
            if ($key !== '') {
                if (isset($seenUrls[$key])) claAddIssue($issues, $row, $label, $value, 'This URL is duplicated in another link field on the same page.');
                $seenUrls[$key] = true;
            }
        }

        if (array_key_exists('notification_pdf', $row)) {
            $pdf = trim((string) ($row['notification_pdf'] ?? ''));
            if ($pdf !== '') {
                $linksChecked++;
                $safeName = basename($pdf);
                $pdfPath = dirname(__DIR__, 2) . '/uploads/pdf/' . $safeName;
                if ($safeName !== $pdf) {
                    claAddIssue($issues, $row, 'Uploaded Notification PDF', $pdf, 'Stored PDF value contains an unexpected path.', 'urgent');
                } elseif (!is_file($pdfPath)) {
                    claAddIssue($issues, $row, 'Uploaded Notification PDF', $pdf, 'The PDF filename is stored, but the file is missing from uploads/pdf/.', 'urgent');
                }
            }
        }

        if (claTableExists($conn, 'manual_content_links')) {
            $stmt = $conn->prepare('SELECT link_title,link_text,link_url FROM manual_content_links WHERE content_id=? ORDER BY sort_order,id');
            $contentId = (int) $row['id'];
            $stmt->bind_param('i', $contentId);
            $stmt->execute();
            $customResult = $stmt->get_result();
            while ($customResult && $link = $customResult->fetch_assoc()) {
                $linksChecked++;
                $title = trim((string) ($link['link_title'] ?? ''));
                $button = trim((string) ($link['link_text'] ?? ''));
                $url = trim((string) ($link['link_url'] ?? ''));

                if ($url === '') {
                    claAddIssue($issues, $row, 'Custom Important Link', '', 'Custom link row has no URL.', 'urgent');
                    continue;
                }
                $problem = claUrlIssue($url);
                if ($problem !== '') claAddIssue($issues, $row, 'Custom Important Link', $url, $problem, 'urgent');
                if ($title === '') claAddIssue($issues, $row, 'Custom Link Title', $url, 'Link title is empty; add the text shown in the left column.');
                if ($button === '') claAddIssue($issues, $row, 'Custom Button Text', $url, 'Button text is empty; add text such as Download PDF or Open Link.');

                $key = strtolower(rtrim($url, '/'));
                if (isset($seenUrls[$key])) claAddIssue($issues, $row, 'Custom Important Link', $url, 'This URL is duplicated elsewhere on the same page.');
                $seenUrls[$key] = true;
            }
            $stmt->close();
        }

        if (count($issues) === $before) $cleanPages++;
    }
} catch (Throwable $exception) {
    $scanError = $exception->getMessage();
}

usort($issues, static function (array $a, array $b): int {
    $rank = ['urgent' => 0, 'warning' => 1];
    return ($rank[$a['severity']] ?? 2) <=> ($rank[$b['severity']] ?? 2);
});
$urgentCount = count(array_filter($issues, static fn($issue) => $issue['severity'] === 'urgent'));
$warningCount = count($issues) - $urgentCount;

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<style>
.cla-hero{padding:24px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#0f4c5c,#0f766e 58%,#2563eb);box-shadow:0 14px 36px rgba(15,118,110,.22)}
.cla-card{border:0;border-radius:16px;box-shadow:0 8px 25px rgba(15,23,42,.07)}.cla-number{font-size:1.8rem;font-weight:850}.cla-value{max-width:340px;overflow-wrap:anywhere;font-size:.78rem;color:#64748b}.cla-field{font-size:.78rem;font-weight:800;text-transform:uppercase;letter-spacing:.03em}.cla-note{border-left:5px solid #0d6efd;background:#eff6ff}
</style>
<div class="container-fluid px-0">
    <section class="cla-hero d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4">
        <div><h2 class="mb-1"><i class="bi bi-link-45deg me-2"></i>Important Links &amp; Notification Audit</h2><p class="mb-0 opacity-75">Check saved URLs, placeholder values, duplicate links and missing uploaded notification PDFs.</p></div>
        <a class="btn btn-light" href="<?=claH(SITE_URL)?>/admin/content/manage-content.php"><i class="bi bi-file-earmark-richtext me-1"></i>Manage Content</a>
    </section>

    <?php if ($scanError !== ''): ?><div class="alert alert-danger"><?=claH($scanError)?></div><?php endif; ?>
    <div class="alert cla-note"><strong>Read-only audit:</strong> this page does not change or delete content. Use the Edit button to correct a reported field.</div>

    <form method="get" class="card cla-card mb-4"><div class="card-body"><div class="row g-3 align-items-end">
        <div class="col-md-5"><label class="form-label fw-semibold">Content Type</label><select class="form-select" name="type"><option value="all">All content types</option><?php foreach (array_slice($allowedTypes,1) as $type): ?><option value="<?=claH($type)?>" <?=$typeFilter===$type?'selected':''?>><?=claH(claTypeLabel($type))?></option><?php endforeach; ?></select></div>
        <div class="col-md-5"><label class="form-label fw-semibold">Status</label><select class="form-select" name="status"><option value="published" <?=$statusFilter==='published'?'selected':''?>>Published</option><option value="draft" <?=$statusFilter==='draft'?'selected':''?>>Draft</option><option value="all" <?=$statusFilter==='all'?'selected':''?>>All</option></select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Run Audit</button></div>
    </div></div></form>

    <div class="row g-3 mb-4">
        <?php $metrics=[['Pages Scanned',$pagesScanned,'bi-files'],['Links Checked',$linksChecked,'bi-link-45deg'],['Clean Pages',$cleanPages,'bi-check-circle'],['Urgent',$urgentCount,'bi-exclamation-triangle'],['Warnings',$warningCount,'bi-info-circle']]; foreach($metrics as $metric): ?>
        <div class="col-6 col-xl"><div class="card cla-card h-100"><div class="card-body"><div class="small text-muted"><?=$metric[0]?></div><div class="cla-number"><?=(int)$metric[1]?></div></div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card cla-card"><div class="card-header bg-white"><h3 class="h5 mb-0">Audit Findings</h3><small class="text-muted"><?=count($issues)?> issue(s) found</small></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Content</th><th>Field</th><th>Problem</th><th>Saved Value</th><th>Action</th></tr></thead><tbody>
    <?php if (!$issues): ?><tr><td colspan="5" class="text-center text-success py-5"><i class="bi bi-check-circle-fill me-1"></i>No link or notification problems were detected for this filter.</td></tr><?php endif; ?>
    <?php foreach($issues as $issue): ?><tr>
        <td style="min-width:230px"><strong><?=claH($issue['title'])?></strong><div class="small text-muted"><?=claH(claTypeLabel($issue['content_type']))?> · <?=claH(ucfirst($issue['status']))?> · ID <?=(int)$issue['content_id']?></div></td>
        <td><span class="cla-field"><?=claH($issue['field'])?></span><div class="mt-1"><span class="badge <?=$issue['severity']==='urgent'?'bg-danger':'bg-warning text-dark'?>"><?=claH(ucfirst($issue['severity']))?></span></div></td>
        <td><?=claH($issue['message'])?></td>
        <td><div class="cla-value"><?=claH($issue['value'] !== '' ? $issue['value'] : 'Empty')?></div></td>
        <td><a class="btn btn-sm btn-primary" href="<?=claH($issue['edit_url'])?>"><i class="bi bi-pencil-square me-1"></i>Edit</a></td>
    </tr><?php endforeach; ?>
    </tbody></table></div></div>
</div>
<?php include '../includes/footer.php'; ?>

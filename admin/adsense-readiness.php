<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'AdSense Readiness';

function arH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function arTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    try {
        $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
        return $result instanceof mysqli_result && $result->num_rows > 0;
    } catch (Throwable $exception) {
        return false;
    }
}

function arColumns(mysqli $conn, string $table): array
{
    if (!arTableExists($conn, $table)) return [];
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
    return array_values(array_filter($columns));
}

function arPlain($value): string
{
    $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim((string) $text);
}

function arLength($value): int
{
    $text = arPlain($value);
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

function arPick(array $row, array $columns): string
{
    $parts = [];
    foreach ($columns as $column) {
        if (array_key_exists($column, $row)) $parts[] = (string) ($row[$column] ?? '');
    }
    return implode(' ', $parts);
}

function arSelectSql(array $available, array $wanted): string
{
    $selected = array_values(array_intersect($wanted, $available));
    return implode(', ', array_map(static fn($column) => '`' . $column . '`', $selected));
}

function arSeverity(string $current, string $candidate): string
{
    $rank = ['review' => 1, 'urgent' => 2];
    return ($rank[$candidate] ?? 0) > ($rank[$current] ?? 0) ? $candidate : $current;
}

function arIssue(array &$issues, string $module, array $row, string $severity, array $reasons, string $editUrl): void
{
    if ($reasons === []) return;
    $issues[] = [
        'module' => $module,
        'id' => (int) ($row['id'] ?? 0),
        'title' => trim((string) ($row['title'] ?? 'Untitled content')),
        'severity' => $severity,
        'reasons' => $reasons,
        'edit_url' => $editUrl,
    ];
}

$issues = [];
$checked = ['jobs' => 0, 'manual' => 0, 'news' => 0];
$scanErrors = [];
$copiedPhrases = [
    'sarkari result',
    'candidate read the notification before apply',
    'kindly check and collect',
    'kindly ready scan document',
    'take a print out of final submitted form',
];

/* Published jobs */
try {
    $columns = arColumns($conn, 'jobs');
    if ($columns !== [] && in_array('id', $columns, true) && in_array('title', $columns, true)) {
        $wanted = [
            'id','title','slug','publication_status','status','deleted_at',
            'short_info','short_description','description','qualification','age_limit',
            'application_fee','how_to_apply','eligibility_heading','vacancy_details',
            'official_website','notification_link','notification_pdf','apply_link'
        ];
        $sql = 'SELECT ' . arSelectSql($columns, $wanted) . ' FROM jobs';
        $where = [];
        if (in_array('publication_status', $columns, true)) $where[] = "publication_status='published'";
        elseif (in_array('status', $columns, true)) $where[] = "status IN ('published','Active')";
        if (in_array('deleted_at', $columns, true)) $where[] = 'deleted_at IS NULL';
        if ($where !== []) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY id DESC';
        $result = $conn->query($sql);
        while ($result instanceof mysqli_result && $row = $result->fetch_assoc()) {
            $checked['jobs']++;
            $text = arPick($row, ['short_info','short_description','description','qualification','age_limit','application_fee','how_to_apply','eligibility_heading','vacancy_details']);
            $length = arLength($text);
            $severity = 'review';
            $reasons = [];
            if ($length < 250) {
                $severity = 'urgent';
                $reasons[] = 'Very little explanatory content (' . $length . ' characters).';
            } elseif ($length < 600) {
                $reasons[] = 'Content is brief (' . $length . ' characters); add an original summary, selection process and candidate guidance.';
            }
            $lower = strtolower(arPlain($text));
            $matched = [];
            foreach ($copiedPhrases as $phrase) {
                if (str_contains($lower, $phrase)) $matched[] = $phrase;
            }
            if ($matched !== []) {
                $severity = arSeverity($severity, 'urgent');
                $reasons[] = 'Template/copied wording detected: ' . implode(', ', $matched) . '.';
            }
            if (preg_match('/^(test|test[-\s]*\d+|demo|sample|hello)$/i', trim((string) ($row['title'] ?? '')))) {
                $severity = arSeverity($severity, 'urgent');
                $reasons[] = 'Placeholder or test title is publicly published.';
            }
            $source = arPick($row, ['official_website','notification_link','notification_pdf']);
            if (arLength($source) === 0) {
                $reasons[] = 'No official website or notification source is attached.';
            }
            arIssue(
                $issues,
                'Job',
                $row,
                $severity,
                $reasons,
                rtrim(SITE_URL, '/') . '/admin/jobs/edit-job.php?id=' . (int) $row['id']
            );
        }
    }
} catch (Throwable $exception) {
    $scanErrors[] = 'Jobs scan: ' . $exception->getMessage();
}

/* Published manual CMS pages */
try {
    $columns = arColumns($conn, 'manual_contents');
    if ($columns !== [] && in_array('id', $columns, true) && in_array('title', $columns, true)) {
        $wanted = [
            'id','title','content_type','slug','publication_status','short_info','description',
            'important_dates_content','application_fee','age_limit','how_to_apply','vacancy_details',
            'custom_sections','official_website','notification_link','notification_pdf','download_link',
            'apply_link','result_link_2','result_link_3'
        ];
        $sql = 'SELECT ' . arSelectSql($columns, $wanted) . ' FROM manual_contents';
        if (in_array('publication_status', $columns, true)) $sql .= " WHERE publication_status='published'";
        $sql .= ' ORDER BY id DESC';
        $result = $conn->query($sql);
        while ($result instanceof mysqli_result && $row = $result->fetch_assoc()) {
            $checked['manual']++;
            $text = arPick($row, ['short_info','description','important_dates_content','application_fee','age_limit','how_to_apply','vacancy_details','custom_sections']);
            $length = arLength($text);
            $severity = 'review';
            $reasons = [];
            if ($length < 180) {
                $severity = 'urgent';
                $reasons[] = 'Very little useful information (' . $length . ' characters).';
            } elseif ($length < 400) {
                $reasons[] = 'Page may be too brief (' . $length . ' characters); add an original explanation and next-step guidance.';
            }
            if (preg_match('/^(test|test[-\s]*\d+|demo|sample|hello)$/i', trim((string) ($row['title'] ?? '')))) {
                $severity = arSeverity($severity, 'urgent');
                $reasons[] = 'Placeholder or test title is publicly published.';
            }
            $source = arPick($row, ['official_website','notification_link','notification_pdf','download_link','apply_link','result_link_2','result_link_3']);
            if (arLength($source) === 0) $reasons[] = 'No official, download or application link is attached.';
            $type = (string) ($row['content_type'] ?? '');
            $editFile = $type === 'admit_card'
                ? 'edit-content.php'
                : ($type === 'result' ? 'edit-result-content.php' : 'edit-universal-content.php');
            arIssue(
                $issues,
                'Manual ' . ucwords(str_replace('_', ' ', $type)),
                $row,
                $severity,
                $reasons,
                rtrim(SITE_URL, '/') . '/admin/content/' . $editFile . '?id=' . (int) $row['id']
            );
        }
    }
} catch (Throwable $exception) {
    $scanErrors[] = 'Manual content scan: ' . $exception->getMessage();
}

/* Published NN News/editorial articles */
try {
    $columns = arColumns($conn, 'nn_news_posts');
    if ($columns !== [] && in_array('id', $columns, true) && in_array('title', $columns, true)) {
        $wanted = ['id','title','slug','publication_status','excerpt','content','featured_image','featured_image_alt','author_name','seo_title','seo_description'];
        $sql = 'SELECT ' . arSelectSql($columns, $wanted) . ' FROM nn_news_posts';
        if (in_array('publication_status', $columns, true)) $sql .= " WHERE publication_status='published'";
        $sql .= ' ORDER BY id DESC';
        $result = $conn->query($sql);
        while ($result instanceof mysqli_result && $row = $result->fetch_assoc()) {
            $checked['news']++;
            $length = arLength($row['content'] ?? '');
            $severity = 'review';
            $reasons = [];
            if ($length < 500) {
                $severity = 'urgent';
                $reasons[] = 'Article body is very short (' . $length . ' characters).';
            } elseif ($length < 900) {
                $reasons[] = 'Article is comparatively brief (' . $length . ' characters); strengthen reporting, context and student takeaways.';
            }
            if (arLength($row['excerpt'] ?? '') < 80) $reasons[] = 'Add a clear short summary of at least a few complete sentences.';
            if (trim((string) ($row['featured_image'] ?? '')) === '') $reasons[] = 'Featured image is missing.';
            elseif (trim((string) ($row['featured_image_alt'] ?? '')) === '') $reasons[] = 'Featured image alt text is missing.';
            if (trim((string) ($row['author_name'] ?? '')) === '') $reasons[] = 'Author/editorial attribution is missing.';
            if (trim((string) ($row['seo_description'] ?? '')) === '') $reasons[] = 'Meta description is missing.';
            arIssue(
                $issues,
                'NN News',
                $row,
                $severity,
                $reasons,
                rtrim(SITE_URL, '/') . '/admin/nn-news/edit-post.php?id=' . (int) $row['id']
            );
        }
    }
} catch (Throwable $exception) {
    $scanErrors[] = 'NN News scan: ' . $exception->getMessage();
}

usort($issues, static function (array $a, array $b): int {
    $rank = ['urgent' => 0, 'review' => 1];
    return ($rank[$a['severity']] ?? 2) <=> ($rank[$b['severity']] ?? 2);
});

$urgentCount = count(array_filter($issues, static fn($issue) => $issue['severity'] === 'urgent'));
$reviewCount = count($issues) - $urgentCount;
$totalChecked = array_sum($checked);
$cleanCount = max(0, $totalChecked - count($issues));

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.ar-hero{padding:24px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#172554,#1d4ed8 55%,#0891b2);box-shadow:0 14px 36px rgba(29,78,216,.22)}
.ar-card{border:0;border-radius:16px;box-shadow:0 8px 25px rgba(15,23,42,.07)}.ar-number{font-size:1.8rem;font-weight:850}.ar-reasons{margin:0;padding-left:18px}.ar-reasons li{margin:3px 0}.ar-module{font-size:.75rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}.ar-note{border-left:5px solid #0d6efd;background:#eff6ff}
</style>
<div class="container-fluid px-0">
    <section class="ar-hero d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4">
        <div><h2 class="mb-1"><i class="bi bi-shield-check me-2"></i>AdSense Content Readiness</h2><p class="mb-0 opacity-75">Read-only checks for thin pages, copied template wording, missing sources and incomplete editorial articles.</p></div>
        <a class="btn btn-light" href="<?=arH(SITE_URL)?>/admin/seo-dashboard.php"><i class="bi bi-search me-1"></i>SEO &amp; Sitemap Audit</a>
    </section>

    <div class="alert ar-note mb-4"><strong>Important:</strong> These are NaukariNotice editorial thresholds, not a Google-specified word count. Use the report to prioritise pages that may offer too little original value before requesting another AdSense review.</div>

    <?php foreach ($scanErrors as $scanError): ?><div class="alert alert-warning"><?=arH($scanError)?></div><?php endforeach; ?>

    <div class="row g-3 mb-4">
        <?php $cards = [
            ['Records checked',$totalChecked,'bi-database-check','text-primary'],
            ['Urgent fixes',$urgentCount,'bi-exclamation-octagon','text-danger'],
            ['Review recommended',$reviewCount,'bi-pencil-square','text-warning'],
            ['No issue detected',$cleanCount,'bi-check-circle','text-success'],
        ]; foreach ($cards as $card): ?>
        <div class="col-6 col-xl-3"><div class="card ar-card h-100"><div class="card-body"><i class="bi <?=$card[2]?> <?=$card[3]?> fs-3"></i><div class="ar-number mt-2"><?=$card[1]?></div><div class="text-muted small"><?=$card[0]?></div></div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card ar-card mb-4">
        <div class="card-header bg-white"><h3 class="h5 mb-0">Priority content fixes</h3><small class="text-muted">Urgent items appear first. Editing a record does not happen from this report.</small></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Priority</th><th>Content</th><th>Why it needs attention</th><th></th></tr></thead><tbody>
        <?php if ($issues === []): ?><tr><td colspan="4" class="text-center text-muted py-5">No obvious content-quality issue was detected by the current checks.</td></tr><?php endif; ?>
        <?php foreach ($issues as $issue): ?>
            <tr><td><span class="badge <?=$issue['severity']==='urgent'?'text-bg-danger':'text-bg-warning'?>"><?=arH(ucfirst($issue['severity']))?></span></td><td style="min-width:250px"><div class="ar-module text-muted"><?=arH($issue['module'])?> #<?=(int)$issue['id']?></div><strong><?=arH($issue['title'])?></strong></td><td style="min-width:360px"><ul class="ar-reasons"><?php foreach ($issue['reasons'] as $reason): ?><li><?=arH($reason)?></li><?php endforeach; ?></ul></td><td><a class="btn btn-sm btn-primary" href="<?=arH($issue['edit_url'])?>">Review</a></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>

    <div class="card ar-card"><div class="card-header bg-white"><h3 class="h5 mb-0">Before requesting AdSense review</h3></div><div class="card-body"><ol class="mb-0"><li>Resolve all urgent items and remove published test/demo records.</li><li>Rewrite copied recruitment instructions in original, clear language based on the official notification.</li><li>Make sure the retired staging hostname returns HTTP 410 and no longer serves old pages.</li><li>Confirm that public sitemaps contain only published public pages and never private institute tests.</li><li>Publish several substantial NN News/editorial articles with author, source context, featured image and useful student guidance.</li><li>Allow Google time to recrawl the cleaned pages, then request review once.</li></ol></div></div>
</div>
<?php include 'includes/footer.php'; ?>

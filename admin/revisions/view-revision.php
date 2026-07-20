<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/admin-functions.php';

$id = (int) ($_GET['id'] ?? 0);
$source = (string) ($_GET['source'] ?? 'job');
$revision = null;
$current = null;

if ($source === 'content' && ensureContentRevisionsTable($conn) && $id > 0) {
    $stmt = $conn->prepare(
        "SELECT id, source_table, source_id, source_id AS job_id,
                content_title, content_type, change_summary, created_at, snapshot
         FROM content_revisions
         WHERE id = ?
         LIMIT 1"
    );
} elseif (ensureJobRevisionsTable($conn) && $id > 0) {
    $source = 'job';
    $stmt = $conn->prepare('SELECT * FROM job_revisions WHERE id = ? LIMIT 1');
}

if (isset($stmt) && $stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $revision = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$snapshot = $revision ? json_decode((string) $revision['snapshot'], true) : null;

if ($revision && is_array($snapshot)) {
    if ($source === 'job') {
        $currentStmt = $conn->prepare('SELECT * FROM jobs WHERE id = ? LIMIT 1');
        $sourceId = (int) $revision['job_id'];
    } else {
        $allowedTables = ['manual_contents', 'syllabus'];
        $sourceTable = (string) ($revision['source_table'] ?? '');
        $sourceId = (int) ($revision['source_id'] ?? 0);
        $currentStmt = in_array($sourceTable, $allowedTables, true)
            ? $conn->prepare("SELECT * FROM `{$sourceTable}` WHERE id = ? LIMIT 1")
            : false;
    }

    if ($currentStmt) {
        $currentStmt->bind_param('i', $sourceId);
        $currentStmt->execute();
        $current = $currentStmt->get_result()->fetch_assoc();
        $currentStmt->close();
    }
}

function revisionFieldLabel(string $field): string {
    $labels = [
        'job_type' => 'Job Type',
        'publication_status' => 'Publication Status',
        'department' => 'Department',
        'qualification' => 'Qualification',
        'vacancies' => 'Total Vacancies',
        'location' => 'Location',
        'salary' => 'Salary',
        'age_limit' => 'Age Limit',
        'application_fee' => 'Application Fee',
        'start_date' => 'Application Start Date',
        'last_date' => 'Application Last Date',
        'official_website' => 'Official Website',
        'apply_link' => 'Apply Link',
        'notification_link' => 'Notification Link',
        'notification_pdf' => 'Notification PDF',
        'short_info' => 'Short Information',
        'short_description' => 'Short Description',
        'important_dates_heading' => 'Important Dates Heading',
        'important_dates_content' => 'Important Dates',
        'exam_date' => 'Exam Date',
        'admit_card_title' => 'Admit Card Title',
        'admit_card_link' => 'Admit Card Link',
        'syllabus_title' => 'Syllabus Title',
        'syllabus_link' => 'Syllabus Link',
        'syllabus_pdf' => 'Syllabus PDF',
        'answer_key_title' => 'Answer Key Title',
        'answer_key_link' => 'Answer Key Link',
        'result_title' => 'Result Title',
        'result_link_1' => 'Result Link 1',
        'result_link_2' => 'Result Link 2',
        'result_link_3' => 'Result Link 3',
        'selection_process' => 'Selection Process',
        'how_to_apply' => 'How to Apply',
        'vacancy_details' => 'Vacancy Details',
        'important_instructions' => 'Important Instructions',
        'custom_sections' => 'Custom Sections',
        'download_link' => 'Download Link',
        'download_button_text' => 'Download Button Text',
        'meta_description' => 'Meta Description',
        'meta_keywords' => 'Meta Keywords',
        'seo_title' => 'SEO Title',
        'canonical_url' => 'Canonical URL',
    ];

    return $labels[$field] ?? ucwords(str_replace('_', ' ', $field));
}

function revisionComparable($value): string {
    if (is_array($value)) {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    return str_replace(["\r\n", "\r"], "\n", trim((string) ($value ?? '')));
}

function revisionPlainText($value): string {
    $text = html_entity_decode((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(strip_tags($text));
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function revisionStructuredValue(array $data, string $field = ''): string {
    if ($data === []) {
        return '<span class="text-muted">No items</span>';
    }

    if ($field === 'vacancy_details' && isset($data['rows']) && is_array($data['rows'])) {
        $items = [];
        foreach ($data['rows'] as $index => $row) {
            $cells = [];
            foreach (($row['cells'] ?? []) as $cell) {
                if (!empty($cell['hidden'])) {
                    continue;
                }
                $text = trim(strip_tags((string) ($cell['text'] ?? '')));
                if ($text !== '') {
                    $cells[] = $text;
                }
            }
            if ($cells !== []) {
                $items[] = '<li><strong>Row ' . ((int) $index + 1) . ':</strong> '
                    . implode(' | ', array_map('revisionPlainText', $cells))
                    . '</li>';
            }
        }

        if ($items === []) {
            return '<span class="text-muted">Empty vacancy table</span>';
        }

        return '<div class="small text-muted mb-1">Structured vacancy table</div><ul class="mb-0 ps-3">'
            . implode('', $items)
            . '</ul>';
    }

    if ($field === 'custom_sections') {
        $items = [];
        foreach ($data as $section) {
            if (!is_array($section)) {
                continue;
            }
            $heading = revisionPlainText($section['heading'] ?? 'Additional Information');
            $body = revisionPlainText($section['content'] ?? '');
            $items[] = '<li><strong>' . $heading . '</strong>'
                . ($body !== '' ? '<div style="white-space:pre-wrap">' . $body . '</div>' : '')
                . '</li>';
        }

        return $items !== []
            ? '<ul class="mb-0 ps-3">' . implode('', $items) . '</ul>'
            : '<span class="text-muted">No custom sections</span>';
    }

    $items = [];
    foreach ($data as $key => $item) {
        $label = is_string($key) ? revisionFieldLabel($key) : 'Item ' . ((int) $key + 1);
        $valueHtml = is_array($item)
            ? revisionStructuredValue($item)
            : revisionPlainText($item);
        $items[] = '<li><strong>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
            . ':</strong> ' . $valueHtml . '</li>';
    }

    return '<ul class="mb-0 ps-3">' . implode('', $items) . '</ul>';
}

function revisionDisplayValue($value, string $field = ''): string {
    if ($value === null || $value === '') {
        return '<span class="text-muted">Not filled</span>';
    }

    if (is_array($value)) {
        return revisionStructuredValue($value, $field);
    }

    $decoded = is_string($value) ? json_decode($value, true) : null;
    if (is_array($decoded)) {
        return revisionStructuredValue($decoded, $field);
    }

    return '<div style="white-space:pre-wrap;word-break:break-word;max-height:260px;overflow:auto">'
        . revisionPlainText($value)
        . '</div>';
}

$ignoredFields = [
    'id', 'legacy_id', 'category_id', 'created_at', 'updated_at', 'deleted_at',
    'published_at', 'admit_card_updated_at', 'syllabus_updated_at',
    'answer_key_updated_at', 'result_updated_at', 'latest_job_position',
    'admit_card_position', 'result_position', 'answer_key_position',
    'syllabus_position'
];
$changes = [];

if (is_array($snapshot) && is_array($current)) {
    foreach ($snapshot as $field => $savedValue) {
        if (in_array($field, $ignoredFields, true)) {
            continue;
        }

        $currentValue = $current[$field] ?? null;
        if (revisionComparable($savedValue) !== revisionComparable($currentValue)) {
            $changes[$field] = [
                'saved' => $savedValue,
                'current' => $currentValue,
            ];
        }
    }
}

$contentTitle = (string) (
    $revision['content_title']
    ?? $snapshot['title']
    ?? 'Revision'
);
$pageTitle = 'View Content Revision';
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1"><?= $source === 'content' ? 'Manual Content Revision' : 'Job Revision' ?></h2>
            <?php if ($revision): ?>
                <div class="text-muted">
                    <?= htmlspecialchars($contentTitle) ?>
                    · <?= htmlspecialchars((string) $revision['created_at']) ?>
                </div>
            <?php endif; ?>
        </div>
        <a class="btn btn-outline-primary" href="job-revisions.php<?= $source === 'job' && $revision ? '?id=' . (int) $revision['job_id'] : '' ?>">Back to History</a>
    </div>

    <?php if (!$revision): ?>
        <div class="alert alert-warning">Revision not found.</div>
    <?php elseif (!is_array($snapshot)): ?>
        <div class="alert alert-danger">This revision snapshot is invalid.</div>
    <?php else: ?>
        <div class="card mb-4">
            <div class="card-header">
                <?= htmlspecialchars((string) ($revision['change_summary'] ?: 'Content updated')) ?>
            </div>
            <div class="card-body">
                <?php if (!is_array($current)): ?>
                    <div class="alert alert-warning mb-0">The current content record is unavailable, so a comparison cannot be generated.</div>
                <?php elseif ($changes === []): ?>
                    <div class="alert alert-success mb-0">This saved revision has no content differences from the current version.</div>
                <?php else: ?>
                    <h5 class="mb-3">Changes compared with the current version</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead>
                                <tr><th style="width:18%">Field</th><th style="width:41%">Saved revision</th><th style="width:41%">Current version</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($changes as $field => $values): ?>
                                <tr>
                                    <th><?= htmlspecialchars(revisionFieldLabel((string) $field)) ?></th>
                                    <td><?= revisionDisplayValue($values['saved'], (string) $field) ?></td>
                                    <td><?= revisionDisplayValue($values['current'], (string) $field) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>


    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

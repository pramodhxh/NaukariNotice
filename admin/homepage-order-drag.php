<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Homepage Priority Manager';

$modules = [
    'jobs'        => 'Latest Jobs',
    'admit_cards' => 'Admit Cards',
    'results'     => 'Results',
    'answer_keys' => 'Answer Keys',
    'syllabus'    => 'Syllabus',
];

$module = (string) ($_GET['module'] ?? 'jobs');

if (!isset($modules[$module])) {
    $module = 'jobs';
}

function homepagePriorityCandidates(mysqli $conn, string $module): array
{
    $published = "j.publication_status = 'published' AND j.deleted_at IS NULL";

    $queries = [
        'jobs' => "
            SELECT
                j.id,
                j.title,
                'job' AS source_type,
                j.updated_at AS sort_date
            FROM jobs j
            WHERE {$published}
            ORDER BY j.updated_at DESC, j.id DESC
            LIMIT 1000
        ",

        'admit_cards' => "
            SELECT *
            FROM (
                SELECT
                    a.id,
                    a.title,
                    'manual' AS source_type,
                    a.created_at AS sort_date
                FROM admit_cards a

                UNION ALL

                SELECT
                    j.id,
                    COALESCE(NULLIF(j.admit_card_title, ''), j.title) AS title,
                    'job' AS source_type,
                    COALESCE(j.admit_card_updated_at, j.updated_at) AS sort_date
                FROM jobs j
                WHERE {$published}
                  AND COALESCE(j.admit_card_link, '') <> ''
            ) candidates
            ORDER BY sort_date DESC, id DESC
            LIMIT 1000
        ",

        'results' => "
            SELECT *
            FROM (
                SELECT
                    r.id,
                    r.title,
                    'manual' AS source_type,
                    r.created_at AS sort_date
                FROM results r

                UNION ALL

                SELECT
                    j.id,
                    COALESCE(
                        NULLIF(j.result_title, ''),
                        CONCAT(j.title, ' Result Declared')
                    ) AS title,
                    'job' AS source_type,
                    COALESCE(j.result_updated_at, j.updated_at) AS sort_date
                FROM jobs j
                WHERE {$published}
                  AND (
                        COALESCE(j.result_link_1, '') <> ''
                     OR COALESCE(j.result_link_2, '') <> ''
                     OR COALESCE(j.result_link_3, '') <> ''
                     OR COALESCE(j.result_pdf, '') <> ''
                  )
            ) candidates
            ORDER BY sort_date DESC, id DESC
            LIMIT 1000
        ",

        'answer_keys' => "
            SELECT *
            FROM (
                SELECT
                    a.id,
                    a.title,
                    'manual' AS source_type,
                    a.created_at AS sort_date
                FROM answer_keys a

                UNION ALL

                SELECT
                    j.id,
                    COALESCE(NULLIF(j.answer_key_title, ''), j.title) AS title,
                    'job' AS source_type,
                    COALESCE(j.answer_key_updated_at, j.updated_at) AS sort_date
                FROM jobs j
                WHERE {$published}
                  AND (
                        COALESCE(j.answer_key_link, '') <> ''
                     OR COALESCE(j.answer_key_pdf, '') <> ''
                  )
            ) candidates
            ORDER BY sort_date DESC, id DESC
            LIMIT 1000
        ",

        'syllabus' => "
            SELECT *
            FROM (
                SELECT
                    s.id,
                    s.title,
                    'manual' AS source_type,
                    s.created_at AS sort_date
                FROM syllabus s

                UNION ALL

                SELECT
                    j.id,
                    COALESCE(NULLIF(j.syllabus_title, ''), j.title) AS title,
                    'job' AS source_type,
                    COALESCE(j.syllabus_updated_at, j.updated_at) AS sort_date
                FROM jobs j
                WHERE {$published}
                  AND (
                        COALESCE(j.syllabus_link, '') <> ''
                     OR COALESCE(j.syllabus_pdf, '') <> ''
                  )
            ) candidates
            ORDER BY sort_date DESC, id DESC
            LIMIT 1000
        ",
    ];

    $result = $conn->query($queries[$module]);

    if (!$result) {
        throw new RuntimeException($conn->error);
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}

function homepageSavedPriority(mysqli $conn, string $module): array
{
    $statement = $conn->prepare("
        SELECT source_type, source_id, position
        FROM homepage_order
        WHERE module_key = ?
        ORDER BY position ASC
    ");

    if (!$statement) {
        throw new RuntimeException($conn->error);
    }

    $statement->bind_param('s', $module);
    $statement->execute();
    $result = $statement->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $statement->close();

    return $rows;
}

try {
    $candidates = homepagePriorityCandidates($conn, $module);
    $savedRows = homepageSavedPriority($conn, $module);
    $pageError = '';
} catch (Throwable $exception) {
    $candidates = [];
    $savedRows = [];
    $pageError = $exception->getMessage();
}

$candidateMap = [];

foreach ($candidates as $candidate) {
    $key = ($candidate['source_type'] ?? 'job') . ':' . (int) $candidate['id'];
    $candidateMap[$key] = $candidate;
}

$priorityItems = [];
$priorityKeys = [];

foreach ($savedRows as $savedRow) {
    $key = ($savedRow['source_type'] ?? 'job') . ':' . (int) $savedRow['source_id'];

    if (!isset($candidateMap[$key])) {
        continue;
    }

    $priorityItems[] = $candidateMap[$key];
    $priorityKeys[$key] = true;

    if (count($priorityItems) >= 10) {
        break;
    }
}

$availableItems = [];

foreach ($candidates as $candidate) {
    $key = ($candidate['source_type'] ?? 'job') . ':' . (int) $candidate['id'];

    if (!isset($priorityKeys[$key])) {
        $availableItems[] = $candidate;
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="container-fluid p-4 homepage-priority-manager">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h2 class="mb-1">Homepage Priority Manager</h2>
            <div class="text-muted">
                Choose any entries for the homepage top 10. Items not selected follow the normal latest-first order.
            </div>
        </div>

        <select
            class="form-select module-selector"
            onchange="window.location.href='?module=' + encodeURIComponent(this.value)"
        >
            <?php foreach ($modules as $key => $label): ?>
                <option
                    value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $key === $module ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="alert alert-info">
        Drag an entry from <strong>Available Entries</strong> into <strong>Homepage Priority</strong>,
        or use the Add button. Use Remove to return an entry to automatic ordering.
        A maximum of 10 priority entries is allowed.
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <div class="priority-panel h-100">
                <div class="priority-panel-header">
                    <div>
                        <h4 class="mb-1">Available Entries</h4>
                        <small class="text-muted">
                            All eligible entries not currently pinned
                        </small>
                    </div>

                    <span class="badge bg-secondary" id="availableCount">
                        <?= count($availableItems) ?>
                    </span>
                </div>

                <div class="p-3 border-bottom">
                    <input
                        type="search"
                        id="availableSearch"
                        class="form-control"
                        placeholder="Search by title..."
                        autocomplete="off"
                    >
                </div>

                <ul
                    id="availableList"
                    class="priority-list available-list"
                    data-list="available"
                >
                    <?php foreach ($availableItems as $item): ?>
                        <li
                            class="priority-item"
                            data-id="<?= (int) $item['id'] ?>"
                            data-source="<?= htmlspecialchars($item['source_type'], ENT_QUOTES, 'UTF-8') ?>"
                            data-title="<?= htmlspecialchars(mb_strtolower((string) $item['title'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                            draggable="true"
                        >
                            <span class="drag-handle" title="Drag">☰</span>

                            <span class="priority-item-title">
                                <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (($item['source_type'] ?? 'job') === 'manual'): ?>
                                    <span class="badge bg-light text-dark border ms-1">Manual</span>
                                <?php endif; ?>
                            </span>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary move-to-priority"
                                title="Add to homepage priority"
                            >
                                Add
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div id="availableEmpty" class="empty-message d-none">
                    No matching available entries.
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="priority-panel h-100">
                <div class="priority-panel-header">
                    <div>
                        <h4 class="mb-1">Homepage Priority</h4>
                        <small class="text-muted">
                            Drag to set positions 1–10
                        </small>
                    </div>

                    <span class="badge bg-primary" id="priorityCount">
                        <?= count($priorityItems) ?>/10
                    </span>
                </div>

                <ul
                    id="priorityList"
                    class="priority-list selected-list"
                    data-list="priority"
                >
                    <?php foreach ($priorityItems as $index => $item): ?>
                        <li
                            class="priority-item"
                            data-id="<?= (int) $item['id'] ?>"
                            data-source="<?= htmlspecialchars($item['source_type'], ENT_QUOTES, 'UTF-8') ?>"
                            data-title="<?= htmlspecialchars(mb_strtolower((string) $item['title'], 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                            draggable="true"
                        >
                            <span class="drag-handle" title="Drag">☰</span>

                            <span class="badge bg-primary position-number">
                                <?= $index + 1 ?>
                            </span>

                            <span class="priority-item-title">
                                <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (($item['source_type'] ?? 'job') === 'manual'): ?>
                                    <span class="badge bg-light text-dark border ms-1">Manual</span>
                                <?php endif; ?>
                            </span>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger remove-priority"
                                title="Remove priority and use automatic ordering"
                            >
                                Remove
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div id="priorityEmpty" class="empty-message <?= $priorityItems ? 'd-none' : '' ?>">
                    No priority entries selected. The homepage will use automatic latest-first ordering.
                </div>

                <div class="priority-actions">
                    <button id="saveOrder" type="button" class="btn btn-primary">
                        Save Priority
                    </button>

                    <button id="clearPriority" type="button" class="btn btn-outline-danger">
                        Clear All Priority
                    </button>

                    <span id="status" class="save-status"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.homepage-priority-manager .module-selector {
    width: auto;
    min-width: 210px;
}

.priority-panel {
    overflow: hidden;
    background: #fff;
    border: 1px solid #d8dee8;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(15, 23, 42, .06);
}

.priority-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 17px 18px;
    background: #f8fafc;
    border-bottom: 1px solid #d8dee8;
}

.priority-list {
    min-height: 180px;
    max-height: 620px;
    overflow-y: auto;
    padding: 12px;
    margin: 0;
    list-style: none;
}

.priority-list.drag-over {
    background: #eef6ff;
    box-shadow: inset 0 0 0 2px #0d6efd;
}

.priority-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 12px;
    margin-bottom: 9px;
    background: #fff;
    border: 1px solid #d8dee8;
    border-radius: 8px;
    cursor: grab;
    user-select: none;
}

.priority-item:last-child {
    margin-bottom: 0;
}

.priority-item:hover {
    border-color: #8eb8e8;
    box-shadow: 0 3px 12px rgba(15, 23, 42, .07);
}

.priority-item.dragging {
    opacity: .4;
}

.drag-handle {
    flex: 0 0 auto;
    color: #6c757d;
    font-size: 20px;
    cursor: grab;
}

.priority-item-title {
    flex: 1 1 auto;
    min-width: 0;
    overflow-wrap: anywhere;
}

.position-number {
    flex: 0 0 auto;
    min-width: 30px;
}

.empty-message {
    padding: 34px 20px;
    color: #6c757d;
    text-align: center;
}

.priority-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    padding: 16px 18px;
    background: #f8fafc;
    border-top: 1px solid #d8dee8;
}

.save-status {
    font-weight: 600;
}

@media (max-width: 575.98px) {
    .homepage-priority-manager {
        padding: 15px !important;
    }

    .homepage-priority-manager .module-selector {
        width: 100%;
    }

    .priority-item {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .priority-item-title {
        flex-basis: calc(100% - 80px);
    }

    .priority-item .btn {
        margin-left: auto;
    }
}
</style>

<script>
(() => {
    'use strict';

    const moduleKey = <?= json_encode($module) ?>;
    const availableList = document.getElementById('availableList');
    const priorityList = document.getElementById('priorityList');
    const availableSearch = document.getElementById('availableSearch');
    const availableCount = document.getElementById('availableCount');
    const priorityCount = document.getElementById('priorityCount');
    const availableEmpty = document.getElementById('availableEmpty');
    const priorityEmpty = document.getElementById('priorityEmpty');
    const saveButton = document.getElementById('saveOrder');
    const clearButton = document.getElementById('clearPriority');
    const status = document.getElementById('status');

    let draggedItem = null;
    let sourceList = null;

    function priorityItems() {
        return [...priorityList.querySelectorAll('.priority-item')];
    }

    function availableItems() {
        return [...availableList.querySelectorAll('.priority-item')];
    }

    function buildPriorityNumber(item) {
        let badge = item.querySelector('.position-number');

        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'badge bg-primary position-number';
            item.querySelector('.drag-handle').after(badge);
        }

        return badge;
    }

    function removePriorityNumber(item) {
        item.querySelector('.position-number')?.remove();
    }

    function setActionButton(item, destination) {
        item.querySelector('.move-to-priority, .remove-priority')?.remove();

        const button = document.createElement('button');
        button.type = 'button';

        if (destination === 'priority') {
            button.className = 'btn btn-sm btn-outline-danger remove-priority';
            button.title = 'Remove priority and use automatic ordering';
            button.textContent = 'Remove';
        } else {
            button.className = 'btn btn-sm btn-outline-primary move-to-priority';
            button.title = 'Add to homepage priority';
            button.textContent = 'Add';
        }

        item.appendChild(button);
    }

    function renumber() {
        priorityItems().forEach((item, index) => {
            buildPriorityNumber(item).textContent = index + 1;
        });
    }

    function updateUi() {
        renumber();

        const availableVisible = availableItems().filter(item => !item.hidden).length;
        availableCount.textContent = availableItems().length;
        priorityCount.textContent = priorityItems().length + '/10';

        availableEmpty.classList.toggle('d-none', availableVisible > 0);
        priorityEmpty.classList.toggle('d-none', priorityItems().length > 0);
    }

    function moveToPriority(item, beforeItem = null) {
        if (priorityItems().length >= 10 && !priorityList.contains(item)) {
            status.textContent = 'The homepage priority list can contain a maximum of 10 entries.';
            status.className = 'save-status text-danger';
            return false;
        }

        if (beforeItem && beforeItem !== item) {
            priorityList.insertBefore(item, beforeItem);
        } else {
            priorityList.appendChild(item);
        }

        item.hidden = false;
        buildPriorityNumber(item);
        setActionButton(item, 'priority');
        updateUi();
        return true;
    }

    function moveToAvailable(item) {
        removePriorityNumber(item);
        setActionButton(item, 'available');
        availableList.prepend(item);
        applySearch();
        updateUi();
    }

    function applySearch() {
        const search = availableSearch.value.trim().toLocaleLowerCase();

        availableItems().forEach(item => {
            item.hidden = search !== '' && !item.dataset.title.includes(search);
        });

        updateUi();
    }

    document.addEventListener('click', event => {
        const addButton = event.target.closest('.move-to-priority');

        if (addButton) {
            moveToPriority(addButton.closest('.priority-item'));
            return;
        }

        const removeButton = event.target.closest('.remove-priority');

        if (removeButton) {
            moveToAvailable(removeButton.closest('.priority-item'));
        }
    });

    availableSearch.addEventListener('input', applySearch);

    document.querySelectorAll('.priority-item').forEach(item => {
        item.addEventListener('dragstart', event => {
            draggedItem = item;
            sourceList = item.parentElement;
            item.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.dataset.source + ':' + item.dataset.id);
        });

        item.addEventListener('dragend', () => {
            item.classList.remove('dragging');
            availableList.classList.remove('drag-over');
            priorityList.classList.remove('drag-over');
            draggedItem = null;
            sourceList = null;
            updateUi();
        });
    });

    [availableList, priorityList].forEach(list => {
        list.addEventListener('dragover', event => {
            event.preventDefault();
            list.classList.add('drag-over');

            if (!draggedItem) {
                return;
            }

            if (list === priorityList) {
                if (sourceList !== priorityList && priorityItems().length >= 10) {
                    return;
                }

                const target = event.target.closest('.priority-item');

                if (!target || target === draggedItem) {
                    priorityList.appendChild(draggedItem);
                } else {
                    const box = target.getBoundingClientRect();
                    const insertAfter = event.clientY > box.top + box.height / 2;

                    if (insertAfter) {
                        target.after(draggedItem);
                    } else {
                        target.before(draggedItem);
                    }
                }

                buildPriorityNumber(draggedItem);
                setActionButton(draggedItem, 'priority');
            } else {
                removePriorityNumber(draggedItem);
                setActionButton(draggedItem, 'available');

                const target = event.target.closest('.priority-item');

                if (!target || target === draggedItem) {
                    availableList.appendChild(draggedItem);
                } else {
                    target.before(draggedItem);
                }
            }

            updateUi();
        });

        list.addEventListener('dragleave', event => {
            if (!list.contains(event.relatedTarget)) {
                list.classList.remove('drag-over');
            }
        });

        list.addEventListener('drop', event => {
            event.preventDefault();
            list.classList.remove('drag-over');

            if (list === priorityList && priorityItems().length > 10 && draggedItem) {
                if (sourceList === availableList) {
                    moveToAvailable(draggedItem);
                }
            }

            applySearch();
            updateUi();
        });
    });

    clearButton.addEventListener('click', () => {
        if (!priorityItems().length) {
            return;
        }

        if (!window.confirm('Remove priority from all selected entries?')) {
            return;
        }

        [...priorityItems()].reverse().forEach(moveToAvailable);
        status.textContent = 'Priority list cleared. Click Save Priority to apply.';
        status.className = 'save-status text-warning';
    });

    saveButton.addEventListener('click', async () => {
        const items = priorityItems().map((item, index) => ({
            id: Number(item.dataset.id),
            source_type: item.dataset.source,
            position: index + 1
        }));

        saveButton.disabled = true;
        status.textContent = 'Saving...';
        status.className = 'save-status text-muted';

        try {
            const response = await fetch('api/save-homepage-order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    module: moduleKey,
                    items
                })
            });

            const responseText = await response.text();
            let data;

            try {
                data = JSON.parse(responseText);
            } catch (error) {
                throw new Error(responseText || 'Invalid server response.');
            }

            if (!response.ok || data.success === false) {
                throw new Error(data.message || 'Unable to save priority.');
            }

            status.textContent = data.message || 'Homepage priority saved successfully.';
            status.className = 'save-status text-success';
        } catch (error) {
            status.textContent = 'Error: ' + error.message;
            status.className = 'save-status text-danger';
        } finally {
            saveButton.disabled = false;
        }
    });

    applySearch();
    updateUi();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
include '../includes/auth.php';
include '../includes/db.php';
require_once '../includes/job-type.php';

$pageTitle = 'Dashboard';

function dashboardCount(mysqli $conn, string $sql): int
{
    try {
        $result = $conn->query($sql);

        if (!$result) {
            return 0;
        }

        $row = $result->fetch_row();
        return (int) ($row[0] ?? 0);
    } catch (Throwable $exception) {
        return 0;
    }
}

function dashboardTableExists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");
    return $result && $result->num_rows > 0;
}

function dashboardColumnExists(
    mysqli $conn,
    string $table,
    string $column
): bool {
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeColumn = $conn->real_escape_string($column);
    $result = $conn->query(
        "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'"
    );

    return $result && $result->num_rows > 0;
}

$hasPublicationStatus = dashboardColumnExists(
    $conn,
    'jobs',
    'publication_status'
);
$hasDeletedAt = dashboardColumnExists($conn, 'jobs', 'deleted_at');
$hasJobType = jobTypeColumnExists($conn);

$privateJobs = $hasJobType
    ? dashboardCount($conn, "SELECT COUNT(*) FROM jobs WHERE job_type = 'private'" . ($hasDeletedAt ? " AND deleted_at IS NULL" : ""))
    : 0;

$totalJobs = dashboardCount(
    $conn,
    "SELECT COUNT(*) FROM jobs"
);

$publishedJobs = $hasPublicationStatus
    ? dashboardCount(
        $conn,
        "SELECT COUNT(*) FROM jobs
         WHERE publication_status = 'published'"
            . ($hasDeletedAt ? " AND deleted_at IS NULL" : "")
    )
    : dashboardCount(
        $conn,
        "SELECT COUNT(*) FROM jobs
         WHERE status = 'Active'"
    );

$draftJobs = $hasPublicationStatus
    ? dashboardCount(
        $conn,
        "SELECT COUNT(*) FROM jobs
         WHERE publication_status = 'draft'"
            . ($hasDeletedAt ? " AND deleted_at IS NULL" : "")
    )
    : 0;

$trashJobs = $hasDeletedAt
    ? dashboardCount(
        $conn,
        "SELECT COUNT(*) FROM jobs WHERE deleted_at IS NOT NULL"
    )
    : 0;

$totalCategories = dashboardCount(
    $conn,
    "SELECT COUNT(*) FROM categories"
);

$totalResults = dashboardCount(
    $conn,
    "SELECT COUNT(*) FROM results"
);

$totalAdmitCards = dashboardCount(
    $conn,
    "SELECT COUNT(*) FROM admit_cards"
);

$totalAnswerKeys = dashboardCount(
    $conn,
    "SELECT COUNT(*) FROM answer_keys"
);

$totalSyllabus = dashboardCount(
    $conn,
    "SELECT COUNT(*) FROM syllabus"
);

$totalVisitors = dashboardTableExists($conn, 'visitors')
    ? dashboardCount($conn, "SELECT COUNT(*) FROM visitors")
    : 0;

$activityRows = [];
if (dashboardTableExists($conn, 'admin_activity_logs')) {
    $activityResult = $conn->query(
        "SELECT action, module, description, created_at
         FROM admin_activity_logs
         ORDER BY id DESC
         LIMIT 6"
    );

    if ($activityResult) {
        $activityRows = $activityResult->fetch_all(MYSQLI_ASSOC);
    }
}

$recentWhere = $hasDeletedAt ? "WHERE deleted_at IS NULL" : "";
$recentJobs = $conn->query(
    "SELECT id, title, department, last_date,
            " . ($hasPublicationStatus
                ? "publication_status"
                : "'published' AS publication_status") . "
     FROM jobs
     {$recentWhere}
     ORDER BY id DESC
     LIMIT 7"
);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="mb-1">Dashboard</h2>
            <p class="text-muted mb-0">
                Manage jobs, modules, homepage priority and publishing activity.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a
                class="btn btn-primary"
                href="<?= SITE_URL ?>/admin/jobs/add-job.php"
            >
                <i class="bi bi-plus-circle me-1"></i>
                Add Government Job
            </a>

            <a
                class="btn btn-success"
                href="<?= SITE_URL ?>/admin/jobs/add-job.php?job_type=private"
            >
                <i class="bi bi-building-add me-1"></i>
                Add Private Job
            </a>

            <a
                class="btn btn-outline-secondary"
                href="<?= SITE_URL ?>/admin/homepage-order-drag.php"
            >
                <i class="bi bi-house-gear me-1"></i>
                Homepage Priority
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['Total Jobs', $totalJobs, 'bi-briefcase', '#e8f1ff', '#0d6efd'],
            ['Private Jobs', $privateJobs, 'bi-building-check', '#e7fbff', '#0a7f95'],
            ['Published', $publishedJobs, 'bi-check-circle', '#e9f8ef', '#198754'],
            ['Draft Jobs', $draftJobs, 'bi-file-earmark', '#fff7df', '#b7791f'],
            ['Trash', $trashJobs, 'bi-trash3', '#fdecec', '#dc3545'],
            ['Results', $totalResults, 'bi-file-earmark-text', '#f1eaff', '#6f42c1'],
            ['Admit Cards', $totalAdmitCards, 'bi-ticket-perforated', '#e7fbff', '#0a7f95'],
            ['Answer Keys', $totalAnswerKeys, 'bi-check2-square', '#fff0e7', '#d45b0a'],
            ['Syllabus', $totalSyllabus, 'bi-book', '#e8fbf5', '#148066'],
            ['Categories', $totalCategories, 'bi-tags', '#f3f4f6', '#4b5563'],
            ['Visitors', $totalVisitors, 'bi-people', '#eef2ff', '#4f46e5'],
        ];
        ?>

        <?php foreach ($cards as [$label, $value, $icon, $background, $color]): ?>
            <div class="col-6 col-xl-3 col-xxl">
                <div class="card stat-card">
                    <div class="card-body">
                        <div
                            class="stat-icon"
                            style="background:<?= $background ?>;color:<?= $color ?>;"
                        >
                            <i class="bi <?= $icon ?>"></i>
                        </div>

                        <div>
                            <p class="stat-number"><?= (int) $value ?></p>
                            <div class="stat-label">
                                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span>
                        <i class="bi bi-clock-history me-1"></i>
                        Recent Jobs
                    </span>

                    <a
                        href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php"
                        class="btn btn-sm btn-outline-secondary"
                    >
                        View All
                    </a>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Title</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Last Date</th>
                                <th></th>
                            </tr>
                            </thead>

                            <tbody>
                            <?php if ($recentJobs && $recentJobs->num_rows > 0): ?>
                                <?php while ($job = $recentJobs->fetch_assoc()): ?>
                                    <?php
                                    $status = (string) (
                                        $job['publication_status'] ?? 'published'
                                    );
                                    $badgeClass = $status === 'published'
                                        ? 'text-bg-success'
                                        : ($status === 'draft'
                                            ? 'text-bg-warning'
                                            : 'text-bg-secondary');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">
                                                <?= htmlspecialchars(
                                                    $job['title'] ?? '',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(
                                                $job['department'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $badgeClass ?>">
                                                <?= htmlspecialchars(
                                                    ucfirst($status),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(
                                                $job['last_date'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>
                                        <td class="text-end">
                                            <a
                                                class="btn btn-sm btn-outline-primary"
                                                href="<?= SITE_URL ?>/admin/jobs/edit-job.php?id=<?= (int) $job['id'] ?>"
                                            >
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No jobs available.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-lightning-charge me-1"></i>
                    Quick Actions
                </div>

                <div class="card-body d-grid gap-2">
                    <a class="quick-action" href="<?= SITE_URL ?>/admin/jobs/add-job.php">
                        <i class="bi bi-plus-circle text-primary"></i>
                        Add a government job
                    </a>

                    <a class="quick-action" href="<?= SITE_URL ?>/admin/jobs/add-job.php?job_type=private">
                        <i class="bi bi-building-add text-success"></i>
                        Add a private job
                    </a>

                    <a class="quick-action" href="<?= SITE_URL ?>/admin/jobs/manage-jobs.php?publication_status=draft">
                        <i class="bi bi-file-earmark text-warning"></i>
                        Review draft jobs
                    </a>

                    <a class="quick-action" href="<?= SITE_URL ?>/admin/homepage-order-drag.php">
                        <i class="bi bi-grip-vertical text-success"></i>
                        Manage homepage priority
                    </a>

                    <a class="quick-action" href="<?= SITE_URL ?>/admin/media/manage-media.php">
                        <i class="bi bi-images text-info"></i>
                        Open media manager
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <i class="bi bi-activity me-1"></i>
                    Recent Activity
                </div>

                <div class="card-body">
                    <?php if ($activityRows): ?>
                        <div class="vstack gap-3">
                            <?php foreach ($activityRows as $activity): ?>
                                <div class="border-bottom pb-2">
                                    <div class="fw-semibold">
                                        <?= htmlspecialchars(
                                            $activity['action'] ?? 'Activity',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </div>

                                    <div class="small text-muted">
                                        <?= htmlspecialchars(
                                            $activity['description']
                                                ?? $activity['module']
                                                ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </div>

                                    <div class="small text-muted mt-1">
                                        <?= htmlspecialchars(
                                            $activity['created_at'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">
                            Activity logging is ready. New activity will appear here when recorded.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

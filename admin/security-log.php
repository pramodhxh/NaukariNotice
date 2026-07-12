<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$summary = [
    'failed_today' => 0,
    'successful_today' => 0,
    'currently_blocked' => 0,
];

$summaryQuery = $conn->query(
    "SELECT
        SUM(CASE WHEN success = 0 AND DATE(attempted_at) = CURDATE()
            THEN 1 ELSE 0 END) AS failed_today,
        SUM(CASE WHEN success = 1 AND DATE(attempted_at) = CURDATE()
            THEN 1 ELSE 0 END) AS successful_today
     FROM admin_login_history"
);

if ($summaryQuery) {
    $row = $summaryQuery->fetch_assoc();
    $summary['failed_today'] = (int) ($row['failed_today'] ?? 0);
    $summary['successful_today'] = (int) ($row['successful_today'] ?? 0);
}

$blockedQuery = $conn->query(
    'SELECT COUNT(*) AS total
     FROM admin_login_throttles
     WHERE blocked_until IS NOT NULL
       AND blocked_until > NOW()'
);

if ($blockedQuery) {
    $summary['currently_blocked'] =
        (int) ($blockedQuery->fetch_assoc()['total'] ?? 0);
}

$history = $conn->query(
    'SELECT
        h.id,
        h.admin_id,
        h.username_entered,
        h.ip_address,
        h.user_agent,
        h.success,
        h.failure_reason,
        h.attempted_at,
        a.full_name
     FROM admin_login_history h
     LEFT JOIN admins a ON a.id = h.admin_id
     ORDER BY h.id DESC
     LIMIT 100'
);

function securityLogEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Admin Login Security Log</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <span class="navbar-brand">NaukariNotice Security</span>

        <div>
            <a href="<?php echo securityLogEscape(adminDashboardUrl()); ?>"
               class="btn btn-outline-light btn-sm">
                Dashboard
            </a>

            <a href="<?php echo securityLogEscape(
                rtrim(SITE_URL, '/') . '/admin/logout.php'
            ); ?>"
               class="btn btn-danger btn-sm">
                Logout
            </a>
        </div>
    </div>
</nav>

<main class="container-fluid py-4">
    <h1 class="h3 mb-4">Admin Login Security Log</h1>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-danger shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Failed attempts today</div>
                    <div class="display-6">
                        <?php echo $summary['failed_today']; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Successful logins today</div>
                    <div class="display-6">
                        <?php echo $summary['successful_today']; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-warning shadow-sm">
                <div class="card-body">
                    <div class="text-muted">Currently blocked pairs</div>
                    <div class="display-6">
                        <?php echo $summary['currently_blocked']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-bold">
            Latest 100 login events
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0 align-middle">
                <thead class="table-dark">
                <tr>
                    <th>Date and time</th>
                    <th>Status</th>
                    <th>Username</th>
                    <th>Administrator</th>
                    <th>IP address</th>
                    <th>Reason</th>
                    <th>User agent</th>
                </tr>
                </thead>

                <tbody>
                <?php if ($history && $history->num_rows > 0) { ?>
                    <?php while ($event = $history->fetch_assoc()) { ?>
                        <tr>
                            <td>
                                <?php echo securityLogEscape(
                                    $event['attempted_at']
                                ); ?>
                            </td>

                            <td>
                                <?php if ((int) $event['success'] === 1) { ?>
                                    <span class="badge bg-success">
                                        Successful
                                    </span>
                                <?php } else { ?>
                                    <span class="badge bg-danger">
                                        Failed
                                    </span>
                                <?php } ?>
                            </td>

                            <td>
                                <?php echo securityLogEscape(
                                    $event['username_entered']
                                ); ?>
                            </td>

                            <td>
                                <?php echo securityLogEscape(
                                    $event['full_name'] ?: '-'
                                ); ?>
                            </td>

                            <td>
                                <?php echo securityLogEscape(
                                    $event['ip_address']
                                ); ?>
                            </td>

                            <td>
                                <?php echo securityLogEscape(
                                    $event['failure_reason'] ?: '-'
                                ); ?>
                            </td>

                            <td style="min-width:280px;max-width:450px;">
                                <small>
                                    <?php echo securityLogEscape(
                                        $event['user_agent']
                                    ); ?>
                                </small>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No login events have been recorded.
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>

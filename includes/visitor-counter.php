<?php

include_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['visitor_counted'])) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $pageUrl = $_SERVER['REQUEST_URI'] ?? '/';

    $stmt = $conn->prepare("
        INSERT INTO visitors (ip_address, page_url)
        VALUES (?, ?)
    ");

    if ($stmt) {
        $stmt->bind_param("ss", $ip, $pageUrl);
        $stmt->execute();
        $stmt->close();
        $_SESSION['visitor_counted'] = true;
    }
}

$totalVisitors = 0;
$todayVisitors = 0;

/* Visitor totals are footer-only information; avoid two COUNT queries on every page click. */
$visitorCacheFresh = isset($_SESSION['visitor_stats_checked_at'], $_SESSION['visitor_stats_total'], $_SESSION['visitor_stats_today'])
    && (time() - (int) $_SESSION['visitor_stats_checked_at']) < 60;

if ($visitorCacheFresh) {
    $totalVisitors = (int) $_SESSION['visitor_stats_total'];
    $todayVisitors = (int) $_SESSION['visitor_stats_today'];
} else {
    $totalResult = $conn->query("SELECT COUNT(*) AS total FROM visitors");
    if ($totalResult) {
        $totalRow = $totalResult->fetch_assoc();
        $totalVisitors = (int) ($totalRow['total'] ?? 0);
    }

    $todayResult = $conn->query("
        SELECT COUNT(*) AS total
        FROM visitors
        WHERE visit_time >= CURDATE()
          AND visit_time < CURDATE() + INTERVAL 1 DAY
    ");
    if ($todayResult) {
        $todayRow = $todayResult->fetch_assoc();
        $todayVisitors = (int) ($todayRow['total'] ?? 0);
    }

    $_SESSION['visitor_stats_checked_at'] = time();
    $_SESSION['visitor_stats_total'] = $totalVisitors;
    $_SESSION['visitor_stats_today'] = $todayVisitors;
}

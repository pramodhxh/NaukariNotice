<?php
include_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['visitor_counted'])) {

    $ip = $_SERVER['REMOTE_ADDR'];
    $page_url = $_SERVER['REQUEST_URI'];

    $stmt = $conn->prepare("
        INSERT INTO visitors (ip_address, page_url)
        VALUES (?, ?)
    ");

    $stmt->bind_param("ss", $ip, $page_url);
    $stmt->execute();

    $_SESSION['visitor_counted'] = true;
}

$totalVisitors = $conn->query("
    SELECT COUNT(*) AS total FROM visitors
")->fetch_assoc()['total'];

$todayVisitors = $conn->query("
    SELECT COUNT(*) AS total
    FROM visitors
    WHERE DATE(visit_time) = CURDATE()
")->fetch_assoc()['total'];
?>
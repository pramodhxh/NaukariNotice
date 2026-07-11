<?php

require_once __DIR__ . '/config.php';

$conn = new mysqli(
    DB_HOST,
    DB_USER,
    DB_PASS,
    DB_NAME
);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    exit('Database connection failed.');
}

$conn->set_charset('utf8mb4');

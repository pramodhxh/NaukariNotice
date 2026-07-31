<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.local.php';
if (!is_file($configFile)) {
    throw new RuntimeException('Chess database configuration is missing.');
}

$config = require $configFile;
$requiredKeys = ['db_host', 'db_port', 'db_name', 'db_user', 'db_pass'];
foreach ($requiredKeys as $key) {
    if (!array_key_exists($key, $config) || trim((string) $config[$key]) === '') {
        throw new RuntimeException('Chess database configuration is incomplete.');
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$chessDb = new mysqli(
    (string) $config['db_host'],
    (string) $config['db_user'],
    (string) $config['db_pass'],
    (string) $config['db_name'],
    (int) $config['db_port']
);
$chessDb->set_charset('utf8mb4');

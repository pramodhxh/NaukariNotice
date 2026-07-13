<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: text/plain; charset=UTF-8');

echo "NaukariNotice Sitemap Diagnostic\n";
echo "================================\n\n";

echo "1. Current file:\n";
echo __FILE__ . "\n\n";

echo "2. Project root:\n";
echo __DIR__ . "\n\n";

$configFile = __DIR__ . '/includes/config.php';
$dbFile = __DIR__ . '/includes/db.php';

echo "3. config.php exists: ";
echo is_file($configFile) ? "YES\n" : "NO\n";

echo "4. db.php exists: ";
echo is_file($dbFile) ? "YES\n\n" : "NO\n\n";

if (!is_file($configFile)) {
    exit("STOP: includes/config.php not found.\n");
}

if (!is_file($dbFile)) {
    exit("STOP: includes/db.php not found.\n");
}

require_once $configFile;

echo "5. SITE_URL defined: ";
echo defined('SITE_URL') ? "YES\n" : "NO\n";

if (defined('SITE_URL')) {
    echo "   SITE_URL = " . SITE_URL . "\n";
}

echo "\n6. Loading database file...\n";

require_once $dbFile;

echo "7. \$conn exists: ";
echo isset($conn) ? "YES\n" : "NO\n";

echo "8. \$conn is mysqli: ";
echo (isset($conn) && $conn instanceof mysqli) ? "YES\n" : "NO\n";

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("\nSTOP: Database connection variable \$conn is unavailable.\n");
}

echo "9. Database connect error: ";
echo $conn->connect_error ? $conn->connect_error . "\n" : "NONE\n";

echo "10. Selected database: ";
$dbResult = $conn->query("SELECT DATABASE() AS db_name");

if ($dbResult) {
    $dbRow = $dbResult->fetch_assoc();
    echo ($dbRow['db_name'] ?? 'UNKNOWN') . "\n";
} else {
    echo "QUERY FAILED: " . $conn->error . "\n";
}

echo "11. jobs table exists: ";
$tableResult = $conn->query("SHOW TABLES LIKE 'jobs'");

if (!$tableResult) {
    exit("QUERY FAILED: " . $conn->error . "\n");
}

if ($tableResult->num_rows === 0) {
    exit("NO\n\nSTOP: jobs table not found.\n");
}

echo "YES\n";

echo "12. jobs row count: ";
$countResult = $conn->query("SELECT COUNT(*) AS total FROM jobs");

if (!$countResult) {
    exit("QUERY FAILED: " . $conn->error . "\n");
}

$countRow = $countResult->fetch_assoc();
echo ($countRow['total'] ?? '0') . "\n";

echo "\n13. Sample sitemap XML:\n";
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
echo "  <url>\n";
echo "    <loc>" . htmlspecialchars(
    rtrim((string) (defined('SITE_URL') ? SITE_URL : ''), '/') . '/',
    ENT_XML1 | ENT_QUOTES,
    'UTF-8'
) . "</loc>\n";
echo "  </url>\n";
echo "</urlset>\n";

echo "\nDIAGNOSTIC COMPLETED SUCCESSFULLY.\n";

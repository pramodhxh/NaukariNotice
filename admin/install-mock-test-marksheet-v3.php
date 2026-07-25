<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Install Mock Test Marksheet V3';
$message = '';
$messageType = 'info';
$target = dirname(__DIR__) . '/mock-test.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install_marksheet_v3'])) {
    try {
        if (!is_file($target) || !is_readable($target) || !is_writable($target)) {
            throw new RuntimeException('mock-test.php is not readable and writable on this server.');
        }

        $source = file_get_contents($target);
        if ($source === false || trim($source) === '') {
            throw new RuntimeException('mock-test.php could not be read safely.');
        }

        $scriptTag = '<script src="<?=h(assetUrl(\'js/mock-test-marksheet-v3.js\'))?>"></script>';
        if (strpos($source, 'mock-test-marksheet-v3.js') !== false) {
            $message = 'Marksheet V3 is already installed. No file changes were required.';
            $messageType = 'success';
        } else {
            $needle = '<link rel="stylesheet" href="<?=h(assetUrl(\'css/mock-tests.css\'))?>">';
            if (strpos($source, $needle) === false) {
                throw new RuntimeException('The safe insertion point was not found in mock-test.php. No changes were made.');
            }

            $backup = $target . '.before-marksheet-v3-' . date('Ymd-His');
            if (!copy($target, $backup)) {
                throw new RuntimeException('A safety backup could not be created. No changes were made.');
            }

            $updated = str_replace($needle, $needle . "\n" . $scriptTag, $source, $count);
            if ($count !== 1) {
                @unlink($backup);
                throw new RuntimeException('The installer found an unexpected number of insertion points. No changes were made.');
            }

            $temp = $target . '.marksheet-v3.tmp';
            if (file_put_contents($temp, $updated, LOCK_EX) === false) {
                throw new RuntimeException('The temporary updated file could not be written.');
            }

            if (!rename($temp, $target)) {
                @unlink($temp);
                throw new RuntimeException('The updated file could not replace mock-test.php. The backup remains available.');
            }

            $message = 'Success: Marksheet V3 has been safely installed. Backup: ' . basename($backup);
            $messageType = 'success';
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="container-fluid">
    <div class="card shadow-sm" style="max-width:900px">
        <div class="card-header bg-primary text-white">
            <h2 class="h5 mb-0"><i class="bi bi-award-fill me-2"></i>Install Professional Marksheet V3</h2>
        </div>
        <div class="card-body">
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?=htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($message, ENT_QUOTES, 'UTF-8')?></div>
            <?php endif; ?>
            <p>This safe installer adds the dedicated Marksheet V3 JavaScript to <code>mock-test.php</code> without changing the timer, scoring, student login, result saving or examination workflow.</p>
            <ul>
                <li>Large gold institute heading</li>
                <li>NaukariNotice certificate branding</li>
                <li>Candidate and test details</li>
                <li>Score, percentage, accuracy and question analysis</li>
                <li>Professional result badge and performance remarks</li>
                <li>Digital verification section and QR-ready area</li>
                <li>A4 print and mobile layouts</li>
            </ul>
            <form method="post">
                <button class="btn btn-success btn-lg" name="install_marksheet_v3" value="1"><i class="bi bi-shield-check me-1"></i> Install Marksheet V3 Safely</button>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Fix Public Mock Test Routing';
$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_fix'])) {
    try {
        $target = realpath(__DIR__ . '/../mock-test.php');
        if (!$target || !is_file($target) || !is_writable($target)) {
            throw new RuntimeException('mock-test.php could not be located or is not writable.');
        }

        $code = file_get_contents($target);
        if ($code === false) throw new RuntimeException('Could not read mock-test.php.');

        $backup = $target . '.backup-routing-' . date('Ymd-His');
        if (!copy($target, $backup)) throw new RuntimeException('Could not create the safety backup.');

        if (strpos($code, '$activeMockTest = $test;') === false) {
            $old = <<<'PHP'
$examResult = $result;
include 'includes/header.php'; include 'includes/navbar.php';
$result = $examResult;
PHP;
            $new = <<<'PHP'
$examResult = $result;
$activeMockTest = $test;
include 'includes/header.php'; include 'includes/navbar.php';
$test = $activeMockTest;
$result = $examResult;
PHP;

            if (strpos($code, $old) === false) {
                // Support the same statements split across separate lines.
                $pattern = '/\$examResult\s*=\s*\$result\s*;\s*include\s+[\'\"]includes\/header\.php[\'\"]\s*;\s*include\s+[\'\"]includes\/navbar\.php[\'\"]\s*;\s*\$result\s*=\s*\$examResult\s*;/s';
                $replacement = "$examResult = $result;\n$activeMockTest = $test;\ninclude 'includes/header.php'; include 'includes/navbar.php';\n$test = $activeMockTest;\n$result = $examResult;";
                $patched = preg_replace($pattern, $replacement, $code, 1, $count);
                if (!$patched || $count !== 1) {
                    throw new RuntimeException('The expected navbar include block was not found. No live code was changed.');
                }
                $code = $patched;
            } else {
                $code = str_replace($old, $new, $code);
            }
        }

        if (file_put_contents($target, $code, LOCK_EX) === false) {
            throw new RuntimeException('Could not write the repaired mock-test.php file.');
        }

        if (function_exists('opcache_invalidate')) @opcache_invalidate($target, true);
        $message = 'Success: each public or private test now keeps its own database record after the navbar loads. Backup: ' . basename($backup);
        $messageType = 'success';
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
        <div class="card-header bg-primary text-white"><h2 class="h5 mb-0">Fix Public Mock Test Routing</h2></div>
        <div class="card-body">
            <?php if ($message !== ''): ?><div class="alert alert-<?=htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($message, ENT_QUOTES, 'UTF-8')?></div><?php endif; ?>
            <p>This repair prevents <code>includes/navbar.php</code> from replacing the selected mock-test record with another test. It fixes the issue where every public test opens the Sanjeevani English Grammar test.</p>
            <p>The updated public listing has already been committed. This button safely repairs the live examination file and creates a timestamped backup first.</p>
            <form method="post"><button class="btn btn-success btn-lg" name="apply_fix" value="1"><i class="bi bi-tools me-1"></i> Apply Routing Fix</button></form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
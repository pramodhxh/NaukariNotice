<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Fix Mock Test Marksheet Branding';
$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_fix'])) {
    try {
        $target = realpath(__DIR__ . '/../mock-test.php');
        if (!$target || !is_file($target) || !is_writable($target)) {
            throw new RuntimeException('mock-test.php could not be found or is not writable.');
        }

        $code = file_get_contents($target);
        if ($code === false || $code === '') {
            throw new RuntimeException('mock-test.php could not be read.');
        }

        $backup = $target . '.backup-selected-test-' . date('Ymd-His');
        if (!copy($target, $backup)) {
            throw new RuntimeException('A safety backup could not be created.');
        }

        // Store the selected database row immediately after it is fetched. This
        // prevents included layout files from replacing the generic $test variable.
        if (strpos($code, '$selectedMockTest = $test;') === false) {
            $fetchLine = '$test = $stmt->get_result()->fetch_assoc();';
            if (strpos($code, $fetchLine) === false) {
                throw new RuntimeException('The selected-test fetch statement was not found. No code was changed.');
            }
            $code = str_replace(
                $fetchLine,
                $fetchLine . "\n\$selectedMockTest = \$test;",
                $code
            );
        }

        // Restore both the selected test and the calculated result after the
        // header/navbar includes. This fixes title, institute, duration, passing
        // percentage and marksheet branding for public and private tests.
        $oldBlocks = [
            "$examResult = $result;\ninclude 'includes/header.php'; include 'includes/navbar.php';\n$result = $examResult;",
            "$examResult = $result;\r\ninclude 'includes/header.php'; include 'includes/navbar.php';\r\n$result = $examResult;",
        ];
        $newBlock = "$examResult = $result;\n$selectedMockTest = $test;\ninclude 'includes/header.php'; include 'includes/navbar.php';\n$test = $selectedMockTest;\n$result = $examResult;";

        $replaced = false;
        foreach ($oldBlocks as $oldBlock) {
            if (strpos($code, $oldBlock) !== false) {
                $code = str_replace($oldBlock, $newBlock, $code);
                $replaced = true;
                break;
            }
        }

        if (!$replaced && strpos($code, '$test = $selectedMockTest;') === false) {
            $pattern = '/\$examResult\s*=\s*\$result\s*;\s*include\s+[\'\"]includes\/header\.php[\'\"]\s*;\s*include\s+[\'\"]includes\/navbar\.php[\'\"]\s*;\s*\$result\s*=\s*\$examResult\s*;/s';
            $replacement = '$examResult = $result;' . "\n" . '$selectedMockTest = $test;' . "\n" . "include 'includes/header.php'; include 'includes/navbar.php';" . "\n" . '$test = $selectedMockTest;' . "\n" . '$result = $examResult;';
            $patched = preg_replace($pattern, $replacement, $code, 1, $count);
            if (!$patched || $count !== 1) {
                throw new RuntimeException('The navbar include block was not found. No live code was changed.');
            }
            $code = $patched;
        }

        if (file_put_contents($target, $code, LOCK_EX) === false) {
            throw new RuntimeException('The repaired mock-test.php could not be saved.');
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($target, true);
        }

        $message = 'Success: public marksheets now use the public test title and NaukariNotice branding, while private marksheets use their own institute. Backup: ' . basename($backup);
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
        <div class="card-header bg-primary text-white">
            <h2 class="h5 mb-0">Fix Mock Test Marksheet Branding</h2>
        </div>
        <div class="card-body">
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?=htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($message, ENT_QUOTES, 'UTF-8')?></div>
            <?php endif; ?>
            <p>The exam answers and score are correct, but the navbar can replace the generic <code>$test</code> variable before the marksheet is rendered. That is why a public result is labelled as Sanjeevani Institute.</p>
            <p>This repair preserves the exact test selected by the URL and restores it after the navbar loads. It does not change questions, scoring, timer, attempts or student records.</p>
            <form method="post">
                <button class="btn btn-success btn-lg" name="apply_fix" value="1"><i class="bi bi-shield-check me-1"></i> Apply Safe Marksheet Fix</button>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
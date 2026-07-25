<?php
include '../includes/auth.php';

$pageTitle = 'Fix Mock Test Timer';
$message = '';
$messageType = 'info';
$file = dirname(__DIR__) . '/mock-test.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_fix'])) {
    try {
        if (!is_file($file) || !is_readable($file) || !is_writable($file)) {
            throw new RuntimeException('mock-test.php is not readable/writable by PHP.');
        }

        $code = file_get_contents($file);
        if ($code === false) {
            throw new RuntimeException('Could not read mock-test.php.');
        }

        $old = <<<'PHP'
$examResult = $result;
include 'includes/header.php'; include 'includes/navbar.php';
$result = $examResult;
PHP;

        $new = <<<'PHP'
// Preserve examination variables because shared header/navbar files may use
// generic variable names such as $test, $result or $questions internally.
$examState = [
    'test' => $test,
    'result' => $result,
    'questions' => $questions,
    'student' => $student,
    'error' => $error,
    'attemptReference' => $attemptReference,
];
include 'includes/header.php';
include 'includes/navbar.php';
$test = $examState['test'];
$result = $examState['result'];
$questions = $examState['questions'];
$student = $examState['student'];
$error = $examState['error'];
$attemptReference = $examState['attemptReference'];
unset($examState);
PHP;

        if (strpos($code, $new) !== false) {
            $message = 'The timer variable-collision fix is already installed.';
            $messageType = 'success';
        } elseif (strpos($code, $old) === false) {
            throw new RuntimeException('Expected code block was not found. The file may have changed.');
        } else {
            $updated = str_replace($old, $new, $code, $count);
            if ($count !== 1 || file_put_contents($file, $updated, LOCK_EX) === false) {
                throw new RuntimeException('Could not update mock-test.php safely.');
            }
            $message = 'Success: mock-test.php now preserves the real test duration and other examination data after loading the navbar.';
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
        <div class="card-header bg-primary text-white"><strong>Fix Mock Test Timer</strong></div>
        <div class="card-body">
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?=htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($message, ENT_QUOTES, 'UTF-8')?></div>
            <?php endif; ?>
            <p>The shared navigation file is overwriting the mock test's <code>$test</code> variable. That makes the duration unavailable and forces the examination timer to the one-minute safety minimum.</p>
            <p>This repair preserves the original test record, questions, candidate and result data before loading the header/navigation, then restores them afterwards.</p>
            <form method="post">
                <input type="hidden" name="apply_fix" value="1">
                <button class="btn btn-success btn-lg" type="submit">Apply Timer Fix</button>
                <a class="btn btn-outline-secondary" href="<?=htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8')?>/admin/dashboard.php">Dashboard</a>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

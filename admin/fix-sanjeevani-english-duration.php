<?php
include '../includes/auth.php';
include '../includes/db.php';

$pageTitle = 'Repair Sanjeevani English Test Duration';
$message = '';
$messageType = 'info';

try {
    $slug = 'sanjeevani-english-grammar-practice-test-50';
    $stmt = $conn->prepare("UPDATE mock_tests
        SET duration_minutes = 50,
            updated_at = NOW()
        WHERE slug = ?
          AND visibility = 'private'");
    if (!$stmt) {
        throw new RuntimeException('Could not prepare the duration repair.');
    }
    $stmt->bind_param('s', $slug);
    $stmt->execute();

    $check = $conn->prepare('SELECT id,title,duration_minutes FROM mock_tests WHERE slug=? LIMIT 1');
    $check->bind_param('s', $slug);
    $check->execute();
    $test = $check->get_result()->fetch_assoc();

    if (!$test) {
        throw new RuntimeException('The Sanjeevani English Grammar test was not found. Run the seeder first.');
    }

    if ((int)$test['duration_minutes'] !== 50) {
        throw new RuntimeException('The test was found, but its duration could not be changed to 50 minutes.');
    }

    $message = 'Success: the English Grammar test duration is now 50 minutes.';
    $messageType = 'success';
} catch (Throwable $e) {
    $message = $e->getMessage();
    $messageType = 'danger';
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="container-fluid">
    <div class="card shadow-sm" style="max-width:760px">
        <div class="card-header bg-primary text-white">
            <h2 class="h5 mb-0">Sanjeevani English Test Duration Repair</h2>
        </div>
        <div class="card-body">
            <div class="alert alert-<?=htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8')?> mb-3">
                <?=htmlspecialchars($message, ENT_QUOTES, 'UTF-8')?>
            </div>
            <p class="mb-3">Configured duration: <strong>50 minutes</strong></p>
            <a class="btn btn-primary" href="<?=htmlspecialchars(rtrim(SITE_URL, '/') . '/admin/institution-mock-tests.php', ENT_QUOTES, 'UTF-8')?>">Back to Private Mock Tests</a>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

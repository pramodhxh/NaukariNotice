<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ../results/manage-results.php?delete=invalid');
    exit;
}

$stmt = $conn->prepare("SELECT id, legacy_id FROM manual_contents WHERE id=? AND content_type='result' LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$content = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$content) {
    header('Location: ../results/manage-results.php?delete=not-found');
    exit;
}

try {
    $conn->begin_transaction();

    $links = $conn->prepare("DELETE FROM manual_content_links WHERE content_id=?");
    $links->bind_param('i', $id);
    if (!$links->execute()) throw new RuntimeException($links->error);
    $links->close();

    $contentDelete = $conn->prepare("DELETE FROM manual_contents WHERE id=? AND content_type='result'");
    $contentDelete->bind_param('i', $id);
    if (!$contentDelete->execute() || $contentDelete->affected_rows !== 1) {
        throw new RuntimeException('Result was not deleted.');
    }
    $contentDelete->close();

    $legacyId = (int)($content['legacy_id'] ?? 0);
    if ($legacyId > 0) {
        $legacy = $conn->prepare("DELETE FROM results WHERE id=?");
        $legacy->bind_param('i', $legacyId);
        if (!$legacy->execute()) throw new RuntimeException($legacy->error);
        $legacy->close();
    }

    $conn->commit();
    header('Location: ../results/manage-results.php?delete=success');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Manual Result delete failed: ' . $e->getMessage());
    header('Location: ../results/manage-results.php?delete=error');
    exit;
}
?>
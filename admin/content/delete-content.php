<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ../admit-cards/manage-admit-cards.php?delete=invalid');
    exit;
}

$stmt = $conn->prepare("
    SELECT id, legacy_id, title
    FROM manual_contents
    WHERE id = ? AND content_type = 'admit_card'
    LIMIT 1
");

if (!$stmt) {
    header('Location: ../admit-cards/manage-admit-cards.php?delete=error');
    exit;
}

$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$content = $result->fetch_assoc();
$stmt->close();

if (!$content) {
    header('Location: ../admit-cards/manage-admit-cards.php?delete=not-found');
    exit;
}

try {
    $conn->begin_transaction();

    $linksStmt = $conn->prepare("
        DELETE FROM manual_content_links
        WHERE content_id = ?
    ");

    if (!$linksStmt) {
        throw new RuntimeException('Unable to prepare custom-link deletion.');
    }

    $linksStmt->bind_param('i', $id);

    if (!$linksStmt->execute()) {
        throw new RuntimeException($linksStmt->error);
    }

    $linksStmt->close();

    $contentStmt = $conn->prepare("
        DELETE FROM manual_contents
        WHERE id = ? AND content_type = 'admit_card'
    ");

    if (!$contentStmt) {
        throw new RuntimeException('Unable to prepare content deletion.');
    }

    $contentStmt->bind_param('i', $id);

    if (!$contentStmt->execute()) {
        throw new RuntimeException($contentStmt->error);
    }

    if ($contentStmt->affected_rows !== 1) {
        throw new RuntimeException('Manual Admit Card was not deleted.');
    }

    $contentStmt->close();

    $legacyId = (int) ($content['legacy_id'] ?? 0);

    if ($legacyId > 0) {
        $legacyStmt = $conn->prepare("
            DELETE FROM admit_cards
            WHERE id = ?
        ");

        if (!$legacyStmt) {
            throw new RuntimeException('Unable to prepare legacy Admit Card deletion.');
        }

        $legacyStmt->bind_param('i', $legacyId);

        if (!$legacyStmt->execute()) {
            throw new RuntimeException($legacyStmt->error);
        }

        $legacyStmt->close();
    }

    $conn->commit();

    header('Location: ../admit-cards/manage-admit-cards.php?delete=success');
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    error_log('Manual Admit Card delete failed: ' . $e->getMessage());

    header('Location: ../admit-cards/manage-admit-cards.php?delete=error');
    exit;
}

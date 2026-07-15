<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data.',
    ]);
    exit;
}

$module = (string) ($input['module'] ?? '');
$items  = is_array($input['items'] ?? null) ? $input['items'] : [];

$positionColumns = [
    'jobs'        => 'latest_job_position',
    'admit_cards' => 'admit_card_position',
    'results'     => 'result_position',
    'answer_keys' => 'answer_key_position',
    'syllabus'    => 'syllabus_position',
];

if (!isset($positionColumns[$module])) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid homepage module.',
    ]);
    exit;
}

$items = array_slice($items, 0, 10);
$positionColumn = $positionColumns[$module];

$conn->begin_transaction();

try {
    /*
     * homepage_order is the main source used by the drag manager.
     */
    $deleteOrder = $conn->prepare(
        'DELETE FROM homepage_order WHERE module_key = ?'
    );

    if (!$deleteOrder) {
        throw new RuntimeException($conn->error);
    }

    $deleteOrder->bind_param('s', $module);
    $deleteOrder->execute();
    $deleteOrder->close();

    /*
     * Clear the older position-column values too. This keeps existing
     * homepage queries and other admin screens compatible.
     */
    if (!$conn->query("UPDATE jobs SET {$positionColumn} = NULL")) {
        throw new RuntimeException($conn->error);
    }

    $insertOrder = $conn->prepare(
        'INSERT INTO homepage_order
            (module_key, source_type, source_id, position)
         VALUES (?, ?, ?, ?)'
    );

    if (!$insertOrder) {
        throw new RuntimeException($conn->error);
    }

    $updateJobPosition = $conn->prepare(
        "UPDATE jobs SET {$positionColumn} = ? WHERE id = ?"
    );

    if (!$updateJobPosition) {
        throw new RuntimeException($conn->error);
    }

    $savedCount = 0;

    foreach ($items as $index => $item) {
        $sourceId   = (int) ($item['id'] ?? 0);
        $position   = (int) ($item['position'] ?? ($index + 1));
        $sourceType = (($item['source_type'] ?? 'job') === 'manual')
            ? 'manual'
            : 'job';

        if ($sourceId <= 0 || $position < 1 || $position > 10) {
            continue;
        }

        $insertOrder->bind_param(
            'ssii',
            $module,
            $sourceType,
            $sourceId,
            $position
        );
        $insertOrder->execute();

        if ($sourceType === 'job') {
            $updateJobPosition->bind_param('ii', $position, $sourceId);
            $updateJobPosition->execute();
        }

        $savedCount++;
    }

    $insertOrder->close();
    $updateJobPosition->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => "Order saved successfully ({$savedCount} items).",
    ]);
} catch (Throwable $exception) {
    $conn->rollback();

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $exception->getMessage(),
    ]);
}

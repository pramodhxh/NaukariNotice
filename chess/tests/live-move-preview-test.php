<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/gameplay.php';

function previewAssert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "Live move preview failed: {$message}\n");
        exit(1);
    }
}

function previewHasMove(array $moves, string $from, string $to): bool
{
    foreach ($moves as $move) {
        if (($move['from'] ?? '') === $from && ($move['to'] ?? '') === $to) {
            return true;
        }
    }
    return false;
}

$starting = chessGameplayPreviewMoves([
    'status' => 'active',
    'current_fen' => CHESS_ENGINE_START_FEN,
]);
previewAssert(previewHasMove($starting['white'], 'e2', 'e3'), 'White single-pawn preview is missing.');
previewAssert(previewHasMove($starting['white'], 'e2', 'e4'), 'White double-pawn preview is missing.');
previewAssert(previewHasMove($starting['black'], 'e7', 'e6'), 'Black single-pawn preview is missing.');
previewAssert(previewHasMove($starting['black'], 'e7', 'e5'), 'Black double-pawn preview is missing.');

$checkingPosition = chessGameplayPreviewMoves([
    'status' => 'active',
    'current_fen' => '4k3/4R3/8/8/8/8/8/4K3 b - - 0 1',
]);
previewAssert(!previewHasMove($checkingPosition['white'], 'e7', 'e8'), 'A read-only preview exposed capture of the opposing king.');

$completed = chessGameplayPreviewMoves([
    'status' => 'completed',
    'current_fen' => CHESS_ENGINE_START_FEN,
]);
previewAssert($completed === ['white' => [], 'black' => []], 'Completed matches must not expose live previews.');

echo "Live move preview test: PASS\n";

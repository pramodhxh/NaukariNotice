<?php
declare(strict_types=1);

/**
 * Prevent an engine pseudo move from treating the opposing king as a
 * capturable piece. Chess ends at checkmate; a king is never captured.
 */
function chessGameplayRejectKingCapture(
    mysqli $database,
    string $publicId,
    int $userId,
    string $toSquare
): void {
    $game = chessGameplayLoadGame($database, $publicId, $userId, false);
    if ($game === null || (string) $game['status'] !== 'active') {
        return;
    }

    $position = chessEngineParseFen((string) $game['current_fen']);
    $targetIndex = chessEngineSquareIndex($toSquare);
    $target = $position['board'][$targetIndex] ?? null;
    if ($target !== null && chessEnginePieceType((string) $target) === 'k') {
        chessApiError('invalid_move', 'A king cannot be captured. The game must end at checkmate.', 422);
    }
}

/**
 * Repair terminal positions affected by the historical king-capture bug.
 * The normal engine legal list is filtered so moves that capture a king do
 * not keep a checkmated game falsely active.
 */
function chessGameplayRepairTerminalState(
    mysqli $database,
    string $publicId,
    int $userId,
    bool $allowSpectator = false
): void {
    $database->begin_transaction();
    try {
        $game = chessGameplayLoadGame($database, $publicId, $userId, true, $allowSpectator);
        if ($game === null || (string) $game['status'] !== 'active') {
            $database->commit();
            return;
        }

        $position = chessEngineParseFen((string) $game['current_fen']);
        $legalMoves = array_values(array_filter(
            chessEngineLegalMoves($position),
            static fn(array $move): bool => chessEnginePieceType(
                isset($move['captured']) ? (string) $move['captured'] : null
            ) !== 'k'
        ));

        if ($legalMoves !== [] || !chessEngineInCheck($position, (string) $position['turn'])) {
            $database->commit();
            return;
        }

        $clocks = chessGameplayClocks($game);
        $loserColor = (string) $position['turn'];
        $whiteWins = $loserColor === 'b';
        $result = $whiteWins ? 'white_win' : 'black_win';
        $winnerId = $whiteWins
            ? (int) $game['white_user_id']
            : (int) $game['black_user_id'];

        chessGameplayFinish(
            $database,
            $game,
            'completed',
            $result,
            'checkmate',
            (int) $clocks['white'],
            (int) $clocks['black'],
            false,
            $winnerId
        );
        $database->commit();
    } catch (Throwable $error) {
        try {
            $database->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }
}

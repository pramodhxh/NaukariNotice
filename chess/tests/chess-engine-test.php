<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/chess-engine.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$start = chessEngineParseFen('start');
expect(count(chessEngineLegalMoves($start)) === 20, 'Start position has 20 legal moves');


function perft(array $position, int $depth): int
{
    if ($depth === 0) return 1;
    $nodes = 0;
    foreach (chessEngineLegalMoves($position) as $move) {
        $nodes += perft(chessEngineApplyUnchecked($position, $move), $depth - 1);
    }
    return $nodes;
}

expect(perft($start, 3) === 8902, 'Start-position perft depth 3 is correct');
$perftPosition = chessEngineParseFen('8/2p5/3p4/KP5r/1R3p1k/8/4P1P1/8 w - - 0 1');
expect(perft($perftPosition, 3) === 2812, 'En-passant and king-safety perft position is correct');

$e4 = chessEngineFindLegalMove($start, 'e2', 'e4');
expect($e4 !== null, 'e2-e4 is legal');
$position = chessEngineApplyUnchecked($start, $e4);
expect(chessEngineFen($position) === 'rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq e3 0 1', 'e4 FEN is correct');
expect(chessEngineMoveSan($start, $e4, $position) === 'e4', 'e4 SAN is correct');
expect(chessEngineFindLegalMove($position, 'e2', 'e3') === null, 'Opponent cannot move white pawn');

// Fool's mate: 1. f3 e5 2. g4 Qh4#
$position = chessEngineParseFen('start');
foreach ([['f2','f3'],['e7','e5'],['g2','g4'],['d8','h4']] as $index => [$from,$to]) {
    $move = chessEngineFindLegalMove($position, $from, $to);
    expect($move !== null, "Fool's mate move {$from}{$to} is legal");
    $next = chessEngineApplyUnchecked($position, $move);
    $san = chessEngineMoveSan($position, $move, $next);
    if ($index === 3) {
        expect($san === 'Qh4#', 'Checkmate SAN is correct');
    }
    $position = $next;
}
$status = chessEngineStatus($position);
expect($status['over'] && $status['type'] === 'checkmate' && $status['winner'] === 'b', 'Fool\'s mate is detected');

// Castling.
$castlePosition = chessEngineParseFen('r3k2r/8/8/8/8/8/8/R3K2R w KQkq - 0 1');
$castle = chessEngineFindLegalMove($castlePosition, 'e1', 'g1');
expect($castle !== null && $castle['castle'] === 'K', 'White can castle king-side');
$castleNext = chessEngineApplyUnchecked($castlePosition, $castle);
expect(($castleNext['board'][chessEngineSquareIndex('f1')] ?? null) === 'R', 'Rook moves during castling');
expect(chessEngineMoveSan($castlePosition, $castle, $castleNext) === 'O-O', 'Castling SAN is correct');

// En passant.
$epPosition = chessEngineParseFen('8/8/8/3pP3/8/8/8/K6k w - d6 0 1');
$ep = chessEngineFindLegalMove($epPosition, 'e5', 'd6');
expect($ep !== null && $ep['enPassant'], 'En passant is legal');
$epNext = chessEngineApplyUnchecked($epPosition, $ep);
expect(($epNext['board'][chessEngineSquareIndex('d5')] ?? null) === null, 'En-passant pawn is removed');
expect(chessEngineMoveSan($epPosition, $ep, $epNext) === 'exd6', 'En-passant SAN is correct');

// Promotion.
$promotionPosition = chessEngineParseFen('7k/P7/8/8/8/8/8/7K w - - 0 1');
$promotion = chessEngineFindLegalMove($promotionPosition, 'a7', 'a8', 'n');
expect($promotion !== null, 'Knight promotion is legal');
$promotionNext = chessEngineApplyUnchecked($promotionPosition, $promotion);
expect(($promotionNext['board'][chessEngineSquareIndex('a8')] ?? null) === 'N', 'Promotion piece is placed');
expect(str_starts_with(chessEngineMoveSan($promotionPosition, $promotion, $promotionNext), 'a8=N'), 'Promotion SAN is correct');

$stalemate = chessEngineStatus(chessEngineParseFen('7k/5Q2/6K1/8/8/8/8/8 b - - 0 1'));
expect($stalemate['over'] && $stalemate['type'] === 'stalemate', 'Stalemate is detected');

$insufficient = chessEngineStatus(chessEngineParseFen('8/8/8/8/8/8/1B6/K6k w - - 0 1'));
expect($insufficient['over'] && $insufficient['type'] === 'insufficient_material', 'Insufficient material is detected');

echo "Chess engine tests passed.\n";

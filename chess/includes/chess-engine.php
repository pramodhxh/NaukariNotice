<?php
declare(strict_types=1);

const CHESS_ENGINE_START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

function chessEngineSquareIndex(string $square): int
{
    $square = strtolower(trim($square));
    if (!preg_match('/\A[a-h][1-8]\z/', $square)) {
        throw new InvalidArgumentException('Invalid chess square.');
    }
    return (ord($square[0]) - 97) + ((int) $square[1] - 1) * 8;
}

function chessEngineSquareName(int $index): string
{
    if ($index < 0 || $index > 63) {
        throw new InvalidArgumentException('Invalid chess square index.');
    }
    return chr(97 + ($index % 8)) . (string) (intdiv($index, 8) + 1);
}

function chessEnginePieceColor(?string $piece): ?string
{
    if ($piece === null || $piece === '') {
        return null;
    }
    return ctype_upper($piece) ? 'w' : 'b';
}

function chessEnginePieceType(?string $piece): ?string
{
    return $piece === null || $piece === '' ? null : strtolower($piece);
}

function chessEngineNormalizeFen(string $fen): string
{
    $fen = trim($fen);
    return $fen === '' || strtolower($fen) === 'start' ? CHESS_ENGINE_START_FEN : $fen;
}

/** @return array{board:array<int,?string>,turn:string,castling:string,enPassant:?int,halfmove:int,fullmove:int} */
function chessEngineParseFen(string $fen): array
{
    $fen = chessEngineNormalizeFen($fen);
    $parts = preg_split('/\s+/', $fen);
    if (!is_array($parts) || count($parts) < 4) {
        throw new InvalidArgumentException('Invalid FEN position.');
    }

    [$placement, $turn, $castling, $enPassant] = array_slice($parts, 0, 4);
    $halfmove = isset($parts[4]) && ctype_digit($parts[4]) ? (int) $parts[4] : 0;
    $fullmove = isset($parts[5]) && ctype_digit($parts[5]) ? max(1, (int) $parts[5]) : 1;
    if (!in_array($turn, ['w', 'b'], true)) {
        throw new InvalidArgumentException('Invalid FEN turn.');
    }
    if ($castling !== '-' && !preg_match('/\A[KQkq]+\z/', $castling)) {
        throw new InvalidArgumentException('Invalid FEN castling rights.');
    }

    $ranks = explode('/', $placement);
    if (count($ranks) !== 8) {
        throw new InvalidArgumentException('Invalid FEN board.');
    }
    $board = array_fill(0, 64, null);
    $whiteKings = 0;
    $blackKings = 0;
    foreach ($ranks as $fenRankIndex => $rankText) {
        $file = 0;
        $rank = 7 - $fenRankIndex;
        foreach (str_split($rankText) as $token) {
            if (ctype_digit($token)) {
                $file += (int) $token;
                continue;
            }
            if (!preg_match('/\A[pnbrqkPNBRQK]\z/', $token) || $file > 7) {
                throw new InvalidArgumentException('Invalid FEN piece placement.');
            }
            $board[$rank * 8 + $file] = $token;
            $whiteKings += $token === 'K' ? 1 : 0;
            $blackKings += $token === 'k' ? 1 : 0;
            $file++;
        }
        if ($file !== 8) {
            throw new InvalidArgumentException('Invalid FEN rank width.');
        }
    }
    if ($whiteKings !== 1 || $blackKings !== 1) {
        throw new InvalidArgumentException('Invalid FEN king count.');
    }

    $enPassantIndex = null;
    if ($enPassant !== '-') {
        $enPassantIndex = chessEngineSquareIndex($enPassant);
        $rank = intdiv($enPassantIndex, 8);
        if (!in_array($rank, [2, 5], true)) {
            throw new InvalidArgumentException('Invalid FEN en-passant square.');
        }
    }

    $castling = $castling === '-' ? '' : implode('', array_unique(str_split($castling)));
    return [
        'board' => $board,
        'turn' => $turn,
        'castling' => $castling,
        'enPassant' => $enPassantIndex,
        'halfmove' => max(0, $halfmove),
        'fullmove' => $fullmove,
    ];
}

function chessEngineFen(array $position): string
{
    $ranks = [];
    for ($rank = 7; $rank >= 0; $rank--) {
        $text = '';
        $empty = 0;
        for ($file = 0; $file < 8; $file++) {
            $piece = $position['board'][$rank * 8 + $file] ?? null;
            if ($piece === null) {
                $empty++;
                continue;
            }
            if ($empty > 0) {
                $text .= (string) $empty;
                $empty = 0;
            }
            $text .= $piece;
        }
        if ($empty > 0) {
            $text .= (string) $empty;
        }
        $ranks[] = $text;
    }
    $castling = (string) ($position['castling'] ?? '');
    $enPassant = $position['enPassant'] ?? null;
    return implode('/', $ranks)
        . ' ' . ($position['turn'] ?? 'w')
        . ' ' . ($castling !== '' ? $castling : '-')
        . ' ' . ($enPassant === null ? '-' : chessEngineSquareName((int) $enPassant))
        . ' ' . max(0, (int) ($position['halfmove'] ?? 0))
        . ' ' . max(1, (int) ($position['fullmove'] ?? 1));
}

function chessEnginePositionKey(string $fen): string
{
    $parts = preg_split('/\s+/', chessEngineNormalizeFen($fen));
    return implode(' ', array_slice(is_array($parts) ? $parts : [], 0, 4));
}

function chessEngineOnBoard(int $file, int $rank): bool
{
    return $file >= 0 && $file < 8 && $rank >= 0 && $rank < 8;
}

function chessEngineKingIndex(array $position, string $color): int
{
    $king = $color === 'w' ? 'K' : 'k';
    foreach ($position['board'] as $index => $piece) {
        if ($piece === $king) {
            return (int) $index;
        }
    }
    throw new RuntimeException('Chess king is missing.');
}

function chessEngineIsSquareAttacked(array $position, int $square, string $byColor): bool
{
    $board = $position['board'];
    $file = $square % 8;
    $rank = intdiv($square, 8);

    $pawn = $byColor === 'w' ? 'P' : 'p';
    $pawnSourceRank = $rank + ($byColor === 'w' ? -1 : 1);
    foreach ([-1, 1] as $fileDelta) {
        $sourceFile = $file + $fileDelta;
        if (chessEngineOnBoard($sourceFile, $pawnSourceRank)
            && ($board[$pawnSourceRank * 8 + $sourceFile] ?? null) === $pawn) {
            return true;
        }
    }

    $knight = $byColor === 'w' ? 'N' : 'n';
    foreach ([[1,2],[2,1],[2,-1],[1,-2],[-1,-2],[-2,-1],[-2,1],[-1,2]] as [$df, $dr]) {
        $sourceFile = $file + $df;
        $sourceRank = $rank + $dr;
        if (chessEngineOnBoard($sourceFile, $sourceRank)
            && ($board[$sourceRank * 8 + $sourceFile] ?? null) === $knight) {
            return true;
        }
    }

    $king = $byColor === 'w' ? 'K' : 'k';
    for ($df = -1; $df <= 1; $df++) {
        for ($dr = -1; $dr <= 1; $dr++) {
            if ($df === 0 && $dr === 0) {
                continue;
            }
            $sourceFile = $file + $df;
            $sourceRank = $rank + $dr;
            if (chessEngineOnBoard($sourceFile, $sourceRank)
                && ($board[$sourceRank * 8 + $sourceFile] ?? null) === $king) {
                return true;
            }
        }
    }

    $rook = $byColor === 'w' ? 'R' : 'r';
    $bishop = $byColor === 'w' ? 'B' : 'b';
    $queen = $byColor === 'w' ? 'Q' : 'q';
    foreach ([[1,0],[-1,0],[0,1],[0,-1]] as [$df, $dr]) {
        $sourceFile = $file + $df;
        $sourceRank = $rank + $dr;
        while (chessEngineOnBoard($sourceFile, $sourceRank)) {
            $piece = $board[$sourceRank * 8 + $sourceFile] ?? null;
            if ($piece !== null) {
                if ($piece === $rook || $piece === $queen) {
                    return true;
                }
                break;
            }
            $sourceFile += $df;
            $sourceRank += $dr;
        }
    }
    foreach ([[1,1],[1,-1],[-1,1],[-1,-1]] as [$df, $dr]) {
        $sourceFile = $file + $df;
        $sourceRank = $rank + $dr;
        while (chessEngineOnBoard($sourceFile, $sourceRank)) {
            $piece = $board[$sourceRank * 8 + $sourceFile] ?? null;
            if ($piece !== null) {
                if ($piece === $bishop || $piece === $queen) {
                    return true;
                }
                break;
            }
            $sourceFile += $df;
            $sourceRank += $dr;
        }
    }

    return false;
}

function chessEngineInCheck(array $position, string $color): bool
{
    return chessEngineIsSquareAttacked(
        $position,
        chessEngineKingIndex($position, $color),
        $color === 'w' ? 'b' : 'w'
    );
}

function chessEngineMakeMove(
    int $from,
    int $to,
    string $piece,
    ?string $captured = null,
    ?string $promotion = null,
    bool $enPassant = false,
    ?string $castle = null,
    bool $doublePawn = false
): array {
    return [
        'from' => $from,
        'to' => $to,
        'piece' => $piece,
        'captured' => $captured,
        'promotion' => $promotion,
        'enPassant' => $enPassant,
        'castle' => $castle,
        'doublePawn' => $doublePawn,
    ];
}

/** @return list<array<string,mixed>> */
function chessEnginePseudoMoves(array $position, ?int $fromFilter = null): array
{
    $board = $position['board'];
    $color = $position['turn'];
    $moves = [];
    $fromStart = $fromFilter === null ? 0 : $fromFilter;
    $fromEnd = $fromFilter === null ? 63 : $fromFilter;

    for ($from = $fromStart; $from <= $fromEnd; $from++) {
        $piece = $board[$from] ?? null;
        if ($piece === null || chessEnginePieceColor($piece) !== $color) {
            continue;
        }
        $type = strtolower($piece);
        $file = $from % 8;
        $rank = intdiv($from, 8);

        if ($type === 'p') {
            $direction = $color === 'w' ? 1 : -1;
            $startRank = $color === 'w' ? 1 : 6;
            $promotionRank = $color === 'w' ? 7 : 0;
            $oneRank = $rank + $direction;
            if (chessEngineOnBoard($file, $oneRank)) {
                $one = $oneRank * 8 + $file;
                if (($board[$one] ?? null) === null) {
                    if ($oneRank === $promotionRank) {
                        foreach (['q','r','b','n'] as $promotion) {
                            $moves[] = chessEngineMakeMove($from, $one, $piece, null, $promotion);
                        }
                    } else {
                        $moves[] = chessEngineMakeMove($from, $one, $piece);
                        $twoRank = $rank + 2 * $direction;
                        $two = $twoRank * 8 + $file;
                        if ($rank === $startRank && ($board[$two] ?? null) === null) {
                            $moves[] = chessEngineMakeMove($from, $two, $piece, null, null, false, null, true);
                        }
                    }
                }
            }
            foreach ([-1, 1] as $df) {
                $targetFile = $file + $df;
                $targetRank = $rank + $direction;
                if (!chessEngineOnBoard($targetFile, $targetRank)) {
                    continue;
                }
                $to = $targetRank * 8 + $targetFile;
                $target = $board[$to] ?? null;
                if ($target !== null && chessEnginePieceColor($target) !== $color) {
                    if ($targetRank === $promotionRank) {
                        foreach (['q','r','b','n'] as $promotion) {
                            $moves[] = chessEngineMakeMove($from, $to, $piece, $target, $promotion);
                        }
                    } else {
                        $moves[] = chessEngineMakeMove($from, $to, $piece, $target);
                    }
                } elseif (($position['enPassant'] ?? null) === $to) {
                    $capturedIndex = $to - $direction * 8;
                    $captured = $board[$capturedIndex] ?? null;
                    $expected = $color === 'w' ? 'p' : 'P';
                    if ($captured === $expected) {
                        $moves[] = chessEngineMakeMove($from, $to, $piece, $captured, null, true);
                    }
                }
            }
            continue;
        }

        if ($type === 'n') {
            foreach ([[1,2],[2,1],[2,-1],[1,-2],[-1,-2],[-2,-1],[-2,1],[-1,2]] as [$df, $dr]) {
                $targetFile = $file + $df;
                $targetRank = $rank + $dr;
                if (!chessEngineOnBoard($targetFile, $targetRank)) {
                    continue;
                }
                $to = $targetRank * 8 + $targetFile;
                $target = $board[$to] ?? null;
                if ($target === null || chessEnginePieceColor($target) !== $color) {
                    $moves[] = chessEngineMakeMove($from, $to, $piece, $target);
                }
            }
            continue;
        }

        if (in_array($type, ['b','r','q'], true)) {
            $directions = [];
            if ($type === 'b' || $type === 'q') {
                $directions = array_merge($directions, [[1,1],[1,-1],[-1,1],[-1,-1]]);
            }
            if ($type === 'r' || $type === 'q') {
                $directions = array_merge($directions, [[1,0],[-1,0],[0,1],[0,-1]]);
            }
            foreach ($directions as [$df, $dr]) {
                $targetFile = $file + $df;
                $targetRank = $rank + $dr;
                while (chessEngineOnBoard($targetFile, $targetRank)) {
                    $to = $targetRank * 8 + $targetFile;
                    $target = $board[$to] ?? null;
                    if ($target === null) {
                        $moves[] = chessEngineMakeMove($from, $to, $piece);
                    } else {
                        if (chessEnginePieceColor($target) !== $color) {
                            $moves[] = chessEngineMakeMove($from, $to, $piece, $target);
                        }
                        break;
                    }
                    $targetFile += $df;
                    $targetRank += $dr;
                }
            }
            continue;
        }

        if ($type === 'k') {
            for ($df = -1; $df <= 1; $df++) {
                for ($dr = -1; $dr <= 1; $dr++) {
                    if ($df === 0 && $dr === 0) {
                        continue;
                    }
                    $targetFile = $file + $df;
                    $targetRank = $rank + $dr;
                    if (!chessEngineOnBoard($targetFile, $targetRank)) {
                        continue;
                    }
                    $to = $targetRank * 8 + $targetFile;
                    $target = $board[$to] ?? null;
                    if ($target === null || chessEnginePieceColor($target) !== $color) {
                        $moves[] = chessEngineMakeMove($from, $to, $piece, $target);
                    }
                }
            }

            $homeRank = $color === 'w' ? 0 : 7;
            $kingHome = $homeRank * 8 + 4;
            $enemy = $color === 'w' ? 'b' : 'w';
            $rights = (string) ($position['castling'] ?? '');
            if ($from === $kingHome && !chessEngineIsSquareAttacked($position, $kingHome, $enemy)) {
                $kingSideRight = $color === 'w' ? 'K' : 'k';
                $kingRook = $color === 'w' ? 'R' : 'r';
                $f = $homeRank * 8 + 5;
                $g = $homeRank * 8 + 6;
                $h = $homeRank * 8 + 7;
                if (str_contains($rights, $kingSideRight)
                    && ($board[$f] ?? null) === null
                    && ($board[$g] ?? null) === null
                    && ($board[$h] ?? null) === $kingRook
                    && !chessEngineIsSquareAttacked($position, $f, $enemy)
                    && !chessEngineIsSquareAttacked($position, $g, $enemy)) {
                    $moves[] = chessEngineMakeMove($from, $g, $piece, null, null, false, 'K');
                }
                $queenSideRight = $color === 'w' ? 'Q' : 'q';
                $queenRook = $color === 'w' ? 'R' : 'r';
                $b = $homeRank * 8 + 1;
                $c = $homeRank * 8 + 2;
                $d = $homeRank * 8 + 3;
                $a = $homeRank * 8;
                if (str_contains($rights, $queenSideRight)
                    && ($board[$b] ?? null) === null
                    && ($board[$c] ?? null) === null
                    && ($board[$d] ?? null) === null
                    && ($board[$a] ?? null) === $queenRook
                    && !chessEngineIsSquareAttacked($position, $d, $enemy)
                    && !chessEngineIsSquareAttacked($position, $c, $enemy)) {
                    $moves[] = chessEngineMakeMove($from, $c, $piece, null, null, false, 'Q');
                }
            }
        }
    }
    return $moves;
}

function chessEngineRemoveCastlingRight(string $rights, string $right): string
{
    return str_replace($right, '', $rights);
}

function chessEngineApplyUnchecked(array $position, array $move): array
{
    $next = $position;
    $board = $position['board'];
    $from = (int) $move['from'];
    $to = (int) $move['to'];
    $piece = (string) $move['piece'];
    $color = chessEnginePieceColor($piece) ?? $position['turn'];
    $type = strtolower($piece);
    $board[$from] = null;

    if (!empty($move['enPassant'])) {
        $direction = $color === 'w' ? 1 : -1;
        $board[$to - $direction * 8] = null;
    }

    if (($move['castle'] ?? null) === 'K') {
        $rank = $color === 'w' ? 0 : 7;
        $rookFrom = $rank * 8 + 7;
        $rookTo = $rank * 8 + 5;
        $board[$rookTo] = $board[$rookFrom];
        $board[$rookFrom] = null;
    } elseif (($move['castle'] ?? null) === 'Q') {
        $rank = $color === 'w' ? 0 : 7;
        $rookFrom = $rank * 8;
        $rookTo = $rank * 8 + 3;
        $board[$rookTo] = $board[$rookFrom];
        $board[$rookFrom] = null;
    }

    $placedPiece = $piece;
    if (($move['promotion'] ?? null) !== null) {
        $promotion = strtolower((string) $move['promotion']);
        $placedPiece = $color === 'w' ? strtoupper($promotion) : $promotion;
    }
    $board[$to] = $placedPiece;

    $rights = (string) ($position['castling'] ?? '');
    if ($type === 'k') {
        $rights = chessEngineRemoveCastlingRight($rights, $color === 'w' ? 'K' : 'k');
        $rights = chessEngineRemoveCastlingRight($rights, $color === 'w' ? 'Q' : 'q');
    }
    $rookHomes = [0 => 'Q', 7 => 'K', 56 => 'q', 63 => 'k'];
    if ($type === 'r' && isset($rookHomes[$from])) {
        $rights = chessEngineRemoveCastlingRight($rights, $rookHomes[$from]);
    }
    if (($move['captured'] ?? null) !== null && isset($rookHomes[$to])) {
        $rights = chessEngineRemoveCastlingRight($rights, $rookHomes[$to]);
    }

    $enPassant = null;
    if (!empty($move['doublePawn'])) {
        $enPassant = intdiv($from + $to, 2);
    }

    $capture = ($move['captured'] ?? null) !== null;
    $next['board'] = $board;
    $next['turn'] = $color === 'w' ? 'b' : 'w';
    $next['castling'] = $rights;
    $next['enPassant'] = $enPassant;
    $next['halfmove'] = ($type === 'p' || $capture) ? 0 : ((int) ($position['halfmove'] ?? 0) + 1);
    $next['fullmove'] = (int) ($position['fullmove'] ?? 1) + ($color === 'b' ? 1 : 0);
    return $next;
}

/** @return list<array<string,mixed>> */
function chessEngineLegalMoves(array $position, ?int $fromFilter = null): array
{
    $color = $position['turn'];
    $legal = [];
    foreach (chessEnginePseudoMoves($position, $fromFilter) as $move) {
        $next = chessEngineApplyUnchecked($position, $move);
        if (!chessEngineInCheck($next, $color)) {
            $legal[] = $move;
        }
    }
    return $legal;
}

function chessEngineFindLegalMove(array $position, string $from, string $to, ?string $promotion = null): ?array
{
    $fromIndex = chessEngineSquareIndex($from);
    $toIndex = chessEngineSquareIndex($to);
    $promotion = $promotion === null || trim($promotion) === '' ? null : strtolower(trim($promotion));
    if ($promotion !== null && !in_array($promotion, ['q','r','b','n'], true)) {
        return null;
    }
    $matches = [];
    foreach (chessEngineLegalMoves($position, $fromIndex) as $move) {
        if ((int) $move['to'] !== $toIndex) {
            continue;
        }
        if (($move['promotion'] ?? null) === $promotion) {
            return $move;
        }
        $matches[] = $move;
    }
    if ($promotion === null) {
        foreach ($matches as $move) {
            if (($move['promotion'] ?? null) === 'q') {
                return $move;
            }
            if (($move['promotion'] ?? null) === null) {
                return $move;
            }
        }
    }
    return null;
}

function chessEngineMoveSan(array $position, array $move, array $nextPosition): string
{
    if (($move['castle'] ?? null) === 'K') {
        $san = 'O-O';
    } elseif (($move['castle'] ?? null) === 'Q') {
        $san = 'O-O-O';
    } else {
        $piece = (string) $move['piece'];
        $type = strtolower($piece);
        $fromName = chessEngineSquareName((int) $move['from']);
        $toName = chessEngineSquareName((int) $move['to']);
        $capture = ($move['captured'] ?? null) !== null || !empty($move['enPassant']);
        if ($type === 'p') {
            $san = $capture ? $fromName[0] . 'x' . $toName : $toName;
        } else {
            $san = strtoupper($type);
            $otherMoves = [];
            foreach (chessEngineLegalMoves($position) as $candidate) {
                if ((int) $candidate['from'] === (int) $move['from']) {
                    continue;
                }
                if ((int) $candidate['to'] === (int) $move['to']
                    && strtolower((string) $candidate['piece']) === $type) {
                    $otherMoves[] = $candidate;
                }
            }
            if ($otherMoves !== []) {
                $sameFile = false;
                $sameRank = false;
                $fromFile = (int) $move['from'] % 8;
                $fromRank = intdiv((int) $move['from'], 8);
                foreach ($otherMoves as $other) {
                    $sameFile = $sameFile || ((int) $other['from'] % 8) === $fromFile;
                    $sameRank = $sameRank || intdiv((int) $other['from'], 8) === $fromRank;
                }
                if (!$sameFile) {
                    $san .= $fromName[0];
                } elseif (!$sameRank) {
                    $san .= $fromName[1];
                } else {
                    $san .= $fromName;
                }
            }
            $san .= ($capture ? 'x' : '') . $toName;
        }
        if (($move['promotion'] ?? null) !== null) {
            $san .= '=' . strtoupper((string) $move['promotion']);
        }
    }

    $opponent = $nextPosition['turn'];
    if (chessEngineInCheck($nextPosition, $opponent)) {
        $san .= chessEngineLegalMoves($nextPosition) === [] ? '#' : '+';
    }
    return $san;
}

function chessEngineInsufficientMaterial(array $position): bool
{
    $minor = [];
    foreach ($position['board'] as $index => $piece) {
        if ($piece === null || strtolower($piece) === 'k') {
            continue;
        }
        $type = strtolower($piece);
        if (in_array($type, ['p','r','q'], true)) {
            return false;
        }
        $minor[] = ['piece' => $piece, 'index' => (int) $index];
    }
    if ($minor === []) {
        return true;
    }
    if (count($minor) === 1 && in_array(strtolower((string) $minor[0]['piece']), ['b','n'], true)) {
        return true;
    }
    if (count($minor) === 2
        && strtolower((string) $minor[0]['piece']) === 'b'
        && strtolower((string) $minor[1]['piece']) === 'b') {
        $colorA = (((int) $minor[0]['index'] % 8) + intdiv((int) $minor[0]['index'], 8)) % 2;
        $colorB = (((int) $minor[1]['index'] % 8) + intdiv((int) $minor[1]['index'], 8)) % 2;
        return $colorA === $colorB;
    }
    return false;
}

/** @return array{over:bool,type:string,winner:?string,inCheck:bool,legalCount:int} */
function chessEngineStatus(array $position): array
{
    $legalMoves = chessEngineLegalMoves($position);
    $inCheck = chessEngineInCheck($position, $position['turn']);
    if ($legalMoves === []) {
        if ($inCheck) {
            return [
                'over' => true,
                'type' => 'checkmate',
                'winner' => $position['turn'] === 'w' ? 'b' : 'w',
                'inCheck' => true,
                'legalCount' => 0,
            ];
        }
        return [
            'over' => true,
            'type' => 'stalemate',
            'winner' => null,
            'inCheck' => false,
            'legalCount' => 0,
        ];
    }
    if ((int) ($position['halfmove'] ?? 0) >= 100) {
        return [
            'over' => true,
            'type' => 'fifty_move',
            'winner' => null,
            'inCheck' => $inCheck,
            'legalCount' => count($legalMoves),
        ];
    }
    if (chessEngineInsufficientMaterial($position)) {
        return [
            'over' => true,
            'type' => 'insufficient_material',
            'winner' => null,
            'inCheck' => $inCheck,
            'legalCount' => count($legalMoves),
        ];
    }
    return [
        'over' => false,
        'type' => $inCheck ? 'check' : 'active',
        'winner' => null,
        'inCheck' => $inCheck,
        'legalCount' => count($legalMoves),
    ];
}

function chessEngineSerializeMove(array $move, ?string $san = null): array
{
    return [
        'from' => chessEngineSquareName((int) $move['from']),
        'to' => chessEngineSquareName((int) $move['to']),
        'promotion' => $move['promotion'] ?? null,
        'capture' => ($move['captured'] ?? null) !== null || !empty($move['enPassant']),
        'castle' => $move['castle'] ?? null,
        'san' => $san,
    ];
}

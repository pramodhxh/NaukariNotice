(() => {
    'use strict';

    const boardElement = document.getElementById('chessboard');
    if (!boardElement || typeof Chess !== 'function') return;

    const game = new Chess();
    const files = ['a','b','c','d','e','f','g','h'];
    const pieceGlyphs = {
        wp: '♙', wn: '♘', wb: '♗', wr: '♖', wq: '♕', wk: '♔',
        bp: '♟', bn: '♞', bb: '♝', br: '♜', bq: '♛', bk: '♚'
    };
    const initialCounts = { p: 8, n: 2, b: 2, r: 2, q: 1, k: 1 };

    let selectedSquare = null;
    let legalTargets = [];
    let flipped = false;
    let lastMove = null;

    const statusElement = document.getElementById('gameStatus');
    const messageElement = document.getElementById('gameMessage');
    const historyElement = document.getElementById('moveHistory');
    const countElement = document.getElementById('moveCount');
    const whitePlayer = document.getElementById('whitePlayer');
    const blackPlayer = document.getElementById('blackPlayer');

    function pieceSvg(piece) {
        const key = piece.color + piece.type;
        const glyph = pieceGlyphs[key] || '';
        const label = (piece.color === 'w' ? 'White ' : 'Black ') + ({
            p: 'pawn', n: 'knight', b: 'bishop', r: 'rook', q: 'queen', k: 'king'
        }[piece.type]);
        const colourClass = piece.color === 'w' ? 'white' : 'black';
        return '<svg class="piece-svg piece-3d ' + colourClass + '" viewBox="0 0 64 68" role="img" aria-label="' + label + '">'
            + '<ellipse class="piece-ground-shadow" cx="32" cy="61" rx="19" ry="4"></ellipse>'
            + '<text class="piece-extrusion" x="32" y="51" text-anchor="middle" font-size="53" font-family="Georgia, Times New Roman, serif">' + glyph + '</text>'
            + '<text class="piece-rim" x="32" y="48" text-anchor="middle" font-size="53" font-family="Georgia, Times New Roman, serif">' + glyph + '</text>'
            + '<text class="piece-face" x="32" y="46.5" text-anchor="middle" font-size="53" font-family="Georgia, Times New Roman, serif">' + glyph + '</text>'
            + '<text class="piece-highlight" x="31" y="45" text-anchor="middle" font-size="53" font-family="Georgia, Times New Roman, serif">' + glyph + '</text>'
            + '</svg>';
    }

    function displaySquares() {
        const ranks = flipped ? [1,2,3,4,5,6,7,8] : [8,7,6,5,4,3,2,1];
        const displayFiles = flipped ? [...files].reverse() : files;
        const squares = [];
        ranks.forEach(rank => displayFiles.forEach(file => squares.push(file + rank)));
        return squares;
    }

    function renderBoard() {
        boardElement.innerHTML = '';
        displaySquares().forEach((squareName, index) => {
            const fileIndex = files.indexOf(squareName[0]);
            const rank = Number(squareName[1]);
            const square = document.createElement('button');
            const isLight = (fileIndex + rank) % 2 === 1;
            square.type = 'button';
            square.className = 'square ' + (isLight ? 'light' : 'dark');
            square.dataset.square = squareName;
            square.setAttribute('role', 'gridcell');
            square.setAttribute('aria-label', squareName);

            if (selectedSquare === squareName) square.classList.add('selected');
            const target = legalTargets.find(move => move.to === squareName);
            if (target) {
                square.classList.add('legal');
                if (game.get(squareName)) square.classList.add('capture');
            }
            if (lastMove && (lastMove.from === squareName || lastMove.to === squareName)) {
                square.classList.add('last-move');
            }

            const piece = game.get(squareName);
            if (piece) square.insertAdjacentHTML('beforeend', pieceSvg(piece));

            const row = Math.floor(index / 8);
            const column = index % 8;
            if (column === 0) square.insertAdjacentHTML('beforeend', '<span class="coord rank">' + squareName[1] + '</span>');
            if (row === 7) square.insertAdjacentHTML('beforeend', '<span class="coord file">' + squareName[0] + '</span>');

            square.addEventListener('click', () => handleSquare(squareName));
            boardElement.appendChild(square);
        });
        updateInterface();
    }

    function select(squareName) {
        const piece = game.get(squareName);
        if (!piece || piece.color !== game.turn()) {
            clearSelection();
            return;
        }
        selectedSquare = squareName;
        legalTargets = game.moves({ square: squareName, verbose: true });
        renderBoard();
    }

    function clearSelection() {
        selectedSquare = null;
        legalTargets = [];
        renderBoard();
    }

    function handleSquare(squareName) {
        if (game.game_over()) return;

        if (!selectedSquare) {
            select(squareName);
            return;
        }

        if (selectedSquare === squareName) {
            clearSelection();
            return;
        }

        const ownPiece = game.get(squareName);
        if (ownPiece && ownPiece.color === game.turn()) {
            select(squareName);
            return;
        }

        const move = game.move({ from: selectedSquare, to: squareName, promotion: 'q' });
        if (!move) {
            clearSelection();
            return;
        }

        lastMove = { from: move.from, to: move.to };
        selectedSquare = null;
        legalTargets = [];
        renderBoard();
    }

    function updateInterface() {
        const side = game.turn() === 'w' ? 'White' : 'Black';
        let title = side + ' to move';
        let message = 'Select a piece, then choose a highlighted legal square.';

        if (game.in_checkmate()) {
            title = 'Checkmate';
            message = (game.turn() === 'w' ? 'Black' : 'White') + ' wins the match.';
        } else if (game.in_stalemate()) {
            title = 'Draw by stalemate';
            message = 'Neither player has a legal move.';
        } else if (game.in_threefold_repetition()) {
            title = 'Draw by repetition';
            message = 'The same position occurred three times.';
        } else if (game.insufficient_material()) {
            title = 'Draw';
            message = 'There is insufficient material to checkmate.';
        } else if (game.in_draw()) {
            title = 'Draw';
            message = 'The match ended under the fifty-move rule.';
        } else if (game.in_check()) {
            title = side + ' is in check';
            message = 'Protect the king before making another move.';
        }

        statusElement.textContent = title;
        messageElement.textContent = message;
        whitePlayer.classList.toggle('current', game.turn() === 'w' && !game.game_over());
        blackPlayer.classList.toggle('current', game.turn() === 'b' && !game.game_over());
        updateHistory();
        updateCaptured();
    }

    function updateHistory() {
        const moves = game.history();
        countElement.textContent = String(moves.length);
        if (!moves.length) {
            historyElement.innerHTML = '<li class="empty-history">No moves yet</li>';
            return;
        }
        historyElement.innerHTML = '';
        for (let index = 0; index < moves.length; index += 2) {
            const item = document.createElement('li');
            item.textContent = moves[index] + (moves[index + 1] ? '  ·  ' + moves[index + 1] : '');
            historyElement.appendChild(item);
        }
        historyElement.scrollTop = historyElement.scrollHeight;
    }

    function updateCaptured() {
        const current = { w: { ...initialCounts }, b: { ...initialCounts } };
        game.board().forEach(row => row.forEach(piece => {
            if (piece) current[piece.color][piece.type] -= 1;
        }));

        const order = ['q','r','b','n','p'];
        const capturedByWhite = [];
        const capturedByBlack = [];
        order.forEach(type => {
            for (let i = 0; i < current.b[type]; i++) capturedByWhite.push(pieceGlyphs['b' + type]);
            for (let i = 0; i < current.w[type]; i++) capturedByBlack.push(pieceGlyphs['w' + type]);
        });
        document.getElementById('whiteCaptured').textContent = capturedByWhite.join('');
        document.getElementById('blackCaptured').textContent = capturedByBlack.join('');
    }

    document.getElementById('undoMove').addEventListener('click', () => {
        const undone = game.undo();
        if (!undone) return;
        const history = game.history({ verbose: true });
        lastMove = history.length ? { from: history.at(-1).from, to: history.at(-1).to } : null;
        selectedSquare = null;
        legalTargets = [];
        renderBoard();
    });

    document.getElementById('flipBoard').addEventListener('click', () => {
        flipped = !flipped;
        renderBoard();
    });

    document.getElementById('newGame').addEventListener('click', () => {
        if (game.history().length && !window.confirm('Start a new match? Current moves will be cleared.')) return;
        game.reset();
        selectedSquare = null;
        legalTargets = [];
        lastMove = null;
        flipped = false;
        renderBoard();
    });

    renderBoard();
})();

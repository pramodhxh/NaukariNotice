(() => {
  'use strict';

  const VERSION = 'glassy-staunton-webp-20260808';
  if (window.NNQuickPlayPiecesV2?.version === VERSION) return;

  const BASE = 'assets/pieces/glassy-staunton/';
  const ASSET_VERSION = '?v=20260808-glassy-3';
  const pieceNames = {p:'pawn',n:'knight',b:'bishop',r:'rook',q:'queen',k:'king'};
  const keys = ['wp','wn','wb','wr','wq','wk','bp','bn','bb','br','bq','bk'];

  function pieceKey(piece) {
    if (piece && typeof piece === 'object') {
      const color = String(piece.color || '').toLowerCase() === 'w' ? 'w' : 'b';
      const type = String(piece.type || '').toLowerCase();
      return /^[prnbqk]$/.test(type) ? color + type : '';
    }
    const token = String(piece || '');
    if (!/^[prnbqk]$/i.test(token)) return '';
    return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
  }

  const preload = new Map();
  keys.forEach((key) => {
    const image = new Image();
    image.decoding = 'async';
    image.src = BASE + key + '.webp' + ASSET_VERSION;
    preload.set(key, image);
  });

  function create(piece, options = {}) {
    const key = pieceKey(piece);
    if (!key) return document.createTextNode('');

    const image = document.createElement('img');
    image.src = BASE + key + '.webp' + ASSET_VERSION;
    image.alt = (key[0] === 'w' ? 'White ' : 'Black ') + pieceNames[key[1]];
    image.width = 256;
    image.height = 512;
    image.decoding = 'async';
    image.draggable = false;
    image.classList.add(
      'nnqp-piece',
      'nnqp-piece-asset',
      key[0] === 'w' ? 'white' : 'black',
      'piece-' + key[1]
    );
    if (options.extraClass) {
      String(options.extraClass).split(/\s+/).filter(Boolean).forEach((name) => image.classList.add(name));
    }
    image.dataset.pieceKey = key;
    image.dataset.pieceAsset = VERSION;
    return image;
  }

  function renderStartingBoard(board, options = {}) {
    if (!board) return 0;
    const files = ['a','b','c','d','e','f','g','h'];
    const ranks = ['rnbqkbnr','pppppppp','8','8','8','8','PPPPPPPP','RNBQKBNR'];
    board.replaceChildren();
    ranks.forEach((rankText, rankIndex) => {
      const rank = 8 - rankIndex;
      const tokens = [];
      for (const token of rankText) {
        if (/\d/.test(token)) for (let count = 0; count < Number(token); count += 1) tokens.push('');
        else tokens.push(token);
      }
      tokens.forEach((token, fileIndex) => {
        const square = document.createElement('div');
        square.className = 'square ' + ((fileIndex + rank) % 2 === 0 ? 'dark' : 'light');
        square.dataset.square = files[fileIndex] + rank;
        square.setAttribute('role','gridcell');
        if (token) square.appendChild(create(token,{extraClass:String(options.pieceClass || 'quick-play-piece')}));
        if (fileIndex === 0) {
          const label = document.createElement('span');
          label.className = 'coord rank';
          label.textContent = String(rank);
          square.appendChild(label);
        }
        if (rankIndex === 7) {
          const label = document.createElement('span');
          label.className = 'coord file';
          label.textContent = files[fileIndex];
          square.appendChild(label);
        }
        board.appendChild(square);
      });
    });
    return board.querySelectorAll('.nnqp-piece-asset').length;
  }

  const renderer = Object.freeze({
    version: VERSION,
    create,
    pieceKey,
    renderStartingBoard,
    ready: Promise.allSettled([...preload.values()].map((image) => image.decode?.() || Promise.resolve())),
    currentTheme: () => 'glassy-walnut-staunton'
  });

  Object.defineProperty(window, 'NNChessPieces', {
    configurable: true,
    enumerable: true,
    get: () => renderer,
    set: () => renderer
  });
  window.NNQuickPlayPiecesV2 = renderer;
})();

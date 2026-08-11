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

  const renderer = Object.freeze({
    version: VERSION,
    create,
    pieceKey,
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

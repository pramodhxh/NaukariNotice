'use strict';

const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const root = path.resolve(__dirname, '..');
const pieceAssetsScript = fs.readFileSync(path.join(root, 'assets/js/piece-assets.js'), 'utf8');
const script = fs.readFileSync(path.join(root, 'assets/js/online-game-20260815-preview-2.js'), 'utf8');

const html = `<!doctype html><html><body class="online-game-body" data-board-theme="royal-wooden-3d">
<div class="online-main" style="width:390px;height:720px">
  <div id="whiteFighter"></div><div id="blackFighter"></div>
  <div id="whiteAvatar"></div><div id="blackAvatar"></div>
  <div id="whitePresence"></div><div id="blackPresence"></div>
  <div id="whiteName"></div><div id="blackName"></div>
  <div id="whiteMeta"></div><div id="blackMeta"></div>
  <div id="whiteClock"></div><div id="blackClock"></div>
  <div id="onlineStake"></div><div id="onlineTimeControl"></div><div id="moveClock"></div>
  <div id="onlineConnectionLabel"></div><div id="onlineTurnBadge"></div>
  <div id="onlineStatusKicker"></div><div id="gameStatus"></div><div id="gameMessage"></div>
  <div id="onlineSyncBadge"></div>
  <aside id="opponentAlert" hidden><span></span><div><strong id="opponentAlertTitle"></strong><small id="opponentAlertMessage"></small></div><button id="claimDisconnect"></button></aside>
  <div id="whiteCaptured"></div>
  <section class="online-board-frame"><div id="chessboard"></div><div id="boardLock"><strong></strong></div></section>
  <div id="blackCaptured"></div>
  <button id="flipBoard"></button><button id="showMoves"></button><button id="offerDraw"></button><button id="resignGame"></button>
  <section id="historyPanel" hidden><span id="moveCount"></span><ol id="moveHistory"></ol></section>
</div>
<aside id="connectionRecovery" hidden><strong id="connectionRecoveryTitle"></strong><small id="connectionRecoveryMessage"></small><button id="retryConnection"></button></aside>
<button id="onlineRefresh"></button>
<div id="promotionModal" hidden><button data-promotion="q"></button><button data-promotion-cancel></button></div>
<div id="resignModal" hidden><button data-resign-close></button><button id="confirmResign"></button></div>
<div id="drawResponseModal" hidden><p id="drawResponseMessage"></p><button id="acceptDraw"></button><button id="declineDraw"></button></div>
<div id="onlineNoticeModal" hidden><span id="onlineNoticeIcon"></span><h2 id="onlineNoticeTitle"></h2><p id="onlineNoticeMessage"></p><button data-notice-close></button></div>
<div id="resultModal" hidden><span id="resultLabel"></span><h2 id="resultTitle"></h2><p id="resultMessage"></p><p id="resultCoins"></p><div id="resultIcon"><span class="trophy-cup"></span></div></div>
</body></html>`;

const dom = new JSDOM(html, { url: 'https://example.test/chess/play-online.php?game=test', runScripts: 'outside-only', pretendToBeVisual: true });
const { window } = dom;
Object.defineProperty(window.document, 'visibilityState', { value: 'hidden', configurable: true });
window.HTMLElement.prototype.scrollIntoView = function () {};
window.NNSound = { play() {} };
window.NNOnlineGameConfig = { gameId: '11111111-1111-4111-8111-111111111111', csrfToken: 'csrf', viewerColor: 'white' };

const baseState = {
  gameId: window.NNOnlineGameConfig.gameId,
  status: 'active', result: 'none', termination: '', outcome: 'active',
  viewerRole: 'player', viewerColor: 'white', canMove: true, turn: 'white',
  fen: 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1',
  version: 1, serverTime: '2026-08-04 00:00:00.000', baseMinutes: 10,
  incrementSeconds: 0, moveTimeSeconds: 90, coinStake: 100,
  whiteTimeMs: 600000, blackTimeMs: 600000, moveTimeRemainingMs: 90000,
  inCheck: false, positionStatus: 'active',
  players: {
    white: { displayName: 'Prem', rating: 1199, avatarUrl: '', title: 'Rookie' },
    black: { displayName: 'pee Key', rating: 1201, avatarUrl: '', title: 'Rookie' }
  },
  moves: [], lastMove: null,
  legalMoves: [
    { from: 'e2', to: 'e3', promotion: null, capture: false, castle: null },
    { from: 'e2', to: 'e4', promotion: null, capture: false, castle: null }
  ],
  previewMoves: {
    white: [
      { from: 'e2', to: 'e3', promotion: null, capture: false, castle: null },
      { from: 'e2', to: 'e4', promotion: null, capture: false, castle: null }
    ],
    black: [
      { from: 'e7', to: 'e6', promotion: null, capture: false, castle: null },
      { from: 'e7', to: 'e5', promotion: null, capture: false, castle: null }
    ]
  },
  drawOffer: null, opponentOnline: true, opponentPresenceAgeSeconds: 0,
  disconnectGraceSeconds: 60, csrfToken: 'csrf'
};

let currentState = structuredClone(baseState);
let pendingMoveResolve = null;
let moveRequestCount = 0;
window.fetch = async (_url, options = {}) => {
  const body = options.body ? JSON.parse(options.body) : {};
  if (body.action === 'move') {
    moveRequestCount += 1;
    return await new Promise(resolve => {
      pendingMoveResolve = () => resolve({
        ok: true,
        json: async () => ({ ok: true, data: structuredClone(currentState) })
      });
    });
  }
  return {
    ok: true,
    json: async () => ({ ok: true, data: structuredClone(currentState) })
  };
};

function wait(ms = 25) {
  return new Promise(resolve => setTimeout(resolve, ms));
}
function square(name) {
  return window.document.querySelector(`[data-square="${name}"]`);
}
function assert(condition, message) {
  if (!condition) throw new Error(message);
}
function isVisiblePremiumPiece(piece, key) {
  return Boolean(
    piece &&
    piece.tagName.toLowerCase() === 'span' &&
    piece.dataset.pieceAsset === 'approved-reference-sprite' &&
    piece.dataset.pieceKey === key &&
    piece.style.display === 'block' &&
    piece.style.backgroundSize === '600% 200%' &&
    piece.style.backgroundPosition &&
    !piece.querySelector('img, picture, source')
  );
}

(async () => {
  window.eval(pieceAssetsScript);
  window.eval(script);
  await wait(40);

  assert(window.NNChessPieces?.version === '20260804-reference-sprite-1', 'active premium piece renderer is missing');
  assert(window.document.querySelectorAll('#chessboard .square').length === 64, 'board did not render 64 squares');
  const pawn = square('e2').querySelector('[data-piece-key="wp"]');
  assert(isVisiblePremiumPiece(pawn, 'wp'), 'approved premium pawn was not rendered');

  square('e7').click();
  assert(square('e7').classList.contains('selected'), 'current player could not preview the opposite color');
  assert(square('e6').classList.contains('legal') && square('e5').classList.contains('legal'), 'opposite-color preview targets were not shown');
  square('e5').click();
  await wait(5);
  assert(moveRequestCount === 0, 'read-only opposite-color preview submitted a move');

  square('e2').click();
  assert(square('e2').classList.contains('selected'), 'piece selection was not immediate');
  assert(square('e3').classList.contains('legal') && square('e4').classList.contains('legal'), 'legal targets were not shown immediately');

  window.document.getElementById('onlineRefresh').click();
  await wait(30);
  assert(square('e2').classList.contains('selected'), 'same-version sync cleared the selected piece');
  assert(square('e4').classList.contains('legal'), 'same-version sync cleared legal highlights');

  square('e4').click();
  await wait(5);
  const optimisticOrigin = square('e2').querySelector('[data-piece-key="wp"]');
  const optimisticPawn = square('e4').querySelector('[data-piece-key="wp"]');
  assert(!optimisticOrigin, 'optimistic move left the pawn on e2');
  assert(isVisiblePremiumPiece(optimisticPawn, 'wp'), 'optimistic move did not place the premium pawn on e4');
  assert(window.document.getElementById('chessboard').classList.contains('is-submitting'), 'move pending indicator missing');
  assert(moveRequestCount === 1, 'the current-turn player move was not submitted exactly once');

  currentState = {
    ...structuredClone(baseState),
    turn: 'black', canMove: false, version: 2,
    fen: 'rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b KQkq - 0 1',
    serverTime: '2026-08-04 00:00:01.000',
    moves: [{ from: 'e2', to: 'e4', san: 'e4' }],
    lastMove: { from: 'e2', to: 'e4', san: 'e4' },
    legalMoves: [],
    previewMoves: {
      white: [{ from: 'e4', to: 'e5', promotion: null, capture: false, castle: null }],
      black: [
        { from: 'e7', to: 'e6', promotion: null, capture: false, castle: null },
        { from: 'e7', to: 'e5', promotion: null, capture: false, castle: null }
      ]
    },
    opponentOnline: false, opponentPresenceAgeSeconds: 22
  };
  pendingMoveResolve();
  await wait(35);
  assert(window.document.getElementById('opponentAlert').hidden, 'one stale presence sample should not show reconnecting');

  square('e7').click();
  assert(square('e7').classList.contains('selected'), 'waiting opponent could not inspect the current player piece');
  assert(square('e5').classList.contains('legal'), 'waiting-opponent preview target was not shown');
  square('e5').click();
  await wait(5);
  assert(moveRequestCount === 1, 'waiting-opponent preview submitted an unauthorized move');

  window.document.getElementById('onlineRefresh').click();
  await wait(30);
  assert(!window.document.getElementById('opponentAlert').hidden, 'two stale presence samples should show reconnecting');

  currentState = { ...currentState, opponentOnline: true, opponentPresenceAgeSeconds: 0, serverTime: '2026-08-04 00:00:02.000' };
  window.document.getElementById('onlineRefresh').click();
  await wait(30);
  assert(window.document.getElementById('opponentAlert').hidden, 'fresh opponent heartbeat did not clear reconnecting');

  currentState = {
    ...currentState,
    viewerRole: 'spectator', viewerColor: null, canMove: false,
    version: 3, serverTime: '2026-08-04 00:00:03.000'
  };
  window.document.getElementById('onlineRefresh').click();
  await wait(30);
  square('e4').click();
  assert(square('e4').classList.contains('selected') && square('e5').classList.contains('legal'), 'spectator could not preview White moves');
  square('e7').click();
  assert(square('e7').classList.contains('selected') && square('e6').classList.contains('legal'), 'spectator could not preview Black moves');
  square('e5').click();
  await wait(5);
  assert(moveRequestCount === 1, 'spectator preview submitted an unauthorized move');

  dom.window.close();
  console.log('Live game interaction UI test: PASS');
})().catch(error => {
  dom.window.close();
  console.error(error.stack || error);
  process.exit(1);
});

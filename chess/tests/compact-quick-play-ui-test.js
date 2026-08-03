const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const root = path.resolve(__dirname, '..');
const pieceAssetsScript = fs.readFileSync(path.join(root, 'assets/js/piece-assets.js'), 'utf8');
const script = fs.readFileSync(path.join(root, 'assets/js/quick-play.js'), 'utf8');

const dom = new JSDOM(`<!doctype html><html><head></head><body data-board-theme="current-default">
<button id="quickButton" data-table-mode="quick">Quick Play</button>
<button id="existingBoardSettings" data-board-settings>Settings</button>
</body></html>`, {
    url: 'https://example.test/chess/',
    runScripts: 'outside-only',
    pretendToBeVisual: true
});

const { window } = dom;
Object.defineProperty(window.document, 'visibilityState', { value: 'visible', configurable: true });

window.NNChessSession = {
    getCsrfToken: () => 'csrf-test',
    getPlayer: () => ({
        id: 'me',
        accountType: 'google',
        displayName: 'Prem',
        rating: 1210,
        avatarUrl: ''
    }),
    refresh: async () => null
};
window.NNBoardPreference = {
    get: () => 'current-default',
    apply: theme => {
        window.document.body.dataset.boardTheme = theme || 'current-default';
        return theme;
    }
};

let phase = 'start';
window.fetch = async (url, options = {}) => {
    const method = String(options.method || 'GET').toUpperCase();
    const body = options.body ? JSON.parse(options.body) : {};

    let data;
    if (method === 'POST' && body.action === 'start') {
        phase = 'waiting';
        data = {
            created: true,
            room: {
                id: 'room-1',
                entryCoins: 100,
                baseMinutes: 10,
                incrementSeconds: 0,
                lobby: { name: 'Awadh Lobby' }
            }
        };
    } else if (method === 'GET' && phase === 'waiting') {
        phase = 'countdown';
        data = {
            joinRequest: {
                id: 'request-1',
                roomId: 'room-1',
                role: 'owner',
                status: 'countdown',
                entryCoins: 100,
                baseMinutes: 10,
                incrementSeconds: 0,
                countdownEndsAt: new Date(Date.now() + 5000).toISOString(),
                opponent: {
                    id: 'opponent',
                    displayName: 'Tony',
                    rating: 1177,
                    avatarUrl: ''
                }
            }
        };
    } else if (method === 'POST' && body.action === 'reject') {
        phase = 'waiting';
        data = {
            room: {
                id: 'room-1',
                entryCoins: 100,
                baseMinutes: 10,
                incrementSeconds: 0,
                lobby: { name: 'Awadh Lobby' }
            },
            joinRequest: {
                id: 'request-1',
                roomId: 'room-1',
                role: 'owner',
                status: 'rejected',
                entryCoins: 100,
                baseMinutes: 10,
                incrementSeconds: 0
            }
        };
    } else if (method === 'POST' && body.action === 'close_room') {
        data = {};
    } else {
        data = phase === 'countdown'
            ? {
                joinRequest: {
                    id: 'request-1',
                    roomId: 'room-1',
                    role: 'owner',
                    status: 'countdown',
                    entryCoins: 100,
                    baseMinutes: 10,
                    incrementSeconds: 0,
                    countdownEndsAt: new Date(Date.now() + 4500).toISOString(),
                    opponent: { displayName: 'Tony', rating: 1177, avatarUrl: '' }
                }
            }
            : {
                room: {
                    id: 'room-1',
                    entryCoins: 100,
                    baseMinutes: 10,
                    incrementSeconds: 0,
                    lobby: { name: 'Awadh Lobby' }
                }
            };
    }

    return {
        ok: true,
        json: async () => ({ ok: true, data })
    };
};

function wait(ms) {
    return new Promise(resolve => window.setTimeout(resolve, ms));
}

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    window.eval(pieceAssetsScript);
  window.eval(script);
    window.document.getElementById('quickButton').click();
    await wait(30);

    const overlay = window.document.getElementById('quickPlayOverlay');
    assert(overlay && overlay.hidden === false, 'Quick Play overlay did not open');
    assert(window.document.querySelectorAll('#quickPlayBoard .square').length === 64, 'Waiting board must contain 64 squares');
    assert(window.document.getElementById('quickPlayMeName').textContent === 'Prem', 'Current player was not rendered');
    assert(window.document.getElementById('quickPlayTitle').textContent.includes('Waiting'), 'No-opponent state did not become a waiting table');
    assert(window.document.getElementById('quickPlayStake').textContent.includes('100'), 'Table stake was not rendered');

    await wait(620);
    assert(window.document.getElementById('quickPlayOpponentName').textContent === 'Tony', 'Opponent was not rendered');
    assert(window.document.getElementById('quickPlayTitle').textContent.includes('Match starts in'), 'Countdown did not start');
    assert(window.document.getElementById('quickPlayReject').hidden === false, 'Owner reject option must be visible');
    assert(window.document.getElementById('quickPlayToast').textContent.includes('Tony entered'), 'Opponent entered toast missing');

    window.document.getElementById('quickPlayReject').click();
    await wait(40);
    assert(window.document.getElementById('quickPlayTitle').textContent.includes('Waiting'), 'Reject did not return the owner to waiting');
    assert(window.document.getElementById('quickPlayOpponentName').textContent.includes('Waiting'), 'Rejected opponent was not cleared');

    await window.NNQuickPlay.stop();
    dom.window.close();
    console.log('Compact Quick Play browser workflow: PASS');
})().catch(error => {
    console.error(error);
    dom.window.close();
    process.exit(1);
});

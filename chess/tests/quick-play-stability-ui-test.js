const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const source = fs.readFileSync(path.join(__dirname, '../assets/js/quick-play-stability.js'), 'utf8');
const dom = new JSDOM(`<!doctype html><html><head></head><body class="quick-play-open" data-board-theme="current-default">
    <script src="https://example.test/chess/assets/js/online-game.js?v=one"></script>
</body></html>`, {
    url:'https://example.test/chess/',
    runScripts:'outside-only'
});
const { window } = dom;
const tick = () => new Promise(resolve => window.setTimeout(resolve, 0));

(async () => {
    window.eval(source);

    assert.equal(window.NNQuickPlayStability.version, '20260804-2');
    for (const pathname of [
        '/chess/assets/js/board-preferences.js',
        '/chess/assets/js/piece-theme-bridge.js',
        '/chess/assets/js/piece-assets.js',
        '/chess/assets/js/player-session.js',
        '/chess/assets/js/quick-play.js',
        '/chess/assets/js/online-game.js'
    ]) {
        assert.ok(window.NNQuickPlayStability.managedAssetPaths.includes(pathname), `${pathname} is unmanaged`);
    }

    const duplicate = window.document.createElement('script');
    duplicate.src = 'https://example.test/chess/assets/js/online-game.js?v=two';
    window.document.body.appendChild(duplicate);
    await tick();
    assert.equal(window.document.querySelectorAll('script[src*="online-game.js"]').length, 1,
        'duplicate online controller script was not removed');
    assert.equal(window.NNQuickPlayStability.removedDuplicateAssetCount(), 1);

    let themeMutations = 0;
    const themeObserver = new window.MutationObserver(() => { themeMutations += 1; });
    themeObserver.observe(window.document.body, {
        attributes:true,
        attributeFilter:['data-board-theme']
    });

    window.dispatchEvent(new window.PageTransitionEvent('pagehide', { persisted:true }));
    assert.equal(window.NNQuickPlayStability.lifecycleConnected(), false,
        'lifecycle observers stayed connected during BFCache suspension');
    window.document.body.dataset.boardTheme = 'royal-wooden-3d';
    await tick();
    assert.equal(themeMutations, 0, 'theme observer fired while the page was suspended');

    window.dispatchEvent(new window.PageTransitionEvent('pageshow', { persisted:true }));
    assert.equal(window.NNQuickPlayStability.lifecycleConnected(), true,
        'lifecycle observers did not reconnect after BFCache restore');
    window.document.body.dataset.boardTheme = 'modern-glass-3d';
    await tick();
    assert.equal(themeMutations, 1, 'theme observer did not resume after BFCache restore');

    themeObserver.disconnect();
    dom.window.close();
    console.log('Quick Play lifecycle stability UI test: PASS');
})().catch(error => {
    console.error(error);
    process.exit(1);
});

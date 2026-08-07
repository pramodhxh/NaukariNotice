<div class="arena-modal sound-settings-modal" id="soundSettingsModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <section class="stone-dialog sound-settings-dialog" role="dialog" aria-modal="true" aria-labelledby="soundSettingsTitle">
        <button class="dialog-close" type="button" data-close>×</button>
        <div class="dialog-title sound-settings-title" id="soundSettingsTitle">Sound Settings</div>
        <div class="sound-crest" aria-hidden="true">♫</div>
        <p class="sound-intro">High-energy Indian sports audio. Music starts after your first tap.</p>
        <label class="sound-setting-row">
            <span><b>Sound Effects</b><small>Moves, captures, rewards and buttons</small></span>
            <input type="checkbox" data-sound-toggle="effects" aria-label="Enable sound effects">
            <i aria-hidden="true"></i>
        </label>
        <label class="sound-setting-row">
            <span><b>Background Music</b><small>Krishna-style flute with dhol and stadium rhythm</small></span>
            <input type="checkbox" data-sound-toggle="music" aria-label="Enable background music">
            <i aria-hidden="true"></i>
        </label>
        <div class="sound-volume-panel" aria-label="Volume controls">
            <label class="sound-volume-row">
                <span><b>Master Volume</b><output data-volume-output="master">100%</output></span>
                <input type="range" min="0" max="100" step="5" value="100" data-volume-control="master" aria-label="Master volume">
            </label>
            <label class="sound-volume-row">
                <span><b>Music Volume</b><output data-volume-output="music">100%</output></span>
                <input type="range" min="0" max="100" step="5" value="100" data-volume-control="music" aria-label="Music volume">
            </label>
            <label class="sound-volume-row">
                <span><b>Effects Volume</b><output data-volume-output="effects">100%</output></span>
                <input type="range" min="0" max="100" step="5" value="100" data-volume-control="effects" aria-label="Effects volume">
            </label>
        </div>
        <p class="sound-current-status" data-sound-status role="status" aria-live="polite"></p>
        <p class="sound-note">Your choices are saved on this device.</p>
    </section>
</div>

<script src="assets/js/player-session.js?v=20260808-11" data-nn-player-session-bootstrap></script>
<script src="assets/js/visibility-presence.js?v=20260803-1" data-nn-visibility-presence></script>
<script src="assets/js/public-chat.js?v=20260807-7" data-nn-public-chat></script>
<script src="assets/js/self-profile-card.js?v=20260807-1" data-nn-self-profile-card></script>
<script src="assets/js/other-profile-card.js?v=20260808-1" data-nn-other-profile-card></script>
<script src="assets/js/friend-system.js?v=20260808-1" data-nn-friend-system></script>
<script src="assets/js/private-messages.js?v=20260807-5" data-nn-private-messages></script>
<script src="assets/js/private-message-receive-watch.js?v=20260807-1" data-nn-private-message-receive-watch></script>
<script src="assets/js/private-messages-theme.js?v=20260807-3" data-nn-private-messages-theme></script>
<script src="assets/js/private-message-mobile-compact.js?v=20260807-2" data-nn-private-message-mobile-compact></script>
<script src="assets/js/private-message-mobile-keyboard.js?v=20260807-2" data-nn-private-message-mobile-keyboard></script>
<script src="assets/js/settings-menu.js?v=20260807-4" data-nn-settings-menu></script>
<script src="assets/js/guest-capabilities.js?v=20260807-1" data-nn-guest-capabilities></script>
<script src="assets/js/guest-gameplay-unlock.js?v=20260808-1" data-nn-guest-gameplay-unlock></script>
<script src="assets/js/quick-play-session-guard.js?v=20260808-1" data-nn-quick-play-session-guard></script>

<?php
$nnQuickPlayScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'index.php';
if ($nnQuickPlayScript):
?>
<script src="assets/js/quick-play.js?v=20260808-1" data-nn-quick-play></script>
<?php endif; ?>

<style id="nn-browser-native-refresh-style">
@media (max-width:699.98px) {
    html.nn-browser-native-refresh,
    html.nn-browser-native-refresh body.kingdom-body {
        min-height:calc(100vh + 96px) !important;
        min-height:calc(100dvh + 96px) !important;
        height:auto !important;
        overflow-x:hidden !important;
        overflow-y:auto !important;
        overscroll-behavior-y:auto !important;
        touch-action:auto !important;
    }

    html.nn-browser-native-refresh body.kingdom-body .mobile-arena {
        min-height:100vh !important;
        min-height:100dvh !important;
        height:auto !important;
        overflow-x:hidden !important;
        overflow-y:visible !important;
        overscroll-behavior-y:auto !important;
        touch-action:auto !important;
    }

    html.nn-browser-native-refresh body.kingdom-body .kingdom-lobby {
        overflow-x:hidden !important;
        overflow-y:visible !important;
        overscroll-behavior-y:auto !important;
        touch-action:auto !important;
    }

    #nn-browser-refresh-spacer {
        display:block;
        width:1px;
        height:96px;
        margin:0;
        padding:0;
        border:0;
        opacity:0;
        pointer-events:none;
    }
}
</style>
<script>
(() => {
    'use strict';

    const isAndroidShell = /NNChessArenaAndroid\//i.test(navigator.userAgent);
    const isTouchDevice = navigator.maxTouchPoints > 0 || 'ontouchstart' in window;
    const isLandingPage = document.body?.classList.contains('kingdom-body')
        && Boolean(document.querySelector('.mobile-arena'));

    if (isAndroidShell || !isTouchDevice || !isLandingPage) return;

    window.__NN_CHROME_LANDING_REFRESH__ = true;
    window.__NN_CHESS_PULL_REFRESH__ = true;

    const root = document.documentElement;
    const body = document.body;
    const arena = document.querySelector('.mobile-arena');
    const lobby = document.querySelector('.kingdom-lobby');

    root.classList.remove('nn-chrome-refresh', 'nn-pull-refresh-enabled');
    root.classList.add('nn-browser-native-refresh');
    body.classList.remove('nn-chrome-refresh-ready', 'nn-chrome-refresh-modal-open');

    root.style.overscrollBehaviorY = 'auto';
    root.style.overflowY = 'auto';
    body.style.overscrollBehaviorY = 'auto';
    body.style.overflowY = 'auto';
    body.style.touchAction = 'auto';

    if (arena) {
        arena.style.overflowX = 'hidden';
        arena.style.overflowY = 'visible';
        arena.style.touchAction = 'auto';
    }
    if (lobby) {
        lobby.style.overflowX = 'hidden';
        lobby.style.overflowY = 'visible';
        lobby.style.touchAction = 'auto';
    }

    if (!document.getElementById('nn-browser-refresh-spacer')) {
        const spacer = document.createElement('span');
        spacer.id = 'nn-browser-refresh-spacer';
        spacer.setAttribute('aria-hidden', 'true');
        body.appendChild(spacer);
    }

    window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
    root.dataset.nnBrowserRefresh = 'native-v4';
})();
</script>
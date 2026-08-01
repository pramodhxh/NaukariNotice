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
                <input type="range" min="0" max="100" step="5" value="100" data-volume-control="effects" aria-label="Sound effects volume">
            </label>
        </div>
        <p class="sound-current-status" data-sound-status role="status" aria-live="polite"></p>
        <p class="sound-note">Your choices are saved on this device.</p>
    </section>
</div>

<div class="arena-modal sound-settings-modal" id="soundSettingsModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <section class="stone-dialog sound-settings-dialog" role="dialog" aria-modal="true" aria-labelledby="soundSettingsTitle">
        <button class="dialog-close" type="button" data-close>×</button>
        <div class="dialog-title sound-settings-title" id="soundSettingsTitle">Sound Settings</div>
        <div class="sound-crest" aria-hidden="true">♫</div>
        <p class="sound-intro">Choose your arena audio. Music starts only after your first tap.</p>
        <label class="sound-setting-row">
            <span><b>Sound Effects</b><small>Moves, captures, rewards and buttons</small></span>
            <input type="checkbox" data-sound-toggle="effects" aria-label="Enable sound effects">
            <i aria-hidden="true"></i>
        </label>
        <label class="sound-setting-row">
            <span><b>Background Music</b><small>Indian raga, tanpura and tabla ambience</small></span>
            <input type="checkbox" data-sound-toggle="music" aria-label="Enable background music">
            <i aria-hidden="true"></i>
        </label>
        <p class="sound-current-status" data-sound-status role="status" aria-live="polite"></p>
        <p class="sound-note">Your choices are saved on this device.</p>
    </section>
</div>

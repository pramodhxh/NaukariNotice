<div class="arena-modal" id="boardSettingsModal" hidden>
    <div class="modal-backdrop" data-close-board-settings></div>
    <section class="stone-dialog board-theme-dialog" role="dialog" aria-modal="true" aria-labelledby="boardSettingsTitle">
        <button class="dialog-close" type="button" data-close-board-settings aria-label="Close board settings">×</button>
        <h2 id="boardSettingsTitle">Choose Your Chessboard</h2>
        <p class="board-theme-intro">Your saved board stays selected for every future match until you change it here.</p>
        <div class="board-theme-options">
            <?php
            $boardThemes = [
                ['current-default', 'Current Default', 'The original NN Chess Arena board.', 'preview-default'],
                ['elegant-classic-2d', 'Elegant Classic 2D', 'Clean ivory and walnut tournament style.', 'preview-elegant'],
                ['royal-wooden-3d', 'Royal Wooden 3D', 'Warm carved-wood depth and premium shadows.', 'preview-royal'],
                ['modern-glass-3d', 'Modern Glass 3D', 'Obsidian glass with restrained cyan glow.', 'preview-glass'],
            ];
            foreach ($boardThemes as [$value, $label, $description, $previewClass]):
            ?>
            <label class="board-theme-option">
                <input type="radio" name="board_theme" value="<?= htmlspecialchars($value) ?>" data-label="<?= htmlspecialchars($label) ?>">
                <span class="board-theme-card">
                    <span class="board-theme-preview <?= htmlspecialchars($previewClass) ?>" aria-hidden="true">
                        <?php for ($square = 0; $square < 12; $square++): ?><i></i><?php endfor; ?>
                    </span>
                    <strong><?= htmlspecialchars($label) ?></strong>
                    <small><?= htmlspecialchars($description) ?></small>
                </span>
            </label>
            <?php endforeach; ?>
        </div>
        <p class="board-theme-saved" id="boardThemeSaved" role="status" aria-live="polite"></p>
        <div class="board-theme-actions">
            <button class="dialog-button" type="button" data-close-board-settings>Cancel</button>
            <button class="dialog-button play" type="button" data-save-board-theme>Save Board Preference</button>
        </div>
    </section>
</div>
<script src="assets/js/quick-play-stability.js?v=20260804-2"></script>
<script src="assets/js/piece-theme-bridge.js?v=20260804-9"></script>
<!-- exact approved artwork renderer shared by waiting and live boards -->

<?php
$examMode = 'private';
$examSlug = trim((string)($_GET['slug'] ?? ''));
require __DIR__ . '/includes/mock-exam-engine.php';
?>
<script>
/* Mark the native isolated marksheet as complete before any legacy
 * DOMContentLoaded transformer can rebuild it. */
(function () {
    document.querySelectorAll('.mt-result').forEach(function (sheet) {
        sheet.dataset.v3Ready = '1';
        sheet.classList.remove('nn-marksheet-v3');
        sheet.querySelectorAll('.nn-v3-brand,.nn-v3-hero,.nn-v3-section,.nn-v3-analysis,.nn-v3-verification,.nn-v3-footer').forEach(function (node) {
            node.remove();
        });
    });
})();
</script>
<script src="<?=htmlspecialchars(assetUrl('js/isolated-mock-exam.js'), ENT_QUOTES, 'UTF-8')?>"></script>

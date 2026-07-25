<?php
$examMode = 'private';
$examSlug = trim((string)($_GET['slug'] ?? ''));
require __DIR__ . '/includes/mock-exam-engine.php';
?>
<script>
(function () {
    function keepOnlyNativeMarksheet() {
        var nativeSheet = document.querySelector('.nn-exam-sheet');
        if (!nativeSheet) return;

        /* The retired V3 script searches for .mt-result. Removing that hook
         * prevents it from rebuilding or wrapping the native certificate. */
        nativeSheet.classList.remove('mt-result');
        nativeSheet.dataset.v3Ready = '1';

        var legacyWrapper = nativeSheet.closest('.nn-marksheet-v3');
        if (legacyWrapper && legacyWrapper !== nativeSheet) {
            legacyWrapper.parentNode.insertBefore(nativeSheet, legacyWrapper);
            legacyWrapper.remove();
        }

        document.querySelectorAll('.nn-marksheet-v3').forEach(function (node) {
            if (node !== nativeSheet && !node.contains(nativeSheet)) node.remove();
        });
    }

    keepOnlyNativeMarksheet();
    document.addEventListener('DOMContentLoaded', keepOnlyNativeMarksheet, { once: true });
    window.addEventListener('load', keepOnlyNativeMarksheet, { once: true });

    var observer = new MutationObserver(keepOnlyNativeMarksheet);
    observer.observe(document.documentElement, { childList: true, subtree: true });
    window.setTimeout(function () {
        keepOnlyNativeMarksheet();
        observer.disconnect();
    }, 3000);
})();
</script>
<script src="<?=htmlspecialchars(assetUrl('js/isolated-mock-exam.js'), ENT_QUOTES, 'UTF-8')?>"></script>

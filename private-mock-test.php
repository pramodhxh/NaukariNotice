<?php
$examMode = 'private';
$examSlug = trim((string)($_GET['slug'] ?? ''));
require __DIR__ . '/includes/mock-exam-engine.php';
?>
<style>
.nn-exam-sheet .nn-v3-brand,
.nn-exam-sheet .nn-v3-hero,
.nn-exam-sheet .nn-v3-section,
.nn-exam-sheet .nn-v3-analysis,
.nn-exam-sheet .nn-v3-verification,
.nn-exam-sheet .nn-v3-footer { display:none!important; }
</style>
<script>
(function(){
    const selectors = '.nn-v3-brand,.nn-v3-hero,.nn-v3-section,.nn-v3-analysis,.nn-v3-verification,.nn-v3-footer';
    const clean = () => {
        const sheet = document.querySelector('.nn-exam-sheet');
        if (!sheet) return;
        sheet.querySelectorAll(selectors).forEach(node => node.remove());
        sheet.classList.remove('nn-marksheet-v3');
        delete sheet.dataset.v3Ready;
    };
    clean();
    const observer = new MutationObserver(clean);
    observer.observe(document.documentElement, {childList:true, subtree:true});
    window.setTimeout(() => observer.disconnect(), 5000);
})();
</script>
<script src="<?=htmlspecialchars(assetUrl('js/isolated-mock-exam.js'), ENT_QUOTES, 'UTF-8')?>"></script>

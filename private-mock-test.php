<?php
$examMode = 'private';
$examSlug = trim((string)($_GET['slug'] ?? ''));
require __DIR__ . '/includes/mock-exam-engine.php';
?>
<style>
.nn-exam-sheet > .nn-v3-brand,
.nn-exam-sheet > .nn-v3-hero,
.nn-exam-sheet > .nn-v3-section,
.nn-exam-sheet > .nn-v3-analysis,
.nn-exam-sheet > .nn-v3-verification,
.nn-exam-sheet > .nn-v3-footer { display:none!important; }
</style>
<script src="<?=htmlspecialchars(assetUrl('js/isolated-mock-exam.js'), ENT_QUOTES, 'UTF-8')?>"></script>
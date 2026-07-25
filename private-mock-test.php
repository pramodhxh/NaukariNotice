<?php
$examMode = 'private';
$examSlug = trim((string)($_GET['slug'] ?? ''));
require __DIR__ . '/includes/mock-exam-engine.php';
?>
<script src="<?=htmlspecialchars(assetUrl('js/isolated-mock-exam.js'), ENT_QUOTES, 'UTF-8')?>"></script>

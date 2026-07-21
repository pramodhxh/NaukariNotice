<?php
require_once 'includes/config.php';
$pageTitle = 'Government Form Photo & Signature Resizer';
$metaDescription = 'Resize, crop and compress passport photos, signatures and documents for government job application portals. Free browser-based image tool with target KB compression.';
$canonicalUrl = rtrim(SITE_URL, '/') . '/tools/image-resizer';
include 'includes/header.php';
include 'includes/topbar.php';
include 'includes/navbar.php';
?>
<link rel="stylesheet" href="<?= htmlspecialchars(assetUrl('css/image-resizer.css'), ENT_QUOTES, 'UTF-8') ?>">

<main class="ir-page"><div class="container">
<section class="ir-hero"><h1><i class="bi bi-aspect-ratio me-2"></i>Government Form Image Resizer</h1><p>Crop, resize and compress your photograph, signature, thumb impression or handwritten declaration for online government application portals.</p><div class="ir-privacy"><i class="bi bi-shield-check"></i> Your image is processed only in your browser and is never uploaded to our server.</div></section>

<div class="ir-panel mb-3"><div class="ir-panel-head"><h2>1. Upload and Preview</h2></div><div class="ir-panel-body">
<div id="irUploadShell"><label class="ir-upload" id="irDrop"><input type="file" id="irFile" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"><i class="bi bi-cloud-arrow-up"></i><strong>Choose or drop an image</strong><small>JPG, PNG or WEBP · Maximum 25 MB</small></label></div>
<div class="ir-upload-preview d-none" id="irUploadPreviewBox">
<div class="ir-upload-preview-head"><strong><i class="bi bi-check-circle-fill text-success me-1"></i>Image Preview</strong><button type="button" class="btn btn-sm btn-outline-primary" id="irChangeImage"><i class="bi bi-arrow-repeat me-1"></i>Change</button></div>
<div class="ir-inline-preview">
<img id="irOriginalPreview" alt="Uploaded original image preview">
<img id="irOutputPreview" class="d-none" alt="Resized image preview">
<div id="irPreviewHint" class="ir-preview-hint d-none">Preparing resized preview…</div>
</div>
<div class="ir-preview-switch" role="group" aria-label="Preview type"><button type="button" class="btn btn-sm btn-primary active" id="irShowOriginal">Original</button><button type="button" class="btn btn-sm btn-outline-primary" id="irShowResized" disabled>Resized</button></div>
<div class="ir-inline-zoom"><label class="ir-label" for="irZoom"><i class="bi bi-zoom-in me-1"></i>Zoom</label><div class="ir-range-row"><i class="bi bi-zoom-out"></i><input type="range" class="form-range" id="irZoom" min="100" max="400" value="100"><i class="bi bi-zoom-in"></i></div></div>
<div class="ir-preview-meta"><span><small>File</small><strong id="irUploadFileName">—</strong></span><span><small>Original</small><strong id="irOriginalSize">—</strong></span><span><small>Original dimensions</small><strong id="irOriginalDim">—</strong></span><span><small>Resized</small><strong id="irOutputSize">—</strong></span><span><small>Output dimensions</small><strong id="irOutputDim">—</strong></span></div>
<div id="irStatus" class="ir-kb-status text-muted mt-2">Upload an image to begin.</div>
<div class="ir-actions mt-2"><button type="button" class="btn btn-primary" id="irProcess"><i class="bi bi-arrow-repeat me-1"></i>Refresh Preview</button><button type="button" class="btn btn-success" id="irDownload" disabled><i class="bi bi-download me-1"></i>Download</button><button type="button" class="btn btn-outline-secondary" id="irReset">Reset</button></div>
</div>
</div></div>

<div class="accordion ir-tool-accordion mb-3" id="irToolAccordion">
<div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#irSettingsCollapse"><span><strong>2. Resize Settings</strong><small id="irSettingsSummary">200 × 230 px · JPG · Max 50 KB</small></span></button></h2><div id="irSettingsCollapse" class="accordion-collapse collapse" data-bs-parent="#irToolAccordion"><div class="accordion-body">
<div class="ir-portal-presets mb-3"><button type="button" class="ir-preset" data-value="passport"><strong>Passport Photo</strong><span>200 × 230 px · 50 KB</span></button><button type="button" class="ir-preset" data-value="photo35x45"><strong>35 × 45 mm Photo</strong><span>413 × 531 px · 100 KB</span></button><button type="button" class="ir-preset" data-value="signature"><strong>Signature</strong><span>300 × 100 px · 30 KB</span></button><button type="button" class="ir-preset" data-value="thumb"><strong>Thumb Impression</strong><span>240 × 240 px · 50 KB</span></button><button type="button" class="ir-preset" data-value="declaration"><strong>Declaration</strong><span>800 × 400 px · 100 KB</span></button><button type="button" class="ir-preset" data-value="document"><strong>Document Page</strong><span>1000 × 1400 px · 200 KB</span></button></div>
<select class="form-select d-none" id="irPreset"><option value="custom">Custom size</option><option value="passport" data-w="200" data-h="230" data-kb="50">Passport Photo</option><option value="photo35x45" data-w="413" data-h="531" data-kb="100">Photo 35 × 45 mm</option><option value="signature" data-w="300" data-h="100" data-kb="30">Signature</option><option value="thumb" data-w="240" data-h="240" data-kb="50">Thumb Impression</option><option value="declaration" data-w="800" data-h="400" data-kb="100">Handwritten Declaration</option><option value="document" data-w="1000" data-h="1400" data-kb="200">Document Page</option></select>
<div class="ir-control-grid compact"><div><label class="ir-label" for="irWidth">Width (px)</label><input class="form-control" type="number" id="irWidth" value="200" min="1" max="6000"></div><div><label class="ir-label" for="irHeight">Height (px)</label><input class="form-control" type="number" id="irHeight" value="230" min="1" max="6000"></div><div><label class="ir-label" for="irFormat">Format</label><select class="form-select" id="irFormat"><option value="image/jpeg">JPG / JPEG</option><option value="image/png">PNG</option></select></div><div><label class="ir-label" for="irTargetKb">Target maximum (KB)</label><input class="form-control" type="number" id="irTargetKb" value="50" min="1" max="5000"></div><div class="full form-check"><input class="form-check-input" type="checkbox" id="irLock"><label class="form-check-label" for="irLock">Keep original aspect ratio</label></div><div class="full"><label class="ir-label" for="irQuality">Preferred JPG quality</label><input type="range" class="form-range" id="irQuality" min="10" max="100" value="90"></div></div>
<div class="ir-note mt-3"><strong>Important:</strong> Requirements differ by portal. Verify the latest official notification before submitting.</div>
</div></div></div>
<div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#irCropCollapse"><span><strong>3. Crop and Position</strong><small>Optional: drag image for exact framing</small></span></button></h2><div id="irCropCollapse" class="accordion-collapse collapse" data-bs-parent="#irToolAccordion"><div class="accordion-body"><div class="ir-canvas-wrap"><div class="ir-empty" id="irEmpty"><i class="bi bi-image"></i>Upload an image to start cropping</div><canvas id="irCanvas" class="d-none"></canvas><div id="irCropFrame" class="ir-crop-frame d-none"></div></div><div class="ir-help mt-2"><i class="bi bi-arrows-move me-1"></i>Drag the image to reposition it. Use the zoom control directly below the main preview.</div></div></div></div>
</div>

<img id="irCompareOriginal" class="d-none" alt="Original image" aria-hidden="true"><div id="irOriginalHint" class="d-none"></div><span id="irCompareOriginalSize" class="d-none">—</span><span id="irCompareOriginalDim" class="d-none">—</span>
<section class="ir-faq"><h2 class="h4 fw-bold mb-3">Frequently Asked Questions</h2><div class="accordion" id="irFaq"><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#irFaq1">Is my photograph uploaded to NaukariNotice?</button></h3><div id="irFaq1" class="accordion-collapse collapse show" data-bs-parent="#irFaq"><div class="accordion-body">No. Resizing, cropping and compression happen locally inside your browser.</div></div></div><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#irFaq2">Can the tool make an image exactly 20 KB or 50 KB?</button></h3><div id="irFaq2" class="accordion-collapse collapse" data-bs-parent="#irFaq"><div class="accordion-body">For JPG output, the tool finds the best quality at or below your selected maximum whenever possible.</div></div></div></div></section>
</div></main>
<script src="<?= htmlspecialchars(assetUrl('js/image-resizer.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
  const uploadShell = document.getElementById('irUploadShell');
  const previewBox = document.getElementById('irUploadPreviewBox');
  const fileInput = document.getElementById('irFile');
  const changeButton = document.getElementById('irChangeImage');
  const resetButton = document.getElementById('irReset');
  const settingsCollapse = document.getElementById('irSettingsCollapse');
  const summary = document.getElementById('irSettingsSummary');
  const width = document.getElementById('irWidth');
  const height = document.getElementById('irHeight');
  const format = document.getElementById('irFormat');
  const target = document.getElementById('irTargetKb');
  const original = document.getElementById('irOriginalPreview');
  const resized = document.getElementById('irOutputPreview');
  const showOriginal = document.getElementById('irShowOriginal');
  const showResized = document.getElementById('irShowResized');

  const selectPreview = mode => {
    const useResized = mode === 'resized' && resized.src;
    original.classList.toggle('d-none', useResized);
    resized.classList.toggle('d-none', !useResized);
    showOriginal.classList.toggle('btn-primary', !useResized);
    showOriginal.classList.toggle('btn-outline-primary', useResized);
    showOriginal.classList.toggle('active', !useResized);
    showResized.classList.toggle('btn-primary', useResized);
    showResized.classList.toggle('btn-outline-primary', !useResized);
    showResized.classList.toggle('active', useResized);
  };

  const updateSummary = () => {
    const formatLabel = format.value === 'image/png' ? 'PNG' : 'JPG';
    summary.textContent = `${width.value || 0} × ${height.value || 0} px · ${formatLabel} · Max ${target.value || 0} KB`;
  };

  fileInput.addEventListener('change', () => {
    if (!fileInput.files?.length) return;
    uploadShell.classList.add('d-none');
    previewBox.classList.remove('d-none');
    showResized.disabled = true;
    selectPreview('original');
    bootstrap.Collapse.getOrCreateInstance(settingsCollapse, {toggle:false}).show();
  });

  resized.addEventListener('load', () => {
    showResized.disabled = false;
    selectPreview('resized');
  });
  showOriginal.addEventListener('click', () => selectPreview('original'));
  showResized.addEventListener('click', () => selectPreview('resized'));
  changeButton.addEventListener('click', () => fileInput.click());
  resetButton.addEventListener('click', () => {
    uploadShell.classList.remove('d-none');
    previewBox.classList.add('d-none');
    showResized.disabled = true;
    selectPreview('original');
    bootstrap.Collapse.getOrCreateInstance(settingsCollapse, {toggle:false}).hide();
  });

  [width, height, format, target].forEach(control => control.addEventListener('input', updateSummary));
  document.querySelectorAll('.ir-preset').forEach(button => button.addEventListener('click', () => setTimeout(updateSummary, 0)));
  updateSummary();
})();
</script>
<?php include 'includes/footer.php'; ?>
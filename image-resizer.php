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

<main class="ir-page">
<div class="container">
  <section class="ir-hero">
    <h1><i class="bi bi-aspect-ratio me-2"></i>Government Form Image Resizer</h1>
    <p>Crop, resize and compress your photograph, signature, thumb impression or handwritten declaration for online government application portals.</p>
    <div class="ir-privacy"><i class="bi bi-shield-check"></i> Your image is processed only in your browser and is never uploaded to our server.</div>
  </section>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="ir-panel mb-4">
        <div class="ir-panel-head"><h2>1. Upload Image</h2></div>
        <div class="ir-panel-body">
          <label class="ir-upload" id="irDrop">
            <input type="file" id="irFile" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
            <i class="bi bi-cloud-arrow-up"></i>
            <strong>Choose or drop an image</strong>
            <small>JPG, PNG or WEBP · Maximum 25 MB</small>
          </label>
        </div>
      </div>

      <div class="ir-panel">
        <div class="ir-panel-head"><h2>2. Output Settings</h2></div>
        <div class="ir-panel-body">
          <div class="mb-3">
            <label class="ir-label" for="irPreset">Common preset</label>
            <select class="form-select" id="irPreset">
              <option value="custom">Custom size</option>
              <option value="passport" data-w="200" data-h="230" data-kb="50">Passport Photo — 200 × 230 px</option>
              <option value="photo35x45" data-w="413" data-h="531" data-kb="100">Photo 35 × 45 mm — 413 × 531 px</option>
              <option value="signature" data-w="300" data-h="100" data-kb="30">Signature — 300 × 100 px</option>
              <option value="thumb" data-w="240" data-h="240" data-kb="50">Thumb Impression — 240 × 240 px</option>
              <option value="declaration" data-w="800" data-h="400" data-kb="100">Handwritten Declaration — 800 × 400 px</option>
              <option value="document" data-w="1000" data-h="1400" data-kb="200">Document Page — 1000 × 1400 px</option>
            </select>
          </div>

          <div class="ir-presets mb-3">
            <button type="button" class="ir-preset" data-value="passport"><strong>Photo</strong><span>200 × 230 px · 50 KB</span></button>
            <button type="button" class="ir-preset" data-value="signature"><strong>Signature</strong><span>300 × 100 px · 30 KB</span></button>
            <button type="button" class="ir-preset" data-value="thumb"><strong>Thumb</strong><span>240 × 240 px · 50 KB</span></button>
            <button type="button" class="ir-preset" data-value="declaration"><strong>Declaration</strong><span>800 × 400 px · 100 KB</span></button>
          </div>

          <div class="ir-control-grid">
            <div>
              <label class="ir-label" for="irWidth">Width (px)</label>
              <input class="form-control" type="number" id="irWidth" value="200" min="1" max="6000">
            </div>
            <div>
              <label class="ir-label" for="irHeight">Height (px)</label>
              <input class="form-control" type="number" id="irHeight" value="230" min="1" max="6000">
            </div>
            <div class="full form-check">
              <input class="form-check-input" type="checkbox" id="irLock">
              <label class="form-check-label" for="irLock">Keep original aspect ratio while editing dimensions</label>
            </div>
            <div class="full">
              <label class="ir-label" for="irZoom">Zoom</label>
              <div class="ir-range-row"><i class="bi bi-zoom-out"></i><input type="range" class="form-range" id="irZoom" min="100" max="400" value="100"><i class="bi bi-zoom-in"></i></div>
            </div>
            <div>
              <label class="ir-label" for="irFormat">Format</label>
              <select class="form-select" id="irFormat"><option value="image/jpeg">JPG / JPEG</option><option value="image/png">PNG</option></select>
            </div>
            <div>
              <label class="ir-label" for="irTargetKb">Target maximum (KB)</label>
              <input class="form-control" type="number" id="irTargetKb" value="50" min="1" max="5000">
            </div>
            <div class="full">
              <label class="ir-label" for="irQuality">Preferred JPG quality</label>
              <input type="range" class="form-range" id="irQuality" min="10" max="100" value="90">
              <div class="ir-help">The tool automatically lowers JPG quality when needed to meet your target KB.</div>
            </div>
          </div>

          <div class="ir-note mt-3"><strong>Important:</strong> Every portal has different requirements. Always verify the latest official notification before submitting your image.</div>
          <div id="irStatus" class="ir-kb-status text-muted mt-3">Upload an image to begin.</div>
          <div class="ir-actions mt-3">
            <button type="button" class="btn btn-primary" id="irProcess"><i class="bi bi-magic me-1"></i> Resize & Compress</button>
            <button type="button" class="btn btn-outline-secondary" id="irReset">Reset</button>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="ir-panel mb-4">
        <div class="ir-panel-head"><h2>3. Crop and Position</h2></div>
        <div class="ir-panel-body">
          <div class="ir-canvas-wrap">
            <div class="ir-empty" id="irEmpty"><i class="bi bi-image"></i>Upload an image to start cropping</div>
            <canvas id="irCanvas" class="d-none"></canvas>
            <div id="irCropFrame" class="ir-crop-frame d-none" aria-hidden="true"></div>
          </div>
          <div class="ir-help mt-2"><i class="bi bi-arrows-move me-1"></i>Drag the image to reposition it inside the crop frame. Use the zoom slider for a closer crop.</div>
        </div>
      </div>

      <div class="ir-panel">
        <div class="ir-panel-head"><h2>4. Preview and Download</h2></div>
        <div class="ir-panel-body">
          <div class="ir-stat-grid">
            <div class="ir-stat"><span>Original size</span><strong id="irOriginalSize">—</strong></div>
            <div class="ir-stat"><span>Original dimensions</span><strong id="irOriginalDim">—</strong></div>
            <div class="ir-stat"><span>Output size</span><strong id="irOutputSize">—</strong></div>
            <div class="ir-stat"><span>Output dimensions</span><strong id="irOutputDim">—</strong></div>
          </div>
          <div class="ir-preview"><img id="irOutputPreview" class="d-none" alt="Resized image preview"><div class="text-muted py-4" id="irPreviewHint">Your resized image preview will appear here.</div></div>
          <div class="ir-actions mt-3"><button type="button" class="btn btn-success btn-lg" id="irDownload" disabled><i class="bi bi-download me-1"></i> Download Resized Image</button></div>
        </div>
      </div>
    </div>
  </div>

  <section class="ir-faq">
    <h2 class="h4 fw-bold mb-3">Frequently Asked Questions</h2>
    <div class="accordion" id="irFaq">
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#irFaq1">Is my photograph uploaded to NaukariNotice?</button></h3><div id="irFaq1" class="accordion-collapse collapse show" data-bs-parent="#irFaq"><div class="accordion-body">No. Resizing, cropping and compression happen locally inside your browser. The selected image is not sent to our server.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#irFaq2">Can the tool make an image exactly 20 KB or 50 KB?</button></h3><div id="irFaq2" class="accordion-collapse collapse" data-bs-parent="#irFaq"><div class="accordion-body">For JPG output, the tool searches for the best quality at or below the selected target. Extremely small limits may require smaller pixel dimensions.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#irFaq3">Which format should I use?</button></h3><div id="irFaq3" class="accordion-collapse collapse" data-bs-parent="#irFaq"><div class="accordion-body">JPG is accepted by most government recruitment portals and supports target-KB compression. Use PNG only when the portal specifically asks for it.</div></div></div>
    </div>
  </section>
</div>
</main>

<script src="<?= htmlspecialchars(assetUrl('js/image-resizer.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script>document.getElementById('irOutputPreview')?.addEventListener('load',()=>document.getElementById('irPreviewHint')?.classList.add('d-none'));</script>
<?php include 'includes/footer.php'; ?>
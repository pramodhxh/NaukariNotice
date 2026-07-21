(() => {
  'use strict';

  const $ = id => document.getElementById(id);
  const fileInput = $('irFile');
  const dropZone = $('irDrop');
  const canvas = $('irCanvas');
  const ctx = canvas.getContext('2d');
  const emptyState = $('irEmpty');
  const cropFrame = $('irCropFrame');
  const preset = $('irPreset');
  const widthInput = $('irWidth');
  const heightInput = $('irHeight');
  const lockRatio = $('irLock');
  const zoomInput = $('irZoom');
  const qualityInput = $('irQuality');
  const targetKbInput = $('irTargetKb');
  const formatInput = $('irFormat');
  const statusBox = $('irStatus');
  const processBtn = $('irProcess');
  const resetBtn = $('irReset');
  const downloadBtn = $('irDownload');
  const outputPreview = $('irOutputPreview');
  const previewHint = $('irPreviewHint');
  const originalHint = $('irOriginalHint');
  const originalPreview = $('irOriginalPreview');
  const compareOriginal = $('irCompareOriginal');
  const uploadPreviewBox = $('irUploadPreviewBox');
  const uploadFileName = $('irUploadFileName');
  const originalSize = $('irOriginalSize');
  const originalDim = $('irOriginalDim');
  const compareOriginalSize = $('irCompareOriginalSize');
  const compareOriginalDim = $('irCompareOriginalDim');
  const outputSize = $('irOutputSize');
  const outputDim = $('irOutputDim');

  let image = null;
  let imageUrl = '';
  let outputUrl = '';
  let outputBlob = null;
  let scale = 1;
  let offsetX = 0;
  let offsetY = 0;
  let dragging = false;
  let dragX = 0;
  let dragY = 0;
  let sourceRatio = 1;
  let liveTimer = null;
  let processing = false;

  const formatBytes = bytes => {
    if (!Number.isFinite(bytes)) return '—';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1024 / 1024).toFixed(2) + ' MB';
  };

  const showStatus = (message, type = '') => {
    statusBox.className = 'ir-kb-status ' + (type === 'error' ? 'ir-error' : type === 'success' ? 'ir-success' : 'text-muted');
    statusBox.textContent = message;
  };

  const cropRect = () => {
    const ratio = Math.max(0.05, Number(widthInput.value || 1) / Math.max(1, Number(heightInput.value || 1)));
    const padding = 24;
    let w = canvas.clientWidth - padding * 2;
    let h = w / ratio;
    const maxH = canvas.clientHeight - padding * 2;
    if (h > maxH) { h = maxH; w = h * ratio; }
    return {x: (canvas.clientWidth - w) / 2, y: (canvas.clientHeight - h) / 2, w, h};
  };

  const updateCropFrame = () => {
    const rect = cropRect();
    Object.assign(cropFrame.style, {left: rect.x + 'px', top: rect.y + 'px', width: rect.w + 'px', height: rect.h + 'px'});
  };

  const fitImage = () => {
    if (!image) return;
    const rect = cropRect();
    scale = Math.max(rect.w / image.naturalWidth, rect.h / image.naturalHeight);
    offsetX = canvas.clientWidth / 2;
    offsetY = canvas.clientHeight / 2;
    zoomInput.value = '100';
    draw();
    scheduleLivePreview();
  };

  const clampPosition = () => {
    if (!image) return;
    const rect = cropRect();
    const drawnW = image.naturalWidth * scale;
    const drawnH = image.naturalHeight * scale;
    offsetX = Math.min(rect.x + drawnW / 2, Math.max(rect.x + rect.w - drawnW / 2, offsetX));
    offsetY = Math.min(rect.y + drawnH / 2, Math.max(rect.y + rect.h - drawnH / 2, offsetY));
  };

  const draw = () => {
    const dpr = window.devicePixelRatio || 1;
    const width = canvas.parentElement.clientWidth;
    const height = Math.min(520, Math.max(280, Math.round(width * .62)));
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);
    ctx.fillStyle = '#172033';
    ctx.fillRect(0, 0, width, height);
    if (image) {
      clampPosition();
      const w = image.naturalWidth * scale;
      const h = image.naturalHeight * scale;
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(image, offsetX - w / 2, offsetY - h / 2, w, h);
    }
    updateCropFrame();
  };

  const loadFile = file => {
    if (!file) return;
    if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) return showStatus('Please choose a JPG, PNG or WEBP image.', 'error');
    if (file.size > 25 * 1024 * 1024) return showStatus('Image must be 25 MB or smaller.', 'error');

    if (imageUrl) URL.revokeObjectURL(imageUrl);
    imageUrl = URL.createObjectURL(file);
    const img = new Image();
    img.onload = () => {
      image = img;
      sourceRatio = img.naturalWidth / img.naturalHeight;
      const sizeText = formatBytes(file.size);
      const dimText = `${img.naturalWidth} × ${img.naturalHeight} px`;
      originalSize.textContent = compareOriginalSize.textContent = sizeText;
      originalDim.textContent = compareOriginalDim.textContent = dimText;
      uploadFileName.textContent = file.name;
      originalPreview.src = compareOriginal.src = imageUrl;
      uploadPreviewBox.classList.remove('d-none');
      compareOriginal.classList.remove('d-none');
      originalHint.classList.add('d-none');
      emptyState.classList.add('d-none');
      canvas.classList.remove('d-none');
      cropFrame.classList.remove('d-none');
      fitImage();
      showStatus('Image loaded. The resized preview updates automatically.', 'success');
    };
    img.onerror = () => showStatus('This image could not be opened.', 'error');
    img.src = imageUrl;
  };

  const outputCanvas = () => {
    if (!image) throw new Error('Upload an image first.');
    const outW = Math.max(1, Math.min(6000, Number(widthInput.value || 1)));
    const outH = Math.max(1, Math.min(6000, Number(heightInput.value || 1)));
    const rect = cropRect();
    const sx = (rect.x - (offsetX - image.naturalWidth * scale / 2)) / scale;
    const sy = (rect.y - (offsetY - image.naturalHeight * scale / 2)) / scale;
    const sw = rect.w / scale;
    const sh = rect.h / scale;
    const out = document.createElement('canvas');
    out.width = outW;
    out.height = outH;
    const outCtx = out.getContext('2d');
    outCtx.imageSmoothingEnabled = true;
    outCtx.imageSmoothingQuality = 'high';
    if (formatInput.value === 'image/jpeg') {
      outCtx.fillStyle = '#fff';
      outCtx.fillRect(0, 0, outW, outH);
    }
    outCtx.drawImage(image, sx, sy, sw, sh, 0, 0, outW, outH);
    return out;
  };

  const toBlob = (canvasEl, type, quality) => new Promise((resolve, reject) => {
    canvasEl.toBlob(blob => blob ? resolve(blob) : reject(new Error('Could not create the output image.')), type, quality);
  });

  const compressToTarget = async (canvasEl, type, targetBytes, preferredQuality) => {
    if (type === 'image/png' || !targetBytes) return toBlob(canvasEl, type, preferredQuality);
    let low = .12;
    let high = Math.min(.98, preferredQuality);
    let best = await toBlob(canvasEl, type, high);
    if (best.size <= targetBytes) return best;
    for (let i = 0; i < 9; i++) {
      const mid = (low + high) / 2;
      const blob = await toBlob(canvasEl, type, mid);
      if (blob.size <= targetBytes) { best = blob; low = mid; } else { high = mid; }
    }
    return best;
  };

  const processImage = async (silent = false) => {
    if (!image || processing) return;
    processing = true;
    try {
      processBtn.disabled = true;
      if (!silent) showStatus('Refreshing preview…');
      const out = outputCanvas();
      const type = formatInput.value;
      const targetKb = Math.max(0, Number(targetKbInput.value || 0));
      const preferredQuality = Math.max(.1, Math.min(1, Number(qualityInput.value || 90) / 100));
      const blob = await compressToTarget(out, type, targetKb ? targetKb * 1024 : 0, preferredQuality);
      if (outputUrl) URL.revokeObjectURL(outputUrl);
      outputBlob = blob;
      outputUrl = URL.createObjectURL(blob);
      outputPreview.src = outputUrl;
      outputPreview.classList.remove('d-none');
      previewHint.classList.add('d-none');
      downloadBtn.disabled = false;
      outputSize.textContent = formatBytes(blob.size);
      outputDim.textContent = `${out.width} × ${out.height} px`;
      const achieved = !targetKb || type === 'image/png' || blob.size <= targetKb * 1024;
      showStatus(achieved ? 'Live preview ready.' : `Preview ready, but ${targetKb} KB could not be reached without smaller dimensions.`, achieved ? 'success' : '');
    } catch (error) {
      showStatus(error.message || String(error), 'error');
    } finally {
      processing = false;
      processBtn.disabled = false;
    }
  };

  function scheduleLivePreview(delay = 350) {
    clearTimeout(liveTimer);
    if (!image) return;
    liveTimer = setTimeout(() => processImage(true), delay);
  }

  const resetAll = () => {
    clearTimeout(liveTimer);
    image = null;
    if (imageUrl) URL.revokeObjectURL(imageUrl);
    if (outputUrl) URL.revokeObjectURL(outputUrl);
    imageUrl = outputUrl = '';
    outputBlob = null;
    fileInput.value = '';
    canvas.classList.add('d-none');
    cropFrame.classList.add('d-none');
    emptyState.classList.remove('d-none');
    uploadPreviewBox.classList.add('d-none');
    compareOriginal.classList.add('d-none');
    outputPreview.classList.add('d-none');
    originalHint.classList.remove('d-none');
    previewHint.classList.remove('d-none');
    originalPreview.removeAttribute('src');
    compareOriginal.removeAttribute('src');
    outputPreview.removeAttribute('src');
    downloadBtn.disabled = true;
    originalSize.textContent = originalDim.textContent = compareOriginalSize.textContent = compareOriginalDim.textContent = outputSize.textContent = outputDim.textContent = '—';
    showStatus('Upload an image to begin.');
  };

  fileInput.addEventListener('change', event => loadFile(event.target.files[0]));
  ['dragenter','dragover'].forEach(name => dropZone.addEventListener(name, event => { event.preventDefault(); dropZone.classList.add('dragover'); }));
  ['dragleave','drop'].forEach(name => dropZone.addEventListener(name, event => { event.preventDefault(); dropZone.classList.remove('dragover'); }));
  dropZone.addEventListener('drop', event => loadFile(event.dataTransfer.files[0]));

  canvas.addEventListener('pointerdown', event => { if (!image) return; dragging = true; dragX = event.clientX - offsetX; dragY = event.clientY - offsetY; canvas.setPointerCapture(event.pointerId); });
  canvas.addEventListener('pointermove', event => { if (!dragging) return; offsetX = event.clientX - dragX; offsetY = event.clientY - dragY; draw(); scheduleLivePreview(220); });
  canvas.addEventListener('pointerup', () => { dragging = false; scheduleLivePreview(100); });
  canvas.addEventListener('pointercancel', () => dragging = false);

  zoomInput.addEventListener('input', () => {
    if (!image) return;
    const rect = cropRect();
    const minimum = Math.max(rect.w / image.naturalWidth, rect.h / image.naturalHeight);
    scale = minimum * (Number(zoomInput.value) / 100);
    draw();
    scheduleLivePreview(220);
  });

  preset.addEventListener('change', () => {
    const option = preset.selectedOptions[0];
    if (!option || !option.dataset.w) return;
    widthInput.value = option.dataset.w;
    heightInput.value = option.dataset.h;
    if (option.dataset.kb) targetKbInput.value = option.dataset.kb;
    document.querySelectorAll('.ir-preset').forEach(el => el.classList.toggle('active', el.dataset.value === preset.value));
    if (image) fitImage();
  });

  document.querySelectorAll('.ir-preset').forEach(button => button.addEventListener('click', () => {
    preset.value = button.dataset.value;
    preset.dispatchEvent(new Event('change'));
  }));

  widthInput.addEventListener('input', () => {
    preset.value = 'custom';
    document.querySelectorAll('.ir-preset').forEach(el => el.classList.remove('active'));
    if (lockRatio.checked && sourceRatio) heightInput.value = Math.max(1, Math.round(Number(widthInput.value || 1) / sourceRatio));
    if (image) fitImage();
  });
  heightInput.addEventListener('input', () => {
    preset.value = 'custom';
    document.querySelectorAll('.ir-preset').forEach(el => el.classList.remove('active'));
    if (lockRatio.checked && sourceRatio) widthInput.value = Math.max(1, Math.round(Number(heightInput.value || 1) * sourceRatio));
    if (image) fitImage();
  });
  qualityInput.addEventListener('input', () => scheduleLivePreview());
  targetKbInput.addEventListener('input', () => scheduleLivePreview());
  formatInput.addEventListener('change', () => {
    const isPng = formatInput.value === 'image/png';
    targetKbInput.disabled = isPng;
    qualityInput.disabled = isPng;
    showStatus(isPng ? 'PNG preserves transparency; target-KB compression is unavailable.' : 'JPG is recommended for most government portals.');
    scheduleLivePreview(100);
  });

  processBtn.addEventListener('click', () => processImage(false));
  resetBtn.addEventListener('click', resetAll);
  downloadBtn.addEventListener('click', () => {
    if (!outputBlob || !outputUrl) return;
    const link = document.createElement('a');
    const extension = formatInput.value === 'image/png' ? 'png' : 'jpg';
    link.href = outputUrl;
    link.download = `naukarinotice-resized-${widthInput.value}x${heightInput.value}.${extension}`;
    document.body.appendChild(link);
    link.click();
    link.remove();
  });

  window.addEventListener('resize', () => { if (image) { draw(); scheduleLivePreview(); } else updateCropFrame(); });
  resetAll();
})();

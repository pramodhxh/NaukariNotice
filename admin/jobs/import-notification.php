<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$pageTitle = 'Free Notification Import';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white" style="width:50px;height:50px;background:linear-gradient(135deg,#198754,#0d6efd);font-size:1.35rem;">
            <i class="bi bi-file-earmark-search"></i>
        </span>
        <div>
            <h2 class="mb-1">Free Notification Import</h2>
            <p class="text-muted mb-0">Read an official page or upload a text-based PDF, then review extracted details before handoff.</p>
        </div>
    </div>

    <div class="alert alert-warning">
        <strong>Review required:</strong> Verify every extracted date, vacancy, fee, eligibility condition and URL against the official notification.
    </div>

    <div class="alert alert-info">
        <strong>Built-in PDF reader:</strong> PDF files are read in your browser with Mozilla PDF.js. No API key, Composer package, or server installation is required. Scanned/image-only PDFs still need OCR or manual entry.
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <form id="notificationImportForm">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold" for="notificationUrl">Official notification URL</label>
                        <input type="url" class="form-control form-control-lg" id="notificationUrl" placeholder="https://official-site.gov.in/notification.pdf">
                        <div class="form-text">Use a final direct HTTPS URL for an HTML page or PDF.</div>
                    </div>

                    <div class="col-12 text-center text-muted fw-bold">OR</div>

                    <div class="col-12">
                        <label class="form-label fw-bold" for="notificationPdf">Upload notification PDF</label>
                        <input type="file" class="form-control form-control-lg" id="notificationPdf" accept="application/pdf,.pdf">
                        <div class="form-text">Maximum 20 MB. The file stays in your browser; only extracted text is sent to your authenticated parser endpoint.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="jobType">Job type</label>
                        <select class="form-select" id="jobType">
                            <option value="government" selected>Government Job</option>
                            <option value="private">Private Job</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="fillEmptyOnly" checked>
                            <label class="form-check-label" for="fillEmptyOnly">Fill empty fields only during handoff</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-success btn-lg" id="extractButton">
                        <i class="bi bi-file-earmark-search me-1"></i> Read &amp; Extract
                    </button>
                    <a href="add-job.php?job_type=government" class="btn btn-outline-secondary btn-lg">Open Blank Add Job</a>
                </div>
            </form>

            <div id="pdfProgress" class="mt-3 d-none">
                <div class="progress" role="progressbar" aria-label="PDF reading progress">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" id="pdfProgressBar" style="width:0%">0%</div>
                </div>
            </div>
            <div id="importStatus" class="mt-4" aria-live="polite"></div>
        </div>
    </div>

    <div class="card shadow-sm border-0 d-none" id="previewCard">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div>
                <h5 class="mb-1">Extraction Preview</h5>
                <div class="small text-muted">Nothing is saved or published at this stage.</div>
            </div>
            <span class="badge rounded-pill text-bg-secondary fs-6" id="confidenceBadge">0% confidence</span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3" id="previewFields"></div>
            <div class="alert alert-warning mt-4 mb-3" id="missingFields"></div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary btn-lg" id="openAddJobButton">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Open Add Job with These Details
                </button>
                <button type="button" class="btn btn-outline-secondary btn-lg" id="clearPreviewButton">Clear Preview</button>
            </div>
        </div>
    </div>
</div>

<script type="module">
import * as pdfjsLib from 'https://cdn.jsdelivr.net/npm/pdfjs-dist@6.1.200/build/pdf.mjs';
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@6.1.200/build/pdf.worker.mjs';

const form = document.getElementById('notificationImportForm');
const button = document.getElementById('extractButton');
const status = document.getElementById('importStatus');
const pdfInput = document.getElementById('notificationPdf');
const pdfProgress = document.getElementById('pdfProgress');
const pdfProgressBar = document.getElementById('pdfProgressBar');
const previewCard = document.getElementById('previewCard');
const previewFields = document.getElementById('previewFields');
const confidenceBadge = document.getElementById('confidenceBadge');
const missingFields = document.getElementById('missingFields');
const openAddJobButton = document.getElementById('openAddJobButton');
const clearPreviewButton = document.getElementById('clearPreviewButton');
let extractedData = null;

const fieldLabels = {
    title: 'Job Title', department: 'Department', short_info: 'Short Information', vacancies: 'Total Vacancies',
    important_dates_content: 'Important Dates', application_fee: 'Application Fee', age_limit: 'Age Limit & Eligibility',
    how_to_apply: 'How to Apply', selection_process: 'Selection Process', salary: 'Salary / Pay Scale',
    official_website: 'Official Website', apply_link: 'Apply Link', notification_link: 'Notification Link'
};

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[character]));
}

function setProgress(current, total) {
    const percent = total > 0 ? Math.round((current / total) * 100) : 0;
    pdfProgress.classList.remove('d-none');
    pdfProgressBar.style.width = percent + '%';
    pdfProgressBar.textContent = percent + '%';
}

async function readPdfText(file) {
    if (!file || file.type !== 'application/pdf') throw new Error('Choose a valid PDF file.');
    if (file.size > 20 * 1024 * 1024) throw new Error('PDF must be 20 MB or smaller.');

    const buffer = await file.arrayBuffer();
    const task = pdfjsLib.getDocument({data: new Uint8Array(buffer)});
    const pdf = await task.promise;
    const pages = [];
    setProgress(0, pdf.numPages);

    for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber++) {
        const page = await pdf.getPage(pageNumber);
        const content = await page.getTextContent();
        let line = '';
        let previousY = null;
        const lines = [];

        content.items.forEach(item => {
            const y = item.transform?.[5] ?? null;
            if (previousY !== null && y !== null && Math.abs(y - previousY) > 4 && line.trim()) {
                lines.push(line.trim());
                line = '';
            }
            line += (line ? ' ' : '') + String(item.str || '');
            previousY = y;
        });
        if (line.trim()) lines.push(line.trim());
        pages.push(lines.join('\n'));
        setProgress(pageNumber, pdf.numPages);
    }

    const text = pages.join('\n\n').trim();
    if (text.length < 100) {
        throw new Error('Very little text was found. This appears to be a scanned/image-only PDF.');
    }
    return text;
}

function showPreview(data, url, jobType, fillEmptyOnly) {
    const fields = data.fields || {};
    const missing = [];
    previewFields.innerHTML = '';

    Object.entries(fieldLabels).forEach(([name, label]) => {
        const value = String(fields[name] || '').trim();
        if (!value) missing.push(label);
        const column = document.createElement('div');
        column.className = 'col-md-6';
        column.innerHTML = `<div class="border rounded-3 p-3 h-100 bg-light"><div class="small fw-bold text-muted mb-1">${escapeHtml(label)}</div><div style="white-space:pre-wrap;word-break:break-word;">${value ? escapeHtml(value) : '<span class="text-danger">Not found</span>'}</div></div>`;
        previewFields.appendChild(column);
    });

    const confidence = Number(data.confidence || 0);
    confidenceBadge.textContent = confidence + '% confidence';
    confidenceBadge.className = 'badge rounded-pill fs-6 ' + (confidence >= 75 ? 'text-bg-success' : confidence >= 50 ? 'text-bg-warning' : 'text-bg-danger');
    missingFields.innerHTML = missing.length
        ? '<strong>Manual completion needed:</strong> ' + escapeHtml(missing.join(', '))
        : '<strong>All major fields were detected.</strong> Still verify everything before publishing.';

    extractedData = {url, jobType, fillEmptyOnly, fields, parser: data.parser || 'free-rule-parser', confidence};
    previewCard.classList.remove('d-none');
    previewCard.scrollIntoView({behavior: 'smooth', block: 'start'});
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    const url = document.getElementById('notificationUrl').value.trim();
    const file = pdfInput.files?.[0] || null;
    const jobType = document.getElementById('jobType').value;
    const fillEmptyOnly = document.getElementById('fillEmptyOnly').checked;

    if (!url && !file) {
        status.innerHTML = '<div class="alert alert-danger mb-0">Paste an official URL or choose a PDF file.</div>';
        return;
    }
    if (url && file) {
        status.innerHTML = '<div class="alert alert-danger mb-0">Use either the URL or PDF upload, not both.</div>';
        return;
    }

    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Reading notification...';
    status.innerHTML = '<div class="alert alert-info mb-0">Reading and parsing the official notification.</div>';
    previewCard.classList.add('d-none');
    pdfProgress.classList.add('d-none');
    extractedData = null;

    try {
        let extractedText = '';
        let sourceName = '';
        if (file) {
            sourceName = file.name;
            extractedText = await readPdfText(file);
        }

        const response = await fetch('ai-import-notification.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({
                url,
                job_type: jobType,
                extracted_text: extractedText,
                source_name: sourceName
            })
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Notification extraction failed.');
        status.innerHTML = '<div class="alert alert-success mb-0"><strong>Extraction complete.</strong> Review the preview below before continuing.</div>';
        showPreview(data, url, jobType, fillEmptyOnly);
    } catch (error) {
        status.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(error.message || error) + '</div>';
    } finally {
        button.disabled = false;
        button.innerHTML = '<i class="bi bi-file-earmark-search me-1"></i> Read &amp; Extract';
    }
});

openAddJobButton.addEventListener('click', () => {
    if (!extractedData) return;
    localStorage.setItem('nn_ai_job_import', JSON.stringify({
        created_at: Date.now(),
        fill_empty_only: extractedData.fillEmptyOnly,
        source_url: extractedData.url,
        job_type: extractedData.jobType,
        parser: extractedData.parser,
        confidence: extractedData.confidence,
        fields: extractedData.fields
    }));
    window.location.href = 'add-job.php?job_type=' + encodeURIComponent(extractedData.jobType) + '&notification_import=1';
});

clearPreviewButton.addEventListener('click', () => {
    extractedData = null;
    previewCard.classList.add('d-none');
    previewFields.innerHTML = '';
    status.innerHTML = '';
    pdfProgress.classList.add('d-none');
});
</script>

<?php include '../includes/footer.php'; ?>

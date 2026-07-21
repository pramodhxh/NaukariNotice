<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$pageTitle = 'AI Notification Import';
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">
    <div class="d-flex align-items-center gap-3 mb-3">
        <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white" style="width:50px;height:50px;background:linear-gradient(135deg,#6f42c1,#0d6efd);font-size:1.35rem;">
            <i class="bi bi-stars"></i>
        </span>
        <div>
            <h2 class="mb-1">AI Notification Import</h2>
            <p class="text-muted mb-0">Paste an official recruitment notification URL. The assistant will prepare Add Job fields for your review.</p>
        </div>
    </div>

    <div class="alert alert-warning">
        <strong>Review required:</strong> AI extraction can make mistakes. Verify dates, vacancy totals, eligibility, fees and links from the official notification before publishing.
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form id="notificationImportForm">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="notificationUrl">Official notification URL</label>
                    <input type="url" class="form-control form-control-lg" id="notificationUrl" placeholder="https://official-site.gov.in/notification.pdf" required>
                    <div class="form-text">Direct PDF links and normal HTML notification pages are supported. Login-protected pages may not work.</div>
                </div>

                <div class="row g-3 mb-3">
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
                            <label class="form-check-label" for="fillEmptyOnly">Fill empty fields only</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary btn-lg" id="extractButton">
                        <i class="bi bi-stars me-1"></i> Extract Notification
                    </button>
                    <a href="add-job.php?job_type=government" class="btn btn-outline-secondary btn-lg">Open Blank Add Job</a>
                </div>
            </form>

            <div id="importStatus" class="mt-4" aria-live="polite"></div>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('notificationImportForm');
    const button = document.getElementById('extractButton');
    const status = document.getElementById('importStatus');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const url = document.getElementById('notificationUrl').value.trim();
        const jobType = document.getElementById('jobType').value;
        const fillEmptyOnly = document.getElementById('fillEmptyOnly').checked;

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Reading notification...';
        status.innerHTML = '<div class="alert alert-info mb-0">Downloading and analysing the official notification. Keep this page open.</div>';

        try {
            const response = await fetch('ai-import-notification.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify({url, job_type: jobType})
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Notification extraction failed.');
            }

            localStorage.setItem('nn_ai_job_import', JSON.stringify({
                created_at: Date.now(),
                fill_empty_only: fillEmptyOnly,
                source_url: url,
                job_type: jobType,
                fields: data.fields || {}
            }));

            status.innerHTML = '<div class="alert alert-success mb-0"><strong>Extraction complete.</strong> Opening Add Job with the suggested details.</div>';
            window.location.href = 'add-job.php?job_type=' + encodeURIComponent(jobType) + '&ai_import=1';
        } catch (error) {
            status.innerHTML = '<div class="alert alert-danger mb-0">' + String(error.message || error) + '</div>';
            button.disabled = false;
            button.innerHTML = '<i class="bi bi-stars me-1"></i> Extract Notification';
        }
    });
})();
</script>

<?php include '../includes/footer.php'; ?>

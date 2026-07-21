<?php
/*
 * Notify IndexNow only after a successful published POST has completed.
 * This runs after the database work and never interrupts the admin workflow.
 */
if (
    ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' &&
    ($publicationStatus ?? '') === 'published' &&
    ($messageType ?? 'success') !== 'danger' &&
    !empty($slug) &&
    defined('SITE_URL')
) {
    require_once dirname(__DIR__, 2) . '/includes/search-engine-notify.php';

    $publicPath = '';
    if (!empty($contentType)) {
        $manualRoutes = [
            'result' => 'result',
            'admit_card' => 'admit-card',
            'answer_key' => 'answer-key',
            'syllabus' => 'syllabus',
            'admission' => 'admission',
            'scholarship' => 'scholarship',
            'scheme' => 'scheme',
            'important_link' => 'important-link',
        ];
        $route = $manualRoutes[(string) $contentType] ?? '';
        if ($route !== '') {
            $publicPath = '/' . $route . '/' . rawurlencode((string) $slug);
        }
    } else {
        $publicPath = '/job/' . rawurlencode((string) $slug);
    }

    if ($publicPath !== '') {
        nnNotifyIndexNow([rtrim((string) SITE_URL, '/') . $publicPath]);
    }
}
?>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if (str_contains(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/admin/jobs/import-notification.php')): ?>
<script>
(() => {
    'use strict';

    const originalFetch = window.fetch.bind(window);
    window.fetch = (input, init = {}) => {
        const target = typeof input === 'string' ? input : String(input?.url || '');
        if (target.includes('ai-import-notification.php') && typeof init.body === 'string') {
            try {
                const payload = JSON.parse(init.body);
                if (typeof payload.extracted_text === 'string' && payload.extracted_text.length > 350000) {
                    payload.extracted_text = payload.extracted_text.slice(0, 350000);
                    init = {...init, body: JSON.stringify(payload)};
                }
            } catch (error) {
                console.warn('Could not reduce notification parser payload.', error);
            }
        }
        return originalFetch(input, init);
    };

    const originalResponseJson = Response.prototype.json;
    Response.prototype.json = async function () {
        const backup = this.clone();
        try {
            return await originalResponseJson.call(this);
        } catch (error) {
            const text = await backup.text();
            if (text.trim() === '') {
                throw new Error('The parser server returned an empty response. The PDF text may be too large or PHP may have stopped unexpectedly. Please try again after refreshing the page.');
            }
            throw new Error('The parser returned an invalid response: ' + text.trim().slice(0, 240));
        }
    };
})();
</script>
<?php endif; ?>

<script>
(() => {
    'use strict';

    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
    }

    toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('show');
        backdrop?.classList.toggle('show');
    });

    backdrop?.addEventListener('click', closeSidebar);

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });

    document.querySelectorAll('.admin-sidebar a').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                closeSidebar();
            }
        });
    });

    const manualContentForm = document.getElementById('manualContentForm');

    if (manualContentForm) {
        const placeholders = {
            download_link: 'Paste the primary download or details URL',
            result_link_2: 'Optional alternate result server URL',
            result_link_3: 'Optional alternate result server URL',
            download_button_text: 'Example: Download Result, View Details',
            apply_link: 'Paste the official online application URL',
            official_website: 'Paste the department or organisation website URL',
            notification_link: 'Paste the direct official notification URL',
            'custom_link_title[]': 'Example: Correction Form',
            'custom_link_text[]': 'Example: Click Here',
            'custom_link_url[]': 'Paste the complete URL, including https://'
        };

        const applyLinkPlaceholders = root => {
            root.querySelectorAll('input[name]').forEach(input => {
                const placeholder = placeholders[input.name];
                if (placeholder && !input.hasAttribute('placeholder')) {
                    input.setAttribute('placeholder', placeholder);
                }
            });
        };

        applyLinkPlaceholders(manualContentForm);

        const observer = new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        applyLinkPlaceholders(node);
                    }
                });
            });
        });

        observer.observe(manualContentForm, { childList: true, subtree: true });
    }

    const jobForm = document.getElementById('jobEditorForm');
    if (jobForm) {
        const rawImport = localStorage.getItem('nn_ai_job_import');
        if (rawImport) {
            try {
                const imported = JSON.parse(rawImport);
                const ageMs = Date.now() - Number(imported.created_at || 0);
                if (ageMs >= 0 && ageMs < 30 * 60 * 1000 && imported.fields) {
                    const fields = imported.fields;
                    const fillEmptyOnly = imported.fill_empty_only !== false;
                    const fieldMap = {
                        job_type: imported.job_type || 'government',
                        title: fields.title,
                        department: fields.department,
                        short_info: fields.short_info,
                        qualification: fields.qualification,
                        vacancies: fields.vacancies,
                        location: fields.location,
                        salary: fields.salary,
                        important_dates_content: fields.important_dates_content,
                        application_fee: fields.application_fee,
                        age_limit: fields.age_limit,
                        how_to_apply: fields.how_to_apply,
                        selection_process: fields.selection_process,
                        important_instructions: fields.important_instructions,
                        start_date: fields.start_date,
                        last_date: fields.last_date,
                        exam_date: fields.exam_date,
                        official_website: fields.official_website,
                        apply_link: fields.apply_link,
                        notification_link: fields.notification_link || imported.source_url
                    };

                    let filled = 0;
                    Object.entries(fieldMap).forEach(([name, value]) => {
                        if (value === undefined || value === null || String(value).trim() === '') return;
                        const input = jobForm.querySelector(`[name="${CSS.escape(name)}"]`);
                        if (!input) return;
                        if (fillEmptyOnly && String(input.value || '').trim() !== '') return;
                        input.value = String(value);
                        input.dispatchEvent(new Event('input', {bubbles: true}));
                        input.dispatchEvent(new Event('change', {bubbles: true}));
                        filled++;
                    });

                    const vacancyRows = Array.isArray(fields.vacancy_rows) ? fields.vacancy_rows : [];
                    if (vacancyRows.length && document.getElementById('addCustomSection')) {
                        document.getElementById('addCustomSection').click();
                        const rows = document.querySelectorAll('#customSectionsContainer .custom-section-row');
                        const row = rows[rows.length - 1];
                        if (row) {
                            const heading = row.querySelector('[name="custom_section_heading[]"]');
                            const content = row.querySelector('[name="custom_section_content[]"]');
                            if (heading) heading.value = 'AI Extracted Vacancy Details — Verify Before Publishing';
                            if (content) {
                                content.value = vacancyRows.map(item => [item.post_name, item.total, item.category, item.eligibility].filter(Boolean).join(' | ')).join('\n');
                            }
                        }
                    }

                    const notice = document.createElement('div');
                    notice.className = 'alert alert-success alert-dismissible fade show';
                    notice.innerHTML = `<strong>AI import applied:</strong> ${filled} fields were filled from the notification. Verify every value before saving or publishing.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
                    jobForm.parentNode.insertBefore(notice, jobForm);
                    localStorage.removeItem('nn_ai_job_import');
                    window.scrollTo({top: 0, behavior: 'smooth'});
                } else {
                    localStorage.removeItem('nn_ai_job_import');
                }
            } catch (error) {
                console.error('AI job import could not be applied.', error);
                localStorage.removeItem('nn_ai_job_import');
            }
        }
    }
})();
</script>
</body>
</html>
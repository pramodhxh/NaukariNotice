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

    const normalizeLines = text => String(text || '')
        .replace(/\r\n?/g, '\n')
        .split(/\n+/)
        .map(line => line.replace(/\s+/g, ' ').trim().replace(/^[\-|•●▪\s]+|[\-|•●▪\s]+$/g, ''))
        .filter(line => line && line.length <= 600)
        .filter((line, index, all) => all.indexOf(line) === index);

    const keywordLines = (lines, keywords, after = 1, limit = 18) => {
        const found = [];
        lines.forEach((line, index) => {
            if (found.length >= limit) return;
            const lower = line.toLowerCase();
            if (!keywords.some(keyword => lower.includes(keyword))) return;
            for (let i = index; i <= Math.min(lines.length - 1, index + after) && found.length < limit; i++) {
                if (!found.includes(lines[i])) found.push(lines[i]);
            }
        });
        return found;
    };

    const firstMatch = (lines, patterns) => {
        for (const line of lines) {
            for (const pattern of patterns) {
                const match = line.match(pattern);
                if (match) return String(match[1] || match[0]).trim();
            }
        }
        return '';
    };

    const parsePdfTextLocally = payload => {
        const lines = normalizeLines(payload.extracted_text);
        if (lines.length < 5) {
            throw new Error('Not enough readable text was found. This may be a scanned/image-only PDF.');
        }

        const dates = keywordLines(lines, ['last date','closing date','application begin','start date','exam date','fee payment','correction','admit card'], 1, 18);
        const fees = keywordLines(lines, ['application fee','examination fee','processing fee','general/obc','sc/st','fee payable'], 2, 16);
        const age = keywordLines(lines, ['age limit','minimum age','maximum age','age relaxation','upper age'], 2, 18);
        const eligibility = keywordLines(lines, ['qualification','educational qualification','eligibility','degree','diploma','class 10','class 12','graduation'], 2, 18);
        const howTo = keywordLines(lines, ['how to apply','mode of application','apply online','application process','steps to apply'], 3, 18);
        const selection = keywordLines(lines, ['selection process','selection procedure','written examination','interview','skill test','merit list'], 2, 14);
        const instructions = keywordLines(lines, ['important instruction','documents required','candidates are advised','before applying'], 2, 12);
        const salary = keywordLines(lines, ['pay scale','salary','remuneration','level in pay matrix'], 1, 8);

        let title = '';
        for (const line of lines.slice(0, 80)) {
            if (line.length >= 12 && line.length <= 190 && /\b(recruitment|vacancy|notification|advertisement|online form|engagement|appointment|bharti)\b/i.test(line)) {
                title = line;
                break;
            }
        }
        if (!title) title = lines.slice(0, 80).find(line => line.length >= 18 && line.length <= 150 && /[A-Za-z]/.test(line)) || '';

        const departmentKeywords = ['ministry','department','commission','board','corporation','university','railway','bank','authority','court','police','army','navy','government of'];
        const department = lines.slice(0, 60).find(line => line.length >= 5 && line.length <= 160 && departmentKeywords.some(keyword => line.toLowerCase().includes(keyword))) || '';

        const vacancies = firstMatch(lines, [
            /(?:total\s+(?:posts?|vacancies)|number\s+of\s+vacancies)\s*[:\-]?\s*(\d{1,7})/i,
            /(\d{1,7})\s+(?:posts?|vacancies)/i
        ]);
        const startDate = firstMatch(dates, [/application\s+(?:begin|start)[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i]);
        const lastDate = firstMatch(dates, [/(?:last|closing)\s+date[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i]);
        const examDate = firstMatch(dates, [/exam(?:ination)?\s+date[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i]);

        const fields = {
            title,
            department,
            short_info: `${department ? department + ' has released ' : ''}${title ? title + '. ' : ''}Candidates should verify all details from the official notification before applying.`.trim(),
            qualification: eligibility.join('\n'),
            vacancies,
            location: '',
            salary: salary.join('\n'),
            important_dates_content: dates.join('\n'),
            application_fee: fees.join('\n'),
            age_limit: [...new Set([...age, ...eligibility])].join('\n'),
            how_to_apply: howTo.join('\n'),
            selection_process: selection.join('\n'),
            important_instructions: instructions.join('\n'),
            start_date: startDate,
            last_date: lastDate,
            exam_date: examDate,
            official_website: '',
            apply_link: '',
            notification_link: '',
            vacancy_rows: []
        };

        const filled = Object.entries(fields).filter(([key, value]) => key !== 'vacancy_rows' && String(value || '').trim() !== '').length;
        return {
            success: true,
            fields,
            parser: 'browser-pdfjs-local-rule-parser',
            source_name: payload.source_name || '',
            confidence: Math.min(100, 20 + (filled * 6)),
            message: 'Local PDF extraction completed. Review every field before publishing.'
        };
    };

    const originalFetch = window.fetch.bind(window);
    window.fetch = async (input, init = {}) => {
        const target = typeof input === 'string' ? input : String(input?.url || '');
        if (target.includes('ai-import-notification.php') && typeof init.body === 'string') {
            try {
                const payload = JSON.parse(init.body);
                if (typeof payload.extracted_text === 'string' && payload.extracted_text.trim() !== '') {
                    const result = parsePdfTextLocally(payload);
                    return new Response(JSON.stringify(result), {
                        status: 200,
                        headers: {'Content-Type': 'application/json; charset=UTF-8'}
                    });
                }
            } catch (error) {
                return new Response(JSON.stringify({success: false, message: error.message || 'Local PDF parsing failed.'}), {
                    status: 422,
                    headers: {'Content-Type': 'application/json; charset=UTF-8'}
                });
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
                throw new Error('The parser server returned an empty response. Please try a direct HTML notification URL or upload the PDF instead.');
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

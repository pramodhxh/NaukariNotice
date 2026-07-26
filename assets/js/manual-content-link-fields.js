document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    var placeholderMap = {
        download_link: 'https://official-site.gov.in/download-or-result-page',
        result_link_2: 'https://official-site.gov.in/result-server-2',
        result_link_3: 'https://official-site.gov.in/result-server-3',
        download_button_text: 'Example: Download Result or View Details',
        apply_link: 'https://official-site.gov.in/apply-online',
        notification_link: 'https://official-site.gov.in/official-notification.pdf',
        official_website: 'https://official-site.gov.in/',
        canonical_url: 'https://www.naukarinotice.in/preferred-page-url',
        custom_link_title: 'Example: Download Exam Schedule',
        custom_link_text: 'Example: Download PDF',
        custom_link_url: 'https://official-site.gov.in/file-or-page'
    };

    var placeholderHosts = ['official-site.gov.in', 'example.com', 'example.org'];
    var urlNames = [
        'download_link',
        'result_link_2',
        'result_link_3',
        'apply_link',
        'notification_link',
        'official_website',
        'canonical_url',
        'custom_link_url[]'
    ];

    function mapKey(input) {
        return input.name === 'custom_link_url[]'
            ? 'custom_link_url'
            : input.name;
    }

    function setPlaceholder(input, key) {
        if (!input) return;
        input.placeholder = placeholderMap[key] || '';
    }

    function normalizeUrl(value) {
        value = String(value || '').trim();
        if (value === '') return '';
        if (/^(?:https?:\/\/|\/|#)/i.test(value)) return value;
        if (/^\/\//.test(value)) return 'https:' + value;
        if (/^www\./i.test(value)) return 'https://' + value;
        if (/^[a-z0-9.-]+\.[a-z]{2,}(?:[\/:?#].*)?$/i.test(value)) {
            return 'https://' + value;
        }
        return value;
    }

    function getUrlProblem(value) {
        value = String(value || '').trim();
        if (value === '') return '';
        if (/^javascript:/i.test(value) || /^data:/i.test(value) || /^vbscript:/i.test(value)) {
            return 'Unsafe URL schemes are not allowed.';
        }
        if (/\s/.test(value)) return 'The URL must not contain spaces.';
        if (value.charAt(0) === '/' || value.charAt(0) === '#') return '';

        try {
            var parsed = new URL(value);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                return 'Use a complete http:// or https:// URL.';
            }
            if (placeholderHosts.indexOf(parsed.hostname.toLowerCase()) !== -1) {
                return 'Replace the example placeholder with the real working URL.';
            }
        } catch (error) {
            return 'Enter the complete working URL, including https://.';
        }
        return '';
    }

    function validateUrlInput(input, showMessage) {
        if (!input) return true;
        input.value = normalizeUrl(input.value);
        var problem = getUrlProblem(input.value);
        input.setCustomValidity(problem);
        input.classList.toggle('is-invalid', problem !== '');
        if (problem === '') input.classList.remove('is-invalid');
        if (showMessage && problem !== '') input.reportValidity();
        return problem === '';
    }

    function prepareUrlInput(input) {
        if (!input || input.dataset.linkFieldReady === '1') return;
        input.dataset.linkFieldReady = '1';
        input.inputMode = 'url';
        input.autocomplete = 'off';
        input.spellcheck = false;
        setPlaceholder(input, mapKey(input));
        input.addEventListener('blur', function () {
            validateUrlInput(input, false);
        });
        input.addEventListener('input', function () {
            if (input.validationMessage) {
                input.setCustomValidity('');
                input.classList.remove('is-invalid');
            }
        });
    }

    function prepareCustomLinkRow(row) {
        if (!row) return;
        var title = row.querySelector('input[name="custom_link_title[]"]');
        var text = row.querySelector('input[name="custom_link_text[]"]');
        var url = row.querySelector('input[name="custom_link_url[]"]');
        setPlaceholder(title, 'custom_link_title');
        setPlaceholder(text, 'custom_link_text');
        prepareUrlInput(url);
    }

    function prepareFields(root) {
        root = root || document;
        urlNames.forEach(function (name) {
            root.querySelectorAll('input[name="' + name + '"]').forEach(prepareUrlInput);
        });
        root.querySelectorAll('input[name="download_button_text"]').forEach(function (input) {
            setPlaceholder(input, 'download_button_text');
        });
        root.querySelectorAll('#customLinksTable tbody tr').forEach(prepareCustomLinkRow);
    }

    prepareFields(document);

    if (window.MutationObserver) {
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches && node.matches('#customLinksTable tbody tr')) prepareCustomLinkRow(node);
                    prepareFields(node);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (!form.querySelector('input[name="download_link"], input[name="notification_link"], #customLinksTable')) return;

        form.addEventListener('submit', function (event) {
            var valid = true;
            form.querySelectorAll('input[name]').forEach(function (input) {
                if (urlNames.indexOf(input.name) !== -1 && !validateUrlInput(input, false)) {
                    valid = false;
                }
            });

            form.querySelectorAll('#customLinksTable tbody tr').forEach(function (row) {
                var title = row.querySelector('input[name="custom_link_title[]"]');
                var text = row.querySelector('input[name="custom_link_text[]"]');
                var url = row.querySelector('input[name="custom_link_url[]"]');
                if (!url || url.value.trim() === '') return;
                if (text && text.value.trim() === '') text.value = 'Open Link';
                if (title && title.value.trim() === '') title.value = 'Important Link';
            });

            if (!valid) {
                event.preventDefault();
                var firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.closest('.form-section')?.classList.remove('is-collapsed');
                    firstInvalid.focus();
                    firstInvalid.reportValidity();
                }
            }
        }, true);
    });
});
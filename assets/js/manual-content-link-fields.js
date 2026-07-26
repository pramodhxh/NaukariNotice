document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    var placeholderMap = {
        download_link: 'https://official-site.gov.in/download-or-result-page',
        result_link_2: 'https://official-site.gov.in/result-server-2',
        result_link_3: 'https://official-site.gov.in/result-server-3',
        apply_link: 'https://official-site.gov.in/apply-online',
        notification_link: 'https://official-site.gov.in/official-notification.pdf',
        official_website: 'https://official-site.gov.in/',
        canonical_url: 'https://www.naukarinotice.in/preferred-page-url',
        custom_link_title: 'Example: Download Exam Schedule',
        custom_link_text: 'Example: Download PDF',
        custom_link_url: 'https://official-site.gov.in/file-or-page'
    };

    function setPlaceholder(input, key) {
        if (!input || input.placeholder) return;
        input.placeholder = placeholderMap[key] || '';
    }

    document.querySelectorAll('input[name="download_link"]').forEach(function (input) {
        setPlaceholder(input, 'download_link');
        input.inputMode = 'url';
    });
    document.querySelectorAll('input[name="result_link_2"]').forEach(function (input) {
        setPlaceholder(input, 'result_link_2');
        input.inputMode = 'url';
    });
    document.querySelectorAll('input[name="result_link_3"]').forEach(function (input) {
        setPlaceholder(input, 'result_link_3');
        input.inputMode = 'url';
    });
    document.querySelectorAll('input[name="apply_link"]').forEach(function (input) {
        setPlaceholder(input, 'apply_link');
        input.inputMode = 'url';
    });
    document.querySelectorAll('input[name="notification_link"]').forEach(function (input) {
        setPlaceholder(input, 'notification_link');
        input.inputMode = 'url';
    });
    document.querySelectorAll('input[name="official_website"]').forEach(function (input) {
        setPlaceholder(input, 'official_website');
        input.inputMode = 'url';
    });
    document.querySelectorAll('input[name="canonical_url"]').forEach(function (input) {
        setPlaceholder(input, 'canonical_url');
        input.inputMode = 'url';
    });

    function prepareCustomLinkRow(row) {
        if (!row) return;
        var title = row.querySelector('input[name="custom_link_title[]"]');
        var text = row.querySelector('input[name="custom_link_text[]"]');
        var url = row.querySelector('input[name="custom_link_url[]"]');
        setPlaceholder(title, 'custom_link_title');
        setPlaceholder(text, 'custom_link_text');
        setPlaceholder(url, 'custom_link_url');
        if (url) url.inputMode = 'url';
    }

    document.querySelectorAll('#customLinksTable tbody tr').forEach(prepareCustomLinkRow);

    var customTable = document.getElementById('customLinksTable');
    if (customTable && window.MutationObserver) {
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1 && node.matches('tr')) prepareCustomLinkRow(node);
                    if (node.nodeType === 1) node.querySelectorAll('tr').forEach(prepareCustomLinkRow);
                });
            });
        }).observe(customTable, { childList: true, subtree: true });
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (!form.querySelector('input[name="download_link"], input[name="notification_link"], #customLinksTable')) return;

        form.addEventListener('submit', function () {
            form.querySelectorAll('#customLinksTable tbody tr').forEach(function (row) {
                var title = row.querySelector('input[name="custom_link_title[]"]');
                var text = row.querySelector('input[name="custom_link_text[]"]');
                var url = row.querySelector('input[name="custom_link_url[]"]');
                if (!url || url.value.trim() === '') return;

                if (text && text.value.trim() === '') text.value = 'Click Here';
                if (title && title.value.trim() === '') {
                    title.value = text && text.value.trim() !== '' ? text.value.trim() : 'Important Link';
                }
            });
        }, true);
    });
});

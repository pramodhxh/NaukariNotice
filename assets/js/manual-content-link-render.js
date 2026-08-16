document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    function isHttpUrl(value) {
        try {
            var url = new URL(String(value || '').trim());
            return url.protocol === 'http:' || url.protocol === 'https:';
        } catch (error) {
            return false;
        }
    }

    document.querySelectorAll('.mc-important-links tbody tr').forEach(function (row) {
        var label = row.querySelector('.link-label');
        var button = row.querySelector('.link-action a.btn');
        if (!label || !button) return;

        var savedLabel = label.textContent.trim();
        var currentButton = button.textContent.trim();

        // Older public rendering hard-coded custom links as "Open Link" even
        // when a different button text was saved in the admin form.
        if (currentButton === 'Open Link' && savedLabel !== '') {
            var icon = button.querySelector('i');
            button.textContent = savedLabel;
            if (icon) button.insertBefore(icon, button.firstChild);
        }

        var href = (button.getAttribute('href') || '').trim();
        var invalid = href === '' || href === '#' || /^javascript:/i.test(href);
        if (invalid) {
            button.classList.add('disabled');
            button.setAttribute('aria-disabled', 'true');
            button.setAttribute('tabindex', '-1');
            button.addEventListener('click', function (event) { event.preventDefault(); });
        }
    });

    /*
     * Job pages allow the Apply Link admin field to contain either a real URL
     * or status text such as "Coming Soon". Never treat plain text as a relative
     * URL: show it as non-clickable status text instead.
     */
    document.querySelectorAll('.important-links-table tbody tr').forEach(function (row) {
        var label = row.querySelector('.link-label');
        var action = row.querySelector('.link-action');
        var link = action ? action.querySelector('a.btn') : null;
        if (!label || !action || !link) return;

        if (label.textContent.trim().toLowerCase() !== 'apply online') return;

        var rawValue = (link.getAttribute('href') || '').trim();
        if (isHttpUrl(rawValue)) return;

        var statusText = rawValue || 'Coming Soon';
        var status = document.createElement('span');
        status.className = 'btn btn-secondary btn-sm disabled';
        status.setAttribute('aria-disabled', 'true');
        status.textContent = statusText;
        link.replaceWith(status);
    });

    // The mobile sticky Apply button must only exist for a genuine web URL.
    document.querySelectorAll('.mobile-sticky-actions a').forEach(function (link) {
        if (link.textContent.trim().toLowerCase() !== 'apply online') return;
        var rawValue = (link.getAttribute('href') || '').trim();
        if (!isHttpUrl(rawValue)) link.remove();
    });

    document.querySelectorAll('.mobile-sticky-actions').forEach(function (bar) {
        if (!bar.querySelector('a')) bar.remove();
    });

    /*
     * Permanent Naukari Notice utility rows for every Government/Private Job.
     * These are presentation-only defaults, so no admin/database workflow is
     * changed and editors do not need to add them to every job manually.
     */
    document.querySelectorAll('.important-links-table tbody').forEach(function (tbody) {
        function hasRow(labelText) {
            var wanted = labelText.toLowerCase();
            return Array.from(tbody.querySelectorAll('tr .link-label')).some(function (label) {
                var value = label.textContent.trim().toLowerCase();
                if (wanted === 'nn image resizer') {
                    return value === 'nn image resizer' || value === 'image resizer';
                }
                return value === wanted;
            });
        }

        function addPermanentRow(labelText, buttonText, href, buttonClass) {
            if (hasRow(labelText)) return;

            var row = document.createElement('tr');
            var labelCell = document.createElement('td');
            var actionCell = document.createElement('td');
            var link = document.createElement('a');

            labelCell.className = 'link-label';
            labelCell.textContent = labelText;

            actionCell.className = 'link-action';
            link.className = 'btn ' + buttonClass + ' btn-sm';
            link.href = href;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = buttonText;

            actionCell.appendChild(link);
            row.appendChild(labelCell);
            row.appendChild(actionCell);
            tbody.appendChild(row);
        }

        addPermanentRow(
            'How to Apply',
            'Watch Video',
            'https://www.youtube.com/@naukarinotice',
            'btn-danger'
        );

        addPermanentRow(
            'NN Image Resizer',
            'Open Tool',
            '/image-resizer.php',
            'btn-primary'
        );
    });
});

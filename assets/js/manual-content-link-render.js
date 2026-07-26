document.addEventListener('DOMContentLoaded', function () {
    'use strict';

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
});

document.addEventListener('DOMContentLoaded', function () {
    var socials = document.querySelector('.nn-footer-v3__socials');
    if (socials && !socials.querySelector('[data-nn-social="youtube"]')) {
        var link = document.createElement('a');
        link.className = 'nn-footer-v3__social nn-footer-v3__social--youtube';
        link.href = 'https://www.youtube.com/@naukarinotice';
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.setAttribute('aria-label', 'YouTube');
        link.setAttribute('data-nn-social', 'youtube');
        link.innerHTML = '<i class="bi bi-youtube"></i><span>YouTube</span>';
        socials.appendChild(link);
    }

    // Use the dedicated private-test login endpoint. It saves the student,
    // closes the session cleanly and redirects without depending on rewrites.
    var privateAccessForm = document.querySelector('form.access-form');
    if (privateAccessForm && privateAccessForm.querySelector('input[name="private_test_login"]')) {
        privateAccessForm.action = 'private-test-login.php';
        privateAccessForm.method = 'post';
    }

    // Keep the Mock Tests navigation button visually identical to other
    // mobile navigation boxes. This overrides older menu-specific sizing.
    if (!document.getElementById('nn-mock-nav-size-fix')) {
        var style = document.createElement('style');
        style.id = 'nn-mock-nav-size-fix';
        style.textContent = [
            '@media (max-width: 991px) {',
            '  .nav-box.mock-mega-root { min-width: 0 !important; }',
            '  .nav-box.mock-mega-root .mock-mega-trigger {',
            '    padding: inherit !important;',
            '    gap: 4px !important;',
            '    font-family: inherit !important;',
            '    font-size: inherit !important;',
            '    font-weight: inherit !important;',
            '    line-height: inherit !important;',
            '  }',
            '  .nav-box.mock-mega-root .mock-mega-trigger > span {',
            '    font-size: inherit !important;',
            '    font-weight: inherit !important;',
            '    line-height: inherit !important;',
            '    letter-spacing: normal !important;',
            '  }',
            '  .nav-box.mock-mega-root .mock-mega-trigger > i:first-child {',
            '    font-size: inherit !important;',
            '  }',
            '  .nav-box.mock-mega-root .mock-mega-trigger .bi-chevron-down {',
            '    font-size: .58em !important;',
            '    margin-left: 1px;',
            '  }',
            '}',
        ].join('\n');
        document.head.appendChild(style);
    }
});
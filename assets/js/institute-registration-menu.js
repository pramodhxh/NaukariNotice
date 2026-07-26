(function () {
    'use strict';

    function wrapMockTestPageInSiteShell() {
        var body = document.body;
        if (!body || body.querySelector(':scope > .site-shell')) return;

        var directMockPage = body.querySelector(':scope > .candidate-page, :scope > .mt-page, :scope > .private-page');
        var topBanner = body.querySelector(':scope > .top-banner');
        if (!directMockPage || !topBanner) return;

        var shell = document.createElement('div');
        shell.className = 'site-shell';
        body.insertBefore(shell, topBanner);

        var node = topBanner;
        while (node) {
            var nextNode = node.nextSibling;
            shell.appendChild(node);
            node = nextNode;
        }
    }

    function initialiseInstituteRegistrationMenu() {
        wrapMockTestPageInSiteShell();

        var mockRoot = document.querySelector('.mock-mega-root');
        if (mockRoot && location.pathname.indexOf('register-institute') !== -1) {
            mockRoot.classList.add('active-nav');
        }

        var column = document.querySelector('.mock-private-column');
        if (column && !column.querySelector('.nn-register-institute-link')) {
            var scrollList = column.querySelector('.mock-scroll-list');
            var link = document.createElement('a');
            link.className = 'mock-feature-link nn-register-institute-link';
            link.href = 'register-institute';
            link.innerHTML = '<span><strong><i class="bi bi-building-add me-1"></i>Register Your Institute</strong><small>संस्थान पंजीकरण अनुरोध भेजें</small></span><i class="bi bi-chevron-right"></i>';
            link.style.borderColor = '#7c3aed';
            link.style.background = 'linear-gradient(135deg,#31204d,#34265d)';
            link.style.marginTop = '0';
            link.style.marginBottom = '7px';

            if (scrollList) column.insertBefore(link, scrollList);
            else {
                var title = column.querySelector('.mock-column-title');
                if (title) title.insertAdjacentElement('afterend', link);
                else column.prepend(link);
            }
        }

        var privateHero = document.querySelector('.private-page .private-hero');
        if (privateHero && !privateHero.querySelector('.nn-private-register-cta')) {
            var cta = document.createElement('a');
            cta.className = 'btn btn-warning mt-3 nn-private-register-cta';
            cta.href = 'register-institute';
            cta.innerHTML = '<i class="bi bi-building-add me-2"></i>Register Your Institute / संस्थान पंजीकरण';
            privateHero.appendChild(cta);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialiseInstituteRegistrationMenu);
    } else {
        initialiseInstituteRegistrationMenu();
    }
})();
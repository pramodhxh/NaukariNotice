document.addEventListener('DOMContentLoaded', function () {
    'use strict';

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
});
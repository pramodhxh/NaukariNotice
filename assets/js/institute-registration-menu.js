document.addEventListener('DOMContentLoaded', function () {
    'use strict';
    var column = document.querySelector('.mock-private-column');
    if (!column || column.querySelector('.nn-register-institute-link')) return;

    var browseLink = column.querySelector('.mock-feature-link');
    var link = document.createElement('a');
    link.className = 'mock-feature-link nn-register-institute-link';
    link.href = 'register-institute.php';
    link.innerHTML = '<span><strong><i class="bi bi-building-add me-1"></i>Register Your Institute</strong><small>संस्थान पंजीकरण अनुरोध भेजें</small></span><i class="bi bi-chevron-right"></i>';
    link.style.borderColor = '#7c3aed';
    link.style.background = 'linear-gradient(135deg,#31204d,#34265d)';

    if (browseLink) browseLink.insertAdjacentElement('afterend', link);
    else column.appendChild(link);
});

document.addEventListener('DOMContentLoaded', function () {
    var socials = document.querySelector('.nn-footer-v3__socials');
    if (!socials || socials.querySelector('[data-nn-social="youtube"]')) return;

    var link = document.createElement('a');
    link.className = 'nn-footer-v3__social nn-footer-v3__social--youtube';
    link.href = 'https://www.youtube.com/@naukarinotice';
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.setAttribute('aria-label', 'YouTube');
    link.setAttribute('data-nn-social', 'youtube');
    link.innerHTML = '<i class="bi bi-youtube"></i><span>YouTube</span>';
    socials.appendChild(link);
});

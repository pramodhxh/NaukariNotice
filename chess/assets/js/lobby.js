(() => {
    'use strict';

    const modals = [...document.querySelectorAll('.arena-modal')];

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        const close = modal.querySelector('.dialog-close');
        if (close) close.focus();
    }

    function closeModal(modal) {
        modal.hidden = true;
        if (!modals.some(item => !item.hidden)) document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-modal]').forEach(button => {
        button.addEventListener('click', () => openModal(button.dataset.modal));
    });

    document.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = button.closest('.arena-modal');
            if (modal) closeModal(modal);
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const modal = modals.find(item => !item.hidden);
        if (modal) closeModal(modal);
    });

    document.querySelector('[data-action="quick"]')?.addEventListener('click', () => {
        window.location.href = 'play-local.php';
    });

    let bet = 250;
    let time = 10;
    let increment = 5;

    function renderSettings() {
        document.getElementById('betValue').textContent = String(bet);
        document.getElementById('winValue').textContent = String(bet * 2);
        document.getElementById('timeValue').textContent = String(time);
        document.getElementById('incrementValue').textContent = String(increment);
    }

    document.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => {
            bet = Math.max(0, Math.min(10000, bet + Number(button.dataset.step)));
            renderSettings();
        });
    });
    document.querySelectorAll('[data-time]').forEach(button => {
        button.addEventListener('click', () => {
            time = Math.max(1, Math.min(60, time + Number(button.dataset.time)));
            renderSettings();
        });
    });
    document.querySelectorAll('[data-increment]').forEach(button => {
        button.addEventListener('click', () => {
            increment = Math.max(0, Math.min(60, increment + Number(button.dataset.increment)));
            renderSettings();
        });
    });

    document.querySelector('.invite-link button')?.addEventListener('click', event => {
        event.currentTarget.textContent = 'Login required';
        window.setTimeout(() => { event.currentTarget.textContent = 'Copy'; }, 1300);
    });

    document.querySelectorAll('.room-card').forEach(card => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.room-card').forEach(item => item.classList.remove('selected'));
            card.classList.add('selected');
            window.setTimeout(() => { window.location.href = 'play-local.php'; }, 250);
        });
    });

    renderSettings();
})();

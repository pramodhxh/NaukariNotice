(() => {
    'use strict';

    const layer = document.getElementById('royalEntrance');
    if (!layer) return;

    const duration = { entering: 5200, wheel: 4100, exiting: 2600 };
    let timer = null;

    function settle() {
        if (timer) window.clearTimeout(timer);
        timer = null;
        layer.className = 'royal-entrance-layer is-idle';
        layer.hidden = false;
    }

    function run(kind, sound = true) {
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
        if (timer) window.clearTimeout(timer);
        timer = null;
        layer.className = 'royal-entrance-layer';
        layer.hidden = false;
        void layer.offsetWidth;
        layer.classList.add(kind === 'entering' ? 'is-entering' : (kind === 'wheel' ? 'is-wheel-spin' : 'is-exiting'));

        if (sound) {
            if (kind === 'exiting') {
                window.NNSound?.play('horse');
            } else {
                window.NNSound?.play('elephant');
                window.setTimeout(() => window.NNSound?.play('horse'), kind === 'wheel' ? 520 : 780);
                window.setTimeout(() => window.NNSound?.play('swordClash'), kind === 'wheel' ? 1700 : 3400);
            }
        }
        timer = window.setTimeout(settle, duration[kind]);
    }

    document.getElementById('spinWheel')?.addEventListener('click', () => run('wheel', true));

    document.getElementById('rewardsModal')?.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => run('exiting', true));
    });

    function react(rider, sound) {
        if (!rider || rider.classList.contains('is-reacting')) return;
        rider.classList.add('is-reacting');
        layer.classList.add('has-character-reaction');
        window.NNSound?.play(sound);
        window.setTimeout(() => {
            rider.classList.remove('is-reacting');
            layer.classList.remove('has-character-reaction');
        }, 1500);
    }

    function bindReaction(selector, sound) {
        const rider = layer.querySelector(selector);
        if (!rider) return;

        rider.querySelectorAll('img').forEach(image => image.draggable = false);
        rider.addEventListener('contextmenu', event => event.preventDefault());
        rider.addEventListener('dragstart', event => event.preventDefault());
        rider.addEventListener('click', () => react(rider, sound));
        rider?.addEventListener('keydown', event => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            react(rider, sound);
        });
    }

    bindReaction('.royal-rider-king', 'elephant');
    bindReaction('.royal-rider-queen', 'horse');

    document.addEventListener('click', event => {
        const queen = layer.querySelector('.royal-rider-queen');
        if (!queen || queen.contains(event.target) || event.target.closest?.('button,a,input,select,textarea')) return;
        const rect = queen.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) return;
        react(queen, 'horse');
    });

    window.setTimeout(() => run('entering', true), 720);
})();

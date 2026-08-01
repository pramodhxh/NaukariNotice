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
        window.NNSound?.play(sound);
        window.setTimeout(() => rider.classList.remove('is-reacting'), 1500);
    }

    function bindReaction(selector, sound) {
        const rider = layer.querySelector(selector);
        rider?.addEventListener('click', () => react(rider, sound));
        rider?.addEventListener('keydown', event => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            react(rider, sound);
        });
    }

    bindReaction('.royal-rider-king', 'elephant');
    bindReaction('.royal-rider-queen', 'horse');

    window.setTimeout(() => run('entering', true), 720);
})();

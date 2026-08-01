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

    window.setTimeout(() => run('entering', true), 720);
})();

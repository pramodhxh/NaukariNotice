(() => {
    'use strict';

    const layer = document.getElementById('royalEntrance');
    if (!layer) return;

    const duration = { entering: 5200, wheel: 4100, exiting: 2600 };
    let timer = null;

    function hide() {
        if (timer) window.clearTimeout(timer);
        timer = null;
        layer.className = 'royal-entrance-layer';
        layer.hidden = true;
    }

    function run(kind, sound = true) {
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
        hide();
        layer.hidden = false;
        void layer.offsetWidth;
        layer.classList.add(kind === 'entering' ? 'is-entering' : (kind === 'wheel' ? 'is-wheel-spin' : 'is-exiting'));

        if (sound) {
            window.NNSound?.play(kind === 'exiting' ? 'horse' : 'elephant');
            window.setTimeout(() => window.NNSound?.play('horse'), kind === 'wheel' ? 520 : 780);
        }
        timer = window.setTimeout(hide, duration[kind]);
    }

    document.getElementById('skipRoyalAnimation')?.addEventListener('click', () => {
        hide();
    });

    document.getElementById('spinWheel')?.addEventListener('click', () => run('wheel', true));

    document.getElementById('rewardsModal')?.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => run('exiting', true));
    });

    window.setTimeout(() => run('entering', false), 720);
})();

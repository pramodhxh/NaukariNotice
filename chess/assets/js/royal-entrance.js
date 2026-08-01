(() => {
    'use strict';

    const layer = document.getElementById('royalEntrance');
    if (!layer) return;

    const DAY_KEY = 'nn_royal_intro_day';
    const duration = { entering: 5200, wheel: 4100, exiting: 2600 };
    let timer = null;

    function localDay() {
        const date = new Date();
        return [date.getFullYear(),String(date.getMonth()+1).padStart(2,'0'),String(date.getDate()).padStart(2,'0')].join('-');
    }

    function setDay() {
        try { localStorage.setItem(DAY_KEY, localDay()); } catch (error) {}
    }

    function playedToday() {
        try { return localStorage.getItem(DAY_KEY) === localDay(); } catch (error) { return false; }
    }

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
        setDay();
        hide();
    });

    document.getElementById('spinWheel')?.addEventListener('click', () => run('wheel', true));

    document.getElementById('rewardsModal')?.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => run('exiting', true));
    });

    if (!playedToday()) {
        setDay();
        window.setTimeout(() => run('entering', false), 720);
    }
})();

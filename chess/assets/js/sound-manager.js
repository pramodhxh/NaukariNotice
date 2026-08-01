(() => {
    'use strict';

    const STORAGE_KEY = 'nn_chess_audio_v2';
    const LEGACY_STORAGE_KEY = 'nn_chess_audio_v1';
    const defaults = {
        effects: true,
        music: false,
        masterVolume: 1,
        effectsVolume: 1,
        musicVolume: 1
    };
    let settings = { ...defaults };
    let context = null;
    let masterGain = null;
    let limiter = null;
    let musicGain = null;
    let effectsGain = null;
    let musicTimer = null;
    let musicStep = 0;

    function clampVolume(value, fallback = 1) {
        const number = Number(value);
        return Number.isFinite(number) ? Math.max(0, Math.min(1, number)) : fallback;
    }

    try {
        const current = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        const legacy = JSON.parse(localStorage.getItem(LEGACY_STORAGE_KEY) || '{}');
        const saved = current || legacy;
        settings = {
            ...defaults,
            effects: typeof saved.effects === 'boolean' ? saved.effects : defaults.effects,
            music: typeof saved.music === 'boolean' ? saved.music : defaults.music,
            masterVolume: current ? clampVolume(saved.masterVolume) : 1,
            effectsVolume: current ? clampVolume(saved.effectsVolume) : 1,
            musicVolume: current ? clampVolume(saved.musicVolume) : 1
        };
    } catch (error) {}

    function save() {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(settings)); } catch (error) {}
        document.dispatchEvent(new CustomEvent('nn:sound-state', { detail: { ...settings } }));
    }

    function ensureContext() {
        if (context) return context;
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!AudioContext) return null;
        context = new AudioContext();
        masterGain = context.createGain();
        limiter = context.createDynamicsCompressor();
        effectsGain = context.createGain();
        musicGain = context.createGain();
        effectsGain.connect(masterGain);
        musicGain.connect(masterGain);
        masterGain.connect(limiter);
        limiter.connect(context.destination);
        limiter.threshold.value = -5;
        limiter.knee.value = 12;
        limiter.ratio.value = 10;
        limiter.attack.value = 0.004;
        limiter.release.value = 0.16;
        masterGain.gain.value = 1;
        applyVolumes();
        return context;
    }

    async function unlock() {
        const ctx = ensureContext();
        if (!ctx) return false;
        if (ctx.state === 'suspended') {
            try { await ctx.resume(); } catch (error) {}
        }
        return ctx.state === 'running';
    }

    function applyVolumes() {
        if (!context) return;
        masterGain.gain.setTargetAtTime(settings.masterVolume * 1.55, context.currentTime, 0.03);
        effectsGain.gain.setTargetAtTime(settings.effects ? settings.effectsVolume * 1.25 : 0, context.currentTime, 0.02);
        musicGain.gain.setTargetAtTime(settings.music ? settings.musicVolume * 1.2 : 0, context.currentTime, 0.08);
    }

    function tone(frequency, duration, options = {}) {
        const ctx = ensureContext();
        if (!ctx || !settings.effects || ctx.state !== 'running') return;
        const start = ctx.currentTime + (options.delay || 0);
        const oscillator = ctx.createOscillator();
        const gain = ctx.createGain();
        oscillator.type = options.type || 'sine';
        oscillator.frequency.setValueAtTime(frequency, start);
        if (options.endFrequency) {
            oscillator.frequency.exponentialRampToValueAtTime(Math.max(20, options.endFrequency), start + duration);
        }
        gain.gain.setValueAtTime(0.0001, start);
        const boostedVolume = Math.min(0.5, (options.volume || 0.16) * 2.35);
        gain.gain.exponentialRampToValueAtTime(boostedVolume, start + Math.min(0.02, duration / 4));
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        oscillator.connect(gain);
        gain.connect(effectsGain);
        oscillator.start(start);
        oscillator.stop(start + duration + 0.02);
    }

    function noise(duration = 0.12, volume = 0.08) {
        const ctx = ensureContext();
        if (!ctx || !settings.effects || ctx.state !== 'running') return;
        const frames = Math.max(1, Math.floor(ctx.sampleRate * duration));
        const buffer = ctx.createBuffer(1, frames, ctx.sampleRate);
        const data = buffer.getChannelData(0);
        for (let index = 0; index < frames; index += 1) {
            data[index] = (Math.random() * 2 - 1) * (1 - index / frames);
        }
        const source = ctx.createBufferSource();
        const filter = ctx.createBiquadFilter();
        const gain = ctx.createGain();
        source.buffer = buffer;
        filter.type = 'bandpass';
        filter.frequency.value = 900;
        filter.Q.value = 0.8;
        gain.gain.value = Math.min(0.45, volume * 2.1);
        source.connect(filter);
        filter.connect(gain);
        gain.connect(effectsGain);
        source.start();
    }

    const sounds = {
        click() {
            tone(330, 0.055, { type: 'triangle', volume: 0.08, endFrequency: 240 });
        },
        move() {
            noise(0.07, 0.055);
            tone(145, 0.09, { type: 'triangle', volume: 0.09, endFrequency: 105 });
        },
        capture() {
            noise(0.16, 0.1);
            tone(115, 0.2, { type: 'sawtooth', volume: 0.11, endFrequency: 58 });
        },
        check() {
            tone(740, 0.12, { type: 'square', volume: 0.1 });
            tone(988, 0.2, { delay: 0.11, type: 'triangle', volume: 0.11 });
        },
        castle() {
            tone(196, 0.12, { type: 'triangle', volume: 0.1 });
            tone(294, 0.14, { delay: 0.1, type: 'triangle', volume: 0.1 });
            tone(392, 0.24, { delay: 0.2, type: 'triangle', volume: 0.12 });
        },
        promotion() {
            [523,659,784,1047].forEach((frequency, index) => {
                tone(frequency, 0.28, { delay: index * 0.09, type: 'triangle', volume: 0.1 });
            });
        },
        gameover() {
            [392,330,262,196].forEach((frequency, index) => {
                tone(frequency, 0.38, { delay: index * 0.16, type: 'triangle', volume: 0.12 });
            });
        },
        invalid() {
            tone(125, 0.14, { type: 'square', volume: 0.06, endFrequency: 90 });
        },
        wheelTick() {
            tone(1080, 0.025, { type: 'square', volume: 0.035, endFrequency: 820 });
        },
        mystery() {
            [392,523,659,880].forEach((frequency, index) => {
                tone(frequency, 0.24, { delay: index * 0.07, type: 'sine', volume: 0.08 });
            });
        },
        coins() {
            [1319,1568,1760,2093,2349].forEach((frequency, index) => {
                tone(frequency, 0.18, { delay: index * 0.055, type: 'sine', volume: 0.055 });
            });
        },
        reward() {
            [523,659,784,1047].forEach((frequency, index) => {
                tone(frequency, 0.34, { delay: index * 0.085, type: 'triangle', volume: 0.11 });
            });
        },
        purchase() {
            tone(440, 0.16, { type: 'sine', volume: 0.08 });
            tone(660, 0.24, { delay: 0.12, type: 'sine', volume: 0.1 });
        }
    };

    function play(name) {
        unlock().then(() => sounds[name]?.());
    }

    function wheelSpin(duration = 4100) {
        unlock().then(() => {
            let elapsed = 0;
            function tick() {
                if (elapsed >= duration) return;
                sounds.wheelTick();
                const delay = 65 + Math.pow(elapsed / duration, 2) * 230;
                elapsed += delay;
                window.setTimeout(tick, delay);
            }
            tick();
        });
    }

    function musicOscillator(frequency, start, duration, volume, type = 'sine', vibrato = false) {
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        oscillator.type = type;
        oscillator.frequency.value = frequency;

        if (vibrato) {
            const lfo = context.createOscillator();
            const lfoGain = context.createGain();
            lfo.frequency.value = 5.2;
            lfoGain.gain.value = 3.6;
            lfo.connect(lfoGain);
            lfoGain.connect(oscillator.frequency);
            lfo.start(start);
            lfo.stop(start + duration);
        }

        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(volume, start + Math.min(0.09, duration / 4));
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        oscillator.connect(gain);
        gain.connect(musicGain);
        oscillator.start(start);
        oscillator.stop(start + duration + 0.02);
    }

    function tablaBeat(start, accented) {
        const oscillator = context.createOscillator();
        const gain = context.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(accented ? 145 : 105, start);
        oscillator.frequency.exponentialRampToValueAtTime(accented ? 58 : 72, start + 0.13);
        gain.gain.setValueAtTime(accented ? 0.13 : 0.085, start);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.2);
        oscillator.connect(gain);
        gain.connect(musicGain);
        oscillator.start(start);
        oscillator.stop(start + 0.22);
    }

    function dholBeat(start, accented) {
        const bass = context.createOscillator();
        const slap = context.createOscillator();
        const gain = context.createGain();
        bass.type = 'sine';
        slap.type = 'triangle';
        bass.frequency.setValueAtTime(accented ? 170 : 125, start);
        bass.frequency.exponentialRampToValueAtTime(accented ? 52 : 70, start + 0.18);
        slap.frequency.setValueAtTime(accented ? 310 : 240, start);
        slap.frequency.exponentialRampToValueAtTime(115, start + 0.09);
        gain.gain.setValueAtTime(accented ? 0.2 : 0.13, start);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.23);
        bass.connect(gain);
        slap.connect(gain);
        gain.connect(musicGain);
        bass.start(start);
        slap.start(start);
        bass.stop(start + 0.24);
        slap.stop(start + 0.12);
    }

    function playMusicNote() {
        if (!context || !settings.music || context.state !== 'running' || document.hidden) return;
        const start = context.currentTime;
        const phraseDuration = 4.2;

        // Strong Sa-Pa tanpura foundation for an Indian arena atmosphere.
        musicOscillator(130.81, start, phraseDuration, 0.12, 'triangle');
        musicOscillator(196.00, start + 0.02, phraseDuration - 0.03, 0.085, 'sine');
        musicOscillator(261.63, start + 0.05, phraseDuration - 0.08, 0.055, 'sine');

        // Original high-energy Krishna-flute-inspired sports melody.
        const phrases = [
            [392.00,440.00,523.25,587.33,659.25,587.33,523.25,440.00,392.00,523.25],
            [329.63,392.00,440.00,523.25,659.25,783.99,659.25,523.25,440.00,392.00],
            [392.00,523.25,587.33,659.25,783.99,659.25,587.33,523.25,440.00,392.00]
        ];
        const melody = phrases[musicStep % phrases.length];
        melody.forEach((frequency, index) => {
            const noteStart = start + 0.08 + index * 0.4;
            musicOscillator(frequency, noteStart, 0.36, index % 5 === 0 ? 0.19 : 0.15, 'sine', true);
            dholBeat(noteStart, index % 5 === 0 || index % 5 === 3);
        });

        // A short rising stadium flourish at the end of each phrase.
        [523.25,659.25,783.99].forEach((frequency, index) => {
            musicOscillator(frequency, start + 3.55 + index * 0.15, 0.48, 0.105, 'triangle', true);
        });
        musicStep += 1;
    }

    function startMusic() {
        if (!settings.music || document.hidden) return;
        unlock().then(() => {
            if (musicTimer) return;
            playMusicNote();
            musicTimer = window.setInterval(playMusicNote, 4200);
        });
    }

    function stopMusic() {
        if (musicTimer) window.clearInterval(musicTimer);
        musicTimer = null;
    }

    function setEffects(enabled) {
        settings.effects = Boolean(enabled);
        applyVolumes();
        save();
        if (settings.effects) play('click');
    }

    function setMusic(enabled) {
        settings.music = Boolean(enabled);
        applyVolumes();
        save();
        if (settings.music) startMusic();
        else stopMusic();
    }

    function setVolume(kind, value) {
        const key = kind + 'Volume';
        if (!['masterVolume','musicVolume','effectsVolume'].includes(key)) return;
        settings[key] = clampVolume(value);
        applyVolumes();
        save();
    }

    function syncControls(root = document) {
        root.querySelectorAll('[data-sound-toggle="effects"]').forEach(control => {
            control.checked = settings.effects;
            control.setAttribute('aria-checked', String(settings.effects));
        });
        root.querySelectorAll('[data-sound-toggle="music"]').forEach(control => {
            control.checked = settings.music;
            control.setAttribute('aria-checked', String(settings.music));
        });
        root.querySelectorAll('[data-volume-control]').forEach(control => {
            const value = settings[control.dataset.volumeControl + 'Volume'] ?? 1;
            control.value = String(Math.round(value * 100));
        });
        root.querySelectorAll('[data-volume-output]').forEach(output => {
            const value = settings[output.dataset.volumeOutput + 'Volume'] ?? 1;
            output.textContent = Math.round(value * 100) + '%';
        });
        root.querySelectorAll('[data-volume-button]').forEach(button => {
            const muted = settings.masterVolume === 0 || (!settings.effects && !settings.music);
            button.textContent = muted ? '🔇' : (settings.masterVolume < 0.55 ? '🔉' : '🔊');
            button.setAttribute('aria-label', muted ? 'Audio muted; open volume controls' : 'Open volume controls');
        });
        root.querySelectorAll('[data-sound-status]').forEach(element => {
            element.textContent = 'Effects ' + (settings.effects ? 'On' : 'Off') + ' · Music ' + (settings.music ? 'On' : 'Off');
        });
    }

    document.addEventListener('change', event => {
        const control = event.target.closest?.('[data-sound-toggle]');
        if (!control) return;
        if (control.dataset.soundToggle === 'effects') setEffects(control.checked);
        if (control.dataset.soundToggle === 'music') setMusic(control.checked);
        syncControls();
    });

    document.addEventListener('input', event => {
        const control = event.target.closest?.('[data-volume-control]');
        if (!control) return;
        setVolume(control.dataset.volumeControl, Number(control.value) / 100);
        syncControls();
    });

    document.addEventListener('nn:sound-state', () => syncControls());
    document.addEventListener('pointerdown', event => {
        unlock().then(() => { if (settings.music) startMusic(); });
        const button = event.target.closest?.('button,a');
        if (button && !button.matches('[data-sound-toggle],.square')) sounds.click();
    }, { passive: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stopMusic();
        else if (settings.music) startMusic();
    });

    const soundModal = document.getElementById('soundSettingsModal');
    document.querySelectorAll('[data-modal="soundSettingsModal"]').forEach(button => {
        button.addEventListener('click', () => {
            if (!soundModal) return;
            soundModal.hidden = false;
            document.body.style.overflow = 'hidden';
            syncControls(soundModal);
            soundModal.querySelector('.dialog-close')?.focus();
        });
    });
    soundModal?.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => {
            soundModal.hidden = true;
            document.body.style.overflow = '';
        });
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && soundModal && !soundModal.hidden) {
            soundModal.hidden = true;
            document.body.style.overflow = '';
        }
    });

    window.NNSound = Object.freeze({
        play,
        wheelSpin,
        unlock,
        startMusic,
        stopMusic,
        setEffects,
        setMusic,
        setVolume,
        getSettings: () => ({ ...settings }),
        syncControls
    });

    syncControls();
})();
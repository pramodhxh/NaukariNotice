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
    const recordedSoundUrls = Object.freeze({
        elephant: 'https://upload.wikimedia.org/wikipedia/commons/4/40/Elephant_voice_-_trumpeting.ogg',
        horse: 'https://upload.wikimedia.org/wikipedia/commons/d/db/Wiehern.ogg'
    });
    const recordedSoundPool = new Map();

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

    function playRecorded(name, volume = 1) {
        if (!settings.effects || !recordedSoundUrls[name]) return;
        let template = recordedSoundPool.get(name);
        if (!template) {
            template = new Audio(recordedSoundUrls[name]);
            template.preload = 'auto';
            template.crossOrigin = 'anonymous';
            recordedSoundPool.set(name, template);
        }
        const audio = template.cloneNode(true);
        audio.volume = Math.min(1, settings.masterVolume * settings.effectsVolume * volume);
        audio.play().catch(() => {});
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
        },
        elephant() {
            playRecorded('elephant', 1);
        },
        horse() {
            playRecorded('horse', 1);
        },
        swordClash() {
            noise(0.22, 0.19);
            [1260,1780,2380].forEach((frequency,index) =>
                tone(frequency,0.7 - index * 0.1,{delay:index * 0.025,type:'triangle',volume:0.2,endFrequency:frequency * 0.62})
            );
            tone(410,0.28,{type:'sawtooth',volume:0.15,endFrequency:150});
            window.setTimeout(() => {
                noise(0.13,0.12);
                tone(1540,0.42,{type:'triangle',volume:0.16,endFrequency:760});
            }, 260);
        }
    };

    function soundProfile() {
        const theme = document.body?.dataset.boardTheme || 'current-default';
        return ['current-default','elegant-classic-2d','royal-wooden-3d','modern-glass-3d'].includes(theme)
            ? theme
            : 'current-default';
    }

    const themedSounds = {
        'elegant-classic-2d': {
            themePreview() {
                [392,440,523.25,659.25].forEach((frequency,index) =>
                    tone(frequency,0.34,{delay:index * 0.09,type:'sine',volume:0.17,endFrequency:frequency * 1.025})
                );
            },
            move() {
                tone(523.25,0.16,{type:'sine',volume:0.16,endFrequency:587.33});
                tone(783.99,0.12,{delay:0.07,type:'sine',volume:0.1});
            },
            capture() {
                noise(0.1,0.075);
                tone(392,0.25,{type:'triangle',volume:0.18,endFrequency:261.63});
                tone(196,0.22,{delay:0.04,type:'sine',volume:0.13,endFrequency:110});
            },
            check() {
                [659.25,783.99,987.77].forEach((frequency,index) =>
                    tone(frequency,0.24,{delay:index * 0.08,type:'sine',volume:0.17})
                );
            },
            castle() {
                [261.63,392,523.25,659.25].forEach((frequency,index) =>
                    tone(frequency,0.3,{delay:index * 0.085,type:'triangle',volume:0.16})
                );
            },
            promotion() {
                [523.25,659.25,783.99,1046.5].forEach((frequency,index) =>
                    tone(frequency,0.38,{delay:index * 0.1,type:'sine',volume:0.19,endFrequency:frequency * 1.03})
                );
            },
            gameover() {
                [783.99,659.25,523.25,392,261.63].forEach((frequency,index) =>
                    tone(frequency,0.45,{delay:index * 0.15,type:'sine',volume:0.19})
                );
            }
        },
        'royal-wooden-3d': {
            themePreview() {
                noise(0.16,0.11);
                [196,293.66,392,587.33].forEach((frequency,index) =>
                    tone(frequency,0.42,{delay:index * 0.1,type:index < 2 ? 'sawtooth' : 'triangle',volume:0.19})
                );
            },
            move() {
                noise(0.08,0.085);
                tone(174.61,0.2,{type:'triangle',volume:0.18,endFrequency:130.81});
                tone(349.23,0.15,{delay:0.04,type:'sawtooth',volume:0.1,endFrequency:293.66});
            },
            capture() {
                noise(0.2,0.14);
                tone(146.83,0.3,{type:'sawtooth',volume:0.2,endFrequency:55});
                tone(293.66,0.22,{delay:0.05,type:'triangle',volume:0.16,endFrequency:98});
            },
            check() {
                [293.66,440,587.33,880].forEach((frequency,index) =>
                    tone(frequency,0.3,{delay:index * 0.075,type:'sawtooth',volume:0.17,endFrequency:frequency * 1.02})
                );
            },
            castle() {
                noise(0.18,0.1);
                [130.81,196,261.63,392].forEach((frequency,index) =>
                    tone(frequency,0.38,{delay:index * 0.1,type:'triangle',volume:0.19})
                );
            },
            promotion() {
                [261.63,392,523.25,659.25,783.99].forEach((frequency,index) =>
                    tone(frequency,0.44,{delay:index * 0.1,type:index % 2 ? 'sawtooth' : 'triangle',volume:0.2})
                );
            },
            gameover() {
                noise(0.28,0.12);
                [523.25,392,293.66,196,130.81].forEach((frequency,index) =>
                    tone(frequency,0.5,{delay:index * 0.16,type:'triangle',volume:0.2})
                );
            }
        },
        'modern-glass-3d': {
            themePreview() {
                [261.63,392,523.25,783.99,1046.5].forEach((frequency,index) =>
                    tone(frequency,0.5,{delay:index * 0.08,type:index % 2 ? 'triangle' : 'sine',volume:0.18,endFrequency:frequency * 1.015})
                );
            },
            move() {
                tone(659.25,0.18,{type:'sine',volume:0.17,endFrequency:987.77});
                tone(1318.51,0.16,{delay:0.05,type:'triangle',volume:0.12,endFrequency:1046.5});
            },
            capture() {
                noise(0.14,0.09);
                tone(987.77,0.26,{type:'triangle',volume:0.18,endFrequency:246.94});
                tone(164.81,0.3,{delay:0.03,type:'sine',volume:0.14,endFrequency:82.41});
            },
            check() {
                [523.25,783.99,1046.5,1567.98].forEach((frequency,index) =>
                    tone(frequency,0.32,{delay:index * 0.07,type:'sine',volume:0.18})
                );
            },
            castle() {
                [196,392,587.33,783.99,1174.66].forEach((frequency,index) =>
                    tone(frequency,0.4,{delay:index * 0.08,type:'triangle',volume:0.18})
                );
            },
            promotion() {
                [392,523.25,783.99,1046.5,1567.98].forEach((frequency,index) =>
                    tone(frequency,0.48,{delay:index * 0.09,type:'sine',volume:0.2})
                );
            },
            gameover() {
                [1046.5,783.99,523.25,392,196].forEach((frequency,index) => {
                    tone(frequency,0.56,{delay:index * 0.15,type:'sine',volume:0.2});
                    tone(frequency / 2,0.6,{delay:index * 0.15,type:'triangle',volume:0.11});
                });
            }
        }
    };

    function play(name) {
        unlock().then(() => {
            const profileSound = themedSounds[soundProfile()]?.[name];
            if (profileSound) profileSound();
            else sounds[name]?.();
        });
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

        const profile = soundProfile();
        const arrangements = {
            'current-default': {
                drone:[130.81,196,261.63], type:'sine', drum:'dhol',
                phrases:[
                    [392,440,523.25,587.33,659.25,587.33,523.25,440,392,523.25],
                    [329.63,392,440,523.25,659.25,783.99,659.25,523.25,440,392]
                ]
            },
            'elegant-classic-2d': {
                drone:[130.81,196,261.63], type:'sine', drum:'tabla',
                phrases:[
                    [392,440,523.25,587.33,659.25,587.33,523.25,440,392,329.63],
                    [329.63,392,440,523.25,587.33,659.25,783.99,659.25,523.25,392]
                ]
            },
            'royal-wooden-3d': {
                drone:[110,164.81,220], type:'triangle', drum:'dhol',
                phrases:[
                    [293.66,349.23,440,523.25,587.33,523.25,440,349.23,293.66,392],
                    [261.63,392,466.16,587.33,698.46,587.33,466.16,392,293.66,261.63]
                ]
            },
            'modern-glass-3d': {
                drone:[130.81,261.63,392], type:'triangle', drum:'tabla',
                phrases:[
                    [523.25,659.25,783.99,1046.5,783.99,659.25,523.25,783.99,1046.5,1318.51],
                    [392,523.25,659.25,783.99,987.77,1174.66,987.77,783.99,659.25,523.25]
                ]
            }
        };
        const arrangement = arrangements[profile] || arrangements['current-default'];

        arrangement.drone.forEach((frequency,index) => {
            musicOscillator(frequency,start + index * 0.025,phraseDuration - index * 0.04,
                index === 0 ? 0.13 : (index === 1 ? 0.09 : 0.06),index === 0 ? 'triangle' : 'sine');
        });

        const melody = arrangement.phrases[musicStep % arrangement.phrases.length];
        melody.forEach((frequency,index) => {
            const noteStart = start + 0.08 + index * 0.4;
            musicOscillator(frequency,noteStart,0.37,index % 5 === 0 ? 0.2 : 0.16,arrangement.type,true);
            if (arrangement.drum === 'tabla') tablaBeat(noteStart,index % 5 === 0 || index % 5 === 3);
            else dholBeat(noteStart,index % 5 === 0 || index % 5 === 3);
        });

        const flourish = profile === 'modern-glass-3d'
            ? [783.99,1046.5,1318.51]
            : (profile === 'royal-wooden-3d' ? [392,523.25,698.46] : [523.25,659.25,783.99]);
        flourish.forEach((frequency,index) => {
            musicOscillator(frequency,start + 3.55 + index * 0.15,0.48,0.115,arrangement.type,true);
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
    document.addEventListener('nn:board-theme-changed', () => {
        stopMusic();
        play('themePreview');
        if (settings.music) startMusic();
    });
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

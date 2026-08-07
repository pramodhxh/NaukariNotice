(() => {
    'use strict';

    if (window.NNSettingsMenu) return;

    let overlay = null;

    function addStyles() {
        if (document.getElementById('nnSettingsMenuStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnSettingsMenuStyles';
        style.textContent = `
            .nn-settings-overlay{position:fixed;inset:0;z-index:10110;display:grid;place-items:start center;padding:72px 12px 12px;background:rgba(18,12,8,.34);backdrop-filter:blur(1.5px);-webkit-backdrop-filter:blur(1.5px)}
            .nn-settings-overlay[hidden]{display:none!important}
            .nn-settings-card{position:relative;width:min(244px,calc(100vw - 26px));border:1px solid rgba(222,180,111,.62);border-radius:12px;background:linear-gradient(180deg,#5a4d40 0%,#3b3129 18%,#2b241f 100%);box-shadow:0 18px 46px rgba(0,0,0,.72),inset 0 1px 0 rgba(255,232,195,.13),inset 0 0 0 1px rgba(75,53,34,.55);color:#f1e4d1;font-family:inherit;overflow:visible}
            .nn-settings-card:before,.nn-settings-card:after{content:'';position:absolute;width:14px;height:14px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#bca27d,#675844 68%);box-shadow:inset 0 0 0 3px #4d4235,0 2px 4px rgba(0,0,0,.45)}
            .nn-settings-card:before{left:-6px;top:-6px}.nn-settings-card:after{left:-6px;bottom:-6px}
            .nn-settings-top{position:relative;padding:8px 11px 7px;background:linear-gradient(180deg,rgba(115,93,67,.25),rgba(45,36,30,.06));border-radius:12px 12px 0 0}
            .nn-settings-title{height:36px;display:grid;place-items:center;border:1px solid rgba(197,157,98,.54);border-radius:8px;background:linear-gradient(180deg,#342b25,#211c19);box-shadow:inset 0 1px rgba(255,255,255,.06),0 2px 5px rgba(0,0,0,.18);color:#ead5b1;font-size:12px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;text-shadow:0 1px 0 #000}
            .nn-settings-close{position:absolute;right:-12px;top:-12px;width:34px;height:34px;border:2px solid #9a7c58;border-radius:50%;background:linear-gradient(180deg,#71604b,#40362d);color:#f4dfbd;font-size:23px;line-height:28px;font-weight:900;cursor:pointer;box-shadow:0 4px 10px rgba(0,0,0,.48),inset 0 1px rgba(255,255,255,.14)}
            .nn-settings-close:active{transform:translateY(1px)}
            .nn-settings-list{padding:5px 7px 7px}
            .nn-settings-row{position:relative;width:100%;min-height:48px;display:flex;align-items:center;gap:11px;padding:0 11px;border:1px solid rgba(190,154,103,.16);border-radius:8px;background:linear-gradient(180deg,rgba(98,83,69,.92),rgba(69,58,49,.94));color:#f4eadc;text-align:left;font:inherit;font-size:13px;font-weight:700;cursor:pointer;box-shadow:inset 0 1px rgba(255,255,255,.045),0 2px 5px rgba(0,0,0,.16);margin-top:5px;transition:transform .12s ease,background .12s ease,border-color .12s ease,box-shadow .12s ease}
            .nn-settings-row:first-child{margin-top:0}
            .nn-settings-row:hover,.nn-settings-row:focus-visible{background:linear-gradient(180deg,#75614e,#514236);border-color:rgba(221,177,106,.42);box-shadow:inset 0 1px rgba(255,255,255,.08),0 3px 8px rgba(0,0,0,.22);outline:none}
            .nn-settings-row:active{transform:translateY(1px)}
            .nn-settings-icon{width:32px;height:32px;flex:0 0 32px;display:grid;place-items:center;border:1px solid rgba(207,165,103,.28);border-radius:50%;background:linear-gradient(180deg,#665544,#45392f);box-shadow:inset 0 1px rgba(255,255,255,.08),0 1px 3px rgba(0,0,0,.24);color:#f7e7c7;font-size:17px;line-height:1;text-shadow:0 1px #2b2119}
            .nn-settings-text{flex:1;min-width:0;letter-spacing:.01em}
            .nn-settings-row:after{content:'›';margin-left:auto;color:#c8a56e;font-size:20px;font-weight:700;opacity:.78}
            .nn-settings-note{min-height:0;margin:0 7px 7px;padding:0 9px;border-radius:7px;background:#2d261f;color:#d9bb87;font-size:10px;text-align:center;transition:.15s ease}
            .nn-settings-note:not(:empty){padding-top:7px;padding-bottom:7px;border:1px solid rgba(201,159,96,.18)}
            @media(max-width:699.98px){.nn-settings-overlay{padding-top:64px;backdrop-filter:none;-webkit-backdrop-filter:none}.nn-settings-card{width:min(238px,calc(100vw - 20px));border-radius:10px}.nn-settings-row{min-height:46px}.nn-settings-icon{width:30px;height:30px;flex-basis:30px;font-size:16px}}
            @media(max-width:380px){.nn-settings-overlay{padding-top:58px}.nn-settings-card{width:min(232px,calc(100vw - 16px))}.nn-settings-row{min-height:44px;padding:0 10px}}
        `;
        document.head.appendChild(style);
    }

    function build() {
        if (overlay) return;
        addStyles();
        overlay = document.createElement('div');
        overlay.className = 'nn-settings-overlay';
        overlay.hidden = true;
        overlay.innerHTML = `
            <section class="nn-settings-card" role="dialog" aria-modal="true" aria-label="Settings">
                <div class="nn-settings-top">
                    <div class="nn-settings-title">SETTING</div>
                    <button class="nn-settings-close" type="button" aria-label="Close settings">×</button>
                </div>
                <div class="nn-settings-list">
                    <button class="nn-settings-row" type="button" data-nn-setting="invite"><span class="nn-settings-icon">♟+</span><span class="nn-settings-text">Invite</span></button>
                    <button class="nn-settings-row" type="button" data-nn-setting="pm"><span class="nn-settings-icon">✉</span><span class="nn-settings-text">Private message</span></button>
                    <button class="nn-settings-row" type="button" data-nn-setting="wheel"><span class="nn-settings-icon">◎</span><span class="nn-settings-text">Lucky wheel</span></button>
                    <button class="nn-settings-row" type="button" data-nn-setting="sound"><span class="nn-settings-icon">◀</span><span class="nn-settings-text">Sound</span></button>
                    <button class="nn-settings-row" type="button" data-nn-setting="support"><span class="nn-settings-icon">◉</span><span class="nn-settings-text">Support</span></button>
                </div>
                <div class="nn-settings-note" role="status" aria-live="polite"></div>
            </section>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.nn-settings-close')?.addEventListener('click', close);
        overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
        overlay.querySelectorAll('[data-nn-setting]').forEach(button => button.addEventListener('click', () => activate(button.dataset.nnSetting || '')));
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !overlay.hidden) close(); });
    }

    function setNote(text) {
        const note = overlay?.querySelector('.nn-settings-note');
        if (note) note.textContent = text;
    }

    function findFeatureTrigger(labels) {
        const wanted = labels.map(label => label.toLowerCase());
        return [...document.querySelectorAll('[data-feature-label]')].find(el => wanted.includes(String(el.dataset.featureLabel || '').trim().toLowerCase())) || null;
    }

    function clickExisting(element) {
        if (!element) return false;
        close();
        window.setTimeout(() => element.click(), 0);
        return true;
    }

    function activate(action) {
        setNote('');
        if (action === 'sound') {
            const trigger = [...document.querySelectorAll('[data-volume-button],[data-modal="soundSettingsModal"]')]
                .find(el => !el.closest('.nn-settings-card'));
            if (!clickExisting(trigger)) setNote('Sound settings are unavailable on this screen.');
            return;
        }
        if (action === 'invite') {
            const trigger = findFeatureTrigger(['Invite', 'Play with friend', 'Friend invite']);
            if (!clickExisting(trigger)) setNote('Invite will be available here when the invite screen is connected.');
            return;
        }
        if (action === 'pm') {
            if (window.NNPrivateMessages?.open) {
                close();
                window.setTimeout(() => window.NNPrivateMessages.open(), 0);
            } else {
                setNote('Private messages are temporarily unavailable.');
            }
            return;
        }
        if (action === 'wheel') {
            const trigger = findFeatureTrigger(['Lucky wheel', 'Lucky Wheel', 'Wheel']);
            if (!clickExisting(trigger)) setNote('Lucky Wheel is not available on this screen yet.');
            return;
        }
        if (action === 'support') {
            const trigger = findFeatureTrigger(['Support', 'Help']);
            if (!clickExisting(trigger)) setNote('Support section is not available on this screen yet.');
        }
    }

    function open() {
        build();
        setNote('');
        overlay.hidden = false;
    }

    function close() {
        if (overlay) overlay.hidden = true;
    }

    function loadUnreadBadge() {
        if (window.NNPrivateMessageGearBadge || document.querySelector('script[data-nn-pm-gear-badge]')) return;
        const script = document.createElement('script');
        script.src = 'assets/js/private-message-gear-badge.js?v=20260807-3';
        script.async = true;
        script.dataset.nnPmGearBadge = '1';
        document.head.appendChild(script);
    }

    document.addEventListener('click', event => {
        const gear = event.target.closest('[data-board-settings]');
        if (!gear) return;
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
        open();
    }, true);

    build();
    window.NNSettingsMenu = Object.freeze({ open, close });
    loadUnreadBadge();
})();
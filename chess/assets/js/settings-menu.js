(() => {
    'use strict';

    if (window.NNSettingsMenu) return;

    let overlay = null;

    function addStyles() {
        if (document.getElementById('nnSettingsMenuStyles')) return;
        const style = document.createElement('style');
        style.id = 'nnSettingsMenuStyles';
        style.textContent = `
            .nn-settings-overlay{position:fixed;inset:0;z-index:10110;display:grid;place-items:start center;padding:78px 12px 12px;background:rgba(0,0,0,.46)}
            .nn-settings-overlay[hidden]{display:none!important}
            .nn-settings-card{position:relative;width:min(226px,calc(100vw - 28px));border:2px solid #5f513f;border-radius:7px;background:linear-gradient(180deg,#51473c,#383129);box-shadow:0 15px 38px rgba(0,0,0,.68),inset 0 0 0 1px rgba(211,190,155,.13);color:#eee2cf;font-family:inherit;overflow:visible}
            .nn-settings-card:before,.nn-settings-card:after{content:'';position:absolute;width:17px;height:17px;border-radius:50%;background:#82725f;box-shadow:inset 0 0 0 4px #554a3d,0 1px 2px rgba(0,0,0,.4)}
            .nn-settings-card:before{left:-7px;top:-7px}.nn-settings-card:after{left:-7px;bottom:-7px}
            .nn-settings-top{position:relative;padding:7px 12px 9px}
            .nn-settings-title{height:34px;display:grid;place-items:center;border:2px solid #73624e;border-radius:5px;background:#292522;box-shadow:inset 0 1px rgba(255,255,255,.06);color:#b4a48f;font-size:13px;letter-spacing:.03em;text-transform:uppercase}
            .nn-settings-close{position:absolute;right:-14px;top:-13px;width:34px;height:34px;border:3px solid #766652;border-radius:50%;background:#453d34;color:#d6c4a9;font-size:25px;line-height:26px;font-weight:900;cursor:pointer;box-shadow:0 2px 6px rgba(0,0,0,.4)}
            .nn-settings-list{border-top:1px solid rgba(28,23,18,.6)}
            .nn-settings-row{width:100%;min-height:44px;display:flex;align-items:center;gap:10px;padding:0 13px;border:0;border-bottom:1px solid #28221d;background:linear-gradient(180deg,#51483f,#443c34);color:#f1e7d7;text-align:left;font:inherit;font-size:13px;font-weight:700;cursor:pointer;box-shadow:inset 0 1px rgba(255,255,255,.035)}
            .nn-settings-row:hover,.nn-settings-row:focus-visible{background:linear-gradient(180deg,#5d5145,#4b4036);outline:none}
            .nn-settings-row:last-child{border-bottom:0}
            .nn-settings-icon{width:28px;flex:0 0 28px;display:grid;place-items:center;color:#f0eee8;font-size:22px;line-height:1}
            .nn-settings-text{flex:1;min-width:0}
            .nn-settings-note{min-height:0;padding:0 11px;background:#2f2923;color:#d8bd8e;font-size:10px;text-align:center;transition:.15s ease}
            .nn-settings-note:not(:empty){padding-top:7px;padding-bottom:7px;border-top:1px solid #241f1a}
            @media(max-width:380px){.nn-settings-overlay{padding-top:70px}.nn-settings-card{width:min(226px,calc(100vw - 20px))}}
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
})();

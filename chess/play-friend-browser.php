<?php
declare(strict_types=1);

ob_start();
require __DIR__ . '/play-friend.php';
$html = (string) ob_get_clean();

$isAndroidShell = stripos((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'NNChessArenaAndroid/') !== false;
if ($isAndroidShell) {
    echo $html;
    exit;
}

$style = <<<'HTML'
<link rel="stylesheet" href="assets/css/private-waiting-room.css?v=20260803-2">
<style id="nn-private-button-click-fix">
.nn-private-waiting-overlay {
    pointer-events: none;
    visibility: hidden;
}
body.nn-private-waiting-open .nn-private-waiting-overlay:not([hidden]) {
    pointer-events: auto;
    visibility: visible;
}
body:not(.nn-private-waiting-open) .table-type-switch,
body:not(.nn-private-waiting-open) .table-type {
    position: relative;
    z-index: 60;
    pointer-events: auto !important;
    touch-action: manipulation;
}
</style>
HTML;

$script = <<<'HTML'
<script id="nn-private-button-click-script">
(() => {
    'use strict';
    if (window.__NN_PRIVATE_BUTTON_CLICK_FIX__) return;
    window.__NN_PRIVATE_BUTTON_CLICK_FIX__ = true;

    const selector = '.table-type[data-visibility]';

    function selectButton(button) {
        if (!(button instanceof HTMLElement)) return;
        const visibility = button.dataset.visibility === 'private' ? 'private' : 'public';
        window.__NN_FRIEND_TABLE_VISIBILITY__ = visibility;
        document.querySelectorAll(selector).forEach(item => {
            const active = item === button;
            item.classList.toggle('active', active);
            item.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    document.addEventListener('pointerup', event => {
        const button = event.target instanceof Element ? event.target.closest(selector) : null;
        if (button) selectButton(button);
    }, true);

    document.addEventListener('click', event => {
        const button = event.target instanceof Element ? event.target.closest(selector) : null;
        if (button) selectButton(button);
    }, true);

    const initial = document.querySelector(selector + '.active') || document.querySelector(selector);
    if (initial) selectButton(initial);

    const nativeFetch = window.fetch.bind(window);
    window.fetch = (input, init = {}) => {
        const url = typeof input === 'string' ? input : String(input?.url || '');
        const method = String(init?.method || 'GET').toUpperCase();
        if (/api\/v1\/friend-tables\.php(?:\?|$)/.test(url) && method === 'POST' && typeof init.body === 'string') {
            try {
                const payload = JSON.parse(init.body);
                const active = document.querySelector(selector + '.active');
                const selected = active?.dataset.visibility === 'private'
                    ? 'private'
                    : (window.__NN_FRIEND_TABLE_VISIBILITY__ === 'private' ? 'private' : 'public');
                payload.visibility = selected;
                init = { ...init, body: JSON.stringify(payload) };
            } catch (error) {
                // Keep the original request unchanged when the body is not JSON.
            }
        }
        return nativeFetch(input, init);
    };
})();
</script>
<script src="assets/js/private-waiting-room.js?v=20260803-2"></script>
HTML;

$headPosition = stripos($html, '</head>');
if ($headPosition !== false) {
    $html = substr_replace($html, $style . "\n", $headPosition, 0);
}

$bodyPosition = stripos($html, '</body>');
if ($bodyPosition !== false) {
    $html = substr_replace($html, $script . "\n", $bodyPosition, 0);
}

echo $html;

(() => {
    'use strict';

    if (window.NNGuestCapabilities) return;

    function upgradeClientView(player) {
        if (!player || typeof player !== 'object') return player;
        if (String(player.accountType || 'guest') !== 'guest') return player;

        // Keep the database identity as "guest" for future Google/Facebook
        // account merging, but stop legacy client-side feature gates from
        // treating this persistent remembered player as anonymous.
        player.accountType = 'persistent_guest';
        player.isPersistentGuest = true;
        return player;
    }

    window.addEventListener('nn:player-session', event => {
        if (event?.detail?.state !== 'authenticated') return;
        upgradeClientView(event.detail.player);
    });

    // Cover pages where the session finished before this helper loaded.
    queueMicrotask(() => upgradeClientView(window.NNChessSession?.getPlayer?.()));

    window.NNGuestCapabilities = Object.freeze({ upgradeClientView });
})();

(() => {
    'use strict';

    if (document.getElementById('nnPrivateMessageMobileCompact')) return;

    const style = document.createElement('style');
    style.id = 'nnPrivateMessageMobileCompact';
    style.textContent = `
    @media (max-width:699.98px) {
        .nn-pm-card:not(.nn-pm-mobile-keyboard) [data-pm-content] {
            display:block!important;
            flex:none!important;
            min-height:0!important;
            overflow:visible!important;
        }

        .nn-pm-card:not(.nn-pm-mobile-keyboard) .nn-pm-thread {
            display:block!important;
            flex:none!important;
            min-height:180px!important;
            max-height:min(360px,calc(100dvh - 180px))!important;
            overflow-x:hidden!important;
            overflow-y:auto!important;
        }

        .nn-pm-card:not(.nn-pm-mobile-keyboard) .nn-pm-compose {
            position:relative!important;
            flex:none!important;
        }

        .nn-pm-card.nn-pm-mobile-keyboard [data-pm-content] {
            display:flex!important;
            flex:1 1 auto!important;
            flex-direction:column!important;
            min-height:0!important;
            overflow:hidden!important;
        }

        .nn-pm-card.nn-pm-mobile-keyboard .nn-pm-thread {
            flex:1 1 auto!important;
            min-height:80px!important;
            max-height:none!important;
            overflow-x:hidden!important;
            overflow-y:auto!important;
        }

        .nn-pm-card.nn-pm-mobile-keyboard .nn-pm-compose {
            flex:0 0 auto!important;
            position:relative!important;
            z-index:3!important;
        }
    }
    `;

    document.head.appendChild(style);
})();

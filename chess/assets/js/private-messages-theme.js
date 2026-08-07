(() => {
    'use strict';

    if (document.getElementById('nnPrivateMessagesTheme')) return;

    const style = document.createElement('style');
    style.id = 'nnPrivateMessagesTheme';
    style.textContent = `
    .nn-pm-overlay{
        background:rgba(18,13,9,.34)!important;
        backdrop-filter:blur(1.5px);
        -webkit-backdrop-filter:blur(1.5px)
    }
    .nn-pm-card{
        border:1px solid rgba(216,174,104,.58)!important;
        border-radius:11px!important;
        background:linear-gradient(180deg,#51463b 0%,#342c25 22%,#251f1b 100%)!important;
        box-shadow:0 18px 46px rgba(0,0,0,.72),inset 0 1px 0 rgba(255,230,190,.12),inset 0 0 0 1px rgba(76,55,35,.5)!important
    }
    .nn-pm-top{
        padding:7px 9px 6px!important;
        background:linear-gradient(180deg,rgba(105,87,67,.38),rgba(45,37,31,.18))
    }
    .nn-pm-title{
        height:32px!important;
        border:1px solid rgba(191,153,98,.48)!important;
        border-radius:8px!important;
        background:linear-gradient(180deg,#342b25,#211c19)!important;
        color:#ead7b7!important;
        font-size:11px!important;
        font-weight:700;
        letter-spacing:.2px;
        text-shadow:0 1px 0 #000
    }
    .nn-pm-close{
        right:-4px!important;
        top:-6px!important;
        width:31px!important;
        height:31px!important;
        border:2px solid #9b805f!important;
        background:linear-gradient(180deg,#6d5d4a,#3c342c)!important;
        color:#f3dfbd!important;
        box-shadow:0 3px 9px rgba(0,0,0,.46),inset 0 1px 0 rgba(255,255,255,.14)
    }
    .nn-pm-thread-head{
        grid-template-columns:30px 30px minmax(0,1fr) 30px 30px!important;
        gap:5px!important;
        padding:6px 7px!important;
        border-top:1px solid rgba(194,155,94,.22)!important;
        border-bottom:1px solid rgba(31,24,19,.9)!important;
        background:linear-gradient(180deg,#55473a,#3c322a)!important;
        box-shadow:inset 0 1px rgba(255,255,255,.04)
    }
    .nn-pm-thread-btn{
        height:29px!important;
        border:1px solid rgba(181,145,91,.52)!important;
        border-radius:7px!important;
        background:linear-gradient(180deg,#76614c,#493c31)!important;
        color:#f0dcc0!important;
        box-shadow:inset 0 1px rgba(255,255,255,.1),0 1px 2px rgba(0,0,0,.35)
    }
    .nn-pm-thread-btn:not(:disabled):active{transform:translateY(1px)}
    .nn-pm-peer{
        height:29px!important;
        border:1px solid rgba(191,151,90,.45)!important;
        border-radius:7px!important;
        background:linear-gradient(180deg,#705c49,#4d3f34)!important;
        color:#ffe5b9!important;
        font-size:10px!important;
        font-weight:800;
        letter-spacing:.25px;
        text-shadow:0 1px #2b2018;
        box-shadow:inset 0 1px rgba(255,255,255,.08)
    }
    .nn-pm-thread{
        padding:12px 9px 10px!important;
        background:
            radial-gradient(circle at 20% 0%,rgba(174,125,69,.07),transparent 36%),
            linear-gradient(180deg,rgba(31,26,22,.98),rgba(24,20,17,.98))!important;
        scrollbar-color:#89745b #2a231d;
        scrollbar-width:thin
    }
    .nn-pm-bubble{
        position:relative;
        max-width:82%!important;
        margin:0 0 11px!important;
        padding:8px 10px 7px!important;
        border:1px solid rgba(187,157,119,.18);
        border-radius:4px 12px 12px 12px!important;
        background:linear-gradient(145deg,#61584f,#4c453e)!important;
        box-shadow:0 3px 8px rgba(0,0,0,.22),inset 0 1px rgba(255,255,255,.045)!important
    }
    .nn-pm-bubble.incoming:before{
        content:'';
        position:absolute;
        left:-5px;
        top:0;
        border-top:8px solid #61584f;
        border-left:6px solid transparent
    }
    .nn-pm-bubble.outgoing{
        margin-left:auto!important;
        border-radius:12px 4px 12px 12px!important;
        background:linear-gradient(145deg,#9a742f,#6f4d20)!important;
        border-color:rgba(244,199,104,.48)!important;
        box-shadow:0 3px 9px rgba(0,0,0,.24),inset 0 1px rgba(255,236,180,.13)!important
    }
    .nn-pm-bubble.outgoing:after{
        content:'';
        position:absolute;
        right:-5px;
        top:0;
        border-top:8px solid #9a742f;
        border-right:6px solid transparent
    }
    .nn-pm-bubble-meta{
        min-height:10px;
        margin:0 0 3px!important;
        justify-content:flex-end!important
    }
    .nn-pm-bubble-time{
        color:#c4b8aa!important;
        font-size:8px!important;
        letter-spacing:.1px;
        opacity:.9
    }
    .nn-pm-bubble.outgoing .nn-pm-bubble-time{color:#f3d99e!important}
    .nn-pm-bubble-text{
        color:#fff8ee!important;
        font-size:12.5px!important;
        line-height:1.4!important;
        text-align:left!important;
        text-shadow:0 1px rgba(0,0,0,.18)
    }
    .nn-pm-bubble.outgoing .nn-pm-bubble-text{
        color:#fffaf0!important;
        text-align:left!important;
        text-shadow:0 1px rgba(63,39,8,.28)
    }
    .nn-pm-status:not(:empty){
        padding:4px 8px!important;
        background:#2c251f;
        border-top:1px solid rgba(255,255,255,.025)
    }
    .nn-pm-compose{
        grid-template-columns:minmax(0,1fr) 38px!important;
        gap:6px!important;
        padding:7px 7px max(8px,env(safe-area-inset-bottom))!important;
        border-top:1px solid rgba(188,149,90,.28)!important;
        background:linear-gradient(180deg,#392f28,#28211c)!important;
        box-shadow:0 -5px 14px rgba(0,0,0,.2)
    }
    .nn-pm-compose input{
        height:36px!important;
        border:1px solid rgba(190,154,103,.55)!important;
        border-radius:8px!important;
        background:#211c18!important;
        color:#fff7e9!important;
        padding:0 11px!important;
        font-size:16px!important;
        box-shadow:inset 0 2px 5px rgba(0,0,0,.34),0 1px rgba(255,255,255,.03)
    }
    .nn-pm-compose input::placeholder{color:#958777!important;opacity:1}
    .nn-pm-compose input:focus{
        border-color:#d2a35f!important;
        box-shadow:0 0 0 2px rgba(210,163,95,.12),inset 0 2px 5px rgba(0,0,0,.34)!important
    }
    .nn-pm-compose button{
        width:36px!important;
        height:36px!important;
        align-self:center;
        border:1px solid rgba(207,159,85,.55)!important;
        border-radius:50%!important;
        background:linear-gradient(180deg,#c88c3f,#8b5927)!important;
        color:#fff4d7!important;
        font-size:18px!important;
        line-height:32px!important;
        transform:none!important;
        box-shadow:0 3px 8px rgba(0,0,0,.3),inset 0 1px rgba(255,255,255,.2)
    }
    .nn-pm-compose button:active{transform:translateY(1px)!important}
    .nn-pm-list{background:linear-gradient(180deg,#342c26,#28221d)!important}
    .nn-pm-row{
        margin:4px 5px;
        padding:8px 34px 8px 9px!important;
        border:1px solid rgba(185,151,106,.12)!important;
        border-radius:7px;
        background:linear-gradient(180deg,rgba(105,91,77,.58),rgba(70,61,53,.62))!important
    }
    .nn-pm-row.unread{
        border-color:rgba(226,188,91,.34)!important;
        box-shadow:inset 3px 0 #d7aa50
    }
    @media(max-width:699.98px){
        .nn-pm-overlay{backdrop-filter:none;-webkit-backdrop-filter:none}
        .nn-pm-card{
            border-radius:9px!important;
            max-height:calc(100dvh - 12px)!important
        }
        .nn-pm-card [data-pm-content]{
            display:flex!important;
            flex:1 1 auto!important;
            flex-direction:column!important;
            min-height:0!important;
            overflow:hidden!important
        }
        .nn-pm-top,
        .nn-pm-thread-head,
        .nn-pm-status,
        .nn-pm-compose{
            flex:0 0 auto!important
        }
        .nn-pm-thread{
            flex:1 1 auto!important;
            min-height:0!important;
            max-height:none!important;
            padding:10px 10px 8px!important;
            overflow-x:hidden!important;
            overflow-y:auto!important;
            overscroll-behavior:contain;
            -webkit-overflow-scrolling:touch
        }
        .nn-pm-bubble{
            max-width:82%!important;
            margin-bottom:9px!important;
            box-sizing:border-box
        }
        .nn-pm-bubble.incoming{margin-left:5px!important}
        .nn-pm-bubble.outgoing{margin-right:5px!important}
        .nn-pm-compose{
            position:relative!important;
            z-index:3!important;
            width:100%!important;
            box-sizing:border-box!important;
            flex-shrink:0!important
        }
        .nn-pm-compose button{
            display:grid!important;
            place-items:center!important;
            visibility:visible!important;
            opacity:1!important;
            flex-shrink:0!important
        }
    }
    `;
    document.head.appendChild(style);
})();

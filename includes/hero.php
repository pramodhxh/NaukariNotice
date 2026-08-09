<section class="nn-chess-home-hero" aria-label="NN Chess Arena">
    <style>
        .nn-chess-home-hero{position:relative;overflow:hidden;background:linear-gradient(112deg,#760d33 0%,#9f1045 37%,#3a173e 72%,#15152f 100%);color:#fff;border-bottom:1px solid rgba(255,255,255,.12)}
        .nn-chess-home-hero:before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 18% 72%,rgba(255,54,93,.38),transparent 24%),radial-gradient(circle at 63% 28%,rgba(140,40,255,.24),transparent 30%),linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:auto,auto,38px 38px,38px 38px;pointer-events:none}
        .nn-chess-home-hero .nn-chess-wrap{position:relative;z-index:1;display:grid;grid-template-columns:250px minmax(0,1fr) 330px;align-items:center;gap:28px;min-height:290px;padding:24px 22px}
        .nn-chess-art{position:relative;height:245px;display:flex;align-items:flex-end;justify-content:center;filter:drop-shadow(0 18px 25px rgba(0,0,0,.45))}
        .nn-chess-art:after{content:"";position:absolute;left:12px;right:12px;bottom:10px;height:65px;background:linear-gradient(135deg,rgba(255,31,73,.22),rgba(112,20,77,.06));transform:skewX(-18deg);border-radius:18px;box-shadow:0 0 38px rgba(255,49,82,.35)}
        .nn-chess-king{position:relative;z-index:2;font-family:"Times New Roman",serif;font-size:205px;line-height:.82;color:#f5b728;text-shadow:0 2px 0 #fff1a6,0 5px 0 #9b5200,0 10px 20px rgba(0,0,0,.55),0 0 28px rgba(255,177,35,.38);transform:scaleX(.72)}
        .nn-chess-knight{position:absolute;z-index:3;right:18px;bottom:8px;font-family:"Times New Roman",serif;font-size:118px;line-height:1;color:#d7d9df;text-shadow:0 3px 0 #fff,0 7px 0 #6c6f79,0 10px 18px rgba(0,0,0,.55);transform:rotate(70deg) scaleX(.78)}
        .nn-chess-copy{align-self:center;min-width:0}
        .nn-chess-new{display:inline-flex;align-items:center;padding:4px 13px;margin-bottom:7px;border:1px solid rgba(255,212,79,.55);border-radius:999px;color:#ffd64b;font-size:11px;font-weight:900;letter-spacing:.6px}
        .nn-chess-title{margin:0;color:#fff;font-size:38px;font-weight:900;line-height:1.05;letter-spacing:-.5px}.nn-chess-title span{color:#ffc72c}
        .nn-chess-tagline{margin:7px 0 8px;color:#ffc72c;font-size:19px;font-weight:800;line-height:1.25}
        .nn-chess-desc{max-width:560px;margin:0 0 15px;color:#fff;font-size:13px;line-height:1.55}
        .nn-chess-features{display:flex;gap:24px;align-items:flex-start;flex-wrap:wrap}
        .nn-chess-feature{display:flex;flex-direction:column;align-items:center;gap:5px;color:#fff;font-size:10px;font-weight:700;text-align:center;text-decoration:none}
        .nn-chess-feature i{display:grid;place-items:center;width:47px;height:47px;border:1px solid rgba(255,255,255,.28);border-radius:50%;background:rgba(19,14,41,.28);font-size:22px;color:#fff}
        .nn-chess-side{display:flex;flex-direction:column;gap:16px;align-items:stretch}
        .nn-chess-stats{display:grid;grid-template-columns:repeat(3,1fr);padding:16px 10px;border:1px solid rgba(255,255,255,.25);border-radius:13px;background:rgba(13,12,35,.32);backdrop-filter:blur(3px)}
        .nn-chess-stat{text-align:center;padding:0 8px;border-right:1px solid rgba(255,255,255,.18)}.nn-chess-stat:last-child{border-right:0}
        .nn-chess-stat i{display:block;margin-bottom:3px;color:#ffc928;font-size:20px}.nn-chess-stat:nth-child(1) i{color:#31c96a}.nn-chess-stat:nth-child(2) i{color:#a34cff}
        .nn-chess-stat strong{display:block;color:#fff;font-size:14px;line-height:1.1}.nn-chess-stat span{display:block;margin-top:4px;color:#fff;font-size:9px;line-height:1.25}
        .nn-chess-play{position:relative;display:flex;align-items:center;justify-content:center;gap:12px;min-height:62px;padding:13px 22px;border:2px solid #ffe07a;border-radius:13px;background:linear-gradient(180deg,#ffd84d,#f6aa18);color:#151515!important;font-size:24px;font-weight:900;text-decoration:none!important;box-shadow:0 0 0 0 rgba(255,193,43,.7),0 0 24px rgba(255,176,24,.72);animation:nnChessPulse 1.45s infinite}
        .nn-chess-play i{font-size:25px}.nn-chess-play:hover{transform:translateY(-2px);background:linear-gradient(180deg,#ffe46c,#ffb20f)}
        .nn-chess-free{text-align:center;margin-top:-9px;color:#fff;font-size:11px;font-weight:700}
        @keyframes nnChessPulse{0%,100%{box-shadow:0 0 0 0 rgba(255,193,43,.56),0 0 22px rgba(255,176,24,.62)}50%{box-shadow:0 0 0 9px rgba(255,193,43,0),0 0 38px rgba(255,176,24,.95)}}
        @media(max-width:767.98px){.nn-chess-home-hero .nn-chess-wrap{grid-template-columns:92px minmax(0,1fr);gap:10px;min-height:0;padding:15px 12px}.nn-chess-art{height:150px;align-self:start}.nn-chess-king{font-size:132px}.nn-chess-knight{right:-2px;bottom:0;font-size:72px}.nn-chess-new{font-size:8px;padding:3px 9px;margin-bottom:4px}.nn-chess-title{font-size:24px}.nn-chess-tagline{font-size:12px;margin:4px 0 5px}.nn-chess-desc{font-size:9px;margin-bottom:9px;line-height:1.4}.nn-chess-features{gap:11px}.nn-chess-feature{font-size:8px}.nn-chess-feature i{width:34px;height:34px;font-size:16px}.nn-chess-side{grid-column:1/-1;display:grid;grid-template-columns:1fr 1.15fr;align-items:center;gap:9px;margin-top:-2px}.nn-chess-stats{padding:9px 4px;border-radius:9px}.nn-chess-stat{padding:0 4px}.nn-chess-stat i{font-size:14px}.nn-chess-stat strong{font-size:10px}.nn-chess-stat span{font-size:7px}.nn-chess-play{min-height:48px;padding:9px 10px;font-size:17px;border-radius:10px}.nn-chess-play i{font-size:18px}.nn-chess-free{display:none}}
    </style>

    <div class="container">
        <div class="nn-chess-wrap">
            <div class="nn-chess-art" aria-hidden="true">
                <span class="nn-chess-king">♔</span>
                <span class="nn-chess-knight">♞</span>
            </div>

            <div class="nn-chess-copy">
                <span class="nn-chess-new">NEW</span>
                <h1 class="nn-chess-title"><span>NN CHESS</span> ARENA</h1>
                <div class="nn-chess-tagline">Play Chess. Make Friends. Chat Live.</div>
                <p class="nn-chess-desc">Play real-time chess with players across India, chat in real-time and watch live matches.</p>

                <div class="nn-chess-features" aria-label="Chess features">
                    <a class="nn-chess-feature" href="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/chess/', ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-lightning-charge-fill"></i><span>Quick Match</span></a>
                    <a class="nn-chess-feature" href="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/chess/', ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-chat-dots-fill"></i><span>Live Chat</span></a>
                    <a class="nn-chess-feature" href="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/chess/', ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-eye-fill"></i><span>Watch Live</span></a>
                    <a class="nn-chess-feature" href="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/chess/', ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-trophy-fill"></i><span>Leaderboard</span></a>
                </div>
            </div>

            <div class="nn-chess-side">
                <div class="nn-chess-stats" aria-label="Chess Arena features">
                    <div class="nn-chess-stat"><i class="bi bi-circle-fill"></i><strong>Live</strong><span>Players Online</span></div>
                    <div class="nn-chess-stat"><i class="bi bi-people-fill"></i><strong>Watch</strong><span>Live Matches</span></div>
                    <div class="nn-chess-stat"><i class="bi bi-trophy-fill"></i><strong>Top</strong><span>Leaderboard</span></div>
                </div>

                <a class="nn-chess-play" href="<?= htmlspecialchars(rtrim((string) SITE_URL, '/') . '/chess/', ENT_QUOTES, 'UTF-8') ?>" aria-label="Play NN Chess Arena now">
                    <i class="bi bi-person-standing"></i>
                    <span>PLAY NOW</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
                <div class="nn-chess-free">Join Now • It's Free!</div>
            </div>
        </div>
    </div>
</section>

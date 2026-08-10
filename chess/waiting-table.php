<?php
declare(strict_types=1);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>Waiting Table · NN Chess Arena</title>
<link rel="stylesheet" href="assets/css/play-friend.css?v=20260803-1">
<style>
.waiting-direct{min-height:100dvh;padding:14px;display:grid;place-items:center;background:linear-gradient(180deg,#3a2013,#20120c);color:#ffe8b5}.waiting-direct-card{width:min(430px,100%);border:1px solid rgba(236,181,82,.58);border-radius:18px;background:#2d180f;box-shadow:0 16px 44px rgba(0,0,0,.45);padding:16px}.waiting-direct-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}.waiting-direct-head a{color:#ffe0a3;text-decoration:none;font-size:22px}.waiting-owner{display:flex;align-items:center;gap:12px;padding:14px 0;border-top:1px solid rgba(255,226,164,.1);border-bottom:1px solid rgba(255,226,164,.1)}.waiting-avatar{width:54px;height:54px;border-radius:50%;display:grid;place-items:center;overflow:hidden;background:#5a321b;border:2px solid #b8843f;font-weight:900}.waiting-avatar img{width:100%;height:100%;object-fit:cover}.waiting-owner h2{margin:0 0 4px;color:#fff0c7;font-size:18px}.waiting-owner p{margin:0;color:#c9a56f;font-size:12px}.waiting-settings{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin:12px 0}.waiting-chip{padding:9px;border:1px solid rgba(236,181,82,.25);border-radius:10px;background:rgba(255,255,255,.03);text-align:center;font-size:12px}.waiting-play{width:100%;min-height:46px;border:1px solid #c58a3f;border-radius:10px;background:linear-gradient(180deg,#c8893f,#8c5524);color:#28170d;font-weight:900;font-size:16px}.waiting-play:disabled{opacity:.55}.waiting-note{min-height:18px;margin-top:10px;text-align:center;color:#d8bb86;font-size:12px}.waiting-code{width:100%;margin:0 0 10px;padding:11px;border:1px solid #7a5b33;border-radius:8px;background:#21140d;color:#fff0c7;text-align:center;font-size:18px;letter-spacing:4px}.waiting-code[hidden]{display:none}.waiting-countdown{font-size:44px;text-align:center;color:#ffd067;font-weight:900;margin:8px 0}.waiting-countdown[hidden]{display:none}
</style>
</head>
<body>
<main class="waiting-direct">
<section class="waiting-direct-card">
<div class="waiting-direct-head"><strong>⏳ Waiting Table</strong><a href="index.php" aria-label="Back">×</a></div>
<div class="waiting-owner"><div class="waiting-avatar" id="waitingAvatar">♟</div><div><h2 id="waitingName">Loading…</h2><p id="waitingRating">Please wait</p></div></div>
<div class="waiting-settings" id="waitingSettings"></div>
<input class="waiting-code" id="waitingCode" inputmode="numeric" maxlength="6" placeholder="000000" hidden>
<div class="waiting-countdown" id="waitingCountdown" hidden>5</div>
<button class="waiting-play" id="waitingPlay" type="button" disabled>Play</button>
<div class="waiting-note" id="waitingNote">Loading table…</div>
</section>
</main>
<script src="assets/js/player-session.js?v=20260809-3"></script>
<script>
(() => {
'use strict';
const roomId = new URLSearchParams(location.search).get('room') || '';
const play = document.getElementById('waitingPlay');
const note = document.getElementById('waitingNote');
const code = document.getElementById('waitingCode');
const countdown = document.getElementById('waitingCountdown');
let room = null;
let request = null;
let poll = null;
let timer = null;

function csrf(){ return String(window.NNChessSession?.getCsrfToken?.() || ''); }
async function api(url, method='GET', body=null){
 const headers={Accept:'application/json'};
 if(body!==null){headers['Content-Type']='application/json';headers['X-CSRF-Token']=csrf();}
 const r=await fetch(url,{method,credentials:'same-origin',cache:'no-store',headers,body:body===null?null:JSON.stringify(body)});
 const p=await r.json().catch(()=>null);
 if(!r.ok||!p?.ok) throw new Error(p?.error?.message||'Request failed.');
 return p.data||{};
}
function initials(name){const a=String(name||'P').trim().split(/\s+/).filter(Boolean);return (a.length>1?a[0][0]+a[a.length-1][0]:a[0]?.[0]||'P').toUpperCase();}
function render(){
 const owner=room?.owner||{};
 document.getElementById('waitingName').textContent=owner.displayName||'Player';
 document.getElementById('waitingRating').textContent='★ '+String(Number(owner.rating)||1200)+' · '+(room?.isPrivate?'🔒 Private':'🌐 Public');
 const avatar=document.getElementById('waitingAvatar');avatar.replaceChildren();
 if(owner.avatarUrl){const img=document.createElement('img');img.src=owner.avatarUrl;img.alt='';avatar.appendChild(img);}else avatar.textContent=initials(owner.displayName);
 const box=document.getElementById('waitingSettings');box.replaceChildren();
 [Number(room?.entryCoins||0).toLocaleString('en-IN')+' 🪙',String(room?.baseMinutes||10)+' min',Number(room?.moveTimeSeconds||0)?String(room.moveTimeSeconds)+'s move':'Move off','+'+String(room?.incrementSeconds||0)+'s'].forEach(v=>{const el=document.createElement('div');el.className='waiting-chip';el.textContent=v;box.appendChild(el);});
 code.hidden=!room?.isPrivate;
 play.disabled=false;
 play.textContent='⚔ Play';
 note.textContent=room?.isPrivate?'Enter the 6-digit table code to play.':'Tap Play to challenge this player.';
}
async function load(){
 if(!roomId){note.textContent='Table link is invalid.';return;}
 try{const data=await api('api/v1/friend-table.php?roomId='+encodeURIComponent(roomId));room=data.room;if(!room||room.status!=='waiting'){note.textContent='This table is no longer waiting.';return;}render();}
 catch(e){note.textContent=e.message;}
}
function parseUtc(v){const s=String(v||'').replace(' ','T');return Date.parse(s.endsWith('Z')?s:s+'Z');}
function updateCountdown(){if(!request)return;const end=parseUtc(request.countdownEndsAt);const left=Number.isFinite(end)?Math.max(0,end-Date.now()):0;countdown.textContent=String(Math.max(0,Math.ceil(left/1000)));}
async function pollRequest(){
 if(!request?.id)return;
 try{const data=await api('api/v1/friend-table.php?requestId='+encodeURIComponent(request.id));request=data.joinRequest;if(request?.status==='started'&&request.gameId){clearInterval(poll);clearInterval(timer);countdown.textContent='GO';setTimeout(()=>location.assign('play-online.php?game='+encodeURIComponent(request.gameId)),250);return;}if(['cancelled','rejected','expired','failed'].includes(request?.status)){clearInterval(poll);clearInterval(timer);countdown.hidden=true;play.disabled=false;note.textContent='Match did not start. You can try again.';}}
 catch(e){note.textContent=e.message;}
}
play.addEventListener('click',async()=>{
 if(!room||play.disabled)return;
 let tableCode='';if(room.isPrivate){tableCode=code.value.replace(/\D/g,'').slice(0,6);if(tableCode.length!==6){note.textContent='Enter the complete 6-digit code.';return;}}
 play.disabled=true;note.textContent='Starting match…';
 try{const data=await api('api/v1/friend-table.php','POST',{action:'join',roomId:room.id,tableCode});request=data.joinRequest;countdown.hidden=false;updateCountdown();timer=setInterval(updateCountdown,100);poll=setInterval(pollRequest,450);note.textContent='Match starts when countdown finishes.';}
 catch(e){play.disabled=false;note.textContent=e.message;}
});
code.addEventListener('input',()=>{code.value=code.value.replace(/\D/g,'').slice(0,6);});
window.addEventListener('nn:player-session',()=>load(),{once:true});
if(window.NNChessSession?.getPlayer?.()) load();
})();
</script>
</body>
</html>
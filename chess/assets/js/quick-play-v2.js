(() => {
  'use strict';

  if (window.NNQuickPlayV2) return;

  const state = {timer:0,activeKey:'',turnStart:null};
  const normalize = value => String(value || '').trim().toLowerCase().replace(/\s+/g,' ');

  function applyTheme() {
    if (document.body) document.body.dataset.boardTheme = 'royal-wooden-3d';
  }

  function parseSeconds(value) {
    const match = String(value || '').match(/(\d+):(\d{1,2})(?::(\d{1,2}))?/);
    if (!match) return null;
    if (match[3] !== undefined) return Number(match[1]) * 3600 + Number(match[2]) * 60 + Number(match[3]);
    return Number(match[1]) * 60 + Number(match[2]);
  }

  function moveCount() {
    const value = String(document.getElementById('moveCount')?.textContent || '').match(/\d+/);
    return value ? Number(value[0]) : 0;
  }

  function ensureRing(avatar) {
    if (!avatar) return null;
    let svg = avatar.querySelector(':scope > .nnqp-turn-ring');
    if (svg) return svg;
    svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
    svg.setAttribute('viewBox','0 0 40 40');
    svg.setAttribute('aria-hidden','true');
    svg.classList.add('nnqp-turn-ring');
    const track = document.createElementNS('http://www.w3.org/2000/svg','circle');
    track.setAttribute('cx','20'); track.setAttribute('cy','20'); track.setAttribute('r','15.9155'); track.setAttribute('pathLength','100'); track.classList.add('track');
    const progress = document.createElementNS('http://www.w3.org/2000/svg','circle');
    progress.setAttribute('cx','20'); progress.setAttribute('cy','20'); progress.setAttribute('r','15.9155'); progress.setAttribute('pathLength','100'); progress.classList.add('progress');
    svg.append(track,progress);
    avatar.appendChild(svg);
    return svg;
  }

  function players() {
    const viewer = normalize(window.NNOnlineGameConfig?.viewerColor);
    return [
      {key:'white',card:document.getElementById('whiteFighter'),avatar:document.getElementById('whiteAvatar'),name:document.getElementById('whiteName')?.textContent || 'White'},
      {key:'black',card:document.getElementById('blackFighter'),avatar:document.getElementById('blackAvatar'),name:document.getElementById('blackName')?.textContent || 'Black'}
    ].filter(player => player.card && player.avatar).map(player => ({...player,self:player.key === viewer}));
  }

  function activePlayer(list) {
    const status = normalize(document.getElementById('gameStatus')?.textContent);
    if (!status.includes('to move')) return null;
    for (const player of list) {
      const name = normalize(player.name);
      if (name && (status === `${name} to move` || status.startsWith(`${name} `))) return player;
    }
    if (status.startsWith('white ')) return list.find(player => player.key === 'white') || null;
    if (status.startsWith('black ')) return list.find(player => player.key === 'black') || null;
    return null;
  }

  function clear(list) {
    list.forEach(player => {
      player.card.classList.remove('nnqp-turn-active','nnqp-turn-self');
      const progress = player.avatar.querySelector('.nnqp-turn-ring .progress');
      if (progress) progress.style.strokeDashoffset = '0';
    });
    state.activeKey = '';
    state.turnStart = null;
  }

  function tick() {
    applyTheme();
    const list = players();
    if (list.length !== 2) return;

    // Ring begins only after the first completed move.
    if (moveCount() < 1) {
      clear(list);
      return;
    }

    const active = activePlayer(list);
    const moveClock = document.getElementById('moveClock');
    const seconds = moveClock && !moveClock.hidden ? parseSeconds(moveClock.textContent) : null;
    if (!active) {
      clear(list);
      return;
    }

    if (state.activeKey !== active.key) {
      state.activeKey = active.key;
      state.turnStart = Number.isFinite(seconds) ? Math.max(1,seconds) : null;
    } else if (Number.isFinite(seconds) && (!Number.isFinite(state.turnStart) || seconds > state.turnStart)) {
      state.turnStart = Math.max(1,seconds);
    }

    const percent = Number.isFinite(seconds) && Number.isFinite(state.turnStart)
      ? Math.max(0,Math.min(100,(seconds / state.turnStart) * 100))
      : 100;

    list.forEach(player => {
      ensureRing(player.avatar);
      const activeNow = player.key === active.key;
      player.card.classList.toggle('nnqp-turn-active',activeNow);
      player.card.classList.toggle('nnqp-turn-self',activeNow && player.self);
      const progress = player.avatar.querySelector('.nnqp-turn-ring .progress');
      if (progress) progress.style.strokeDashoffset = String(activeNow ? 100 - percent : 0);
    });
  }

  function start() {
    applyTheme();
    tick();
    state.timer = window.setInterval(tick,500);
    window.addEventListener('pagehide',()=>window.clearInterval(state.timer),{once:true});
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',start,{once:true});
  else start();

  window.NNQuickPlayV2 = Object.freeze({version:'2.0.0',refresh:tick});
})();

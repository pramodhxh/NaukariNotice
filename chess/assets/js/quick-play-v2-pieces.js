(() => {
  'use strict';

  if (window.NNQuickPlayPiecesV2?.version === 'quick-play-v3-staunton-20260808') return;

  const NS = 'http://www.w3.org/2000/svg';
  let uid = 0;
  const el = (name, attrs = {}) => {
    const node = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, String(value)));
    return node;
  };

  function pieceKey(piece) {
    if (piece && typeof piece === 'object') {
      const color = String(piece.color || '').toLowerCase() === 'w' ? 'w' : 'b';
      const type = String(piece.type || '').toLowerCase();
      return /^[prnbqk]$/.test(type) ? color + type : '';
    }
    const token = String(piece || '');
    if (!/^[prnbqk]$/i.test(token)) return '';
    return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
  }

  function gradient(defs, tag, attrs, stops) {
    const g = el(tag, attrs);
    stops.forEach(([offset, color, opacity = 1]) => g.appendChild(el('stop', {
      offset,
      'stop-color': color,
      'stop-opacity': opacity
    })));
    defs.appendChild(g);
  }

  function addDefs(svg, prefix, white) {
    const defs = el('defs');
    const ivory = white
      ? [['0%','#ffffff'],['18%','#fffdf4'],['43%','#eadfc8'],['68%','#c7b596'],['88%','#8f7b61'],['100%','#4b3e31']]
      : [['0%','#90999d'],['16%','#4a5256'],['40%','#22282b'],['68%','#0e1214'],['88%','#040607'],['100%','#000000']];
    gradient(defs,'linearGradient',{id:`${prefix}-body`,x1:'8%',y1:'0%',x2:'92%',y2:'100%'},ivory);
    gradient(defs,'linearGradient',{id:`${prefix}-side`,x1:'0%',y1:'0%',x2:'100%',y2:'0%'},white
      ? [['0%','#80705a'],['35%','#c6b697'],['70%','#fffdf1'],['100%','#958269']]
      : [['0%','#020304'],['42%','#101518'],['72%','#647075'],['100%','#0b0e10']]);
    gradient(defs,'linearGradient',{id:`${prefix}-gold`,x1:'0%',y1:'0%',x2:'100%',y2:'100%'},white
      ? [['0%','#ffffff'],['20%','#f6eddc'],['48%','#d8c8aa'],['75%','#a28d70'],['100%','#61513e']]
      : [['0%','#aeb8bc'],['20%','#697378'],['48%','#30373a'],['75%','#121719'],['100%','#020304']]);
    gradient(defs,'radialGradient',{id:`${prefix}-shine`,cx:'32%',cy:'18%',r:'76%'},[
      ['0%','#ffffff',.9],['35%','#ffffff',.22],['100%','#ffffff',0]
    ]);
    gradient(defs,'linearGradient',{id:`${prefix}-rim`,x1:'0%',y1:'0%',x2:'0%',y2:'100%'},white
      ? [['0%','#fffef5'],['45%','#d8c8ab'],['100%','#75644e']]
      : [['0%','#8e999d'],['45%','#343c40'],['100%','#070a0c']]);
    const shadow = el('filter',{id:`${prefix}-shadow`,x:'-45%',y:'-40%',width:'190%',height:'210%'});
    shadow.appendChild(el('feDropShadow',{dx:'0',dy:'7','stdDeviation':'2.5','flood-color':'#000','flood-opacity':'.82'}));
    defs.appendChild(shadow);
    svg.appendChild(defs);
  }

  const path = (g,d,fill,stroke='#2b0d03',width=1.25,opacity=1) => g.appendChild(el('path',{d,fill,stroke,'stroke-width':width,'stroke-linejoin':'round',opacity}));
  const ellipse = (g,cx,cy,rx,ry,fill,stroke='#2b0d03',width=1.15,opacity=1) => g.appendChild(el('ellipse',{cx,cy,rx,ry,fill,stroke,'stroke-width':width,opacity}));

  function addBodyHighlight(g,p,d) {
    path(g,d,`url(#${p}-shine)`,'none',0,.7);
  }

  function base(g,p) {
    ellipse(g,50,108,35,7,'rgba(0,0,0,.5)','none',0);
    path(g,'M18 90 Q20 82 31 79 H69 Q80 82 82 90 L79 101 Q75 108 66 110 H34 Q25 108 21 101 Z',`url(#${p}-side)`);
    ellipse(g,50,82,29,6,`url(#${p}-gold)`);
    ellipse(g,50,97,32,7,`url(#${p}-body)`);
    ellipse(g,50,101,29,4,`url(#${p}-rim)`);
    addBodyHighlight(g,p,'M29 86 Q38 81 50 81 Q62 81 71 86 Q56 84 38 88 Z');
  }

  function pawn(g,p) {
    path(g,'M38 47 C39 57 34 68 30 75 C27 81 31 87 38 89 H62 C69 87 73 81 70 75 C66 68 61 57 62 47 Z',`url(#${p}-body)`);
    ellipse(g,50,47,16,5,`url(#${p}-gold)`);
    g.appendChild(el('circle',{cx:50,cy:28,r:13.5,fill:`url(#${p}-body)`,stroke:'#2b0d03','stroke-width':1.4}));
    ellipse(g,46,23,4.5,2.8,`url(#${p}-shine)`,'none',0,.9);
  }

  function rook(g,p) {
    path(g,'M30 39 H70 L66 77 Q65 83 72 88 H28 Q35 83 34 77 Z',`url(#${p}-body)`);
    path(g,'M23 16 H36 V27 H44 V16 H56 V27 H64 V16 H77 L72 40 H28 Z',`url(#${p}-gold)`);
    path(g,'M29 22 H71 L68 35 H32 Z',`url(#${p}-body)`,'#2b0d03',1.1,.75);
    ellipse(g,50,42,22,5,`url(#${p}-rim)`);
    addBodyHighlight(g,p,'M37 44 H45 L41 77 H35 Z');
  }

  function knight(g,p) {
    path(g,'M28 88 C31 74 39 67 40 58 C41 50 34 46 34 38 C34 28 41 18 54 12 V26 C62 22 70 25 75 32 C80 40 75 49 67 53 C63 56 59 56 55 56 L66 68 C71 75 72 82 72 88 Z',`url(#${p}-body)`);
    path(g,'M54 13 C48 25 52 34 44 45 C52 43 60 38 65 31 C61 26 57 24 54 26 Z',`url(#${p}-side)`,'#2b0d03',1.05,.8);
    path(g,'M44 27 C51 35 49 43 42 50 C50 47 58 42 64 35','none',`url(#${p}-gold)`,3);
    g.appendChild(el('circle',{cx:65,cy:34,r:2.4,fill:'#ffe08a',stroke:'#1b0802','stroke-width':1}));
    ellipse(g,50,88,26,5,`url(#${p}-rim)`);
  }

  function bishop(g,p) {
    path(g,'M37 49 C39 58 35 66 31 74 C28 80 32 86 39 89 H61 C68 86 72 80 69 74 C65 66 61 58 63 49 Z',`url(#${p}-body)`);
    ellipse(g,50,49,16,5,`url(#${p}-gold)`);
    path(g,'M50 12 C62 23 67 34 62 43 C59 48 54 52 50 53 C46 52 41 48 38 43 C33 34 38 23 50 12 Z',`url(#${p}-body)`);
    path(g,'M57 21 L44 44','none',`url(#${p}-gold)`,3.2);
    addBodyHighlight(g,p,'M44 19 Q49 16 52 18 Q46 28 43 39 Q40 32 44 19 Z');
  }

  function queen(g,p) {
    path(g,'M32 46 L26 21 L41 34 L50 15 L59 34 L74 21 L68 46 Z',`url(#${p}-gold)`);
    [26,50,74].forEach((cx,i)=>g.appendChild(el('circle',{cx,cy:i===1?15:20,r:5.1,fill:`url(#${p}-body)`,stroke:'#2b0d03','stroke-width':1.15})));
    ellipse(g,50,48,20,5,`url(#${p}-rim)`);
    path(g,'M36 51 C39 61 34 70 30 77 C27 83 31 87 38 89 H62 C69 87 73 83 70 77 C66 70 61 61 64 51 Z',`url(#${p}-body)`);
    addBodyHighlight(g,p,'M40 53 Q44 59 39 76 H34 Q39 63 40 53 Z');
  }

  function king(g,p) {
    path(g,'M47 9 H53 V18 H61 V25 H53 V34 H47 V25 H39 V18 H47 Z',`url(#${p}-gold)`);
    path(g,'M36 38 Q50 28 64 38 L60 49 H40 Z',`url(#${p}-body)`);
    ellipse(g,50,49,18,5,`url(#${p}-rim)`);
    path(g,'M36 52 C39 62 34 71 30 78 C27 84 31 87 38 89 H62 C69 87 73 84 70 78 C66 71 61 62 64 52 Z',`url(#${p}-body)`);
    addBodyHighlight(g,p,'M41 54 Q45 61 39 78 H34 Q39 64 41 54 Z');
  }

  const drawers = {p:pawn,r:rook,n:knight,b:bishop,q:queen,k:king};

  function create(piece, options = {}) {
    const key = pieceKey(piece);
    if (!key) return document.createTextNode('');
    const white = key[0] === 'w';
    const prefix = `nnqp3d-${++uid}`;
    const pieceNames = {p:'pawn',n:'knight',b:'bishop',r:'rook',q:'queen',k:'king'};
    const svg = el('svg',{
      viewBox:'0 0 100 120',
      role:'img',
      'aria-label':`${white ? 'White' : 'Black'} ${pieceNames[key[1]]}`,
      focusable:'false',
      preserveAspectRatio:'xMidYMax meet'
    });
    svg.classList.add('nnqp-piece',white?'white':'black',`piece-${key[1]}`);
    if (options.extraClass) String(options.extraClass).split(/\s+/).filter(Boolean).forEach(c=>svg.classList.add(c));
    svg.dataset.pieceKey = key;
    svg.dataset.pieceAsset = 'quick-play-v3-staunton-20260808';
    addDefs(svg,prefix,white);
    const g = el('g',{filter:`url(#${prefix}-shadow)`});
    drawers[key[1]](g,prefix);
    base(g,prefix);
    svg.appendChild(g);
    return svg;
  }

  const renderer = Object.freeze({
    version:'quick-play-v3-staunton-20260808',
    create,
    pieceKey,
    currentTheme:()=> 'royal-wooden-3d'
  });

  Object.defineProperty(window,'NNChessPieces',{
    configurable:true,
    enumerable:true,
    get:()=>renderer,
    set:()=>renderer
  });
  window.NNQuickPlayPiecesV2 = renderer;
})();

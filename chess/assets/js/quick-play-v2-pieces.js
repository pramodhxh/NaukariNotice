(() => {
  'use strict';

  if (window.NNQuickPlayPiecesV2) return;

  const NS = 'http://www.w3.org/2000/svg';
  let id = 0;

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
    const value = String(piece || '');
    if (!/^[prnbqk]$/i.test(value)) return '';
    return (value === value.toUpperCase() ? 'w' : 'b') + value.toLowerCase();
  }

  function defs(svg, prefix, white) {
    const d = el('defs');
    const body = el('linearGradient', {id:`${prefix}-body`,x1:'10%',y1:'0%',x2:'90%',y2:'100%'});
    const stops = white
      ? [['0%','#fffdf6'],['24%','#f4dfad'],['56%','#c88a3d'],['82%','#7b3d16'],['100%','#2c1006']]
      : [['0%','#716155'],['20%','#33241c'],['55%','#120b08'],['82%','#050302'],['100%','#000000']];
    stops.forEach(([offset,color]) => body.appendChild(el('stop',{offset,'stop-color':color})));
    d.appendChild(body);

    const gold = el('linearGradient', {id:`${prefix}-gold`,x1:'0%',y1:'0%',x2:'100%',y2:'100%'});
    [['0%','#fff0a2'],['22%','#e5b44d'],['58%','#9f5b17'],['100%','#3b1705']]
      .forEach(([offset,color]) => gold.appendChild(el('stop',{offset,'stop-color':color})));
    d.appendChild(gold);

    const shine = el('radialGradient',{id:`${prefix}-shine`,cx:'35%',cy:'20%',r:'75%'});
    shine.appendChild(el('stop',{offset:'0%','stop-color':'#fff','stop-opacity':'.65'}));
    shine.appendChild(el('stop',{offset:'100%','stop-color':'#fff','stop-opacity':'0'}));
    d.appendChild(shine);

    const shadow = el('filter',{id:`${prefix}-shadow`,x:'-40%',y:'-35%',width:'180%',height:'200%'});
    shadow.appendChild(el('feDropShadow',{dx:'0',dy:'6','stdDeviation':'2.4','flood-color':'#000','flood-opacity':'.78'}));
    d.appendChild(shadow);
    svg.appendChild(d);
  }

  const path = (g,d,fill,stroke='#2c1006',width=1.4) => g.appendChild(el('path',{d,fill,stroke,'stroke-width':width,'stroke-linejoin':'round'}));
  const ellipse = (g,cx,cy,rx,ry,fill,stroke='#2c1006',width=1.2) => g.appendChild(el('ellipse',{cx,cy,rx,ry,fill,stroke,'stroke-width':width}));

  function base(g,p) {
    ellipse(g,50,106,34,7,'rgba(0,0,0,.45)','none',0);
    path(g,'M18 91 Q20 83 31 80 H69 Q80 83 82 91 L78 101 Q74 107 66 109 H34 Q26 107 22 101 Z',`url(#${p}-body)`);
    ellipse(g,50,83,28,6,`url(#${p}-gold)`);
    ellipse(g,50,98,31,6,`url(#${p}-body)`);
  }

  function pawn(g,p) {
    path(g,'M38 47 C39 58 34 68 30 75 C27 81 31 86 38 88 H62 C69 86 73 81 70 75 C66 68 61 58 62 47 Z',`url(#${p}-body)`);
    ellipse(g,50,47,15,5,`url(#${p}-gold)`);
    g.appendChild(el('circle',{cx:50,cy:28,r:13,fill:`url(#${p}-body)`,stroke:'#2c1006','stroke-width':1.5}));
    g.appendChild(el('ellipse',{cx:45,cy:23,rx:4,ry:2.5,fill:`url(#${p}-shine)`}));
  }

  function rook(g,p) {
    path(g,'M31 38 H69 L65 77 Q64 83 71 87 H29 Q36 83 35 77 Z',`url(#${p}-body)`);
    path(g,'M24 17 H36 V27 H44 V17 H56 V27 H64 V17 H76 L72 40 H28 Z',`url(#${p}-gold)`);
    ellipse(g,50,42,22,5,`url(#${p}-body)`);
  }

  function knight(g,p) {
    path(g,'M28 87 C31 73 39 67 40 58 C41 50 34 46 34 38 C34 28 41 19 53 13 V27 C61 23 70 26 74 33 C78 41 74 49 67 53 C63 55 59 56 55 56 L66 68 C70 74 72 81 72 87 Z',`url(#${p}-body)`);
    path(g,'M44 27 C51 35 49 43 42 50 C50 47 58 42 63 35','none',`url(#${p}-gold)`,3);
    g.appendChild(el('circle',{cx:64,cy:34,r:2.3,fill:'#f3ce70',stroke:'#1d0a03','stroke-width':1}));
    ellipse(g,50,87,25,5,`url(#${p}-gold)`);
  }

  function bishop(g,p) {
    path(g,'M37 49 C39 58 35 65 31 73 C28 80 32 85 39 88 H61 C68 85 72 80 69 73 C65 65 61 58 63 49 Z',`url(#${p}-body)`);
    ellipse(g,50,49,16,5,`url(#${p}-gold)`);
    path(g,'M50 13 C62 24 66 34 62 42 C59 48 54 51 50 52 C46 51 41 48 38 42 C34 34 38 24 50 13 Z',`url(#${p}-body)`);
    path(g,'M56 22 L45 43','none',`url(#${p}-gold)`,3);
  }

  function queen(g,p) {
    path(g,'M33 46 L27 22 L41 35 L50 16 L59 35 L73 22 L67 46 Z',`url(#${p}-gold)`);
    [27,50,73].forEach((cx,i) => g.appendChild(el('circle',{cx,cy:i===1?16:21,r:5,fill:`url(#${p}-body)`,stroke:'#2c1006','stroke-width':1.2})));
    ellipse(g,50,48,19,5,`url(#${p}-body)`);
    path(g,'M37 51 C39 61 34 69 30 76 C27 82 31 86 38 88 H62 C69 86 73 82 70 76 C66 69 61 61 63 51 Z',`url(#${p}-body)`);
  }

  function king(g,p) {
    path(g,'M47 10 H53 V19 H61 V25 H53 V34 H47 V25 H39 V19 H47 Z',`url(#${p}-gold)`);
    path(g,'M37 38 Q50 29 63 38 L59 48 H41 Z',`url(#${p}-body)`);
    ellipse(g,50,49,18,5,`url(#${p}-gold)`);
    path(g,'M37 52 C39 62 34 70 30 77 C27 83 31 86 38 88 H62 C69 86 73 83 70 77 C66 70 61 62 63 52 Z',`url(#${p}-body)`);
  }

  const drawers = {p:pawn,r:rook,n:knight,b:bishop,q:queen,k:king};

  function create(piece, options = {}) {
    const key = pieceKey(piece);
    if (!key) return document.createTextNode('');
    const white = key[0] === 'w';
    const prefix = `nnqp-${++id}`;
    const svg = el('svg',{viewBox:'0 0 100 120','aria-hidden':'true',focusable:'false'});
    svg.classList.add('nnqp-piece',white?'white':'black',`piece-${key[1]}`);
    if (options.extraClass) String(options.extraClass).split(/\s+/).filter(Boolean).forEach(c=>svg.classList.add(c));
    defs(svg,prefix,white);
    const g = el('g',{filter:`url(#${prefix}-shadow)`});
    drawers[key[1]](g,prefix);
    base(g,prefix);
    svg.appendChild(g);
    return svg;
  }

  const renderer = Object.freeze({version:'quick-play-v2',create,pieceKey,currentTheme:()=> 'royal-wooden-3d'});
  Object.defineProperty(window,'NNChessPieces',{configurable:true,enumerable:true,get:()=>renderer,set:()=>renderer});
  window.NNQuickPlayPiecesV2 = renderer;
})();

(() => {
    'use strict';

    if (window.NNRoyalChess?.version === '1.0.0') return;

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const THEME = 'royal-wooden-3d';
    let sequence = 0;

    function svgNode(name, attrs = {}) {
        const node = document.createElementNS(SVG_NS, name);
        Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, String(value)));
        return node;
    }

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

    function addGradients(svg, prefix, isWhite) {
        const defs = svgNode('defs');
        const body = svgNode('linearGradient', {id:`${prefix}-body`, x1:'10%', y1:'0%', x2:'90%', y2:'100%'});
        const bodyStops = isWhite
            ? [['0%','#fffdf1'],['25%','#f6ddb0'],['58%','#c98b3e'],['82%','#7b3d16'],['100%','#2e1207']]
            : [['0%','#8f6b48'],['20%','#3d2417'],['56%','#140b07'],['82%','#050302'],['100%','#000000']];
        bodyStops.forEach(([offset,color]) => body.appendChild(svgNode('stop',{offset,'stop-color':color})));
        defs.appendChild(body);

        const gold = svgNode('linearGradient', {id:`${prefix}-gold`, x1:'0%', y1:'0%', x2:'100%', y2:'100%'});
        [['0%','#fff1a6'],['25%','#e8b64e'],['60%','#9d5b17'],['100%','#3d1906']]
            .forEach(([offset,color]) => gold.appendChild(svgNode('stop',{offset,'stop-color':color})));
        defs.appendChild(gold);

        const shadow = svgNode('filter', {id:`${prefix}-shadow`, x:'-35%', y:'-30%', width:'170%', height:'185%'});
        shadow.appendChild(svgNode('feDropShadow', {dx:'0',dy:'5','stdDeviation':'2.6','flood-color':'#000','flood-opacity':'.78'}));
        defs.appendChild(shadow);
        svg.appendChild(defs);
    }

    function path(group, d, fill, stroke = '#2a1005', width = 1.4) {
        group.appendChild(svgNode('path', {d,fill,stroke,'stroke-width':width,'stroke-linejoin':'round'}));
    }

    function ellipse(group, cx, cy, rx, ry, fill, stroke = '#2a1005', width = 1.3) {
        group.appendChild(svgNode('ellipse', {cx,cy,rx,ry,fill,stroke,'stroke-width':width}));
    }

    function drawBase(group, prefix) {
        ellipse(group, 50, 104, 34, 7, 'rgba(0,0,0,.45)', 'none', 0);
        path(group, 'M18 93 Q18 86 27 83 L73 83 Q82 86 82 93 L78 101 Q74 106 67 107 L33 107 Q26 106 22 101 Z', `url(#${prefix}-body)`);
        ellipse(group, 50, 87, 29, 6, `url(#${prefix}-gold)`);
        ellipse(group, 50, 99, 31, 6, `url(#${prefix}-body)`);
    }

    function drawPawn(group, prefix) {
        path(group, 'M38 48 C39 57 34 65 30 73 C27 79 30 85 37 88 L63 88 C70 85 73 79 70 73 C66 65 61 57 62 48 Z', `url(#${prefix}-body)`);
        ellipse(group,50,48,16,5,`url(#${prefix}-gold)`);
        group.appendChild(svgNode('circle',{cx:50,cy:29,r:13,fill:`url(#${prefix}-body)`,stroke:'#2a1005','stroke-width':1.5}));
        group.appendChild(svgNode('ellipse',{cx:45,cy:24,rx:4.5,ry:3,fill:'#fff',opacity:.55}));
    }

    function drawRook(group, prefix) {
        path(group,'M31 39 L69 39 L65 76 Q64 82 70 87 L30 87 Q36 82 35 76 Z',`url(#${prefix}-body)`);
        path(group,'M24 18 L36 18 L36 27 L44 27 L44 18 L56 18 L56 27 L64 27 L64 18 L76 18 L72 40 L28 40 Z',`url(#${prefix}-gold)`);
        ellipse(group,50,42,22,5,`url(#${prefix}-body)`);
    }

    function drawKnight(group, prefix) {
        path(group,'M28 87 C31 74 38 67 39 59 C40 51 34 47 34 39 C34 29 40 20 51 14 L51 27 C58 23 67 25 72 31 C78 38 76 47 69 52 C65 55 61 56 57 56 L66 67 C70 73 71 80 72 87 Z',`url(#${prefix}-body)`);
        path(group,'M44 28 C50 35 48 43 41 50 C49 48 56 43 61 36','none','#dca64a',2.8);
        group.appendChild(svgNode('circle',{cx:62,cy:35,r:2.3,fill:'#f7d47c',stroke:'#1d0b04','stroke-width':1}));
        ellipse(group,50,87,25,5,`url(#${prefix}-gold)`);
    }

    function drawBishop(group, prefix) {
        path(group,'M37 49 C39 57 35 64 31 72 C28 79 31 85 38 88 L62 88 C69 85 72 79 69 72 C65 64 61 57 63 49 Z',`url(#${prefix}-body)`);
        ellipse(group,50,49,16,5,`url(#${prefix}-gold)`);
        path(group,'M50 14 C61 24 66 33 62 42 C59 48 54 51 50 52 C46 51 41 48 38 42 C34 33 39 24 50 14 Z',`url(#${prefix}-body)`);
        path(group,'M55 23 L45 42','none','#d9a347',2.6);
    }

    function drawQueen(group, prefix) {
        path(group,'M34 46 L28 23 L41 35 L50 18 L59 35 L72 23 L66 46 Z',`url(#${prefix}-gold)`);
        [28,50,72].forEach((cx,index) => group.appendChild(svgNode('circle',{cx,cy:index===1?17:22,r:5,fill:`url(#${prefix}-body)`,stroke:'#2a1005','stroke-width':1.2})));
        ellipse(group,50,48,19,5,`url(#${prefix}-body)`);
        path(group,'M37 51 C39 60 34 68 30 75 C27 81 31 86 38 88 L62 88 C69 86 73 81 70 75 C66 68 61 60 63 51 Z',`url(#${prefix}-body)`);
    }

    function drawKing(group, prefix) {
        path(group,'M47 12 L53 12 L53 20 L61 20 L61 26 L53 26 L53 35 L47 35 L47 26 L39 26 L39 20 L47 20 Z',`url(#${prefix}-gold)`);
        path(group,'M37 38 Q50 29 63 38 L59 48 L41 48 Z',`url(#${prefix}-body)`);
        ellipse(group,50,49,18,5,`url(#${prefix}-gold)`);
        path(group,'M37 52 C39 61 34 69 30 76 C27 82 31 86 38 88 L62 88 C69 86 73 82 70 76 C66 69 61 61 63 52 Z',`url(#${prefix}-body)`);
    }

    const drawers = {p:drawPawn,r:drawRook,n:drawKnight,b:drawBishop,q:drawQueen,k:drawKing};

    function createPiece(piece, options = {}) {
        const key = pieceKey(piece);
        if (!key) return document.createTextNode('');
        const isWhite = key[0] === 'w';
        const prefix = `nnr-${++sequence}`;
        const svg = svgNode('svg', {viewBox:'0 0 100 120',focusable:'false','aria-hidden':'true'});
        svg.classList.add(options.captured ? 'royal-3d-piece-captured' : 'royal-3d-piece', isWhite ? 'white' : 'black', `piece-${key[1]}`);
        if (options.extraClass) String(options.extraClass).split(/\s+/).filter(Boolean).forEach(name => svg.classList.add(name));
        svg.dataset.pieceKey = key;
        svg.dataset.pieceAsset = 'royal-inline-svg-3d';
        svg.dataset.pieceTheme = THEME;
        addGradients(svg,prefix,isWhite);
        const group = svgNode('g',{filter:`url(#${prefix}-shadow)`});
        drawers[key[1]](group,prefix);
        drawBase(group,prefix);
        svg.appendChild(group);
        return svg;
    }

    function applyTheme() {
        if (document.body) document.body.dataset.boardTheme = THEME;
        try { localStorage.setItem('nn_chess_board_theme', THEME); } catch (error) {}
        document.querySelectorAll('[data-board-settings],#quickPlayBoardSettings').forEach(button => button.remove());
        document.getElementById('boardSettingsModal')?.remove();
    }

    const renderer = Object.freeze({
        version:'royal-3d-1.0.0',
        theme:THEME,
        create:createPiece,
        pieceKey,
        currentTheme:() => THEME,
        isPremiumTheme:() => true
    });

    Object.defineProperty(window,'NNChessPieces',{
        configurable:false,
        enumerable:true,
        get:() => renderer,
        set:() => renderer
    });

    window.NNRoyalChess = Object.freeze({version:'1.0.0',theme:THEME,renderer,createPiece,applyTheme});
    applyTheme();
    document.addEventListener('DOMContentLoaded',applyTheme,{once:true});
})();

(() => {
    'use strict';

    if (window.NNRoyalChess?.version === '2.0.0') return;

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const THEME = 'royal-wooden-3d';
    let sequence = 0;

    function node(name, attrs = {}) {
        const element = document.createElementNS(SVG_NS, name);
        Object.entries(attrs).forEach(([key, value]) => {
            if (value !== null && value !== undefined) element.setAttribute(key, String(value));
        });
        return element;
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

    function addStops(gradient, stops) {
        stops.forEach(([offset, color, opacity = 1]) => {
            gradient.appendChild(node('stop', {offset,'stop-color':color,'stop-opacity':opacity}));
        });
    }

    function addDefinitions(svg, prefix, isWhite) {
        const defs = node('defs');
        const palette = isWhite ? {
            top:'#fffef7', light:'#f8e8bd', mid:'#d9aa62', low:'#9b5a21', deep:'#3b1707',
            side:'#6e3512', edge:'#f5ce74', rim:'#b66d20', shine:'#ffffff', glow:'#f6d58b'
        } : {
            top:'#8f8980', light:'#4a4038', mid:'#201611', low:'#0d0805', deep:'#020101',
            side:'#090504', edge:'#d39a43', rim:'#704016', shine:'#f6dfad', glow:'#d89a40'
        };

        const body = node('linearGradient', {id:`${prefix}-body`,x1:'8%',y1:'0%',x2:'92%',y2:'100%'});
        addStops(body,[['0%',palette.top],['24%',palette.light],['54%',palette.mid],['79%',palette.low],['100%',palette.deep]]);
        defs.appendChild(body);

        const side = node('linearGradient', {id:`${prefix}-side`,x1:'0%',y1:'0%',x2:'100%',y2:'100%'});
        addStops(side,[['0%',palette.mid],['45%',palette.side],['100%',palette.deep]]);
        defs.appendChild(side);

        const rim = node('linearGradient', {id:`${prefix}-rim`,x1:'0%',y1:'0%',x2:'100%',y2:'100%'});
        addStops(rim,[['0%','#fff2a8'],['22%',palette.edge],['58%',palette.rim],['100%',palette.deep]]);
        defs.appendChild(rim);

        const orb = node('radialGradient', {id:`${prefix}-orb`,cx:'34%',cy:'24%',r:'72%'});
        addStops(orb,[['0%',palette.shine],['18%',palette.top],['48%',palette.light],['78%',palette.mid],['100%',palette.deep]]);
        defs.appendChild(orb);

        const gloss = node('linearGradient', {id:`${prefix}-gloss`,x1:'0%',y1:'0%',x2:'100%',y2:'100%'});
        addStops(gloss,[['0%',palette.shine,.82],['42%',palette.shine,.18],['100%',palette.shine,0]]);
        defs.appendChild(gloss);

        const shadow = node('filter', {id:`${prefix}-shadow`,x:'-35%',y:'-30%',width:'180%',height:'190%'});
        shadow.appendChild(node('feDropShadow',{dx:'0',dy:'4.2',stdDeviation:'2.2','flood-color':'#000000','flood-opacity':'.72'}));
        shadow.appendChild(node('feDropShadow',{dx:'0',dy:'0',stdDeviation:'.7','flood-color':palette.glow,'flood-opacity':'.28'}));
        defs.appendChild(shadow);
        svg.appendChild(defs);
        return palette;
    }

    function layeredPath(group, prefix, palette, d, options = {}) {
        const depthX = Number(options.depthX ?? 2.6);
        const depthY = Number(options.depthY ?? 3.2);
        group.appendChild(node('path',{
            d,transform:`translate(${depthX} ${depthY})`,fill:options.sideFill||`url(#${prefix}-side)`,
            stroke:palette.deep,'stroke-width':options.strokeWidth||1.35,'stroke-linejoin':'round',opacity:options.depthOpacity||.92
        }));
        group.appendChild(node('path',{
            d,fill:options.fill||`url(#${prefix}-body)`,stroke:options.stroke||palette.edge,
            'stroke-width':options.strokeWidth||1.35,'stroke-linejoin':'round'
        }));
        if (options.highlight !== false) {
            group.appendChild(node('path',{
                d,transform:'translate(-.7 -.8)',fill:'none',stroke:palette.shine,
                'stroke-width':'.72','stroke-linejoin':'round',opacity:'.38'
            }));
        }
    }

    function ring(group, prefix, palette, cx, cy, rx, ry, options = {}) {
        group.appendChild(node('ellipse',{cx:cx+2.2,cy:cy+2.7,rx,ry,fill:`url(#${prefix}-side)`,stroke:palette.deep,'stroke-width':'1.05',opacity:'.94'}));
        group.appendChild(node('ellipse',{cx,cy,rx,ry,fill:options.fill||`url(#${prefix}-rim)`,stroke:palette.edge,'stroke-width':'1.15'}));
        group.appendChild(node('ellipse',{cx:cx-rx*.18,cy:cy-ry*.28,rx:rx*.56,ry:Math.max(1,ry*.24),fill:palette.shine,opacity:'.28'}));
    }

    function orb(group, prefix, palette, cx, cy, radius) {
        group.appendChild(node('circle',{cx:cx+2.4,cy:cy+2.8,r:radius,fill:`url(#${prefix}-side)`,stroke:palette.deep,'stroke-width':'1.15'}));
        group.appendChild(node('circle',{cx,cy,r:radius,fill:`url(#${prefix}-orb)`,stroke:palette.edge,'stroke-width':'1.25'}));
        group.appendChild(node('ellipse',{cx:cx-radius*.34,cy:cy-radius*.38,rx:radius*.31,ry:radius*.2,fill:palette.shine,opacity:'.58'}));
    }

    function drawBase(group, prefix, palette) {
        group.appendChild(node('ellipse',{cx:'52',cy:'112',rx:'34',ry:'6.5',fill:'#000',opacity:'.38'}));
        layeredPath(group,prefix,palette,'M19 94 Q18 88 25 84 L77 84 Q84 88 83 95 L79 103 Q76 108 69 109 L33 109 Q26 108 22 103 Z',{fill:`url(#${prefix}-body)`,strokeWidth:1.45});
        ring(group,prefix,palette,51,88,29,5.4);
        ring(group,prefix,palette,51,101,32,6.1,{fill:`url(#${prefix}-body)`});
    }

    function drawPawn(group, prefix, palette) {
        layeredPath(group,prefix,palette,'M39 47 C39 56 35 64 31 72 C28 78 29 83 36 88 L66 88 C73 83 74 78 71 72 C67 64 63 56 63 47 Z');
        ring(group,prefix,palette,51,49,16.5,4.5);
        orb(group,prefix,palette,51,29,13.2);
    }

    function drawRook(group, prefix, palette) {
        layeredPath(group,prefix,palette,'M31 40 L71 40 L66 75 Q65 82 72 88 L30 88 Q37 82 36 75 Z');
        layeredPath(group,prefix,palette,'M24 18 L36 18 L36 28 L44 28 L44 18 L57 18 L57 28 L65 28 L65 18 L78 18 L74 40 L28 40 Z',{fill:`url(#${prefix}-rim)`,strokeWidth:1.5});
        ring(group,prefix,palette,51,42,23,5.1,{fill:`url(#${prefix}-body)`});
        group.appendChild(node('path',{d:'M38 49 L35 70',stroke:palette.shine,'stroke-width':'1.8',opacity:'.28','stroke-linecap':'round'}));
    }

    function drawKnight(group, prefix, palette) {
        layeredPath(group,prefix,palette,'M29 88 C31 75 38 68 40 60 C42 53 36 48 35 41 C33 31 38 21 50 14 L52 28 C59 24 68 25 73 31 C79 38 77 47 70 52 C66 55 62 57 57 57 L67 68 C71 74 72 81 73 88 Z',{strokeWidth:1.5});
        group.appendChild(node('path',{d:'M44 27 C52 34 50 43 42 51 C50 48 58 43 63 35',fill:'none',stroke:palette.deep,'stroke-width':'4','stroke-linecap':'round',opacity:'.75'}));
        group.appendChild(node('path',{d:'M46 28 C51 34 50 39 46 44',fill:'none',stroke:palette.shine,'stroke-width':'1.1',opacity:'.48'}));
        group.appendChild(node('circle',{cx:'63',cy:'35',r:'2.2',fill:palette.shine,stroke:palette.deep,'stroke-width':'1'}));
        group.appendChild(node('path',{d:'M70 46 Q65 49 59 48',fill:'none',stroke:palette.edge,'stroke-width':'1.1',opacity:'.62'}));
        ring(group,prefix,palette,51,87,25.5,5.2);
    }

    function drawBishop(group, prefix, palette) {
        layeredPath(group,prefix,palette,'M38 49 C40 57 36 65 32 73 C29 80 31 85 38 88 L64 88 C71 85 73 80 70 73 C66 65 62 57 64 49 Z');
        ring(group,prefix,palette,51,50,16.5,4.7);
        layeredPath(group,prefix,palette,'M51 14 C62 23 67 33 63 42 C60 48 55 51 51 53 C47 51 42 48 39 42 C35 33 40 23 51 14 Z',{fill:`url(#${prefix}-orb)`,strokeWidth:1.4});
        group.appendChild(node('path',{d:'M57 22 L46 43',fill:'none',stroke:palette.deep,'stroke-width':'3.1','stroke-linecap':'round'}));
        group.appendChild(node('path',{d:'M55.5 22.5 L46.8 39.8',fill:'none',stroke:palette.shine,'stroke-width':'.8',opacity:'.5'}));
    }

    function drawQueen(group, prefix, palette) {
        layeredPath(group,prefix,palette,'M36 49 C39 58 35 66 31 74 C28 81 31 86 38 89 L64 89 C71 86 74 81 71 74 C67 66 63 58 66 49 Z');
        ring(group,prefix,palette,51,50,19,5);
        layeredPath(group,prefix,palette,'M32 46 L27 24 L40 35 L51 17 L62 35 L75 24 L70 46 Z',{fill:`url(#${prefix}-rim)`,strokeWidth:1.45});
        [[27,23],[40,34],[51,16],[62,34],[75,23]].forEach(([cx,cy],index)=>orb(group,prefix,palette,cx,cy,index===2?4.7:4.1));
    }

    function drawKing(group, prefix, palette) {
        layeredPath(group,prefix,palette,'M37 51 C40 60 36 68 32 76 C29 82 31 86 38 89 L64 89 C71 86 73 82 70 76 C66 68 62 60 65 51 Z');
        ring(group,prefix,palette,51,50,18.5,5);
        layeredPath(group,prefix,palette,'M38 39 Q51 29 64 39 L60 49 L42 49 Z',{fill:`url(#${prefix}-body)`,strokeWidth:1.35});
        layeredPath(group,prefix,palette,'M48 11 L54 11 L54 20 L62 20 L62 27 L54 27 L54 36 L48 36 L48 27 L40 27 L40 20 L48 20 Z',{fill:`url(#${prefix}-rim)`,strokeWidth:1.3,depthX:1.8,depthY:2.1});
    }

    const drawers = Object.freeze({p:drawPawn,r:drawRook,n:drawKnight,b:drawBishop,q:drawQueen,k:drawKing});

    function createPiece(piece, options = {}) {
        const key = pieceKey(piece);
        if (!key) return document.createTextNode('');
        const isWhite = key[0] === 'w';
        const prefix = `nnr2-${++sequence}`;
        const svg = node('svg',{viewBox:'0 0 104 120',preserveAspectRatio:'xMidYMax meet',focusable:'false','aria-hidden':'true'});
        svg.classList.add(options.captured?'royal-3d-piece-captured':'royal-3d-piece',isWhite?'white':'black',`piece-${key[1]}`);
        if (options.extraClass) String(options.extraClass).split(/\s+/).filter(Boolean).forEach(name=>svg.classList.add(name));
        svg.dataset.pieceKey=key;
        svg.dataset.pieceColor=isWhite?'white':'black';
        svg.dataset.pieceAsset='royal-sculpted-svg-3d-v2';
        svg.dataset.pieceTheme=THEME;
        const palette=addDefinitions(svg,prefix,isWhite);
        const group=node('g',{filter:`url(#${prefix}-shadow)`});
        drawers[key[1]](group,prefix,palette);
        drawBase(group,prefix,palette);
        svg.appendChild(group);
        return svg;
    }

    function applyTheme() {
        if (document.body) document.body.dataset.boardTheme=THEME;
        try { localStorage.setItem('nn_chess_board_theme',THEME); } catch (error) {}
        document.querySelectorAll('[data-board-settings],#quickPlayBoardSettings').forEach(button=>button.remove());
        document.getElementById('boardSettingsModal')?.remove();
    }

    const renderer=Object.freeze({version:'royal-3d-2.0.0',theme:THEME,create:createPiece,pieceKey,currentTheme:()=>THEME,isPremiumTheme:()=>true});
    Object.defineProperty(window,'NNChessPieces',{configurable:false,enumerable:true,get:()=>renderer,set:()=>renderer});
    window.NNRoyalChess=Object.freeze({version:'2.0.0',theme:THEME,renderer,createPiece,applyTheme});
    applyTheme();
    document.addEventListener('DOMContentLoaded',applyTheme,{once:true});
})();

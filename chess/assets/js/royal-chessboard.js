(() => {
    'use strict';

    if (window.NNRoyalChess?.version === '3.0.0') return;

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const THEME = 'royal-wooden-3d';
    let sequence = 0;

    const el = (name, attrs = {}) => {
        const node = document.createElementNS(SVG_NS, name);
        Object.entries(attrs).forEach(([key, value]) => {
            if (value !== undefined && value !== null) node.setAttribute(key, String(value));
        });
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

    function gradient(defs, id, type, attrs, stops) {
        const g = el(type, {id, ...attrs});
        stops.forEach(([offset, color, opacity = 1]) => g.appendChild(el('stop', {
            offset, 'stop-color':color, 'stop-opacity':opacity
        })));
        defs.appendChild(g);
    }

    function definitions(svg, id, white) {
        const defs = el('defs');
        const p = white ? {
            hi:'#fffdf3', light:'#f7e4b6', mid:'#d8aa63', low:'#9c5b24', deep:'#3e1808',
            side:'#6d3210', edge:'#ffd987', gold:'#d9982e', goldDeep:'#6e3408', shine:'#ffffff'
        } : {
            hi:'#9c9388', light:'#51463e', mid:'#211713', low:'#0b0705', deep:'#010101',
            side:'#080403', edge:'#e0a847', gold:'#b86e16', goldDeep:'#3d1803', shine:'#f4dca4'
        };

        gradient(defs, `${id}-body`, 'linearGradient', {x1:'8%',y1:'0%',x2:'92%',y2:'100%'}, [
            ['0%',p.hi],['18%',p.light],['48%',p.mid],['75%',p.low],['100%',p.deep]
        ]);
        gradient(defs, `${id}-side`, 'linearGradient', {x1:'0%',y1:'0%',x2:'100%',y2:'100%'}, [
            ['0%',p.mid],['45%',p.side],['100%',p.deep]
        ]);
        gradient(defs, `${id}-gold`, 'linearGradient', {x1:'0%',y1:'0%',x2:'100%',y2:'100%'}, [
            ['0%','#fff1a8'],['18%',p.edge],['48%',p.gold],['78%',p.goldDeep],['100%','#210b01']
        ]);
        gradient(defs, `${id}-orb`, 'radialGradient', {cx:'31%',cy:'24%',r:'76%'}, [
            ['0%',p.shine],['18%',p.hi],['52%',p.mid],['100%',p.deep]
        ]);
        gradient(defs, `${id}-gloss`, 'linearGradient', {x1:'0%',y1:'0%',x2:'100%',y2:'100%'}, [
            ['0%',p.shine,.86],['38%',p.shine,.2],['100%',p.shine,0]
        ]);

        const shadow = el('filter',{id:`${id}-shadow`,x:'-40%',y:'-35%',width:'180%',height:'190%'});
        shadow.appendChild(el('feDropShadow',{dx:'0',dy:'5.5','stdDeviation':'2.8','flood-color':'#000','flood-opacity':'.78'}));
        defs.appendChild(shadow);

        const glow = el('filter',{id:`${id}-glow`,x:'-30%',y:'-30%',width:'160%',height:'170%'});
        glow.appendChild(el('feGaussianBlur',{'stdDeviation':'1.2',result:'blur'}));
        glow.appendChild(el('feMerge'));
        defs.appendChild(glow);
        svg.appendChild(defs);
        return p;
    }

    function path(g, d, fill, stroke, width = 1.4, attrs = {}) {
        g.appendChild(el('path',{d,fill,stroke,'stroke-width':width,'stroke-linejoin':'round',...attrs}));
    }
    function ellipse(g,cx,cy,rx,ry,fill,stroke,width=1.2,attrs={}) {
        g.appendChild(el('ellipse',{cx,cy,rx,ry,fill,stroke,'stroke-width':width,...attrs}));
    }
    function circle(g,cx,cy,r,fill,stroke,width=1.2,attrs={}) {
        g.appendChild(el('circle',{cx,cy,r,fill,stroke,'stroke-width':width,...attrs}));
    }

    function layeredPath(g,id,d,{stroke='#2b1005',width=1.35,depthX=3,depthY=3,fill=`url(#${id}-body)`}={}) {
        path(g,d,`url(#${id}-side)`,'#120502',width,{transform:`translate(${depthX} ${depthY})`,opacity:.9});
        path(g,d,fill,stroke,width);
        path(g,d,'none','#fff',.7,{transform:'translate(-.7 -.7)',opacity:.24});
    }

    function ring(g,id,cx,cy,rx,ry,scale=1) {
        ellipse(g,cx+2.2,cy+2.6,rx,ry,`url(#${id}-side)`,'#170602',1.1,{opacity:.95});
        ellipse(g,cx,cy,rx,ry,`url(#${id}-gold)`,'#4d2106',1.1);
        ellipse(g,cx-rx*.18,cy-ry*.25,rx*.58,Math.max(1,ry*.26),'#fff','none',0,{opacity:.22});
        if (scale !== 1) g.lastChild?.setAttribute('transform',`scale(${scale})`);
    }

    function base(g,id) {
        ellipse(g,53,109,35,7,'#000','none',0,{opacity:.38});
        layeredPath(g,id,'M18 94 Q18 87 26 84 L74 84 Q82 87 82 94 L78 102 Q74 107 68 108 L32 108 Q26 107 22 102 Z',{fill:`url(#${id}-body)`,width:1.5});
        ring(g,id,50,88,29,5.8);
        ring(g,id,50,101,32,6.3);
    }

    function pawn(g,id) {
        layeredPath(g,id,'M39 48 C40 57 35 65 31 73 C28 79 31 84 38 87 L62 87 C69 84 72 79 69 73 C65 65 60 57 61 48 Z');
        ring(g,id,50,49,16.5,4.6);
        circle(g,50,30,13.5,`url(#${id}-orb)`,'#2a1005',1.4);
        ellipse(g,45,25,4.6,3,'#fff','none',0,{opacity:.45});
    }

    function rook(g,id) {
        layeredPath(g,id,'M31 40 L69 40 L66 76 Q65 82 71 87 L29 87 Q35 82 34 76 Z');
        layeredPath(g,id,'M24 18 L36 18 L36 27 L44 27 L44 18 L56 18 L56 27 L64 27 L64 18 L76 18 L72 40 L28 40 Z',{fill:`url(#${id}-gold)`,width:1.3,depthX:2.4,depthY:2.6});
        ring(g,id,50,42,22,4.8);
    }

    function knight(g,id) {
        layeredPath(g,id,'M28 87 C30 75 38 68 39 59 C40 51 34 46 34 38 C34 28 41 19 52 14 L51 27 C59 23 67 25 72 31 C78 38 76 47 69 52 C65 55 61 56 57 56 L66 67 C71 74 72 81 73 87 Z');
        path(g,'M43 29 C49 35 48 42 41 50 C49 48 56 43 62 36','none',`url(#${id}-gold)`,3);
        circle(g,62,35,2.4,`url(#${id}-gold)`,'#170602',1);
        ring(g,id,50,87,25,5.2);
    }

    function bishop(g,id) {
        layeredPath(g,id,'M37 50 C39 58 35 65 31 72 C28 79 31 85 38 88 L62 88 C69 85 72 79 69 72 C65 65 61 58 63 50 Z');
        ring(g,id,50,51,16.5,4.6);
        layeredPath(g,id,'M50 14 C61 23 66 32 62 41 C59 47 54 51 50 52 C46 51 41 47 38 41 C34 32 39 23 50 14 Z',{fill:`url(#${id}-orb)`,depthX:2.2,depthY:2.4});
        path(g,'M55 23 L45 42','none',`url(#${id}-gold)`,2.7);
    }

    function queen(g,id) {
        layeredPath(g,id,'M34 47 L28 24 L41 35 L50 18 L59 35 L72 24 L66 47 Z',{fill:`url(#${id}-gold)`,depthX:2.6,depthY:2.8});
        [28,41,50,59,72].forEach((cx,index)=>circle(g,cx,index===2?17:23,index===2?4.8:4.2,`url(#${id}-orb)`,'#2a1005',1.05));
        ring(g,id,50,49,19,4.8);
        layeredPath(g,id,'M37 52 C39 61 34 68 30 75 C27 81 31 86 38 88 L62 88 C69 86 73 81 70 75 C66 68 61 61 63 52 Z');
    }

    function king(g,id) {
        layeredPath(g,id,'M47 11 L53 11 L53 19 L61 19 L61 25 L53 25 L53 35 L47 35 L47 25 L39 25 L39 19 L47 19 Z',{fill:`url(#${id}-gold)`,width:1.1,depthX:2,depthY:2});
        layeredPath(g,id,'M37 38 Q50 29 63 38 L59 48 L41 48 Z',{fill:`url(#${id}-orb)`,depthX:2.2,depthY:2.4});
        ring(g,id,50,50,18,4.8);
        layeredPath(g,id,'M37 53 C39 62 34 69 30 76 C27 82 31 86 38 88 L62 88 C69 86 73 82 70 76 C66 69 61 62 63 53 Z');
    }

    const draw = {p:pawn,r:rook,n:knight,b:bishop,q:queen,k:king};

    function createPiece(piece, options = {}) {
        const key = pieceKey(piece);
        if (!key) return document.createTextNode('');
        const white = key[0] === 'w';
        const id = `nnr3-${++sequence}`;
        const svg = el('svg',{viewBox:'0 0 100 120',focusable:'false','aria-hidden':'true',preserveAspectRatio:'xMidYMax meet'});
        svg.classList.add(options.captured ? 'royal-3d-piece-captured' : 'royal-3d-piece',white?'white':'black',`piece-${key[1]}`);
        if (options.extraClass) String(options.extraClass).split(/\s+/).filter(Boolean).forEach(c=>svg.classList.add(c));
        svg.dataset.pieceKey = key;
        svg.dataset.pieceColor = white ? 'white' : 'black';
        svg.dataset.pieceAsset = 'royal-sculpted-svg-v3';
        svg.dataset.pieceTheme = THEME;
        definitions(svg,id,white);
        const g = el('g',{filter:`url(#${id}-shadow)`});
        draw[key[1]](g,id);
        base(g,id);
        svg.appendChild(g);
        return svg;
    }

    function applyTheme() {
        if (document.body) document.body.dataset.boardTheme = THEME;
        try { localStorage.setItem('nn_chess_board_theme',THEME); } catch (_) {}
        document.querySelectorAll('[data-board-settings],#quickPlayBoardSettings').forEach(button=>button.remove());
        document.getElementById('boardSettingsModal')?.remove();
    }

    const renderer = Object.freeze({
        version:'royal-3d-3.0.0',theme:THEME,create:createPiece,pieceKey,
        currentTheme:()=>THEME,isPremiumTheme:()=>true
    });

    try {
        Object.defineProperty(window,'NNChessPieces',{configurable:true,enumerable:true,get:()=>renderer,set:()=>renderer});
    } catch (_) {
        window.NNChessPieces = renderer;
    }

    window.NNRoyalChess = Object.freeze({version:'3.0.0',theme:THEME,renderer,createPiece,applyTheme});
    applyTheme();
    document.addEventListener('DOMContentLoaded',applyTheme,{once:true});
})();
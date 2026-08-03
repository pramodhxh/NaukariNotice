(() => {
    'use strict';

    if (window.NNChessPieceThemeBridge?.version === '20260804-2') return;

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const DEFAULT_THEME = 'current-default';
    const ELEGANT_THEME = 'elegant-classic-2d';
    const DEFAULT_PREMIUM_THEME = 'royal-wooden-3d';
    const PIECE_NAMES = Object.freeze({ p:'pawn', n:'knight', b:'bishop', r:'rook', q:'queen', k:'king' });
    let rendererValue = null;
    let svgSequence = 0;

    function selectedTheme(value = '') {
        return String(value || document.body?.dataset.boardTheme || DEFAULT_THEME).trim() || DEFAULT_THEME;
    }

    function rendererTheme(value = '') {
        const theme = selectedTheme(value);
        return theme === DEFAULT_THEME ? DEFAULT_PREMIUM_THEME : theme;
    }

    function pieceKey(piece, renderer = null) {
        if (renderer && typeof renderer.pieceKey === 'function') {
            const resolved = String(renderer.pieceKey(piece) || '');
            if (/^[wb][prnbqk]$/.test(resolved)) return resolved;
        }
        if (piece && typeof piece === 'object') {
            const color = String(piece.color || '').toLowerCase() === 'w' ? 'w' : 'b';
            const type = String(piece.type || '').toLowerCase();
            return /^[prnbqk]$/.test(type) ? color + type : '';
        }
        const token = String(piece || '');
        if (!/^[prnbqkPRNBQK]$/.test(token)) return '';
        return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
    }

    function node(name, attributes = {}, text = '') {
        const element = document.createElementNS(SVG_NS, name);
        Object.entries(attributes).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') element.setAttribute(key, String(value));
        });
        if (text) element.textContent = text;
        return element;
    }

    function palette(color, theme) {
        const glass = theme === 'modern-glass-3d';
        if (color === 'white') {
            return glass ? {
                top:'#ffffff', mid:'#eefcff', low:'#91bbc7', deep:'#395e69',
                edge:'#d9fbff', rim:'#76d9ef', shine:'#ffffff', shadow:'#071319', glow:'#66dfff'
            } : {
                top:'#fffef6', mid:'#f7e8c1', low:'#c99e53', deep:'#70471e',
                edge:'#f9d476', rim:'#b97827', shine:'#ffffff', shadow:'#251205', glow:'#f1c45e'
            };
        }
        return glass ? {
            top:'#8eb6c1', mid:'#243b45', low:'#0a1217', deep:'#020405',
            edge:'#78d8ec', rim:'#1b6f7f', shine:'#d8fbff', shadow:'#000000', glow:'#25d7ff'
        } : {
            top:'#8a969c', mid:'#30383d', low:'#111518', deep:'#030405',
            edge:'#a6b1b5', rim:'#296b70', shine:'#eef9fa', shadow:'#000000', glow:'#2ca4aa'
        };
    }

    function addGradient(defs, id, type, stops, attributes = {}) {
        const gradient = node(type, { id, ...attributes });
        stops.forEach(([offset, color, opacity = 1]) => {
            gradient.appendChild(node('stop', { offset, 'stop-color':color, 'stop-opacity':opacity }));
        });
        defs.appendChild(gradient);
    }

    function addDefinitions(svg, prefix, colors, glass) {
        const defs = node('defs');
        addGradient(defs, `${prefix}-body`, 'linearGradient', [
            ['0%', colors.top], ['30%', colors.mid], ['68%', colors.low], ['100%', colors.deep]
        ], { x1:'12%', y1:'0%', x2:'88%', y2:'100%' });
        addGradient(defs, `${prefix}-side`, 'linearGradient', [
            ['0%', colors.mid], ['50%', colors.low], ['100%', colors.deep]
        ], { x1:'0%', y1:'0%', x2:'100%', y2:'100%' });
        addGradient(defs, `${prefix}-base`, 'linearGradient', [
            ['0%', colors.edge], ['22%', colors.mid], ['58%', colors.low], ['100%', colors.deep]
        ], { x1:'0%', y1:'0%', x2:'100%', y2:'100%' });
        addGradient(defs, `${prefix}-orb`, 'radialGradient', [
            ['0%', colors.shine], ['28%', colors.top], ['64%', colors.mid], ['100%', colors.deep]
        ], { cx:'32%', cy:'24%', r:'72%' });
        addGradient(defs, `${prefix}-shine`, 'linearGradient', [
            ['0%', colors.shine, .82], ['42%', colors.shine, .22], ['100%', colors.shine, 0]
        ], { x1:'0%', y1:'0%', x2:'100%', y2:'100%' });

        const shadow = node('filter', { id:`${prefix}-shadow`, x:'-35%', y:'-25%', width:'170%', height:'175%' });
        shadow.appendChild(node('feDropShadow', {
            dx:'0', dy:'4', stdDeviation:'2.5', 'flood-color':colors.shadow, 'flood-opacity':'.78'
        }));
        if (glass) {
            shadow.appendChild(node('feDropShadow', {
                dx:'0', dy:'0', stdDeviation:'1.6', 'flood-color':colors.glow, 'flood-opacity':'.7'
            }));
        }
        defs.appendChild(shadow);
        svg.appendChild(defs);
    }

    function drawLayeredPath(group, prefix, colors, d, options = {}) {
        const strokeWidth = options.strokeWidth || 1.5;
        group.appendChild(node('path', {
            d,
            transform:`translate(${options.depthX || 3} ${options.depthY || 3})`,
            fill:`url(#${prefix}-side)`,
            stroke:colors.deep,
            'stroke-width':strokeWidth,
            'stroke-linejoin':'round',
            opacity:options.depthOpacity || .88
        }));
        group.appendChild(node('path', {
            d,
            fill:options.fill || `url(#${prefix}-body)`,
            stroke:options.stroke || colors.edge,
            'stroke-width':strokeWidth,
            'stroke-linejoin':'round'
        }));
        if (options.highlight !== false) {
            group.appendChild(node('path', {
                d,
                transform:'translate(-1 -1)',
                fill:'none',
                stroke:colors.shine,
                'stroke-width':'.9',
                'stroke-linejoin':'round',
                opacity:'.48'
            }));
        }
    }

    function drawRing(group, prefix, colors, cx, cy, rx, ry, options = {}) {
        group.appendChild(node('ellipse', {
            cx:cx + 2.5, cy:cy + 3, rx, ry,
            fill:`url(#${prefix}-side)`, stroke:colors.deep, 'stroke-width':'1.2', opacity:'.9'
        }));
        group.appendChild(node('ellipse', {
            cx, cy, rx, ry,
            fill:options.fill || `url(#${prefix}-base)`, stroke:colors.edge, 'stroke-width':'1.35'
        }));
        group.appendChild(node('ellipse', {
            cx:cx - rx * .18, cy:cy - ry * .25, rx:rx * .55, ry:Math.max(1, ry * .25),
            fill:colors.shine, opacity:options.highlightOpacity || '.22'
        }));
    }

    function drawBase(group, prefix, colors) {
        group.appendChild(node('ellipse', { cx:'52', cy:'108', rx:'35', ry:'7', fill:colors.shadow, opacity:'.44' }));
        drawLayeredPath(group, prefix, colors, 'M19 94 Q18 88 25 85 L75 85 Q82 88 81 94 L78 101 Q75 105 69 106 L31 106 Q25 105 22 101 Z', {
            fill:`url(#${prefix}-base)`, strokeWidth:1.6
        });
        drawRing(group, prefix, colors, 50, 87, 28, 5.5);
        drawRing(group, prefix, colors, 50, 99, 31, 6.2, { highlightOpacity:'.16' });
    }

    function drawPawn(group, prefix, colors) {
        drawLayeredPath(group, prefix, colors, 'M39 45 C39 52 35 60 31 68 C27 76 29 82 35 87 L65 87 C71 82 73 76 69 68 C65 60 61 52 61 45 Z');
        drawRing(group, prefix, colors, 50, 47, 16, 4.4);
        group.appendChild(node('circle', { cx:'52.5', cy:'30.5', r:'13', fill:`url(#${prefix}-side)`, stroke:colors.deep, 'stroke-width':'1.4' }));
        group.appendChild(node('circle', { cx:'50', cy:'28', r:'13', fill:`url(#${prefix}-orb)`, stroke:colors.edge, 'stroke-width':'1.5' }));
        group.appendChild(node('ellipse', { cx:'45', cy:'23.5', rx:'5', ry:'3.3', fill:colors.shine, opacity:'.55' }));
    }

    function drawRook(group, prefix, colors) {
        drawLayeredPath(group, prefix, colors, 'M31 39 L69 39 L65 74 Q64 81 70 87 L30 87 Q36 81 35 74 Z');
        drawLayeredPath(group, prefix, colors, 'M25 18 L36 18 L36 27 L44 27 L44 18 L56 18 L56 27 L64 27 L64 18 L75 18 L72 39 L28 39 Z', {
            fill:`url(#${prefix}-base)`, strokeWidth:1.7
        });
        drawRing(group, prefix, colors, 50, 42, 22, 5);
        group.appendChild(node('path', { d:'M37 48 L34 70', stroke:colors.shine, 'stroke-width':'2', opacity:'.35', 'stroke-linecap':'round' }));
    }

    function drawKnight(group, prefix, colors) {
        drawLayeredPath(group, prefix, colors, 'M29 86 C32 73 38 67 39 59 C40 52 34 48 33 41 C31 31 36 22 47 15 L49 28 C55 24 63 23 69 28 C75 33 77 41 73 48 C70 52 66 55 59 55 L66 65 C69 71 70 79 71 86 Z', {
            strokeWidth:1.65
        });
        group.appendChild(node('path', {
            d:'M43 27 C49 34 47 42 41 49 C48 47 55 43 60 36',
            fill:'none', stroke:colors.deep, 'stroke-width':'4.2', 'stroke-linecap':'round', opacity:'.72'
        }));
        group.appendChild(node('circle', { cx:'61', cy:'35', r:'2.2', fill:colors.shine, stroke:colors.deep, 'stroke-width':'1' }));
        group.appendChild(node('path', { d:'M68 46 Q63 48 58 47', fill:'none', stroke:colors.shine, 'stroke-width':'1.2', opacity:'.55' }));
        drawRing(group, prefix, colors, 50, 86, 25, 5.2);
    }

    function drawBishop(group, prefix, colors) {
        drawLayeredPath(group, prefix, colors, 'M37 47 C39 55 35 62 31 70 C27 78 31 84 37 87 L63 87 C69 84 73 78 69 70 C65 62 61 55 63 47 Z');
        drawRing(group, prefix, colors, 50, 48, 16, 4.5);
        drawLayeredPath(group, prefix, colors, 'M50 14 C39 22 35 31 39 39 C42 45 46 48 50 50 C54 48 58 45 61 39 C65 31 61 22 50 14 Z', {
            fill:`url(#${prefix}-orb)`, strokeWidth:1.5
        });
        group.appendChild(node('path', { d:'M56 23 L45 40', stroke:colors.deep, 'stroke-width':'3.3', 'stroke-linecap':'round', opacity:'.9' }));
        group.appendChild(node('path', { d:'M55 23 L47 36', stroke:colors.shine, 'stroke-width':'.9', 'stroke-linecap':'round', opacity:'.55' }));
    }

    function drawQueen(group, prefix, colors) {
        drawLayeredPath(group, prefix, colors, 'M35 48 C38 58 34 66 30 73 C27 79 31 84 37 87 L63 87 C69 84 73 79 70 73 C66 66 62 58 65 48 Z');
        drawRing(group, prefix, colors, 50, 49, 20, 5);
        drawLayeredPath(group, prefix, colors, 'M27 24 L36 37 L42 21 L50 37 L58 21 L64 37 L73 24 L68 48 L32 48 Z', {
            fill:`url(#${prefix}-base)`, strokeWidth:1.55
        });
        [[27,21],[42,18],[58,18],[73,21]].forEach(([cx,cy]) => {
            group.appendChild(node('circle', { cx:cx + 1.8, cy:cy + 2, r:'4', fill:colors.deep, opacity:'.72' }));
            group.appendChild(node('circle', { cx, cy, r:'4', fill:`url(#${prefix}-orb)`, stroke:colors.edge, 'stroke-width':'1' }));
        });
        group.appendChild(node('ellipse', { cx:'50', cy:'42', rx:'12', ry:'3', fill:colors.shine, opacity:'.24' }));
    }

    function drawKing(group, prefix, colors) {
        drawLayeredPath(group, prefix, colors, 'M36 49 C39 57 35 66 31 73 C27 80 31 84 37 87 L63 87 C69 84 73 80 69 73 C65 66 61 57 64 49 Z');
        drawRing(group, prefix, colors, 50, 50, 19, 5);
        drawLayeredPath(group, prefix, colors, 'M34 32 L42 43 L50 36 L58 43 L66 32 L64 50 L36 50 Z', {
            fill:`url(#${prefix}-base)`, strokeWidth:1.5
        });
        group.appendChild(node('rect', { x:'47', y:'10', width:'8', height:'24', rx:'2', fill:`url(#${prefix}-body)`, stroke:colors.edge, 'stroke-width':'1.4' }));
        group.appendChild(node('rect', { x:'39', y:'17', width:'24', height:'8', rx:'2', fill:`url(#${prefix}-body)`, stroke:colors.edge, 'stroke-width':'1.4' }));
        group.appendChild(node('path', { d:'M49 13 L49 31', stroke:colors.shine, 'stroke-width':'1.3', opacity:'.55' }));
    }

    const DRAWERS = Object.freeze({ p:drawPawn, r:drawRook, n:drawKnight, b:drawBishop, q:drawQueen, k:drawKing });

    function createPremiumPiece(piece, options, renderer) {
        const key = pieceKey(piece, renderer);
        if (!key) return null;
        const theme = rendererTheme(options.theme);
        if (theme === ELEGANT_THEME) return null;

        const color = key.startsWith('w') ? 'white' : 'black';
        const type = key.slice(1);
        const glass = theme === 'modern-glass-3d';
        const colors = palette(color, theme);
        const prefix = `nn3d-${++svgSequence}`;
        const captured = Boolean(options.captured);
        const extraClass = String(options.extraClass || '').trim();
        const svg = node('svg', {
            viewBox:'0 0 100 116',
            preserveAspectRatio:'xMidYMid meet',
            role:'img',
            'aria-label':`${color === 'white' ? 'White' : 'Black'} ${PIECE_NAMES[type]}`,
            focusable:'false'
        });
        svg.className.baseVal = [captured ? 'captured-piece-image' : 'piece-image', color, `piece-${type}`, extraClass]
            .filter(Boolean).join(' ');
        svg.dataset.pieceKey = key;
        svg.dataset.pieceAsset = 'approved-3d-svg';
        svg.dataset.pieceFinish = color === 'white' ? 'glossy-ivory-crystal' : 'glossy-gunmetal-crystal';
        svg.dataset.pieceTheme = selectedTheme(options.theme);
        svg.style.display = 'block';
        svg.style.overflow = 'visible';
        svg.style.filter = 'none';
        svg.style.pointerEvents = 'none';
        if (!captured) {
            svg.style.width = '92%';
            svg.style.height = '92%';
        }

        addDefinitions(svg, prefix, colors, glass);
        const group = node('g', { filter:`url(#${prefix}-shadow)` });
        drawBase(group, prefix, colors);
        DRAWERS[type](group, prefix, colors);
        group.appendChild(node('path', {
            d:'M31 29 C37 19 45 15 52 15 C43 24 39 38 39 59 C39 76 33 88 26 96',
            fill:'none', stroke:`url(#${prefix}-shine)`, 'stroke-width':'4', 'stroke-linecap':'round', opacity:'.38'
        }));
        svg.appendChild(group);
        return svg;
    }

    function wrapRenderer(renderer) {
        if (!renderer || typeof renderer.create !== 'function') return renderer || null;
        if (renderer.__nnPieceThemeBridgeVersion === '20260804-2') return renderer;

        const originalCreate = renderer.create.bind(renderer);
        const originalCurrentTheme = typeof renderer.currentTheme === 'function'
            ? renderer.currentTheme.bind(renderer)
            : () => selectedTheme();

        const wrapped = {
            ...renderer,
            __nnPieceThemeBridge:true,
            __nnPieceThemeBridgeVersion:'20260804-2',
            create(piece, options = {}) {
                const requestedTheme = selectedTheme(options.theme || originalCurrentTheme());
                if (requestedTheme !== ELEGANT_THEME) {
                    const premium = createPremiumPiece(piece, { ...options, theme:requestedTheme }, renderer);
                    if (premium) return premium;
                }
                return originalCreate(piece, { ...options, theme:ELEGANT_THEME });
            },
            currentTheme() {
                return selectedTheme();
            },
            isPremiumTheme(theme = '') {
                return selectedTheme(theme) !== ELEGANT_THEME;
            }
        };

        return Object.freeze(wrapped);
    }

    function publishRenderer(renderer) {
        rendererValue = wrapRenderer(renderer);
        if (rendererValue) {
            document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {
                detail:{ renderer:rendererValue }
            }));
        }
    }

    const existing = window.NNChessPieces || null;
    publishRenderer(existing);

    try {
        const descriptor = Object.getOwnPropertyDescriptor(window, 'NNChessPieces');
        if (!descriptor || descriptor.configurable) {
            Object.defineProperty(window, 'NNChessPieces', {
                configurable:true,
                enumerable:true,
                get() { return rendererValue; },
                set(value) { publishRenderer(value); }
            });
        } else if (existing) {
            rendererValue = wrapRenderer(existing);
        }
    } catch (error) {
        rendererValue = wrapRenderer(existing);
    }

    window.NNChessPieceThemeBridge = Object.freeze({
        version:'20260804-2',
        selectedTheme,
        rendererTheme,
        wrapRenderer,
        getRenderer:() => rendererValue
    });
})();

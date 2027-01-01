// The buttons over the meshes keep the same hit areas for touch, mouse and keyboard.
window.pokerTable = function (stage, cards, ranks, reduced) {
    const view = stage.querySelector('.poker-scene');
    const canvas = view.querySelector('canvas');
    const context = canvas.getContext('webgl', { antialias: true, alpha: false });
    if (!context || !window.THREE) return null;
    const renderer = new THREE.WebGLRenderer({ canvas, context });
    const mobile = matchMedia('(pointer: coarse)').matches;
    let pixelBudget = mobile ? 1150000 : 2400000;
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x0d0705);
    const camera = new THREE.OrthographicCamera(-8, 8, 5, -5, 0.1, 80);
    const { sin, cos, PI, min, max } = Math;
    const angle = 0.42;
    camera.position.set(0, 30 * sin(angle), 30 * cos(angle));
    camera.lookAt(0, 0, 0);
    const vector = (x, y, z) => new THREE.Vector3(x, y, z);
    function group(parent, x = 0, y = 0, z = 0) {
        const node = new THREE.Group();
        node.position.set(x, y, z);
        parent.add(node);
        return node;
    }
    const satin = (color, shine = 25, specular = 0x251920) => new THREE.MeshPhongMaterial({ color, shininess: shine, specular });
    const lit = color => new THREE.MeshBasicMaterial({ color });
    function mesh(parent, geometry, material, x = 0, y = 0, z = 0) {
        const node = new THREE.Mesh(geometry, material);
        node.position.set(x, y, z);
        parent.add(node);
        return node;
    }
    scene.add(new THREE.HemisphereLight(0xffecdf, 0xe899ae, 0.55));
    function light(color, power, x, y, z) {
        const source = new THREE.DirectionalLight(color, power);
        source.position.set(x, y, z);
        scene.add(source);
    }
    light(0xfff3dc, 0.69, -4, 7, 6);
    light(0xff989b, 0.78, 4, 3, -5);
    light(0x99dfff, 0.32, 5, 1, 3);
    const gold = satin(0xb77b39, 50, 0x705124);
    const brass = lit(0xcba363);
    const ink = satin(0x130c0b);
    const ring = (parent, mat, radius, width, x, y, z) => mesh(parent, new THREE.TorusGeometry(radius, width, 6, 96), mat, x, y, z);

    let dirty = true;
    const loader = new THREE.TextureLoader();
    function load(name) {
        const map = loader.load('/images/games/poker/' + name + '.webp', () => {
            dirty = true;
        });
        map.minFilter = THREE.LinearFilter;
        map.generateMipmaps = false;
        return map;
    }

    // Curve the bar around the room, leaving the foreground for the felt and rails.
    const wall = group(scene, 0, -2.36, -10);
    wall.rotation.x = -angle;
    const room = new THREE.PlaneGeometry(1, 1, 32, 1);
    const pos = room.attributes.position;
    for (let i = 0; i < pos.count; i++) pos.setZ(i, 8 * pos.getX(i) ** 2);
    const backdrop = mesh(wall, room, new THREE.MeshBasicMaterial({ map: load('lounge') }));

    function texture(width, height, paint) {
        const surface = document.createElement('canvas');
        surface.width = width;
        surface.height = height;
        paint(surface.getContext('2d'));
        return new THREE.CanvasTexture(surface);
    }
    const table = group(scene, 0, 0, 3.04);
    table.scale.z = 1.015;
    const cylinder = new THREE.CylinderGeometry(1, 1, 1, 112);
    function surface(mat, radius, height, y) {
        const disc = mesh(table, cylinder, mat, 0, y);
        disc.scale.set(radius, height, radius);
    }
    surface(ink, 6.42, 1.8, -1);
    surface(gold, 6.44, 0.09, -0.36);
    const felt = texture(512, 512, ctx => {
        ctx.scale(0.5, 0.5);
        const g = ctx.createRadialGradient(512, 395, 0, 512, 512, 515);
        g.addColorStop(0, '#11604f');
        g.addColorStop(0.75, '#073e36');
        g.addColorStop(1, '#021b18');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, 1024, 1024);
        const pixels = ctx.getImageData(0, 0, 512, 512);
        for (let i = 0; i < pixels.data.length; i += 4) {
            const grain = Math.random() * 18 - 9;
            for (let j = 0; j < 3; j++) pixels.data[i + j] += grain;
        }
        ctx.putImageData(pixels, 0, 0);
    });
    surface(new THREE.MeshLambertMaterial({ map: felt }), 6.14, 0.16, -0.08);
    for (const [r, w, mat, y] of [
        [6.2, 0.28, satin(0x281514, 14, 0x241413), -0.04],
        [5.96, 0.028, gold, 0.085],
        [6.45, 0.024, gold, -0.15],
        [5.53, 0.012, brass, 0.01],
        [5.45, 0.012, brass, 0.01],
    ]) {
        ring(table, mat, r, w, 0, y, 0).rotation.x = PI / 2;
    }
    const mark = new THREE.BoxGeometry(0.12, 0.012, 0.12);
    for (let i = 0; i < 32; i++) {
        const a = (i * PI) / 16;
        mesh(table, mark, brass, 5.75 * sin(a), 0.01, 5.75 * cos(a)).rotation.y = a + PI / 4;
    }

    // The local axes follow the camera. The front UVs use the portrait's original
    // pixel coordinates so the lighting, features and fabric stay registered.
    const host = group(scene, 0, 0, -4.92);
    host.rotation.x = -angle;
    const portrait = load('roos');
    const finish = new THREE.MeshBasicMaterial({ map: portrait, alphaTest: 0.45 });
    // The nine pre-rendered poses share a texture. Select the eyes and mouth
    // independently so that a blink never interrupts a spoken syllable.
    const expressions = load('expressions');
    const pose = new THREE.Vector3(-1, -1, 0);
    // The chin row of every pose in its 180 pixel tile, the open mouths drop the jaw
    const CHINS = [163, 164, 173, 168, 174, 179, 166, 162, 165];
    const headMaterial = new THREE.ShaderMaterial({
        uniforms: { portrait: { value: portrait }, expressions: { value: expressions }, pose: { value: pose } },
        vertexShader: `
            varying vec2 coords;
            void main() {
                coords = uv;
                gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            }`,
        fragmentShader: `
            uniform sampler2D portrait, expressions;
            uniform vec3 pose;
            varying vec2 coords;
            void main() {
                vec4 base = texture2D(portrait, coords);
                if (base.a < 0.45) discard;
                vec2 pixel = vec2(coords.x, 1.0 - coords.y) * vec2(1122.0, 1402.0);
                bool eyes = pixel.y < 383.0;
                float frame = eyes ? pose.x : pose.y;
                if (frame >= 0.0) {
                    vec2 tile = vec2(mod(frame, 3.0), floor(frame / 3.0));
                    // The head ends at the portrait's chin, so fit the jaw of the pose
                    // between the nose and that chin and keep it inside its own tile.
                    vec2 local = pixel - vec2(338.0, 190.0);
                    if (!eyes && local.y > 240.0) local.y = min(240.0 + (local.y - 240.0) * (pose.z * 418.0 / 180.0 - 240.0) / 129.0, 417.0);
                    local /= 418.0;
                    vec2 center = eyes ? vec2(550.0, 302.0) : vec2(566.0, 481.5);
                    vec2 size = eyes ? vec2(156.0, 81.0) : vec2(125.0, 98.5);
                    vec2 edge = abs(pixel - center) / size;
                    float weight = 1.0 - smoothstep(0.73, 1.0, max(edge.x, edge.y));
                    vec2 atlas = (tile + local) / 3.0;
                    vec3 color = texture2D(expressions, vec2(atlas.x, 1.0 - atlas.y)).rgb;
                    base.rgb = mix(base.rgb, color, weight);
                }
                gl_FragColor = base;
            }`,
    });

    const unit = 0.00278;
    const crown = 2.78;
    const neck = group(host, 0, crown - 495 * unit, 0.25);
    const bell = (x, y) => Math.exp(-x * x - y * y);

    // Build closed horizontal rings. Wrap the portrait around the sides,
    // with shorter sections at the jaw, the neck and the waist.
    function model(parent, sections, center, pivot, depth, detail) {
        const points = [],
            uvs = [],
            indices = [];
        const sides = 80;
        sections.forEach(([y, left, right, radius, offset], row) => {
            for (let i = 0; i < sides; i++) {
                const a = (i * 2 * PI) / sides;
                const x = (left + right + (right - left) * sin(a)) * 0.5;
                const z = offset + radius * cos(a) + max(0, cos(a)) * detail(x, y);
                points.push((x - center) * unit, (pivot - y) * unit, (z - depth) * unit);
                uvs.push(x / 1122, 1 - y / 1402);
                const j = row * sides + i,
                    k = row * sides + ((i + 1) % sides);
                if (row) indices.push(j, k, j - sides, k, k - sides, j - sides);
            }
        });
        const geo = new THREE.BufferGeometry();
        geo.setAttribute('position', new THREE.Float32BufferAttribute(points, 3));
        geo.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
        geo.setIndex(indices);
        mesh(parent, geo, parent === neck ? headMaterial : finish);
    }
    const torso = group(host, 0, crown, 0);
    model(
        torso,
        [
            [449, 470, 663, 75, -40],
            [524, 460, 675, 95, -30],
            [580, 445, 684, 108, -20],
            [624, 415, 714, 123, -25],
            [654, 327, 800, 138, -30],
            [672, 165, 936, 147, -35],
            [723, 110, 1011, 163, -40],
            [820, 98, 1026, 175, -41],
            [910, 100, 1027, 180, -36],
            [995, 111, 1014, 189, -22],
            [1080, 130, 998, 193, -20],
            [1160, 162, 972, 184, -28],
            [1290, 232, 910, 151, -45],
            [1400, 270, 855, 144, -50],
        ],
        561,
        0,
        0,
        (x, y) => 107 * bell((Math.abs(x - 561) - 162) / 132, (y - 999) / 155),
    );
    model(
        neck,
        [
            [0, 480, 598, 0, -29],
            [22, 394, 681, 110, -12],
            [65, 313, 750, 182, 0],
            [127, 270, 790, 220, 4],
            [178, 248, 814, 235, 9],
            [232, 239, 825, 243, 11],
            [272, 237, 841, 239, 15],
            [303, 232, 865, 232, 16],
            [324, 220, 867, 226, 17],
            [355, 213, 864, 225, 17],
            [378, 209, 859, 218, 14],
            [396, 209, 854, 216, 12],
            [412, 211, 848, 210, 10],
            [433, 225, 841, 204, 8],
            [454, 236, 818, 198, 5],
            [478, 257, 800, 185, 3],
            [492, 275, 776, 176, 3],
            [506, 304, 756, 165, 4],
            [516, 340, 715, 145, 5],
            [529, 469, 662, 114, 48],
            [545, 514, 625, 72, 78],
            [556, 553, 588, 12, 108],
        ],
        561,
        495,
        89,
        (x, y) => {
            const nose = 46 * bell((x - 558) / 31, (y - 358) / 77) + 35 * bell((x - 562) / 35, (y - 397) / 22);
            const cheeks = 25 * bell((Math.abs(x - 554) - 92) / 57, (y - 371) / 49);
            const sockets = 18 * bell((Math.abs(x - 554) - 78) / 51, (y - 311) / 28);
            const waves = 86 * bell((x - 398) / 73, (y - 205) / 72) + 66 * bell((x - 303) / 85, (y - 387) / 68);
            return nose + cheeks - sockets + waves;
        },
    );

    let gaze = 0;
    view.addEventListener('pointermove', event => {
        if (event.pointerType === 'mouse') gaze = event.clientX / view.clientWidth - 0.5;
    });
    view.addEventListener('pointerleave', () => {
        gaze = 0;
    });
    const smile = -1,
        blink = 0,
        closed = 1,
        open = 2,
        round = 3,
        laugh = 4,
        gasp = 5,
        angry = 6,
        down = 7,
        wink = 8;
    let speech = [],
        speechStart = 0,
        beat = 0.1;
    function speak(text, duration) {
        speechStart = performance.now() / 1000;
        speech = Array.from(text.toLowerCase(), letter => {
            if (/[bmp]/.test(letter)) return closed;
            if (/[ou]/.test(letter)) return round;
            if (/[aeijy]/.test(letter)) return open;
            return smile;
        });
        beat = min(0.13, duration / 1000 / max(1, speech.length));
    }

    let lastMood,
        changedAt = 0,
        nextBlink = 0;
    function animateDealer(t, dt) {
        const mood = view.dataset.mood;
        if (mood !== lastMood) {
            lastMood = mood;
            changedAt = t;
        }
        const elapsed = t - changedAt;
        const dealing = mood === 'dealing',
            thinking = mood === 'think';
        const happy = mood === 'happy',
            surprised = mood === 'shock';
        const laughing = happy && elapsed < 0.96;
        const frown = surprised && elapsed >= 0.5 && elapsed < 1.25;
        const still = reduced.matches;
        const ease = still ? 1 : 1 - Math.exp(-dt * 7);
        const turn = still ? 0 : gaze;
        const bounce = laughing && !still ? sin(elapsed * 19) : 0;
        if (t > nextBlink + 0.14) nextBlink = t + 2.5 + Math.random() * 3;
        const glance = stage.dataset.poker === 'holding' && elapsed % 7 > 6.25;
        let eyes = dealing || thinking || glance ? down : smile;
        let mouth = speech[Math.floor((t - speechStart) / beat)] ?? smile;
        if (laughing) {
            eyes = laugh;
            mouth = bounce < -0.5 ? wink : laugh;
        } else if (surprised && elapsed < 0.5) {
            eyes = mouth = gasp;
        } else if (frown) {
            eyes = mouth = angry;
        } else if ((happy || mood === 'tie') && elapsed < 1.55) {
            eyes = mouth = wink;
        } else if (stage.classList.contains('is-preview') && t - speechStart > 2.8 && t - speechStart < 3.17) {
            eyes = mouth = wink;
        } else if (t >= nextBlink) {
            eyes = blink;
        }
        if (still || !expressions.image) pose.set(smile, smile, 0);
        else pose.set(eyes, mouth, CHINS[mouth] ?? 0);

        host.position.y = 0.021 * sin(1.9 * t) + 0.035 * bounce;
        const shake = frown ? 0.14 * sin(elapsed * 16) : 0;
        const yaw = dealing ? -0.17 : thinking ? 0.14 : 0.18 * turn + 0.04 * sin(t) + shake;
        const pitch = dealing || frown || glance ? 0.122 : surprised || laughing ? -0.087 : 0.025 * sin(t * 1.55);
        const tilt = happy ? 0.084 : thinking ? -0.112 : -0.032 + 0.031 * cos(t * 0.81);
        neck.rotation.y += (yaw - neck.rotation.y) * ease;
        neck.rotation.x += (pitch + bounce * 0.12 + (mouth === open ? 0.046 : 0) - neck.rotation.x) * ease;
        neck.rotation.z += (tilt - neck.rotation.z) * ease;
    }

    // Printed faces on both sides of each card, with a separate bevel around the edge.
    const outline = new THREE.Shape();
    outline.moveTo(-0.43, -0.7);
    outline.lineTo(0.43, -0.7);
    outline.quadraticCurveTo(0.5, -0.7, 0.5, -0.63);
    outline.lineTo(0.5, 0.63);
    outline.quadraticCurveTo(0.5, 0.7, 0.43, 0.7);
    outline.lineTo(-0.43, 0.7);
    outline.quadraticCurveTo(-0.5, 0.7, -0.5, 0.63);
    outline.lineTo(-0.5, -0.63);
    outline.quadraticCurveTo(-0.5, -0.7, -0.43, -0.7);
    const edge = new THREE.ExtrudeGeometry(outline, {
        curveSegments: 4,
        depth: 0.018,
        bevelThickness: 0.009,
        bevelSize: 0.013,
        bevelSegments: 1,
    });
    const face = new THREE.ShapeGeometry(outline, 4);
    const uv = face.attributes.uv;
    for (let i = 0; i < uv.count; i++) uv.setXY(i, uv.getX(i) + 0.5, uv.getY(i) / 1.4 + 0.5);
    function print(rank, index) {
        const map = texture(256, 512, ctx => {
            ctx.scale(256 / 300, 512 / 420);
            ctx.fillStyle = rank ? '#fffaf0' : '#581424';
            ctx.fillRect(0, 0, 300, 420);
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.strokeStyle = '#d7a24f';
            ctx.lineWidth = 3;
            ctx.strokeRect(12, 12, 276, 396);
            ctx.translate(150, 210);
            if (!rank) {
                ctx.strokeStyle = '#d2a45799';
                ctx.lineWidth = 2;
                for (let i = -360; i <= 360; i += 35) {
                    ctx.beginPath();
                    ctx.moveTo(-150, i - 150);
                    ctx.lineTo(150, i + 150);
                    ctx.moveTo(-150, i + 150);
                    ctx.lineTo(150, i - 150);
                    ctx.stroke();
                }
                ctx.beginPath();
                ctx.arc(0, 0, 82, 0, 2 * PI);
                ctx.fill();
                ctx.lineWidth = 5;
                ctx.strokeStyle = '#efc588';
                ctx.stroke();
                ctx.fillStyle = '#ffdc88';
                ctx.font = 'italic bold 112px Georgia, serif';
                ctx.fillText('K', -5, 6);
                return;
            }
            const suit = ['♣', '♦', '♠', '♥', '♣', '♥'][index];
            ctx.fillStyle = index % 2 ? '#bc133c' : '#211630';
            for (let i = 0; i < 2; i++) {
                ctx.font = 'bold 71px Georgia, serif';
                ctx.fillText(rank, -97, -152);
                ctx.font = '50px serif';
                ctx.fillText(suit, -97, -94);
                ctx.rotate(PI);
            }
            ctx.font = 'bold 148px Georgia, serif';
            ctx.fillText(rank, 0, 8);
        });
        map.anisotropy = min(4, renderer.capabilities.getMaxAnisotropy());
        return new THREE.MeshBasicMaterial({ map });
    }
    const fronts = new Map(ranks.map((rank, i) => [rank, print(rank, i)]));
    const back = print(null);
    const paper = satin(0xeee2cb);
    const ruby = satin(0x9d0731, 29, 0x622435);
    const highlight = lit(0xffc448);
    const dim = lit(0x877987);
    const shadow = new THREE.MeshBasicMaterial({
        transparent: true,
        depthWrite: false,
        map: texture(128, 128, ctx => {
            const g = ctx.createRadialGradient(64, 64, 5, 64, 64, 64);
            g.addColorStop(0, '#0008');
            g.addColorStop(1, '#0000');
            ctx.fillStyle = g;
            ctx.fillRect(0, 0, 128, 128);
        }),
    });
    const plane = new THREE.PlaneGeometry(1, 1);
    const deck = group(scene, -3.62, 0.15, 0.1);
    const deckShadow = mesh(scene, plane, shadow, deck.position.x, 0.02, deck.position.z + 0.06);
    deckShadow.rotation.x = -PI / 2;
    deckShadow.scale.set(1.82, 2.38, 1);
    deck.rotation.set(-PI / 2, 0, -0.22);
    for (let i = 0; i < 6; i++) mesh(deck, edge, paper, 0, 0, i * 0.037);
    mesh(deck, face, back, 0, 0, 0.22);
    const entries = new Map();
    for (const [side, row] of Object.entries(cards)) {
        row.forEach((card, i) => {
            const node = group(scene);
            const shell = mesh(node, edge, paper);
            const front = mesh(node, face, back, 0, 0, 0.029);
            const reverse = mesh(node, face, back, 0, 0, -0.012);
            reverse.rotation.y = PI;
            const shade = mesh(scene, plane, shadow);
            shade.rotation.x = -PI / 2;
            entries.set(card, { node, shell, front, reverse, shade, player: side === 'player', slot: i - 2, flip: PI, lift: 0 });
        });
    }
    // Batch fixed copies in their parent's local space.
    function batch(parent) {
        const types = new Map();
        for (const part of parent.children) {
            if (!part.isMesh) continue;
            const key = part.geometry.id + '/' + part.material.id;
            if (!types.has(key)) types.set(key, []);
            types.get(key).push(part);
        }
        for (const parts of types.values()) {
            if (parts.length < 2) continue;
            const first = parts[0];
            const instances = new THREE.InstancedMesh(first.geometry, first.material, parts.length);
            parts.forEach((part, i) => {
                part.updateMatrix();
                instances.setMatrixAt(i, part.matrix);
                parent.remove(part);
            });
            parent.add(instances);
        }
    }
    if (context.getExtension('ANGLE_instanced_arrays')) {
        for (const parent of [table, deck]) batch(parent);
    }
    let width, playerSize, dealerSize;
    function resize() {
        const w = view.clientWidth,
            h = view.clientHeight;
        if (!w || !h) return;
        // Keep the room behind the side panel while centering the game in the usable area.
        const fullWidth = stage.clientWidth;
        const ratio = min(devicePixelRatio, 2, Math.sqrt(pixelBudget / (fullWidth * h)));
        const pixels = Math.round(fullWidth * ratio),
            lines = Math.round(h * ratio);
        if (canvas.width !== pixels || canvas.height !== lines) renderer.setSize(pixels, lines, false);
        canvas.style.width = fullWidth + 'px';
        width = (10 * w) / h;
        backdrop.scale.set(max(9, (10 * fullWidth) / h), 7.2, 1);
        backdrop.position.x = (5 * (fullWidth - w)) / h;
        camera.left = -width / 2;
        camera.right = (10 * fullWidth) / h - width / 2;
        camera.updateProjectionMatrix();
        playerSize = min(width * 0.173, 1.3);
        dealerSize = min(width * 0.143, 0.95);
        table.scale.x = max(0.81, min(1.75, width / 12));
        deck.visible = deckShadow.visible = width > 8.6;
        view.style.setProperty('--player', (playerSize * h) / 10 + 'px');
        view.style.setProperty('--dealer', (dealerSize * h) / 10 + 'px');
    }
    const observer = new ResizeObserver(resize);
    observer.observe(view);
    resize();
    const stack = vector(deck.position.x, 0.38, deck.position.z);
    const palm = vector(-0.75, 0.22, -3.22);
    const discard = new THREE.Vector3();
    function animateCards(now, dt) {
        const preview = stage.classList.contains('is-preview');
        for (const [card, entry] of entries) {
            const { node, front, shell, shade, player, slot } = entry;
            node.visible = shade.visible = !card.classList.contains('is-gone');
            if (!node.visible) continue;
            const size = player ? playerSize : dealerSize;
            const chosen = card.classList.contains('is-swap');
            const match = card.classList.contains('is-match');
            const down = card.classList.contains('is-down');
            const beaten = card.parentNode.classList.contains('is-beaten');
            const target = chosen ? 1 : !mobile && card.matches(':enabled:hover') ? 0.35 : 0;
            const ease = reduced.matches ? 1 : 1 - Math.exp(-dt * 16);
            entry.lift += (target - entry.lift) * ease;
            entry.flip += ((down ? PI : 0) - entry.flip) * (preview || reduced.matches ? 1 : ease * 0.9);
            front.visible = entry.flip < PI * 0.55;
            entry.reverse.visible = entry.flip > PI * 0.45;
            front.material = fronts.get(card.dataset.rank) || back;
            shell.material = chosen ? ruby : match ? highlight : beaten ? dim : paper;
            shell.scale.setScalar(chosen || match ? 1.055 : 1);
            const p = reduced.matches || !entry.start ? 1 : min(1, max(0, (now - entry.start) / entry.duration));
            const travel = entry.out ? p * p : (1 - p) ** 2;
            const arc = sin(PI * p);
            const y = size * (player ? 0.61 : 0.48) + 0.05 + sin(entry.flip) * size * 0.3;
            const level = player ? -2.02 : 0.37;
            const x = slot * size * 1.12;
            const z = (y * cos(angle) - level) / sin(angle);
            node.position.set(x, y + entry.lift * 0.2, z);
            node.rotation.set(player ? -0.62 : -0.92, entry.flip, 0, 'XZY');
            if (preview) {
                node.position.set(slot * size * 0.74, 0.88 + 0.06 * slot - 0.025 * slot * slot, 3.85 + slot * 0.14 + 0.05 * slot * slot);
                node.rotation.set(-1.04, 0, -slot * 0.2);
            } else if (travel > 0) {
                const start = deck.visible ? stack : palm;
                node.position.lerp(entry.out ? discard.set(width * 0.65, 1, 1) : start, travel);
                node.position.y += arc * 0.88;
                node.rotation.x -= travel * 0.85;
                node.rotation.z = arc * 0.21 + travel * (entry.out ? -1.7 : 0.22);
            }
            node.scale.setScalar(size + (1 - size) * travel);
            shade.position.set(node.position.x, 0.028, node.position.z + size * 0.22);
            shade.scale.set(size * 1.72, size * 2.35, 1);
        }
    }
    view.classList.add('has-table');
    // Keep card motion smooth, but cap idle animation and avoid unnecessary frames.
    const motionRate = mobile ? 30 : 60;
    let slowFrames = 0;
    let frame,
        last = 0;
    const changes = new MutationObserver(() => {
        dirty = true;
    });
    changes.observe(stage, { attributes: true, subtree: true, childList: true });
    function draw(now) {
        frame = requestAnimationFrame(draw);
        const idle = stage.dataset.poker === 'idle' || stage.dataset.poker === 'holding';
        const interval = 1000 / (idle && !dirty ? 24 : motionRate);
        if (document.hidden || (reduced.matches && !dirty) || now - last < interval - 1) return;
        // Sustained slow frames during play lower the backing resolution only.
        // Leave the HTML text, controls and touch targets at native resolution.
        if (!reduced.matches && !idle && last && pixelBudget > 650000) {
            slowFrames = max(0, slowFrames + (now - last > 52 ? 1 : -1));
            if (slowFrames >= 10) {
                pixelBudget = max(650000, Math.floor(pixelBudget * 0.65));
                slowFrames = 0;
                resize();
            }
        }
        dirty = false;
        const dt = last ? min(0.1, (now - last) / 1000) : 1;
        last = now;
        animateDealer(reduced.matches ? 0 : now / 1000, dt);
        animateCards(now, dt);
        renderer.render(scene, camera);
    }
    frame = requestAnimationFrame(draw);
    return {
        speak,
        deal(card) {
            Object.assign(entries.get(card), { start: performance.now(), duration: 410, out: false, flip: PI, lift: 0 });
        },
        discard(card) {
            Object.assign(entries.get(card), { start: performance.now(), duration: 340, out: true });
        },
        dispose() {
            cancelAnimationFrame(frame);
            expressions.dispose();
            observer.disconnect();
            changes.disconnect();
            const resources = new Set([paper, highlight, dim, ruby, ...fronts.values()]);
            scene.traverse(node => {
                if (node.isInstancedMesh) node.dispose();
                if (node.geometry) resources.add(node.geometry);
                if (node.material) resources.add(node.material);
            });
            for (const item of resources) {
                item.map?.dispose();
                item.dispose();
            }
            renderer.dispose();
        },
    };
};

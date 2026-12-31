strepenGame(({ canvas, status, points, effect, flash, finish, state }) => {
    const scene = new THREE.Scene();
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, .1, 80);
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true });
    scene.background = new THREE.Color(0x84ccb6);
    scene.add(new THREE.HemisphereLight(0xfffaff, 0xcbacdc, .59));
    const sun = new THREE.DirectionalLight(0xffedd0, .58);
    sun.position.set(-6, 12, 4);
    scene.add(sun);

    // All scenery, traffic and characters use one batch of coloured blocks.
    const blocks = new THREE.InstancedMesh(new THREE.BoxGeometry(), new THREE.MeshLambertMaterial(), 6000);
    const transform = new THREE.Object3D();
    const tint = new THREE.Color();
    blocks.frustumCulled = false;
    blocks.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    // Three r128 allocates instance colours from the current count on the first write.
    blocks.setColorAt(0, tint);
    scene.add(blocks);

    const limit = 5;
    const hopTime = .175;
    const asphalt = 0x41415c;
    const dark = 0x22243f;
    const gold = 0xffc539;
    const white = 0xffefd2;
    const cars = [0xf05a66, 0x7356c9, 0x21bfa2, gold, 0x48a7ec];
    const moves = {
        ArrowUp: [0, 1], KeyW: [0, 1], Space: [0, 1],
        ArrowDown: [0, -1], KeyS: [0, -1],
        ArrowLeft: [-1, 0], KeyA: [-1, 0],
        ArrowRight: [1, 0], KeyD: [1, 0],
    };
    let lanes, player, hop, queued, score, idle, clock, cameraRow, cameraX, halfWidth, halfHeight;
    let deathTime, drowned;

    function box(x, y, z, w, h, d, color, angle = 0) {
        transform.position.set(x, y, z);
        transform.rotation.z = angle;
        transform.scale.set(w, h, d);
        transform.updateMatrix();
        blocks.setMatrixAt(blocks.count, transform.matrix);
        blocks.setColorAt(blocks.count++, tint.setHex(color));
    }

    function reset() {
        lanes = new Map();
        player = { x: 0, row: 0, y: 0 };
        hop = queued = null;
        clock = idle = score = cameraRow = cameraX = deathTime = 0;
        drowned = false;
        for (let row = -13; row < 22; row++) generate(row);
    }

    function generate(row) {
        const diff = Math.min(1, row / 60);
        let type = 'safe';
        // Introduce each hazard on its own before mixing them.
        if (row === 3 || row === 5 || row === 6) type = 'road';
        if (row === 8) type = 'river';
        if (row === 11) type = 'rail';
        if (row > 12) {
            const previous = lanes.get(row - 1);
            const maxRun = diff < .55 ? 2 : 3;
            if (previous.run < maxRun && Math.random() > .36 - diff * .22) {
                const r = Math.random();
                type = r < .24 ? 'river' : r < .34 && !previous.run ? 'rail' : 'road';
            }
        }
        const lane = {
            type, row, run: type === 'safe' ? 0 : lanes.get(row - 1).run + 1,
            seed: Math.random(), items: [],
        };
        lanes.set(row, lane);
        if (type === 'safe') return;

        const dir = Math.random() < .5 ? 1 : -1;
        const truck = type === 'road' && Math.random() < .25;
        const raft = type === 'river';
        const tram = type === 'rail';
        const speed = tram ? 9 + diff * 6 : raft ? 1 + diff * .8 : 1.65 + diff * 3.2 + Math.random();
        const length = tram ? 7 : raft ? 3.15 : truck ? 2.85 : 1.7;
        const count = tram ? 1 : raft ? 6 : (truck ? 4 : 5) + Math.floor(diff * 3);
        const period = tram ? 54 : 36;
        const spacing = period / count;
        const offset = Math.random() * spacing;
        for (let i = 0; i < count; i++) {
            lane.items.push({
                x: -period / 2 + i * spacing + offset, length, truck, period, speed: dir * speed,
                color: cars[Math.floor(Math.random() * cars.length)],
            });
        }
    }

    function move(dx, forward) {
        if (hop) {
            queued = [dx, forward];
            return;
        }
        const row = player.row + forward;
        const x = Math.round(player.x) + dx;
        if (row < Math.max(0, score - 3) || Math.abs(x) > limit) return;
        hop = { from: { ...player }, x, row, progress: 0 };
        effect(185, 415, .1);
    }

    function collide() {
        const lane = lanes.get(Math.round(player.row));
        if (lane.type === 'river') {
            if (hop) return;
            const raft = lane.items.find(item => Math.abs(player.x - item.x) < item.length / 2 + .05);
            if (!raft) {
                drowned = true;
                return finish();
            }
            player.y = .17;
        } else if (lane.type !== 'safe') {
            // Use the animated position, never the hop destination, for impacts.
            if (Math.abs(player.row - lane.row) > .41) return;
            if (lane.items.some(item => Math.abs(item.x - player.x) < item.length / 2 + .25)) finish();
        }
    }

    function step(dt) {
        for (const lane of lanes.values()) {
            for (const item of lane.items) {
                item.x += item.speed * dt;
                if (Math.abs(item.x) > item.period / 2) item.x -= Math.sign(item.x) * item.period;
            }
        }
        if (state() !== 'playing') return;
        if (!hop && queued) {
            const next = queued;
            queued = null;
            move(...next);
        }
        if (hop) {
            hop.progress = Math.min(1, hop.progress + dt / hopTime);
            const t = hop.progress;
            const smooth = t * t * (3 - 2 * t);
            player.x = hop.from.x + (hop.x - hop.from.x) * smooth;
            player.row = hop.from.row + (hop.row - hop.from.row) * smooth;
            player.y = hop.from.y * (1 - t) + Math.sin(t * Math.PI) * .55;
            if (t === 1) {
                player = { x: hop.x, row: hop.row, y: 0 };
                if (hop.row > hop.from.row) idle = 0;
                hop = null;
            }
        } else {
            const lane = lanes.get(player.row);
            if (lane.type === 'river') {
                player.x = THREE.MathUtils.clamp(player.x + dt * lane.items[0].speed, -limit, limit);
            }
        }
        collide();
        if (state() !== 'playing') return;
        if (!hop && player.row > score) {
            score = player.row;
            points(score);
            if (score % 10 === 0) {
                flash('★ ' + score + ' ★');
                effect(480, 1200, .23);
            }
            generate(score + 21);
            lanes.delete(score - 14);
        }
        idle += dt;
        if (idle >= 7) finish();
    }

    function update(dt) {
        clock += dt;
        if (state() === 'ended') {
            deathTime = Math.min(.5, deathTime + dt);
            return;
        }
        const steps = Math.ceil(dt * 90);
        for (let i = 0; i < steps; i++) step(dt / steps);
        cameraRow += (player.row - cameraRow) * Math.min(1, dt * 8);
        cameraX += (player.x - cameraX) * Math.min(1, dt * 9);
        const warning = idle > 2 ? '↑ ' + Math.ceil(7 - idle) + 's' : '';
        if (status.textContent !== warning) status.textContent = warning;
        status.classList.toggle('urgent', idle > 4);
    }

    function tree(x, z, color) {
        box(x, .05, z, .9, .06, .84, 0x478965);
        box(x, .45, z, .2, .9, .2, 0x854237);
        box(x, 1.04, z, .82, .93, .8, color);
        box(x, 1.57, z, .61, .38, .62, 0x90cf56);
    }

    function house(x, z, color) {
        box(x, 1.17, z, 2.7, 2.34, .94, color);
        for (let i = 0; i < 3; i++) {
            box(x, 2.46 + i * .25, z, 2.9 - .8 * i, .26, 1.03, 0x833e55);
        }
        box(x, .54, z + .48, .54, 1.08, .04, dark);
        for (const dx of [-.9, 0, .9]) {
            for (const y of dx === 0 ? [1.73] : [.65, 1.73]) {
                box(x + dx, y, z + .48, .52, .69, .04, white);
                box(x + dx, y, z + .52, .37, .55, .04, 0x484168);
            }
        }
        box(x, 2.95, z, .5, .45, .55, 0xcf6363);
    }

    function traffic(lane, item) {
        const z = -lane.row;
        const { x, length: w, color } = item;
        const dir = Math.sign(item.speed);
        box(x + .06, .025, z, w + .1, .04, .84, dark);
        if (lane.type === 'rail') {
            box(x, .61, z, w, .98, .86, gold);
            box(x, .74, z, w + .01, .46, .89, dark);
            for (let i = -3; i <= 3; i++) box(x + i, .74, z, .12, .5, .91, gold);
            box(x, 1.15, z, w - .15, .12, .8, white);
            return;
        }
        box(x, .34, z, w, .39, .79, color);
        const cab = x + (item.truck ? .96 : -.1) * dir;
        const roof = item.truck ? .73 : .96;
        box(cab, .66, z, roof, .27, .73, 0x253052);
        box(cab, .84, z, roof, .1, .75, color);
        box(cab - .14 * dir, .65, z, .09, .27, .76, color);
        if (item.truck) {
            box(x - .46 * dir, .76, z, 1.91, .93, .86, white);
            box(x - .46 * dir, .76, z, 1.92, .21, .87, 0xf06b44);
        }
        for (const sign of [-1, 1]) {
            const wheel = x + sign * (w / 2 - .33);
            box(wheel, .19, z, .34, .34, .86, dark);
            box(wheel, .19, z, .15, .15, .87, 0xa39cb5);
            box(x + w * .5 * dir, .39, z + sign * .24, .04, .14, .18, 0xfff699);
            box(x - w * .5 * dir, .39, z + sign * .24, .04, .14, .18, 0xf93753);
        }
    }

    function terrace(x, z) {
        box(x, .05, z, 2.4, .04, 1.65, 0xb77269);
        box(x, .42, z, .48, .8, .48, 0x874544);
        box(x, .8, z, 1.6, .13, 1.12, 0xdf8848);
        for (const side of [-1, 1]) {
            box(x + side * .99, .32, z, .4, .62, 1.25, 0xb35e45);
            box(x + side * .46, .99, z, .17, .28, .17, gold);
            box(x + side * .46, 1.15, z, .19, .08, .19, white);
        }
        box(x, 1.45, z, .09, 1.2, .09, dark);
        for (let i = -2; i <= 2; i++) {
            box(x + i * .38, 2 - Math.abs(i) * .1, z, .39, .2, 1.7, i % 2 ? white : 0xf43854);
        }
    }

    function drawLane(lane) {
        const z = -lane.row;
        const safe = lane.type === 'safe';
        const water = lane.type === 'river';
        const rail = lane.type === 'rail';
        box(0, -.12, z, 52, .23, 1, safe ? 0x78be62 : water ? 0x188fae : rail ? 0x55435a : asphalt);
        if (safe) {
            for (let x = -limit; x <= limit; x++) {
                box(x, .01, z, .975, .04, .97, (x + z) % 2 ? 0xfac19a : 0xe9ab90);
            }
            if (lane.row === -3) {
                for (const x of [-4, -1.35, 1.35, 4]) terrace(x, z);
            }
            for (const side of [-1, 1]) {
                tree(6.23 * side, z, z % 2 ? 0x218463 : 0x3aa852);
                if (z % 3 === 0) house(8.7 * side, z, [0xed7766, 0xf49b53, 0xb47caa][Math.abs(z / 3) % 3]);
                else tree((8 + lane.seed * 2) * side, z, 0x428e52);
                tree(11.5 * side, z, 0x188679);
            }
        } else if (water) {
            for (let i = -13; i < 13; i++) {
                box(i + .16 * Math.sin(clock + i), .01, z + .26 * Math.cos(i * 3), .42, .02, .08, 0x61d3cd);
            }
            for (const raft of lane.items) {
                box(raft.x, .06, z, raft.length, .13, .86, 0x793f36);
                for (let i = -3; i <= 3; i++) {
                    box(raft.x + i * .44, .15, z, .41, .09, .88, i % 2 ? 0xe9904b : 0xf9aa59);
                }
            }
        } else {
            if (rail) {
                const tram = lane.items[0];
                const arrival = (player.x - tram.x) / tram.speed;
                const alarm = arrival > -.35 && arrival < 1.4;
                for (let i = -14; i <= 14; i++) {
                    box(i, .01, z, .2, .04, .86, 0x836063);
                    if (alarm) box(i, .04, z + .43, .6, .05, .09, Math.sin(clock * 21) > 0 ? 0xfd394d : gold);
                }
                for (const side of [-1, 1]) {
                    box(0, .06, z + side * .25, 50, .05, .08, 0xb2aaba);
                    box(side * 5.8, .61, z, .17, 1.22, .17, dark);
                    box(side * 5.8, 1.27, z, .35, .35, .35, alarm ? 0xff2746 : gold);
                }
            } else {
                for (let x = -14; x < 15; x += 2) box(x, .01, z + .48, .79, .02, .045, 0xb4a7b6);
            }
            for (const item of lane.items) {
                if (Math.abs(item.x - cameraX) < halfWidth + 6) traffic(lane, item);
            }
        }
    }

    function drawPlayer() {
        const { x, row } = player;
        const z = -row;
        const y = player.y + .05 - (drowned ? deathTime * 2.8 : 0);
        const stretch = drowned ? 1 : Math.max(.15, 1 - deathTime * 4);
        box(x, y - player.y, z, .95, .04, .88, 0x754054);
        box(x, y + .33 * stretch, z, .89, .6 * stretch, .82, 0xf43e36);
        box(x, y + .57 * stretch, z, .98, .14 * stretch, .91, 0xfb6a33);
        for (const side of [-1, 1]) {
            box(x + side * .21, y + .34 * stretch, z + .42, .094, .14 * stretch, .05, dark);
            box(x + side * .15, y + .11 * stretch, z + .43, .14, .08 * stretch, .04, gold);
            for (const dx of [-.29, 0, .29]) {
                box(x + dx, y + .71 * stretch, z + .19 * side, .205, .32 * stretch, .205, 0x076643);
                box(x + dx, y + .93 * stretch, z + .19 * side, .145, .15 * stretch, .145, 0x02995d);
                box(x + dx, y + 1.04 * stretch, z + .19 * side, .18, .07 * stretch, .18, gold);
            }
        }
        if (state() === 'playing') {
            const marker = y + 1.76 + .04 * Math.sin(clock * 6);
            for (const s of [-1, 1]) box(x + s * .12, marker, z, .4, .115, .16, gold, s * .65);
        }
    }

    function resize(w, h, dpr) {
        renderer.setPixelRatio(dpr);
        renderer.setSize(w, h, false);
        halfHeight = Math.min(8.6, Math.max(4.5, 6.7 * Math.sqrt(h / w)));
        halfWidth = halfHeight * w / h;
        camera.left = -halfWidth;
        camera.right = halfWidth;
        camera.top = halfHeight;
        camera.bottom = -halfHeight;
        camera.updateProjectionMatrix();
    }

    function draw() {
        blocks.count = 0;
        const focusZ = -cameraRow - halfHeight * .46;
        // Centre the crate horizontally despite the oblique view.
        const focusX = cameraX - halfHeight * .46 * (4 / 13);
        camera.position.set(focusX + 4, 17, focusZ + 13);
        camera.lookAt(focusX, 0, focusZ);
        for (const lane of lanes.values()) {
            if (Math.abs(lane.row + focusZ) <= halfHeight * 1.32 + halfWidth * .31 + 3) drawLane(lane);
        }
        drawPlayer();
        blocks.instanceMatrix.needsUpdate = blocks.instanceColor.needsUpdate = true;
        renderer.render(scene, camera);
    }

    function key(code) { move(...(moves[code] || moves.ArrowUp)); }

    function swipe(dx, dy) {
        if (Math.max(Math.abs(dx), Math.abs(dy)) < 22) move(0, 1);
        else if (Math.abs(dx) > Math.abs(dy)) move(Math.sign(dx), 0);
        else move(0, -Math.sign(dy));
    }

    function dispose() {
        blocks.geometry.dispose();
        blocks.material.dispose();
        renderer.dispose();
    }

    return { reset, start: key, key, keys: Object.keys(moves), repeat: true, swipe, resize, update, draw, dispose };
});

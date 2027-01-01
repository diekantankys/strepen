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
    const body = new THREE.Object3D();
    body.rotation.order = 'YXZ';
    const tint = new THREE.Color();
    // The ghost of the other player in a versus round has pale colours, the blocks can not be see-through one by one
    const pale = new THREE.Color(0xffffff);
    let ghostly = false;
    blocks.frustumCulled = false;
    blocks.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    // Three r128 allocates instance colours from the current count on the first write.
    blocks.setColorAt(0, tint);
    scene.add(blocks);

    const limit = 5;
    const hopTime = .175;
    // After the tutorial rows each section has one crossing between grass banks
    const tutorial = { 3: 'road', 5: 'road', 6: 'road', 8: 'river', 11: 'rail' };
    const firstSection = 13;
    const sectionRows = 7;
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
    let lanes, sections, player, hop, queued, score, idle, clock, cameraRow, cameraX, halfWidth, halfHeight;
    let deathTime, drowned, heading, facing, landed;

    function box(x, y, z, w, h, d, color, angle = 0) {
        transform.position.set(x, y, z);
        transform.rotation.z = angle;
        transform.scale.set(w, h, d);
        transform.updateMatrix();
        blocks.setMatrixAt(blocks.count, transform.matrix);
        tint.setHex(color);
        if (ghostly) tint.lerp(pale, .6);
        blocks.setColorAt(blocks.count++, tint);
    }

    function reset() {
        lanes = new Map();
        sections = new Map();
        player = { x: 0, row: 0, y: 0 };
        hop = queued = null;
        clock = idle = score = cameraRow = cameraX = deathTime = 0;
        drowned = false;
        // Look at the player until the first hop, 0 is towards the camera
        heading = facing = 0;
        landed = -1;
        for (let row = -13; row < 22; row++) generate(row);
    }

    function section(index) {
        if (!sections.has(index)) {
            const r = Math.random();
            const type = index > 1 && r < .15 ? 'rail' : r < .42 ? 'river' : 'road';
            const width = type === 'rail' ? 1 : type === 'river' ? Math.min(1 + (index >> 1), 3)
                : Math.min(1 + Math.ceil(index / 2) + (Math.random() < .5), 5);
            // A river flows one way, so its rafts can be staggered into a route across
            sections.set(index, {
                type, width, start: 1 + Math.floor(Math.random() * (sectionRows - 1 - width)),
                dir: Math.random() < .5 ? 1 : -1, offset: Math.random() * 6,
                speed: 1 + Math.min(1, (firstSection + index * sectionRows) / 60) * .8,
            });
        }
        return sections.get(index);
    }

    function generate(row) {
        const diff = Math.min(1, row / 60);
        let type = tutorial[row] || 'safe';
        let crossing, index = 0;
        if (row >= firstSection) {
            crossing = section(Math.floor((row - firstSection) / sectionRows));
            const offset = (row - firstSection) % sectionRows;
            index = offset - crossing.start;
            if (index >= 0 && index < crossing.width) type = crossing.type;
        }
        const lane = { type, row, seed: Math.random(), items: [], trees: new Set() };
        lanes.set(row, lane);
        if (type === 'safe') {
            // Trees block hops, but never the middle column, so there is always a way forward
            if (row >= firstSection) {
                for (let x = -limit; x <= limit; x++) {
                    if (x && Math.random() < (row < 40 ? .08 : .14)) lane.trees.add(x);
                }
            }
            return;
        }

        const raft = type === 'river';
        const tram = type === 'rail';
        const flow = raft && crossing;
        const truck = type === 'road' && Math.random() < .25;
        const dir = flow ? crossing.dir : Math.random() < .5 ? 1 : -1;
        const speed = tram ? 9 + diff * 6 : flow ? crossing.speed : raft ? 1 + diff * .8
            : 1.65 + diff * 3.2 + Math.random();
        const length = tram ? 7 : raft ? 3.15 : truck ? 2.85 : 1.7;
        // Few enough cars that every gap can be crossed in time
        const count = tram ? 1 : raft ? 6 : (truck ? 3 : 4) + Math.floor(diff * 2);
        const period = tram ? 54 : 36;
        const spacing = period / count;
        // The rafts of the next river lane zigzag by at most 2, so they overlap by more than a crate
        const offset = flow ? crossing.offset + (index % 2) * 1.4 + Math.random() * .6 : Math.random() * spacing;
        for (let i = 0; i < count; i++) {
            lane.items.push({
                x: -period / 2 + (i * spacing + offset) % period, length, truck, period, speed: dir * speed,
                color: cars[Math.floor(Math.random() * cars.length)],
            });
        }
    }

    function move(dx, forward) {
        if (hop) {
            queued = [dx, forward];
            return;
        }
        facing = Math.atan2(dx, -forward);
        const row = player.row + forward;
        const lane = lanes.get(row);
        // Hops between rafts keep their place, on land the crate lines up with the tiles
        const x = lane?.type === 'river' ? player.x + dx : Math.round(player.x) + dx;
        if (!lane || row < Math.max(0, score - 3) || Math.abs(x) > limit || lane.trees.has(x)) return;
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
                landed = clock;
            }
        } else {
            const lane = lanes.get(player.row);
            if (lane.type === 'river') {
                player.x += dt * lane.items[0].speed;
                // Swept away past the edge
                if (Math.abs(player.x) > limit + .5) {
                    drowned = true;
                    return finish();
                }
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
        // Turn the shortest way around
        const turn = facing - heading;
        heading += Math.atan2(Math.sin(turn), Math.cos(turn)) * Math.min(1, dt * 20);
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
            for (const x of lane.trees) tree(x, z, (x + z) % 2 ? 0x2f9a5a : 0x3aa852);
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

    // A block of the crate, the front is on the positive z side
    function part(x, y, z, w, h, d, color, angle = 0) {
        box(x, y, z, w, h, d, color, angle);
        blocks.setMatrixAt(blocks.count - 1, transform.matrix.premultiply(body.matrix));
    }

    // Where the crate is and how it moves, a ghost of the other player in a versus round is drawn the same way
    function pose() {
        return { ...player, progress: hop?.progress ?? null, drowned, deathTime, heading, bounce: Math.max(0, 1 - (clock - landed) / .16) };
    }

    function drawPlayer({ x, row, y, progress, drowned, deathTime, heading, bounce }) {
        const z = -row;
        const air = progress !== null ? Math.sin(progress * Math.PI) : 0;
        const flat = drowned ? 0 : Math.min(.85, deathTime * 4);
        // Stretch in the air, and bounce after the landing
        const tall = (1 + air * .16 - bounce * .2 + (progress !== null ? 0 : .015 * Math.sin(clock * 5))) * (1 - flat);
        const wide = 1 - air * .07 + bounce * .1 + flat * .3;
        const shadow = 1 - air * .25;
        box(x, .05, z, .92 * shadow, .04, .84 * shadow, 0x754054);

        body.position.set(x, y + .05 - (drowned ? deathTime * 2.8 : 0), z);
        body.rotation.set(progress !== null ? Math.sin(progress * Math.PI * 2) * .24 : 0, heading, 0);
        body.scale.set(wide * 1.12, tall * 1.12, wide * 1.12);
        body.updateMatrix();

        // The crate
        part(0, .25, 0, .84, .1, .74, 0xb92435);
        part(0, .46, 0, .8, .4, .7, 0xf43e36);
        part(0, .69, 0, .9, .12, .8, 0xfb6a33);
        for (const side of [-1, 1]) part(side * .405, .52, 0, .02, .11, .3, dark);
        part(0, .54, -.355, .3, .11, .02, dark);
        part(0, .37, -.355, .17, .17, .03, gold, Math.PI / 4);

        // The face, the eyes are above the edge so they are also visible from behind
        const blink = clock % 3.4 < .13 || flat ? .15 : 1;
        for (const side of [-1, 1]) {
            part(side * .19, .78, .4, .27, .3, .16, 0xfffdf5);
            part(side * .19, .78, .484, .27, .3 * (1 - blink), .02, 0xfb6a33);
            part(side * .165, .77, .49, .13, .17 * blink, .03, dark);
            part(side * .135, .81, .508, .045, .05 * blink, .01, 0xffffff);
            part(side * .29, .5, .355, .13, .08, .02, 0xff9d8f);
        }
        part(0, .47, .355, .26, .1 + air * .08, .03, dark);
        part(0, .44 - air * .03, .365, .14, .04, .03, 0xff8fa0);

        for (const side of [-1, 1]) {
            // The arms go up and the legs swing during a hop
            part(side * (.47 + air * .05), .44 + air * .16, .04, .13, .3, .15, 0xd92f38, side * (.2 + air * 2.1));
            part(side * (.51 + air * .13), .28 + air * .43, .04, .16, .14, .17, white);
            part(side * .2, .16, side * air * .12, .14, .14, .14, 0x7a2036);
            part(side * .2, .06, .05 + side * air * .2, .24, .12, .36, white);
            for (const dx of [-.26, 0, .26]) {
                // Loose bottles jump a bit later than the crate
                const lift = progress !== null ? .07 * Math.max(0, Math.sin(progress * Math.PI * 1.6 + dx * 3)) : 0;
                const depth = -.06 + .17 * side;
                part(dx, .82 + lift, depth, .19, .3, .19, 0x076643);
                part(dx, 1.03 + lift, depth, .12, .16, .12, 0x02995d);
                part(dx, 1.13 + lift, depth, .16, .06, .16, gold);
            }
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

    function draw(ghost) {
        blocks.count = 0;
        const focusZ = -cameraRow - halfHeight * .46;
        // Centre the crate horizontally despite the oblique view.
        const focusX = cameraX - halfHeight * .46 * (4 / 13);
        camera.position.set(focusX + 4, 17, focusZ + 13);
        camera.lookAt(focusX, 0, focusZ);
        for (const lane of lanes.values()) {
            if (Math.abs(lane.row + focusZ) <= halfHeight * 1.32 + halfWidth * .31 + 3) drawLane(lane);
        }
        // On the same tile the ghost would flicker through the crate
        if (ghost && (Math.abs(ghost.x - player.x) > .5 || Math.abs(ghost.row - player.row) > .5)) {
            ghostly = true;
            drawPlayer(ghost);
            ghostly = false;
        }
        drawPlayer(pose());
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

    return { reset, start: key, key, keys: Object.keys(moves), repeat: true, swipe, resize, update, draw, pose, dispose };
});

strepenGame(({ canvas, stage, status, points, effect, flash, finish, state }) => {
    const ctx = canvas.getContext('2d');
    // Keep vertical physics constant on rotation. Gate positions are relative to the player.
    const height = 720;
    const floor = 654;
    const radius = 19;
    const gateWidth = 68;
    let width, playerX, sky, skyline;
    let y, velocity, gates, scroll, score, caps, clock, flapTime, particles;

    function reset() {
        y = 340;
        velocity = score = caps = clock = scroll = flapTime = 0;
        gates = [];
        particles = [];
    }

    function flap() {
        velocity = -418;
        flapTime = clock;
        effect(220, 570);
        burst(5, '#ffb2da');
    }

    function start() {
        y = 340;
        flap();
        addGate(312);
        showCaps();
    }

    function showCaps() {
        status.textContent = caps === 3 ? stage.dataset.shield : '●'.repeat(caps) + '○'.repeat(3 - caps);
    }

    function addGate(distance) {
        const last = gates.at(-1);
        const difficulty = Math.min(1, score / 30);
        const delta = (Math.random() * 2 - 1) * (125 + 55 * difficulty);
        const center = last ? Math.max(204, Math.min(465, last.center + delta)) : 325;
        gates.push({ distance, center, gap: 226 - difficulty * 66 });
    }

    function burst(count, color) {
        for (let i = 0; i < count; i++) {
            particles.push({
                x: playerX - 10, y, color, life: .45,
                vx: Math.random() * 280 - 220, vy: Math.random() * 320 - 190,
            });
        }
    }

    function step(dt) {
        velocity = Math.min(670, velocity + 1350 * dt);
        y += velocity * dt;
        if (y < radius) { y = radius; velocity = 0; }
        if (y >= floor - radius) {
            y = floor - radius;
            if (caps < 3) return finish();
            useShield();
            flap();
        }

        const speed = 208 + Math.min(score, 30) * 2.8;
        scroll += speed * dt;
        for (const gate of gates) {
            gate.distance -= speed * dt;
            const dx = Math.abs(gate.distance);
            const dy = Math.abs(y - gate.center);
            if (!gate.collected && caps < 3 && dx * dx + dy * dy < 39 * 39) {
                gate.collected = true;
                caps++;
                burst(16, '#ffda59');
                effect(650, 1400);
                if (caps === 3) flash(stage.dataset.shield);
                showCaps();
            }

            // The bottle necks narrow towards the opening.
            const inset = gate.gap / 2 - dy;
            const halfWidth = inset > -66 ? 21 : gateWidth / 2;
            if (!gate.broken && dx < halfWidth + radius && inset < radius) {
                if (caps < 3) {
                    burst(25, '#ff6999');
                    return finish();
                }
                gate.broken = true;
                useShield();
            }
            if (!gate.passed && gate.distance < -halfWidth - radius) {
                gate.passed = true;
                points(++score);
                effect(380, 720);
            }
        }
        if (gates[0].distance < -playerX - gateWidth) gates.shift();
        const last = gates.at(-1);
        if (last.distance < width - playerX + gateWidth) addGate(last.distance + 304);
    }

    function useShield() {
        caps = 0;
        showCaps();
        burst(25, '#89fff0');
        flash(stage.dataset.hit);
        effect(1400, 360, .25);
    }

    function update(dt) {
        clock += dt;
        particles = particles.filter(p => {
            p.life -= dt;
            p.x += p.vx * dt;
            p.y += p.vy * dt;
            p.vy += 480 * dt;
            return p.life > 0;
        });
        if (state() === 'idle') {
            scroll += dt * 48;
            y = 350 + Math.sin(clock * 3) * 15;
        }
        // Substeps keep taps, collisions and scoring consistent at lower frame rates.
        while (state() === 'playing' && dt > 0) {
            const slice = Math.min(dt, 1 / 120);
            step(slice);
            dt -= slice;
        }
    }

    function rect(c, color, x, y, w, h) {
        c.fillStyle = color;
        c.fillRect(x, y, w, h);
    }

    function circle(x, y, r, color) {
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.fill();
    }

    function resize(w, h) {
        width = height * w / h;
        playerX = Math.min(width * .26, 370);
        ctx.setTransform(canvas.width / width, 0, 0, canvas.height / height, 0, 0);
        sky = ctx.createLinearGradient(0, 0, 0, floor);
        sky.addColorStop(0, '#30235d');
        sky.addColorStop(.46, '#a64c96');
        sky.addColorStop(.8, '#ff9067');
        sky.addColorStop(1, '#ffc868');

        // Cache a seamless row of gabled student houses and their lit windows.
        skyline = document.createElement('canvas');
        skyline.width = 1200;
        skyline.height = 260;
        const c = skyline.getContext('2d');
        for (let i = 0; i < 15; i++) {
            const x = i * 80;
            const top = 65 + i * 71 % 115;
            const wall = ['#382654', '#4b326c', '#392b60', '#54326b'][i % 4];
            rect(c, wall, x, top, 80, 260);
            for (let j = 0; j < 4; j++) rect(c, wall, x + 8 + j * 8, top - 12 * (j + 1), 64 - j * 16, 13);
            rect(c, '#f58676', x + 36, top - 27, 8, 15);
            for (let row = top + 8; row < 245; row += 32) {
                for (let col = 10; col < 76; col += 23) {
                    rect(c, (row + col) % 7 < 3 ? '#ffb775' : '#2d204d', x + col, row, 12, 19);
                    rect(c, wall, x + col, row + 6, 12, 2);
                }
            }
        }
    }

    function backdrop() {
        rect(ctx, sky, 0, 0, width, height);
        for (let i = 0; i < width / 10; i++) {
            const x = (i * 197 + width - scroll * .025 % width) % width;
            const y = (i * i * 19 + i * 113) % 431;
            circle(x, y, 1.3 + .8 * Math.sin(clock * 2 + i), '#ffefce');
        }
        const moon = width * .74;
        circle(moon, 172, 87, '#ffce9022');
        circle(moon, 172, 68, '#ffce9033');
        circle(moon, 172, 54, '#ffe6ad');
        for (let layer = 1; layer <= 2; layer++) {
            ctx.globalAlpha = layer === 1 ? .35 : 1;
            const period = layer === 1 ? 820 : 1200;
            for (let x = -(scroll * layer * .13) % period; x < width; x += period) {
                ctx.drawImage(skyline, x, floor - 310 + layer * 24, period + 1, 268);
            }
        }
        rect(ctx, '#291e4d', 0, floor, width, height - floor);
        rect(ctx, '#ffa38b', 0, floor, width, 4);
        for (let i = 0; i < width / 6; i++) {
            const x = (i * 73 + width - scroll * .65 % width) % width;
            rect(ctx, i % 4 ? '#664383' : '#e47389', x, floor + 8 + i * 31 % 58, 12 + Math.sin(clock * 3 + i) * 9, 3);
        }
    }

    function bottle(x, tip, direction) {
        ctx.save();
        ctx.translate(x, tip);
        ctx.scale(1, direction);
        ctx.strokeStyle = '#181831';
        ctx.lineWidth = 5;
        ctx.fillStyle = '#167869';
        ctx.fill(new Path2D('M-16 7H16V53C16 73 34 68 34 98V520H-34V98C-34 68-16 73-16 53Z'));
        ctx.stroke(new Path2D('M-16 7H16V53C16 73 34 68 34 98V520H-34V98C-34 68-16 73-16 53Z'));
        rect(ctx, '#0f4e53', 15, 86, 15, 440);
        rect(ctx, '#66deab', -10, 12, 6, 41);
        rect(ctx, '#54c999', -26, 89, 8, 425);
        rect(ctx, '#ffeab5', -32, 126, 64, 87);
        rect(ctx, '#ed565d', -32, 132, 64, 5);
        rect(ctx, '#ed565d', -32, 203, 64, 5);
        circle(0, 170, 23, '#ed565d');
        ctx.fillStyle = '#fff2c4';
        ctx.fill(new Path2D('M-2 152-13 174H-2L-5 188 13 166H3L8 152Z'));
        rect(ctx, '#ffca4b', -21, 0, 42, 16);
        ctx.strokeRect(-21, 0, 42, 16);
        for (let i = -14; i <= 14; i += 7) rect(ctx, '#b36630', i, 6, 3, 8);
        ctx.restore();
    }

    // Where the bird is, a ghost of the other player in a versus round is drawn at the same distance
    function pose() {
        return { scroll, y, velocity, caps, flap: clock - flapTime, dead: state() === 'ended' };
    }

    function drawPlayer({ y, velocity, caps, flap, dead }, x = playerX) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(dead ? 1.3 : velocity * .00085);
        if (caps === 3) {
            circle(0, 0, 38, '#8ffff537');
            ctx.lineWidth = 3;
            ctx.strokeStyle = '#a4ffef';
            ctx.stroke();
        }
        ctx.lineWidth = 3.5;
        ctx.strokeStyle = '#221634';
        ctx.lineJoin = 'round';
        function shape(path, color) {
            const outline = new Path2D(path);
            ctx.fillStyle = color;
            ctx.fill(outline);
            ctx.stroke(outline);
        }
        ctx.save();
        ctx.translate(-14, 5);
        ctx.rotate(.3 + .58 * Math.cos(flap * 18));
        shape('M0 0Q-5-7-31-9Q-30-2-24 0Q-29 5-18 7Q-15 16 0 7Z', '#fff4dc');
        ctx.restore();

        shape('M-8-22H8V-16Q18-13 18-5V20Q18 26 12 26H-12Q-18 26-18 20V-5Q-18-13-8-16Z', '#ed092c');
        ctx.fillStyle = '#940520';
        ctx.fill(new Path2D('M8-14Q16-9 16-4V19Q16 24 11 24H-12L9 20Z'));
        rect(ctx, '#ffb2b6', -15, -5, 2, 20);
        shape('M-10-29H10V-20H-10Z', '#ffce39');
        for (let x = -6; x <= 6; x += 4) rect(ctx, '#a15817', x, -27, 2, 4);

        // Keep the label legible in motion with a close-up of the pink duck.
        ctx.lineWidth = 2;
        ctx.strokeStyle = '#ffdb26';
        shape('M-8-9H10Q14-9 14-5V15Q14 19 10 19H-8Q-12 19-12 15V-5Q-12-9-8-9Z', '#14121e');
        ctx.fillStyle = '#ff008d';
        ctx.fill(new Path2D('M-8 12Q-4 9-7 0L-9-5L-4-4L-1-8L1-5Q10-6 7 9L5 12L8 18H-2L-3 13Z'));
        for (const x of [-2, 5]) {
            ctx.fillStyle = 'white';
            ctx.beginPath();
            ctx.ellipse(x, 2, 3, 5, 0, 0, Math.PI * 2);
            ctx.fill();
            circle(x + 1, 3, 1.5, '#14121e');
        }
        ctx.strokeStyle = '#14121e';
        ctx.lineWidth = 1.2;
        shape('M-6 8Q1 8 7 6Q14 1 11 9Q9 13-1 12L-7 14Z', '#ff8b16');
        ctx.restore();
    }

    function draw(ghost) {
        backdrop();
        for (const gate of gates) {
            if (gate.broken) continue;
            const x = playerX + gate.distance;
            bottle(x, gate.center - gate.gap / 2, -1);
            bottle(x, gate.center + gate.gap / 2, 1);
            if (!gate.collected && caps < 3) {
                circle(x, gate.center, 23, '#ffdd5866');
                circle(x, gate.center, 16, '#542350');
                circle(x, gate.center, 13, '#ffca36');
                circle(x, gate.center, 9, '#e58d29');
                circle(x, gate.center, 6 + Math.sin(clock * 5), '#fff3a8');
            }
        }
        for (const p of particles) circle(p.x, p.y, p.life * 11, p.color);
        if (state() !== 'idle') {
            if (ghost) {
                ctx.globalAlpha = .4;
                drawPlayer(ghost, playerX + ghost.scroll - scroll);
                ctx.globalAlpha = 1;
            }
            drawPlayer(pose());
        }
    }

    return { reset, start, resize, update, draw, pose, keys: ['Space', 'ArrowUp'], key: flap, tap: flap };
});

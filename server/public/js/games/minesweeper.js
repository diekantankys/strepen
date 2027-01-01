strepenGame(({ canvas, status, points, effect, flash, finish, state, safeTop }) => {
    const ctx = canvas.getContext('2d');
    const ink = '#251832';
    const cream = '#fff0c4';
    const numbers = ['', '#7fd8ff', '#7df0a8', '#ff9797', '#cfaeff', '#ffb95e', '#5ff0e0', '#ffffff', '#ff9ade'];
    // Every device gets the same boards, the long side follows the longest side of the screen.
    const rounds = [[8, 8, 8], [8, 10, 12], [9, 11, 17], [9, 12, 20], [9, 12, 22], [9, 12, 24]];
    const holdTime = .38;
    let width, height, ratio, backdrop, sprites, tile, left, top, landscape;
    let short, long, katers, cells, planted, cursor, press;
    let round, score, lives, timeLeft, age, shake, intermission;

    function disc(c, x, y, r, color) {
        c.fillStyle = color;
        c.beginPath();
        c.arc(x, y, r, 0, 2 * Math.PI);
        c.fill();
    }

    function box(c, x, y, w, h, r, color) {
        c.fillStyle = color;
        c.beginPath();
        c.roundRect(x, y, w, h, r);
        c.fill();
    }

    // All sprites are drawn on a 100 x 100 tile.
    function sprite(paint) {
        const image = document.createElement('canvas');
        image.width = image.height = Math.max(1, Math.round(tile * ratio));
        const c = image.getContext('2d');
        c.scale(image.width / 100, image.height / 100);
        c.lineCap = c.lineJoin = 'round';
        paint(c);
        return image;
    }

    function paintTable(c) {
        box(c, 3, 3, 94, 94, 14, '#3b2338');
        c.strokeStyle = '#4d2f45';
        c.lineWidth = 4;
        c.beginPath();
        c.arc(50, 50, 36, .4, 5.4);
        c.stroke();
    }

    function paintCoaster(c) {
        box(c, 4, 8, 92, 90, 18, '#120e21');
        box(c, 4, 3, 92, 90, 18, '#d98f3f');
        box(c, 4, 2, 92, 86, 18, cream);
        c.strokeStyle = '#d9583f';
        c.lineWidth = 5;
        c.beginPath();
        c.arc(50, 45, 33, 0, 2 * Math.PI);
        c.stroke();
        c.strokeStyle = '#b8702c';
        c.lineWidth = 6;
        c.beginPath();
        c.arc(63, 48, 8, -1.4, 1.4);
        c.stroke();
        box(c, 36, 36, 27, 28, 4, '#f2a52f');
        for (const x of [40, 50, 59]) disc(c, x, 34, 7, 'white');
    }

    function paintGlass(c) {
        paintCoaster(c);
        c.fillStyle = '#25183259';
        c.beginPath();
        c.ellipse(52, 78, 27, 9, 0, 0, 2 * Math.PI);
        c.fill();
        c.beginPath();
        c.moveTo(24, 12);
        c.lineTo(76, 12);
        c.lineTo(69, 80);
        c.lineTo(31, 80);
        c.closePath();
        c.fillStyle = '#e8fbff';
        c.fill();
        c.save();
        c.clip();
        c.fillStyle = '#3fa9f0';
        c.fillRect(20, 30, 60, 60);
        c.fillStyle = '#8fd8ff';
        c.fillRect(20, 26, 60, 9);
        c.restore();
        c.strokeStyle = ink;
        c.lineWidth = 6;
        c.stroke();
        c.strokeStyle = 'white';
        c.lineWidth = 5;
        c.beginPath();
        c.moveTo(38, 44);
        c.lineTo(41, 66);
        c.stroke();
    }

    function paintKater(c, awake) {
        const fur = awake ? '#ff7a45' : '#f0a04b';
        box(c, 3, 3, 94, 94, 14, awake ? '#a32646' : '#3b2338');
        c.strokeStyle = ink;
        c.lineWidth = 5;
        for (const side of [-1, 1]) {
            c.fillStyle = fur;
            c.beginPath();
            c.moveTo(50 + side * 36, 50);
            c.lineTo(50 + side * 34, 13);
            c.lineTo(50 + side * 8, 30);
            c.closePath();
            c.fill();
            c.stroke();
        }
        c.fillStyle = fur;
        c.beginPath();
        c.ellipse(50, 56, 38, 31, 0, 0, 2 * Math.PI);
        c.fill();
        c.stroke();
        c.strokeStyle = '#a8501f';
        c.beginPath();
        for (const x of [40, 50, 60]) {
            c.moveTo(x, 30);
            c.lineTo(x, x === 50 ? 41 : 37);
        }
        c.stroke();
        c.strokeStyle = ink;
        c.lineWidth = 4;
        for (const side of [-1, 1]) {
            const x = 50 + side * 17;
            if (awake) {
                disc(c, x, 53, 11, '#fff3cd');
                c.stroke();
                disc(c, x, 54, 4, ink);
                c.beginPath();
                c.moveTo(x + side * 11, 37);
                c.lineTo(x - side * 9, 43);
            } else {
                c.beginPath();
                c.arc(x, 51, 8, .3, Math.PI - .3);
            }
            c.moveTo(50 + side * 26, 67);
            c.lineTo(50 + side * 43, 65);
            c.stroke();
        }
        disc(c, 50, 64, 4, '#7a2844');
        if (awake) {
            c.fillStyle = '#5a1532';
            c.beginPath();
            c.ellipse(50, 76, 8, 6, 0, 0, 2 * Math.PI);
            c.fill();
        }
    }

    function neighbours(i) {
        const a = i % short, b = Math.floor(i / short);
        const found = [];
        for (let y = Math.max(0, b - 1); y <= Math.min(long - 1, b + 1); y++) {
            for (let x = Math.max(0, a - 1); x <= Math.min(short - 1, a + 1); x++) {
                if (x !== a || y !== b) found.push(y * short + x);
            }
        }
        return found;
    }

    function deal() {
        [short, long, katers] = rounds[Math.min(round, rounds.length) - 1];
        cells = Array.from({ length: short * long }, () => ({ kater: false, near: 0, glass: false, opened: null }));
        planted = false;
        press = null;
        intermission = 0;
        cursor = { index: Math.floor(long / 2) * short + Math.floor(short / 2), visible: cursor?.visible };
        layout();
    }

    // The katers only lie down after the first flip, so that one always opens up an area.
    function plant(first) {
        const free = new Set(cells.keys());
        for (const i of [first, ...neighbours(first)]) free.delete(i);
        const spots = [...free];
        for (let n = 0; n < katers; n++) {
            const [i] = spots.splice(Math.floor(Math.random() * spots.length), 1);
            cells[i].kater = true;
            for (const j of neighbours(i)) cells[j].near++;
        }
        planted = true;
    }

    function reset() {
        round = 1;
        score = age = shake = 0;
        lives = 3;
        timeLeft = 120;
        cursor = null;
        deal();
    }

    function updateStatus() {
        const text = Math.ceil(timeLeft) + 's  ' + '♥'.repeat(lives);
        if (status.textContent !== text) status.textContent = text;
        status.classList.toggle('urgent', timeLeft < 15 || lives === 1);
    }

    function wake(cell) {
        cell.opened = age;
        lives--;
        shake = .4;
        updateStatus();
        if (!lives) return finish();
        effect(190, 60, .32);
        flash('−1 ♥');
    }

    function open(first) {
        const queue = [[first, 0]];
        cells[first].opened = age;
        for (const [i, distance] of queue) {
            score++;
            if (cells[i].near) continue;
            for (const j of neighbours(i)) {
                if (cells[j].opened !== null || cells[j].glass) continue;
                cells[j].opened = age + (distance + 1) * .035;
                queue.push([j, distance + 1]);
            }
        }
        points(score);
        effect(420, queue.length > 1 ? 980 : 560, queue.length > 1 ? .2 : .08);
    }

    function flip(i) {
        const cell = cells[i];
        if (intermission > 0 || cell.glass) return;
        if (!planted) plant(i);

        let targets = [i];
        if (cell.opened !== null) {
            // Tapping a number that has all its katers accounted for flips the coasters around it.
            const around = neighbours(i);
            const known = around.filter(j => cells[j].glass || (cells[j].kater && cells[j].opened !== null)).length;
            if (cell.kater || !cell.near || known !== cell.near) return;
            targets = around.filter(j => !cells[j].glass);
        }
        for (const j of targets) {
            if (cells[j].opened !== null || state() !== 'playing') continue;
            if (cells[j].kater) wake(cells[j]);
            else open(j);
        }

        if (state() === 'playing' && cells.every(c => c.kater || c.opened !== null)) {
            const time = Math.min(180, timeLeft + 60) - timeLeft;
            score += 10 * round;
            timeLeft += time;
            points(score);
            updateStatus();
            effect(520, 1560, .4);
            flash(canvas.dataset.cleared + ' +' + 10 * round);
            intermission = 1.3;
        }
    }

    function toggleGlass(i) {
        if (intermission > 0 || cells[i].opened !== null) return;
        cells[i].glass = !cells[i].glass;
        effect(cells[i].glass ? 900 : 700, cells[i].glass ? 1300 : 480, .07);
    }

    function layout() {
        if (!width) return;
        landscape = width > height;
        // On a low screen the round label moves next to the board.
        const header = (height < 480 && landscape ? 66 : 108) + safeTop();
        const cols = landscape ? long : short, rows = landscape ? short : long;
        tile = Math.min((width - 12) / cols, (height - header - 10) / rows, 76);
        left = (width - tile * cols) / 2;
        top = header + (height - header - 10 - tile * rows) / 2;
        sprites = {
            table: sprite(paintTable),
            coaster: sprite(paintCoaster),
            glass: sprite(paintGlass),
            asleep: sprite(c => paintKater(c, false)),
            awake: sprite(c => paintKater(c, true)),
        };
    }

    function resize(w, h, dpr) {
        width = w;
        height = h;
        ratio = dpr;
        ctx.setTransform(canvas.width / width, 0, 0, canvas.height / height, 0, 0);
        layout();

        // The sticky living room floor of a student house, the morning after.
        backdrop = document.createElement('canvas');
        backdrop.width = w;
        backdrop.height = h;
        const c = backdrop.getContext('2d');
        c.fillStyle = '#4c3040';
        c.fillRect(0, 0, w, h);
        for (let row = 0; row < h / 46; row++) {
            for (let i = -1; i < w / 190; i++) {
                c.fillStyle = ['#6d4549', '#744b4c', '#674047'][(i + row * 2 + 3) % 3];
                c.fillRect(i * 190 + (row % 3) * 63, row * 46, 187, 43);
            }
        }
        for (let i = 0; i < w * h / 26000; i++) {
            const x = (i * 197 + 60) % w, y = (i * 131 + 90) % h;
            if (i % 3) {
                // Bottle caps
                disc(c, x, y + 2, 11, '#2b1a2e');
                disc(c, x, y, 11, ['#e85256', '#ffcb52', '#36b58f'][i % 4 % 3]);
                disc(c, x, y, 7, '#ffffff40');
            } else {
                // Beer stains
                c.strokeStyle = '#3d253880';
                c.lineWidth = 5;
                c.beginPath();
                c.arc(x, y, 27, i, i + 5);
                c.stroke();
            }
        }
        const morning = c.createLinearGradient(0, 0, w, h);
        morning.addColorStop(0, '#ffd48a30');
        morning.addColorStop(.5, '#1e163470');
        morning.addColorStop(1, '#1e1634c0');
        c.fillStyle = morning;
        c.fillRect(0, 0, w, h);
    }

    function indexAt(x, y) {
        const col = Math.floor((x - left) / tile), row = Math.floor((y - top) / tile);
        const [a, b] = landscape ? [row, col] : [col, row];
        return a < 0 || b < 0 || a >= short || b >= long ? null : b * short + a;
    }

    function at(event) {
        const rect = canvas.getBoundingClientRect();
        return indexAt(event.clientX - rect.left, event.clientY - rect.top);
    }

    // A short tap flips on release, holding it places a glass of water.
    function tap(x, y) {
        const index = indexAt(x, y);
        cursor.visible = false;
        press = index === null ? null : { index, held: 0 };
    }

    canvas.addEventListener('pointerup', event => {
        if (!event.isPrimary || event.button !== 0) return;
        const released = press;
        press = null;
        if (released && state() === 'playing' && at(event) === released.index) flip(released.index);
    });
    for (const type of ['pointercancel', 'pointerleave']) {
        canvas.addEventListener(type, () => { press = null; });
    }
    canvas.addEventListener('contextmenu', event => event.preventDefault());
    canvas.addEventListener('pointerdown', event => {
        if (event.button !== 2 || state() !== 'playing') return;
        const index = at(event);
        cursor.visible = false;
        if (index !== null) toggleGlass(index);
    });

    function key(code) {
        const wasVisible = cursor.visible;
        cursor.visible = true;
        if (code === 'Space') return wasVisible && flip(cursor.index);
        if (code === 'KeyF') return wasVisible && toggleGlass(cursor.index);
        const x = (code === 'ArrowRight') - (code === 'ArrowLeft');
        const y = (code === 'ArrowDown') - (code === 'ArrowUp');
        const [da, db] = landscape ? [y, x] : [x, y];
        const a = Math.max(0, Math.min(short - 1, cursor.index % short + da));
        const b = Math.max(0, Math.min(long - 1, Math.floor(cursor.index / short) + db));
        cursor.index = b * short + a;
    }

    function start(code) {
        cursor.visible = Boolean(code);
        updateStatus();
    }

    function update(dt) {
        age += dt;
        shake = Math.max(0, shake - dt);
        if (state() !== 'playing') return;
        if (intermission > 0) {
            intermission -= dt;
            if (intermission <= 0) {
                round++;
                deal();
            }
            return;
        }
        timeLeft = Math.max(0, timeLeft - dt);
        updateStatus();
        if (!timeLeft) return finish();
        if (press && (press.held += dt) >= holdTime) {
            toggleGlass(press.index);
            press = null;
        }
    }

    function drawLabel() {
        const beside = height < 480 && landscape;
        const size = beside ? 17 : 20;
        const x = beside ? Math.max(8, left / 2 - 52) : width / 2 - 78;
        const y = beside ? height / 2 : top - 20;
        const remaining = katers - cells.filter(c => c.glass || (c.kater && c.opened !== null)).length;
        ctx.font = `900 ${size}px system-ui`;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.lineWidth = 5;
        ctx.lineJoin = 'round';
        ctx.strokeStyle = ink;
        ctx.fillStyle = cream;
        const texts = beside
            ? [[canvas.dataset.round + ' ' + round, x, y - 18], ['× ' + remaining, x + 34, y + 14]]
            : [[canvas.dataset.round + ' ' + round, x, y], ['× ' + remaining, x + 120, y]];
        for (const text of texts) {
            ctx.strokeText(...text);
            ctx.fillText(...text);
        }
        if (beside) ctx.drawImage(sprites.asleep, x, y, 28, 28);
        else ctx.drawImage(sprites.asleep, x + 86, y - 15, 28, 28);
    }

    function draw() {
        ctx.drawImage(backdrop, 0, 0);
        ctx.save();
        if (shake) ctx.translate(Math.sin(age * 70) * shake * 14, 0);
        const cols = landscape ? long : short, rows = landscape ? short : long;
        box(ctx, left - 5, top - 5, tile * cols + 10, tile * rows + 12, 12, ink);

        const ended = state() === 'ended';
        cells.forEach((cell, i) => {
            const a = i % short, b = Math.floor(i / short);
            const x = left + (landscape ? b : a) * tile, y = top + (landscape ? a : b) * tile;
            const turn = cell.opened === null ? 0 : Math.min(1, Math.max(0, (age - cell.opened) / .16));

            if (cell.kater && (cell.opened !== null || ended)) {
                ctx.drawImage(cell.opened !== null ? sprites.awake : sprites.asleep, x, y, tile, tile);
                return;
            }
            if (turn > 0) {
                ctx.drawImage(sprites.table, x, y, tile, tile);
                if (cell.near) {
                    ctx.fillStyle = numbers[cell.near];
                    ctx.font = `900 ${tile * .58}px system-ui`;
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(cell.near, x + tile / 2, y + tile * .54);
                }
            }
            if (turn < 1) {
                const pressed = press?.index === i ? .92 : 1;
                const w = tile * (1 - turn) * pressed, h = tile * pressed;
                ctx.drawImage(cell.glass ? sprites.glass : sprites.coaster, x + (tile - w) / 2, y + (tile - h) / 2, w, h);
            }
        });

        if (cursor.visible && state() !== 'idle') {
            const a = cursor.index % short, b = Math.floor(cursor.index / short);
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 4;
            ctx.beginPath();
            ctx.roundRect(left + (landscape ? b : a) * tile, top + (landscape ? a : b) * tile, tile, tile, tile * .18);
            ctx.stroke();
        }
        ctx.restore();
        if (state() !== 'idle') drawLabel();
    }

    return {
        reset, start, resize, update, draw, tap, key,
        keys: ['Space', 'KeyF', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'],
    };
});

strepenGame(({ canvas, points, effect, flash, finish, state, safeTop }) => {
    const ctx = canvas.getContext('2d');
    const { PI, sin, cos, min, max, abs, random, floor, hypot } = Math;
    const ink = '#251832';
    const cream = '#fff4d6';
    let header = 68;
    // The amount of drinks that fill a place, after that they are taken away for a bonus
    const full = 10;
    const bonus = 5;
    const warning = 3;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const photos = JSON.parse(canvas.dataset.drinks);
    // The eyes are on the glass, the photos of the products have to stay visible
    const kinds = {
        beer: { color: '#ffb52e', art: '/images/games/prizes/beer.svg', eyes: [-5, 8], splash: ['#ffbc24', '#fff4d6', '#ffe08a'] },
        wine: { color: '#b3224c', art: '/images/games/prizes/wine.svg', eyes: [0, -13], splash: ['#b3224c', '#f0708f', '#7d1638'] },
    };
    const sprites = {};
    // The places are at both ends of the longest side of the screen: a is the position
    // along that side and b the position along the other side
    let width, height, ratio, landscape, along, across, place, size, backdrop;
    let drinks = [], particles = [], sorted;
    const holds = new Map();
    let score, clock, next, shake, age = 0;

    const between = (from, to) => from + random() * (to - from);
    const choose = list => list[floor(random() * list.length)];
    const point = (a, b) => landscape ? [a, header + b] : [b, header + a];

    // Draw every image once, scaling it for each frame is slow
    function sprite(source, kind) {
        const key = kind + source;
        if (sprites[key]) return sprites[key];
        const cache = sprites[key] = document.createElement('canvas');
        cache.width = cache.height = 240;
        const c = cache.getContext('2d');
        const image = new Image();
        image.onload = () => {
            if (cache.dataset.art) {
                c.drawImage(image, 0, 0, 240, 240);
                return;
            }
            // The middle of the product photo, beer is square and wine is round
            const side = min(image.naturalWidth, image.naturalHeight);
            c.beginPath();
            c.roundRect(16, 16, 208, 208, kind === 'beer' ? 40 : 104);
            c.fillStyle = cream;
            c.fill();
            c.save();
            c.clip();
            c.drawImage(image, (image.naturalWidth - side) / 2, (image.naturalHeight - side) / 2, side, side, 16, 16, 208, 208);
            c.restore();
            c.lineWidth = 30;
            c.strokeStyle = ink;
            c.stroke();
            c.lineWidth = 16;
            c.strokeStyle = kinds[kind].color;
            c.stroke();
        };
        const drawArt = () => {
            cache.dataset.art = 'true';
            image.src = kinds[kind].art;
        };
        if (source === kinds[kind].art) drawArt();
        else {
            image.onerror = () => {
                image.onerror = null;
                drawArt();
            };
            image.src = source;
        }
        return cache;
    }
    for (const [kind, { art }] of Object.entries(kinds)) {
        if (!photos[kind].length) photos[kind] = [art];
        for (const source of [art, ...photos[kind]]) sprite(source, kind);
    }

    function add(values) {
        const kind = choose(Object.keys(kinds));
        const drink = {
            kind, sprite: sprite(choose(photos[kind]), kind), fuse: Infinity, born: age,
            angle: 0, turn: 0, pace: 1.4, step: between(0, 6), state: 'loose', ...values,
        };
        drinks.push(drink);
        return drink;
    }

    // The drinks walk in through the doors between both places
    function enter() {
        const top = random() < .5;
        add({
            a: along / 2 + between(-.12, .12) * along,
            b: top ? -size * .4 : across + size * .4,
            angle: (top ? PI / 2 : -PI / 2) + between(-.6, .6),
            pace: (1.4 + min(1.4, clock / 60)) * between(.8, 1.2),
            fuse: max(6, 11 - clock * .04),
        });
        effect(280, 420, .06);
    }

    // Some drinks walk around behind the menu
    function populate() {
        for (let i = 0; i < 8; i++) add({ a: between(place, along - place), b: between(0, across), angle: between(0, 2 * PI) });
    }

    function reset() {
        drinks = [];
        particles = [];
        holds.clear();
        sorted = { beer: 0, wine: 0 };
        score = clock = next = shake = 0;
        if (along) populate();
    }

    function start() {
        drinks = [];
    }

    function splash(drink, count, power) {
        const [x, y] = point(drink.a, drink.b);
        for (let i = 0; i < count; i++) {
            const angle = between(0, 2 * PI), speed = between(.2, 1) * power * size;
            particles.push({
                x, y, vx: cos(angle) * speed, vy: sin(angle) * speed - size * 2,
                color: choose(kinds[drink.kind].splash), size: between(.05, .14) * size, age: 0, life: between(.35, .8),
            });
        }
    }

    // One mistake ends the game
    function burst(drink, message) {
        drink.state = 'burst';
        holds.clear();
        splash(drink, 60, 9);
        shake = reduced.matches ? 0 : .5;
        flash(message);
        finish();
    }

    const placeAt = a => a < place ? 'beer' : a > along - place ? 'wine' : null;

    function drop(drink) {
        const target = placeAt(drink.a);
        drink.state = 'loose';
        if (!target) return effect(320, 240, .06);
        if (target !== drink.kind) return burst(drink, canvas.dataset.mixed);

        drink.state = 'sorted';
        drink.fuse = Infinity;
        drink.pace = 1;
        splash(drink, 10, 4);
        points(++score);
        effect(520, 880, .1);
        if (++sorted[target] < full) return;

        sorted[target] = 0;
        for (const other of drinks) if (other.state === 'sorted' && other.kind === target) other.state = 'leaving';
        points(score += bonus);
        flash(canvas.dataset.full + ' +' + bonus);
        effect(520, 1560, .4);
    }

    function position(event) {
        const rect = canvas.getBoundingClientRect();
        const x = event.clientX - rect.left, y = event.clientY - rect.top - header;
        return landscape ? [x, y] : [y, x];
    }

    // Every finger can hold a drink
    canvas.addEventListener('pointerdown', event => {
        if (event.button !== 0 || state() !== 'playing') return;
        const [a, b] = position(event);
        let nearest = null, distance = size * .8;
        for (const drink of drinks) {
            const gap = hypot(drink.a - a, drink.b - b);
            if (drink.state === 'loose' && gap < distance) {
                nearest = drink;
                distance = gap;
            }
        }
        if (!nearest) return;
        nearest.state = 'held';
        holds.set(event.pointerId, { drink: nearest, from: [nearest.a, nearest.b], offset: [nearest.a - a, nearest.b - b] });
        canvas.setPointerCapture(event.pointerId);
        effect(420, 620, .05);
    });
    canvas.addEventListener('pointermove', event => {
        const hold = holds.get(event.pointerId);
        if (!hold || state() !== 'playing') return;
        const [a, b] = position(event);
        hold.drink.a = max(0, min(along, a + hold.offset[0]));
        hold.drink.b = max(0, min(across, b + hold.offset[1]));
    });
    for (const type of ['pointerup', 'pointercancel']) {
        canvas.addEventListener(type, event => {
            const hold = holds.get(event.pointerId);
            if (!hold) return;
            holds.delete(event.pointerId);
            if (type === 'pointerup' && state() === 'playing') return drop(hold.drink);
            // The player did not let go on purpose, or the game is paused
            [hold.drink.a, hold.drink.b] = hold.from;
            hold.drink.state = 'loose';
        });
    }

    function walk(drink, dt) {
        const pace = drink.pace * size * dt;
        if (drink.state === 'leaving') {
            drink.a += (drink.kind === 'beer' ? -1 : 1) * size * 9 * dt;
            drink.step += dt * 22;
            return;
        }
        drink.turn = max(-2.5, min(2.5, drink.turn + between(-9, 9) * dt));
        drink.angle += drink.turn * dt;
        drink.a += cos(drink.angle) * pace;
        drink.b += sin(drink.angle) * pace;
        drink.step += dt * 7 * drink.pace;

        // Stay in the middle, or in the right place
        const edge = size * .7;
        const home = drink.state === 'sorted' ? drink.kind : null;
        const low = home === 'wine' ? along - place : home ? 0 : place;
        const high = home === 'beer' ? place : home ? along : along - place;
        const a = max(low + edge, min(high - edge, drink.a));
        const b = max(edge, min(across - edge, drink.b));
        if (a !== drink.a) {
            drink.angle = PI - drink.angle;
            drink.a += max(-pace * 3, min(pace * 3, a - drink.a));
        }
        // Walking in through the door is not a collision
        if (b !== drink.b && (b - drink.b) * sin(drink.angle) < 0) {
            drink.angle = -drink.angle;
            drink.b = b;
        }
    }

    function update(dt) {
        age += dt;
        shake = max(0, shake - dt);
        particles = particles.filter(particle => (particle.age += dt) < particle.life);
        for (const particle of particles) {
            particle.vy += size * 16 * dt;
            particle.x += particle.vx * dt;
            particle.y += particle.vy * dt;
        }
        if (state() === 'ended') return;

        for (const drink of drinks) {
            if (drink.state === 'held') drink.step += dt * 24;
            else walk(drink, dt);
        }
        drinks = drinks.filter(drink => drink.state !== 'leaving' || (drink.a > -size && drink.a < along + size));
        if (state() !== 'playing') return;

        clock += dt;
        for (const drink of drinks) {
            const before = drink.fuse;
            drink.fuse -= dt;
            if (drink.fuse <= 0) return burst(drink, canvas.dataset.late);
            if (drink.fuse < warning && floor(before * 2) !== floor(drink.fuse * 2)) effect(900, 700, .05);
        }

        // Fast players do not have to wait for the next drink
        if (!drinks.some(drink => drink.fuse < Infinity)) next = min(next, .3);
        next -= dt;
        if (next <= 0) {
            enter();
            next = max(.25, 1.6 * Math.exp(-clock / 70)) * between(.7, 1.3);
        }
    }

    function resize(w, h, dpr) {
        const before = [along, across];
        width = w;
        height = h;
        ratio = dpr;
        landscape = width > height;
        // The wall behind the buttons also covers the display cutout
        header = 68 + safeTop();
        along = landscape ? width : height - header;
        across = landscape ? height - header : width;
        place = along * .27;
        size = max(34, min(across * .18, along * .1, 96));
        ctx.setTransform(canvas.width / width, 0, 0, canvas.height / height, 0, 0);
        for (const drink of drinks) {
            drink.a *= along / before[0];
            drink.b *= across / before[1];
        }
        for (const hold of holds.values()) hold.from = [hold.drink.a, hold.drink.b];
        if (!drinks.length && state() === 'idle') populate();
        paintRoom();
    }

    function paintRoom() {
        backdrop = document.createElement('canvas');
        backdrop.width = canvas.width;
        backdrop.height = canvas.height;
        const c = backdrop.getContext('2d');
        c.scale(canvas.width / width, canvas.height / height);
        const area = (from, to, color) => {
            const [x, y] = point(from, 0), [right, bottom] = point(to, across);
            c.fillStyle = color;
            c.fillRect(x, y, right - x, bottom - y);
        };
        // The wooden floor of the bar
        area(0, along, '#4a3140');
        for (let row = 0; row * 46 < height; row++) {
            for (let i = -1; i * 190 < width; i++) {
                c.fillStyle = ['#80573f', '#8a5f43', '#785039'][(i + row * 2 + 3) % 3];
                c.fillRect(i * 190 + (row % 3) * 63, header + row * 46, 187, 43);
            }
        }

        // The compartments of a beer crate and the tiles of a wine cellar
        const cell = size * 1.15;
        area(0, place, '#d98620');
        area(along - place, along, '#5b1533');
        for (const beer of [true, false]) {
            const from = beer ? 0 : along - place;
            const [x, y] = point(from, 0), [right, bottom] = point(from + place, across);
            c.save();
            c.beginPath();
            c.rect(x, y, right - x, bottom - y);
            c.clip();
            for (let row = 0; y + row * cell < bottom; row++) {
                for (let column = 0; x + column * cell < right; column++) {
                    c.beginPath();
                    if (beer) {
                        c.roundRect(x + column * cell + 4, y + row * cell + 4, cell - 8, cell - 8, 12);
                        c.fillStyle = '#eda235';
                    } else {
                        const left = x + column * cell, top = y + row * cell;
                        c.moveTo(left + cell / 2, top + 4);
                        c.lineTo(left + cell - 4, top + cell / 2);
                        c.lineTo(left + cell / 2, top + cell - 4);
                        c.lineTo(left + 4, top + cell / 2);
                        c.closePath();
                        c.fillStyle = '#741d41';
                    }
                    c.fill();
                }
            }
            c.restore();
        }

        // The fences
        for (const a of [place, along - place]) {
            for (const [thickness, color] of [[16, ink], [8, cream]]) {
                area(a - thickness / 2, a + thickness / 2, color);
            }
            for (let b = across / 12; b < across; b += across / 6) {
                const [x, y] = point(a, b);
                c.beginPath();
                c.arc(x, y, 10, 0, 2 * PI);
                c.fillStyle = cream;
                c.fill();
                c.lineWidth = 4;
                c.strokeStyle = ink;
                c.stroke();
            }
        }

        // The wall behind the buttons
        c.fillStyle = ink;
        c.fillRect(0, 0, width, header);
        c.fillStyle = '#e75573';
        c.fillRect(0, header - 7, width, 4);
    }

    function drawPlace(kind) {
        const beer = kind === 'beer';
        const [x, y] = point(beer ? place / 2 : along - place / 2, across / 2);
        if ([...holds.values()].some(({ drink }) => placeAt(drink.a) === kind)) {
            const [left, top] = point(beer ? 0 : along - place, 0), [right, bottom] = point(beer ? place : along, across);
            ctx.fillStyle = '#ffffff38';
            ctx.fillRect(left, top, right - left, bottom - top);
        }
        const icon = min(place * .62, across * .5, 190);
        ctx.globalAlpha = .5;
        ctx.drawImage(sprite(kinds[kind].art, kind), x - icon / 2, y - icon * .62, icon, icon);
        ctx.globalAlpha = 1;
        if (state() === 'idle') return;
        ctx.font = `900 ${max(17, icon * .17)}px system-ui`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.lineWidth = 6;
        ctx.lineJoin = 'round';
        ctx.strokeStyle = ink;
        ctx.fillStyle = cream;
        const text = [sorted[kind] + ' / ' + full, x, y + icon * .52];
        ctx.strokeText(...text);
        ctx.fillText(...text);
    }

    // Everything is drawn around the middle of a drink of 100 x 100
    function drawDrink(drink) {
        const [x, y] = point(drink.a, drink.b);
        const held = drink.state === 'held';
        const danger = drink.fuse < warning ? 1 - drink.fuse / warning : 0;
        const swing = sin(drink.step);
        const facing = landscape ? cos(drink.angle) : sin(drink.angle);
        const grow = min(1, (age - drink.born) / .25);
        ctx.save();
        ctx.translate(x, y);
        ctx.scale(size / 100 * grow, size / 100 * grow);

        ctx.fillStyle = '#25183255';
        ctx.beginPath();
        ctx.ellipse(0, held ? 82 : 60, 40, 11, 0, 0, 2 * PI);
        ctx.fill();

        if (danger) ctx.translate(sin(age * 60) * 5 * danger, 0);
        ctx.scale(held ? 1.15 : 1, held ? 1.15 : 1);
        ctx.lineCap = 'round';
        for (const side of [-1, 1]) {
            const lift = max(0, swing * side) * 12;
            const foot = side * 15 + (held ? swing * side * 6 : swing * side * 8);
            ctx.strokeStyle = ink;
            ctx.lineWidth = 8;
            ctx.beginPath();
            ctx.moveTo(side * 13, 36);
            ctx.lineTo(foot, 56 - lift);
            ctx.stroke();
            ctx.lineWidth = 13;
            ctx.beginPath();
            ctx.moveTo(foot - 4, 58 - lift);
            ctx.lineTo(foot + 5, 58 - lift);
            ctx.stroke();
        }

        ctx.rotate(swing * .07);
        ctx.translate(0, -abs(swing) * 5);
        if (danger) {
            // Flash faster when there is less time
            const flashing = floor(drink.fuse * (drink.fuse < 1 ? 6 : 4)) % 2 === 0;
            ctx.beginPath();
            ctx.arc(0, 0, 60 + danger * 8, 0, 2 * PI);
            ctx.fillStyle = flashing ? '#ff3b4ee0' : '#ffffffb0';
            ctx.fill();
        }
        ctx.drawImage(drink.sprite, -50, -50, 100, 100);

        // Photos have eyes on top
        const [eyesX, eyesY] = drink.sprite.dataset.art ? kinds[drink.kind].eyes : [0, -45];
        for (const side of [-1, 1]) {
            ctx.beginPath();
            ctx.arc(eyesX + side * 11, eyesY, 10 + danger * 3, 0, 2 * PI);
            ctx.fillStyle = 'white';
            ctx.fill();
            ctx.lineWidth = 4;
            ctx.strokeStyle = ink;
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(eyesX + side * 11 + facing * 4, eyesY + 1, 4.5, 0, 2 * PI);
            ctx.fillStyle = ink;
            ctx.fill();
        }
        ctx.restore();
    }

    function draw() {
        ctx.save();
        if (shake) ctx.translate(sin(age * 70) * shake * 24, 0);
        ctx.drawImage(backdrop, 0, 0, width, height);
        drawPlace('beer');
        drawPlace('wine');
        // Drinks in front are drawn last, the ones that are held are above everything
        const depth = drink => (drink.state === 'held' ? 1e6 : 0) + point(drink.a, drink.b)[1];
        for (const drink of [...drinks].sort((one, two) => depth(one) - depth(two))) {
            if (drink.state !== 'burst') drawDrink(drink);
        }
        for (const particle of particles) {
            ctx.globalAlpha = 1 - (particle.age / particle.life) ** 3;
            ctx.fillStyle = particle.color;
            ctx.beginPath();
            ctx.arc(particle.x, particle.y, particle.size, 0, 2 * PI);
            ctx.fill();
        }
        ctx.restore();
    }

    // The drinks can only be dragged, the keyboard starts and pauses the game
    return { reset, start, resize, update, draw, tap() {}, key() {}, keys: ['Space'] };
});

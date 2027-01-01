(function () {
    const stage = document.querySelector('.race-stage');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = 'true';

    const canvas = stage.querySelector('canvas');
    const context = canvas.getContext('2d');
    const panel = stage.querySelector('.race-panel');
    const call = stage.querySelector('.race-call');
    const sound = stage.querySelector('#sound');
    const texts = JSON.parse(stage.dataset.texts);
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    // The menu is next to the racers here, on smaller screens it is below them
    const beside = window.matchMedia('(min-width: 900px), (min-width: 640px) and (orientation: landscape)');
    const { PI, sin, cos, min, max, abs, random, floor } = Math;
    const TIME = 8.4;
    const SPRINT = .3;
    const CROWD = ['beer', 'wine', 'cola', 'special-beer', 'radler', 'bottle', 'ice-tea'];
    const BOARDS = ['KRATRACE', 'PROOST!', 'GAS! GAS! GAS!', 'NOG EENTJE', 'LAATSTE RONDE'];

    let width = 0;
    let height = 0;
    let racers = [];
    let source = '';
    let race = null;
    let camera = 0;
    let zoom = 1;
    let inset = 0;
    let shake = 0;
    let excitement = .25;
    let focus = 0;
    let chosen = 0;
    let time = 0;
    let previous = performance.now();
    let particles = [];
    const sprites = {};

    const between = (from, to) => from + random() * (to - from);
    const choose = list => list[floor(random() * list.length)];
    const mode = value => { stage.dataset.race = value; };

    // Draw every image once, scaling it for each frame is slow
    function sprite(source, paint) {
        if (!sprites[source]) {
            const cache = sprites[source] = document.createElement('canvas');
            cache.width = cache.height = 240;
            const image = new Image();
            image.onload = () => paint(cache.getContext('2d'), image);
            image.src = source;
        }
        return sprites[source];
    }
    const fan = name => sprite('/images/games/prizes/' + name + '.svg', (cache, image) => cache.drawImage(image, 0, 0, 240, 240));
    // The middle of the product photo with a border
    const photo = racer => sprite(racer.image, (cache, image) => {
        const side = min(image.naturalWidth, image.naturalHeight);
        cache.beginPath();
        cache.roundRect(6, 6, 228, 228, 44);
        cache.fillStyle = '#fff4d6';
        cache.fill();
        cache.save();
        cache.clip();
        cache.drawImage(image, (image.naturalWidth - side) / 2, (image.naturalHeight - side) / 2, side, side, 6, 6, 228, 228);
        cache.restore();
        cache.lineWidth = 12;
        cache.strokeStyle = '#1d1230';
        cache.stroke();
    });
    CROWD.forEach(fan);

    // Sound uses the same switch as the other games, it is off until somebody turns it on
    let audio;
    try {
        sound.ariaPressed = localStorage.getItem('arcade-sound') === 'on' ? 'true' : 'false';
    } catch { /* Storage can be disabled. */ }
    function unlockAudio() {
        if (sound.ariaPressed !== 'true' || !window.AudioContext) return;
        audio ??= new AudioContext();
        if (audio.state === 'suspended') audio.resume();
    }
    function tone(from, to, duration, volume = .12, type = 'triangle', delay = 0) {
        if (!audio || sound.ariaPressed !== 'true') return;
        const start = audio.currentTime + delay;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = type;
        oscillator.frequency.setValueAtTime(from, start);
        oscillator.frequency.exponentialRampToValueAtTime(to, start + duration);
        gain.gain.setValueAtTime(volume, start);
        gain.gain.exponentialRampToValueAtTime(.001, start + duration);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(start);
        oscillator.stop(start + duration);
    }
    function cheer(duration, volume) {
        if (!audio || sound.ariaPressed !== 'true') return;
        const buffer = audio.createBuffer(1, audio.sampleRate * duration, audio.sampleRate);
        const samples = buffer.getChannelData(0);
        for (let i = 0; i < samples.length; i++) samples[i] = (random() * 2 - 1) * sin(PI * i / samples.length);
        const noise = audio.createBufferSource();
        const filter = audio.createBiquadFilter();
        const gain = audio.createGain();
        noise.buffer = buffer;
        filter.type = 'bandpass';
        filter.frequency.value = 1100;
        filter.Q.value = .7;
        gain.gain.value = volume;
        noise.connect(filter).connect(gain).connect(audio.destination);
        noise.start();
    }
    sound.onclick = () => {
        sound.ariaPressed = String(sound.ariaPressed !== 'true');
        try {
            localStorage.setItem('arcade-sound', sound.ariaPressed === 'true' ? 'on' : 'off');
        } catch { /* The switch still works for this page. */ }
        unlockAudio();
        tone(440, 880, .12);
        sound.blur();
    };

    function shout(text, style = '', duration = 1100) {
        call.textContent = text;
        call.className = 'race-call ' + style;
        call.getAnimations().forEach(animation => animation.cancel());
        call.animate([
            { opacity: 0, transform: 'scale(2.2) rotate(-7deg)' },
            { opacity: 1, transform: 'scale(1) rotate(-3deg)', offset: .16 },
            { opacity: 1, transform: 'scale(1.05) rotate(-2deg)', offset: .8 },
            { opacity: 0, transform: 'scale(.8) rotate(-2deg)' },
        ], { duration, fill: 'forwards', easing: 'ease-out' });
    }

    // The settings can change while the page is open
    function readRacers() {
        if (race || source === panel.dataset.racers) return;
        source = panel.dataset.racers;
        racers = JSON.parse(source).map((racer, index) => ({ ...racer, index, place: index, progress: 0, pace: 0, tilt: 0, wheel: 0 }));
        racers.forEach(photo);
    }

    const picked = () => Number(panel.querySelector('[name=racer]:checked')?.value ?? 0);

    // The winner is known before the start, only the way to the finish is random
    function plan(winner) {
        const others = racers.filter(racer => racer.index !== winner).sort(() => random() - .5);
        let gap = between(.07, .16);
        for (const racer of racers) Object.assign(racer, { time: TIME, progress: 0, pace: 0, tilt: 0, place: racer.index, done: false });
        for (const racer of others) {
            racer.time = TIME + gap;
            gap += between(.12, .3);
        }

        // Try some races and keep the one with the most overtaking
        let best = -Infinity;
        let waves = [];
        const late = random() < .6;
        for (let i = 0; i < 40; i++) {
            racers.forEach(ride);
            const score = drama(late ? winner : null) + random() * 2;
            if (score > best) {
                best = score;
                waves = racers.map(racer => racer.waves);
            }
        }
        racers.forEach((racer, index) => { racer.waves = waves[index]; });
    }

    // Never drive too slow, and never slow down in the last part before the finish
    function ride(racer) {
        racer.waves = [.13, .09, .06, .04].map(size => between(-size, size));
        for (let smooth = false; !smooth;) {
            smooth = true;
            let before = 0;
            for (let part = 0; part < 1; part += .025) {
                const pace = (progress(racer, (part + .025) * racer.time) - progress(racer, part * racer.time)) / .025;
                if (pace < (part > .83 ? max(before, 1) : part > .7 ? .8 : .3)) smooth = false;
                before = pace;
            }
            if (!smooth) racer.waves = racer.waves.map(wave => wave * .85);
        }
    }

    // Count the new leaders, late ones are the most exciting. In many races the winner takes the lead at the last moment
    function drama(winner) {
        let score = 0;
        let leader = null;
        for (let clock = TIME * .1; clock < TIME; clock += TIME / 60) {
            const places = racers.map(racer => progress(racer, clock));
            const front = max(...places);
            const first = places.indexOf(front);
            if (leader !== null && leader !== first) score += clock > TIME * .6 ? 2 : 1;
            leader = first;
            if (winner !== null && first !== winner && clock > TIME * .82) score += .8;
            // Everybody has to stay on the screen
            if (front - min(...places) > .08) score -= 1;
        }
        return score;
    }

    // Everybody speeds up until the finish. The waves fade out before it,
    // so the shortest time always wins
    function progress(racer, clock) {
        const part = clock / racer.time;
        if (part >= 1) return 1 + (part - 1) * (1 + SPRINT);
        return part - SPRINT * part * (1 - part)
            + racer.waves.reduce((sum, wave, index) => sum + wave * sin((index + 1) * PI * part), 0) * (1 - part);
    }

    const wait = duration => new Promise(resolve => setTimeout(resolve, duration));

    async function run({ winner, pick, won, message, practice }) {
        if (race) return;
        readRacers();
        unlockAudio();
        plan(winner);
        race = { winner, pick, won, message, practice, clock: 0, going: false, leader: null, called: 0, finished: null, beat: 0 };
        delete stage.dataset.first;
        const result = panel.querySelector('#race-message');
        result.textContent = '';
        result.classList.remove('won', 'lost', 'pop');
        panel.querySelector('#race-hint').hidden = true;
        panel.inert = true;
        camera = start();
        zoom = 1;

        if (reduced.matches) {
            racers.forEach(racer => { racer.progress = progress(racer, TIME); });
            camera = finishView();
            stage.dataset.first = winner;
            return finish();
        }

        mode('countdown');
        excitement = .6;
        await wait(450);
        for (const count of ['3', '2', '1']) {
            shout(count, 'is-huge', 640);
            tone(330, 320, .18, .16, 'square');
            shake = 5;
            await wait(660);
        }
        shout(texts.go, 'is-huge', 900);
        tone(660, 990, .5, .18, 'sawtooth');
        cheer(1.6, .5);
        shake = 16;
        mode('running');
        race.going = true;
        previous = performance.now();
    }

    // The panel comes back with the result
    async function finish() {
        const current = race;
        const winner = racers[current.winner];
        if (!reduced.matches) {
            mode('finished');
            shout(current.won ? texts.you_win : texts.you_lose, current.won ? 'is-win is-won' : 'is-win is-lost', 1700);
            await wait(1500);
        }
        if (!stage.isConnected) return;
        const paid = current.won && !current.practice;
        await window.strepenWinner(stage.parentElement, {
            image: winner.image,
            color: winner.color,
            result: current.won ? texts.you_win : texts.you_lose,
            lost: !current.won,
            title: texts.wins.replace(':racer', winner.name),
            text: paid ? current.message : current.won ? texts.practice_result : texts.your_racer + ': ' + racers[current.pick].name,
        });
        if (!stage.isConnected) return;
        const result = panel.querySelector('#race-message');
        result.textContent = current.message;
        result.classList.add('pop');
        result.classList.toggle('won', current.won);
        result.classList.toggle('lost', !current.won);
        panel.querySelector('#race-hint').hidden = !current.won || current.practice;
        panel.inert = false;
        race = null;
        excitement = .25;
        mode('idle');
    }

    function crossed(first) {
        race.finished = time;
        stage.dataset.first = first.index;
        shake = 26;
        excitement = 1.5;
        cheer(2.6, race.won ? .8 : .3);
        if (race.won) [523, 659, 784, 1047].forEach((note, index) => tone(note, note, .32, .16, 'square', index * .12));
        else [392, 370, 349, 294].forEach((note, index) => tone(note, note * .94, index === 3 ? .9 : .3, .14, 'sawtooth', index * .28));
        for (let i = 0; i < 40; i++) spark(first, choose(['#fff', '#ffdc47', first.color]), 420);
        if (race.won) {
            const box = canvas.getBoundingClientRect();
            window.strepenConfetti(stage, {
                icon: first.image,
                big: !race.practice,
                x: box.left + first.x,
                y: box.top + first.y - first.size,
            });
        }
        finish();
    }

    const track = () => width * 7;
    const start = () => -width * (beside.matches ? .2 : .22);
    const menu = () => beside.matches ? 0 : panel.offsetHeight;

    // Keep the racers next to the menu after a race
    function finishView() {
        if (race || !beside.matches) return track() - width * .5;
        const room = panel.offsetLeft;
        return max(track() - room * .22, max(...racers.map(racer => racer.progress)) * track() - room * .72);
    }

    function spark(racer, color, power) {
        particles.push({
            x: racer.x + camera - racer.size * .4, y: racer.y - 4, color,
            vx: between(-power, power * .15), vy: between(-power * .8, -20),
            life: between(.25, .7), age: 0, size: between(3, 9),
        });
    }

    function update(step) {
        time += step;
        shake *= .001 ** step;
        const panelHeight = stage.dataset.race === 'idle' ? menu() : 0;
        inset += (panelHeight - inset) * min(1, step * 7);

        if (race?.going) {
            const front = max(...racers.map(racer => racer.progress));
            const sprint = race.finished === null && front > .8;
            if (sprint) shake = max(shake, 2 + (front - .8) * 22);
            race.clock += step * (race.clock < .9 ? .35 + race.clock * .72 : 1);
            for (const racer of racers) {
                const before = racer.progress;
                racer.progress = race.finished !== null && racer.done
                    ? before + (racer.coast *= .035 ** step) * step
                    : progress(racer, race.clock);
                racer.pace = (racer.progress - before) / max(step, .0001) * TIME;
                racer.fire = sprint || racer.pace > 1.12 + SPRINT * (2 * race.clock / TIME - 1);
                racer.wheel += (racer.progress - before) * track() / 11;
                racer.tilt += ((racer.pace - 1) * .3 - racer.tilt) * min(1, step * 8);
                if (random() < racer.pace * step * (sprint ? 60 : 26)) spark(racer, racer.fire ? choose(['#ff8a2b', '#ffdc47']) : '#cdb9e266', 150);
            }
            const order = [...racers].sort((a, b) => b.progress - a.progress);
            order.forEach((racer, index) => { racer.place = index; });
            for (const racer of order) {
                if (racer.progress >= 1 && !racer.done) {
                    racer.done = true;
                    racer.coast = (1 + SPRINT) / TIME;
                    if (race.finished === null) crossed(racer);
                }
            }
            if (race?.finished === null) comment(order, front, step);
        }

        const front = max(0, ...racers.map(racer => racer.progress));
        const target = race || front > 0
            ? max(start(), race ? min(front * track() - width * .64, finishView()) : finishView())
            : start();
        camera += (target - camera) * min(1, step * 6);
        // Get closer during the last sprint, and then move to the winner
        const winner = race?.finished != null ? racers[race.winner] : null;
        zoom += ((winner ? 1.22 : race?.going && front > .8 ? 1.1 : 1) - zoom) * min(1, step * 3);
        focus += ((winner?.x ?? width * .6) - focus) * min(1, step * (winner ? 7 : 30));
        particles = particles.filter(particle => (particle.age += step) < particle.life);
        for (const particle of particles) {
            particle.vy += 520 * step;
            particle.x += particle.vx * step;
            particle.y += particle.vy * step;
        }
    }

    function comment(order, front, step) {
        const leader = order[0];
        excitement = .6 + front * .7;
        if ((race.beat -= step) <= 0) {
            race.beat = .18 - front * .06;
            race.note = ((race.note ?? -1) + 1) % 8;
            tone([98, 98, 147, 98, 131, 98, 165, 147][race.note] * (1 + front * .5), 60, .13, .09, 'sawtooth');
        }
        if (race.clock < .8 || time - race.called < 1) return;
        if (front > .82 && !race.last) {
            race.last = true;
            shout(texts.last);
        } else if (race.leader !== leader.index) {
            shout(leader.index === race.pick ? texts.you_lead : choose(texts.leads).replace(':racer', leader.name));
            tone(500, 1100, .2, .1);
            shake = max(shake, 7);
        } else if (order[1] && leader.progress - order[1].progress < .004 && front > .3 && front < .85 && random() < .02) {
            shout(choose(texts.close));
        } else return;
        race.leader = leader.index;
        race.called = time;
    }

    function box(x, y, w, h, radius, color, line = 3) {
        context.beginPath();
        context.roundRect(x, y, w, h, radius);
        context.fillStyle = color;
        context.fill();
        if (line) {
            context.lineWidth = line;
            context.strokeStyle = '#1d1230';
            context.stroke();
        }
    }

    function drawScenery(top) {
        const sky = context.createLinearGradient(0, 0, 0, top);
        sky.addColorStop(0, '#2a1250');
        sky.addColorStop(1, '#c23a72');
        context.fillStyle = sky;
        context.fillRect(-80, -80, width + 160, top + 90);

        // Turning rays and searchlights
        context.save();
        context.translate(width * .5, top);
        context.rotate(time * .12 * (1 + excitement));
        context.fillStyle = '#ffdc4718';
        for (let i = 0; i < 14; i++) {
            context.beginPath();
            context.moveTo(0, 0);
            context.arc(0, 0, width + height, i * PI / 7, i * PI / 7 + .22);
            context.fill();
        }
        context.restore();
        ['#7cf3ff', '#ff8ad0', '#fff3a0'].forEach((color, index) => {
            const angle = sin(time * (.9 + index * .3) * (.6 + excitement) + index * 2) * .5;
            context.save();
            context.translate(width * (.18 + index * .32), -20);
            context.rotate(angle);
            context.globalAlpha = .1 + excitement * .06;
            context.fillStyle = color;
            context.beginPath();
            context.moveTo(-6, 0);
            context.lineTo(6, 0);
            context.lineTo(height * .16, height);
            context.lineTo(-height * .16, height);
            context.fill();
            context.restore();
        });

        // The crowd jumps harder when the finish is near
        const size = max(26, min(58, top * .27));
        for (let row = 0; row < 3; row++) {
            const gap = size * .92;
            const shift = camera * (.25 + row * .12) + row * gap * .5;
            const start = floor(shift / gap) - 1;
            for (let i = start; i * gap - shift < width + gap; i++) {
                const seed = abs(i * 7 + row * 3);
                const jump = abs(sin(time * (3.2 + seed % 3 * .7) * (.7 + excitement * .5) + seed)) * size * .42 * excitement;
                const x = i * gap - shift;
                const y = top - size * (2.05 - row * .52) - jump;
                context.save();
                context.translate(x, y);
                context.rotate(sin(time * 4 + seed) * .12 * excitement);
                context.globalAlpha = .62 + row * .19;
                context.drawImage(fan(CROWD[abs(i * 3 + row * 5) % CROWD.length]), -size / 2, -size / 2, size, size);
                context.restore();
            }
        }

        // Boards next to the track
        const board = max(20, size * .55);
        const length = 300;
        for (let i = floor(camera / length) - 1; i * length - camera < width + length; i++) {
            const x = i * length - camera;
            const index = abs(i) % BOARDS.length;
            box(x, top - board, length - 6, board, 4, ['#ff4f79', '#2f8cf0', '#ffb52e', '#1fb793', '#8c51db'][index]);
            context.fillStyle = '#fff';
            context.font = `italic 900 ${board * .62}px system-ui, sans-serif`;
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText(BOARDS[index], x + length / 2, top - board / 2 + 1);
        }
    }

    function checkers(x, top, bottom, columns) {
        const size = 13;
        for (let column = 0; column < columns; column++) {
            for (let y = top, row = 0; y < bottom; y += size, row++) {
                context.fillStyle = (row + column) % 2 ? '#fff' : '#1d1230';
                context.fillRect(x + column * size, y, size, min(size, bottom - y));
            }
        }
    }

    function drawTrack(top, bottom, lane) {
        racers.forEach((racer, index) => {
            const y = top + index * lane;
            context.fillStyle = index % 2 ? '#4a2f6b' : '#553779';
            context.fillRect(-80, y, width + 160, lane + 1);
            context.fillStyle = racer.color + '2e';
            context.fillRect(-80, y, width + 160, lane + 1);
            context.fillStyle = '#ffffff55';
            for (let x = -((camera % 90) + 90) % 90 - 90; x < width + 90; x += 90) {
                if (index) context.fillRect(x, y - 2, 46, 4);
            }
        });
        context.fillStyle = '#231536';
        context.fillRect(-80, bottom, width + 160, height - bottom + 80);
        checkers(-camera, top, bottom, 2);
        const finishLine = track() - camera;
        if (finishLine < width + 300) {
            checkers(finishLine, top, bottom, 4);
            box(finishLine - 14, top - 58, 12, 62, 3, '#ffdc47');
            box(finishLine + 54, top - 58, 12, 62, 3, '#ffdc47');
            box(finishLine - 34, top - 80, 120, 38, 8, '#ff4f79');
            context.fillStyle = '#fff';
            context.font = 'italic 900 23px system-ui, sans-serif';
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText('FINISH', finishLine + 26, top - 60);
        }
    }

    function drawRacer(racer, y, size) {
        const running = race?.going ?? false;
        const x = racer.progress * track() - camera - size * .55;
        const bounce = abs(sin(time * (running ? 17 : 6) + racer.index * 1.7)) * size * (running ? .09 : .05) * (.6 + excitement);
        const winner = race?.finished != null && race.winner === racer.index;
        Object.assign(racer, { x: x + size * .5, y, size });
        if (x < -size * 2 || x > width + size * 2) return;

        context.save();
        context.fillStyle = '#0005';
        context.beginPath();
        context.ellipse(x, y, size * .62, size * .11, 0, 0, PI * 2);
        context.fill();

        // Flames and speed lines behind a racer that is catching up
        if (running && race.finished === null) {
            context.fillStyle = '#ffffff66';
            for (let i = 0; i < 4; i++) {
                const length = size * (.4 + racer.pace * .5) * (.6 + sin(time * 30 + i * 9 + racer.index) * .4);
                context.fillRect(x - size * .7 - length, y - size * (.16 + i * .17), length, 3);
            }
            if (racer.fire) {
                for (const [color, scale] of [['#ff5a2b', 1], ['#ffdc47', .6]]) {
                    context.fillStyle = color;
                    context.beginPath();
                    context.moveTo(x - size * .5, y - size * .42);
                    context.lineTo(x - size * (.5 + .55 * scale + random() * .2 * scale), y - size * .27);
                    context.lineTo(x - size * .5, y - size * .14);
                    context.fill();
                }
            }
        }

        context.translate(x, y - bounce);
        context.rotate(-racer.tilt * .5 + (winner ? sin(time * 14) * .12 : 0));
        if (winner) context.translate(0, -abs(sin(time * 9)) * size * .28);
        if (chosen === racer.index) {
            context.shadowColor = '#fff6b0';
            context.shadowBlur = 22;
        }
        context.drawImage(photo(racer), -size * .37, -size * 1.11, size * .74, size * .74);
        context.shadowBlur = 0;
        box(-size * .55, -size * .5, size * 1.1, size * .37, size * .07, racer.color, max(2, size * .04));
        context.fillStyle = '#1d123055';
        context.fillRect(-size * .48, -size * .23, size * .96, size * .045);
        // Determined eyes
        for (const side of [.12, .36]) {
            context.beginPath();
            context.arc(size * side, -size * .35, size * .095, 0, PI * 2);
            context.fillStyle = '#fff';
            context.fill();
            context.stroke();
            context.beginPath();
            context.arc(size * (side + .035), -size * .34, size * .045, 0, PI * 2);
            context.fillStyle = '#1d1230';
            context.fill();
        }
        context.fillStyle = '#fff';
        context.font = `italic 900 ${size * .27}px system-ui, sans-serif`;
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(racer.index + 1, -size * .28, -size * .33);
        for (const side of [-.34, .34]) {
            context.save();
            context.translate(size * side, -size * .1);
            context.rotate(racer.wheel);
            context.beginPath();
            context.arc(0, 0, size * .13, 0, PI * 2);
            context.fillStyle = '#1d1230';
            context.fill();
            context.fillStyle = '#e8dcf5';
            context.fillRect(-size * .1, -size * .02, size * .2, size * .04);
            context.fillRect(-size * .02, -size * .1, size * .04, size * .2);
            context.restore();
        }
        context.restore();

        if (chosen === racer.index) {
            const tag = max(13, size * .2);
            context.font = `900 ${tag}px system-ui, sans-serif`;
            const wide = context.measureText(texts.you).width + tag;
            const high = y - size * .32 - bounce;
            const left = x + size * .7 + abs(sin(time * 5)) * 6;
            box(left, high - tag * .75, wide, tag * 1.5, tag * .4, '#ffdc47', 2.5);
            context.fillStyle = '#1d1230';
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText(texts.you, left + wide / 2, high + 1);
        }
    }

    // Live ranking at the top
    function drawRanking() {
        const size = min(46, width / (racers.length + 5));
        const start = width / 2 - racers.length * (size + 8) / 2;
        for (const racer of racers) {
            racer.spot = racer.spot === undefined ? racer.place : racer.spot + (racer.place - racer.spot) * .16;
            const x = start + racer.spot * (size + 8);
            box(x, 14, size, size, 11, racer.color, race.pick === racer.index ? 0 : 3);
            if (race.pick === racer.index) {
                context.lineWidth = 4;
                context.strokeStyle = '#fff';
                context.stroke();
            }
            context.drawImage(photo(racer), x + 4, 18, size - 8, size - 8);
        }
    }

    function draw() {
        if (!width || !racers.length) return;
        chosen = race ? race.pick : picked();
        const ratio = canvas.width / width;
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        const floorY = height - max(inset, 14);
        const safeTop = parseFloat(getComputedStyle(stage).getPropertyValue('--safe-top')) || 0;
        const top = max(70 + safeTop, min(height * .36, floorY - racers.length * 52));
        const lane = (floorY - top) / racers.length;
        const size = min(lane * 1.1, width * .2, 118);

        context.save();
        context.translate(between(-shake, shake), between(-shake, shake));
        if (race && zoom > 1.001) {
            // Zoom from the bottom, so the last lane stays on the screen
            context.translate(focus, height);
            context.scale(zoom, zoom);
            context.translate(-focus, -height);
        }
        drawScenery(top);
        drawTrack(top, floorY, lane);
        for (const particle of particles) {
            context.globalAlpha = 1 - particle.age / particle.life;
            context.fillStyle = particle.color;
            context.fillRect(particle.x - camera, particle.y, particle.size, particle.size);
        }
        context.globalAlpha = 1;
        racers.forEach((racer, index) => drawRacer(racer, top + (index + .9) * lane, size));
        context.restore();
        if (race?.finished != null && time - race.finished < .25) {
            context.fillStyle = `rgb(255 255 255 / ${1 - (time - race.finished) * 4})`;
            context.fillRect(0, 0, width, height);
        }
        if (race && race.finished === null) drawRanking();
    }

    function resize() {
        const ratio = min(window.devicePixelRatio || 1, 2);
        width = stage.clientWidth;
        height = stage.clientHeight;
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        if (!race) {
            camera = racers.some(racer => racer.progress) ? finishView() : start();
            inset = menu();
        }
        draw();
    }
    const observer = new ResizeObserver(resize);
    observer.observe(stage);

    function frame(now) {
        if (!stage.isConnected) {
            observer.disconnect();
            window.removeEventListener('race-run', paid);
            audio?.close();
            return;
        }
        const step = min((now - previous) / 1000, .05);
        previous = now;
        readRacers();
        if (!reduced.matches) update(step);
        else inset = menu();
        draw();
        requestAnimationFrame(frame);
    }

    stage.addEventListener('click', event => {
        if (!event.target.closest('#practice') || race || racers.length < 2) return;
        let ticket = random() * racers.reduce((sum, racer) => sum + racer.weight, 0);
        const winner = max(0, racers.findIndex(racer => (ticket -= racer.weight) < 0));
        const pick = picked();
        run({
            winner, pick, won: winner === pick, practice: true,
            message: texts[winner === pick ? 'practice_win' : 'practice_loss'].replace(':racer', racers[winner].name),
        });
    });

    // Paid outcomes are already recorded before the race starts
    function paid(event) {
        requestAnimationFrame(() => {
            const balance = panel.querySelector('#race-balance span');
            const navbar = document.querySelector('[data-navbar-balance] span:last-child');
            if (balance && navbar) navbar.replaceWith(balance.cloneNode(true));
            run({ ...event.detail, practice: false });
        });
    }
    window.addEventListener('race-run', paid);

    readRacers();
    resize();
    requestAnimationFrame(frame);
})();

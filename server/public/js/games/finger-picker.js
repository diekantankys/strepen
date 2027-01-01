// Everybody puts a finger on the screen, after holding still for a moment some are picked or all are split into teams
(function () {
    const stage = document.querySelector('.fingers-stage');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = 'true';

    const canvas = stage.querySelector('canvas');
    const context = canvas.getContext('2d');
    const message = stage.querySelector('.fingers-hint p');
    const modes = [...stage.querySelectorAll('.fingers-panel button')];
    const sound = stage.querySelector('#sound');
    const texts = JSON.parse(stage.dataset.texts);
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const { PI, sin, min, max, hypot, floor } = Math;
    const TURN = PI * 2;
    const COLORS = ['#ff5669', '#3a9df0', '#ffb52e', '#23c9a1', '#9b5de5', '#f0569a', '#8fd14f', '#ff8a3d', '#4de1f0', '#ffe14d'];
    const INK = '#281732';
    const CREAM = '#fff4d6';
    const HOLD = 2400;
    const STORAGE = 'finger-picker';

    // The fingers by pointer id, they stay on the screen until all are lifted after a pick
    const fingers = new Map();
    const down = new Set();
    let mode = 'pick';
    let count = 1;
    let since = 0;
    let ticks = 0;
    let pickedAt = 0;
    let flood = null;
    let resetAt = 0;
    let width = 0;
    let height = 0;
    let radius = 0;

    const clamp = value => min(max(value, 0), 1);
    const easeOut = value => 1 - (1 - value) ** 3;
    const overshoot = value => 1 + 2.7 * (value - 1) ** 3 + 1.7 * (value - 1) ** 2;
    const random = below => crypto.getRandomValues(new Uint32Array(1))[0] % below;
    const vibrate = pattern => navigator.vibrate?.(pattern);

    // Sound uses the same switch as the other games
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
    sound.onclick = () => {
        sound.ariaPressed = String(sound.ariaPressed !== 'true');
        try {
            localStorage.setItem('arcade-sound', sound.ariaPressed === 'true' ? 'on' : 'off');
        } catch { /* The switch still works for this page. */ }
        unlockAudio();
        tone(440, 880, .12);
        sound.blur();
    };

    // The chosen mode is remembered in this browser
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE)) ?? {};
        if (modes.some(button => button.dataset.mode === saved.mode && +button.dataset.count === saved.count)) ({ mode, count } = saved);
    } catch { /* Start with picking one. */ }
    const showMode = () => modes.forEach(button => button.ariaChecked = String(button.dataset.mode === mode && +button.dataset.count === count));
    for (const button of modes) {
        button.onclick = () => {
            mode = button.dataset.mode;
            count = +button.dataset.count;
            showMode();
            update();
            try {
                localStorage.setItem(STORAGE, JSON.stringify({ mode, count }));
            } catch { /* The mode still works for this page. */ }
            unlockAudio();
            tone(520, 780, .1);
        };
    }

    const needed = () => mode === 'pick' ? count + 1 : count;
    function state() {
        if (pickedAt) return 'picked';
        if (!fingers.size) return 'idle';
        return fingers.size >= needed() ? 'holding' : 'waiting';
    }
    function update() {
        const current = state();
        stage.dataset.state = current;
        message.textContent = {
            idle: navigator.maxTouchPoints > 1 ? texts.hint : texts.hint_touch,
            waiting: texts.waiting.replace(':count', needed()),
            holding: texts.hold,
            picked: texts.lift,
        }[current];
    }
    // Every new or lifted finger starts the countdown again
    function changed() {
        since = performance.now();
        ticks = 0;
        update();
    }

    function pick(now) {
        const list = [...fingers.values()];
        // A fair shuffle with the random numbers of the browser
        for (let i = list.length - 1; i > 0; i--) {
            const j = random(i + 1);
            [list[i], list[j]] = [list[j], list[i]];
        }
        if (mode === 'pick') {
            list.forEach((finger, index) => finger.picked = index < count);
        } else {
            list.forEach((finger, index) => {
                finger.team = index % count;
                finger.color = COLORS[finger.team];
            });
        }
        pickedAt = now;
        flood = mode === 'pick' && count === 1 ? list[0] : null;
        update();
        [523, 659, 784, 1047].forEach((note, index) => tone(note, note * 1.01, .28, .11, 'triangle', index * .09));
        vibrate([60, 40, 140]);
        if (mode === 'pick' && !reduced.matches) {
            const box = canvas.getBoundingClientRect();
            for (const finger of list.filter(finger => finger.picked)) {
                window.strepenConfetti(stage, { icon: '/images/games/prizes/beer.svg', big: count === 1, x: box.left + finger.x, y: box.top + finger.y });
            }
        }
    }
    function reset() {
        fingers.clear();
        pickedAt = 0;
        flood = null;
        resetAt = 0;
        changed();
    }

    const point = event => {
        const box = canvas.getBoundingClientRect();
        return { x: event.clientX - box.left, y: event.clientY - box.top };
    };
    canvas.addEventListener('pointerdown', event => {
        event.preventDefault();
        unlockAudio();
        down.add(event.pointerId);
        try {
            canvas.setPointerCapture(event.pointerId);
        } catch { /* The finger is still followed while it stays on the canvas. */ }
        // After a pick new fingers wait until everybody has let go
        if (pickedAt) {
            resetAt = 0;
            return;
        }
        const used = new Set([...fingers.values()].map(finger => finger.color));
        const color = COLORS.find(color => !used.has(color)) ?? COLORS[fingers.size % COLORS.length];
        fingers.set(event.pointerId, { ...point(event), color, born: performance.now(), picked: false, team: null });
        changed();
        tone(330 + fingers.size * 70, 520 + fingers.size * 70, .12, .1);
        vibrate(15);
    });
    canvas.addEventListener('pointermove', event => {
        const finger = fingers.get(event.pointerId);
        if (finger) Object.assign(finger, point(event));
    });
    const lift = event => {
        if (!down.delete(event.pointerId)) return;
        if (pickedAt) {
            // Everybody sees the result for a moment before it fades away
            if (!down.size) resetAt = max(performance.now() + 700, pickedAt + 1800);
        } else if (fingers.delete(event.pointerId)) {
            changed();
            tone(400, 260, .1, .07);
        }
    };
    canvas.addEventListener('pointerup', lift);
    canvas.addEventListener('pointercancel', lift);
    canvas.addEventListener('contextmenu', event => event.preventDefault());

    function crown(x, y, size) {
        context.beginPath();
        context.moveTo(x - size / 2, y);
        context.lineTo(x - size / 2, y - size * .55);
        context.lineTo(x - size / 4, y - size * .25);
        context.lineTo(x, y - size * .68);
        context.lineTo(x + size / 4, y - size * .25);
        context.lineTo(x + size / 2, y - size * .55);
        context.lineTo(x + size / 2, y);
        context.closePath();
        context.fillStyle = '#ffdc47';
        context.fill();
        context.lineWidth = size * .09;
        context.strokeStyle = INK;
        context.stroke();
    }

    function draw(now) {
        const time = now / 1000;
        const far = hypot(width, height);
        context.clearRect(0, 0, width, height);
        context.globalAlpha = resetAt ? clamp((resetAt - now) / 700) : 1;

        // One winner colors the whole screen
        if (flood) {
            context.fillStyle = flood.color;
            context.beginPath();
            context.arc(flood.x, flood.y, easeOut(clamp((now - pickedAt) / 700)) * far, 0, TURN);
            context.fill();
        }

        // Slow light rays like the other wheels
        context.save();
        context.translate(width / 2, height / 2);
        context.rotate(reduced.matches ? 0 : time * .05);
        context.fillStyle = flood ? '#ffffff22' : '#ffffff08';
        for (let i = 0; i < 16; i += 2) {
            context.beginPath();
            context.moveTo(0, 0);
            context.arc(0, 0, far, i * TURN / 16, (i + 1) * TURN / 16);
            context.fill();
        }
        context.restore();

        const picked = pickedAt ? easeOut(clamp((now - pickedAt) / 450)) : 0;
        const progress = state() === 'holding' ? clamp((now - since) / HOLD) : 0;
        for (const finger of fingers.values()) {
            let scale = overshoot(clamp((now - finger.born) / 350));
            if (pickedAt && mode === 'pick') scale *= finger.picked ? 1 + .3 * picked : 1 - picked;
            if (scale < .02) continue;
            const size = radius * scale;
            const ring = size * (1.45 + (reduced.matches ? 0 : sin(time * 7 + finger.born) * .06));
            const { x, y } = finger;

            // The winner stands out from its own color on the whole screen
            if (finger === flood) {
                context.fillStyle = '#28173259';
                context.beginPath();
                context.arc(x, y, ring + size * .3, 0, TURN);
                context.fill();
            }
            context.lineCap = 'round';
            context.lineWidth = size * .18;
            context.strokeStyle = finger === flood ? CREAM : finger.color;
            context.beginPath();
            context.arc(x, y, ring, 0, TURN);
            context.stroke();
            if (progress) {
                context.strokeStyle = CREAM;
                context.beginPath();
                context.arc(x, y, ring, -PI / 2, -PI / 2 + progress * TURN);
                context.stroke();
            }

            context.fillStyle = finger.color;
            context.beginPath();
            context.arc(x, y, size, 0, TURN);
            context.fill();
            context.lineWidth = size * .12;
            context.strokeStyle = INK;
            context.stroke();
            context.fillStyle = '#ffffff5c';
            context.beginPath();
            context.ellipse(x - size * .35, y - size * .4, size * .26, size * .16, -PI / 4, 0, TURN);
            context.fill();

            if (finger.team !== null) {
                context.font = `italic 1000 ${size}px 'Arial Black', system-ui, sans-serif`;
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.lineWidth = size * .14;
                context.lineJoin = 'round';
                context.strokeText(finger.team + 1, x, y + size * .06);
                context.fillStyle = CREAM;
                context.fillText(finger.team + 1, x, y + size * .06);
            }
            if (finger.picked) crown(x, y - ring - size * .3, size * 1.1);
        }
        context.globalAlpha = 1;
    }

    function frame(now) {
        if (!stage.isConnected) return;
        if (state() === 'holding') {
            const elapsed = now - since;
            if (elapsed >= HOLD) {
                pick(now);
            } else if (floor(elapsed / (HOLD / 4)) > ticks) {
                ticks++;
                tone(880, 880, .05, .06, 'square');
                vibrate(8);
            }
        }
        if (resetAt && now >= resetAt) reset();
        draw(now);
        requestAnimationFrame(frame);
    }

    function resize() {
        const ratio = min(window.devicePixelRatio || 1, 2);
        width = stage.clientWidth;
        height = stage.clientHeight;
        radius = min(max(min(width, height) * .075, 36), 58);
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
    }
    new ResizeObserver(resize).observe(stage);

    resize();
    showMode();
    update();
    requestAnimationFrame(frame);
})();

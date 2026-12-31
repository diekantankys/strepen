(function () {
    const layout = document.querySelector('.names-layout');
    if (!layout || layout.dataset.ready) return;
    layout.dataset.ready = 'true';

    const find = selector => layout.querySelector(selector);
    const wheel = find('.names-wheel');
    const canvas = wheel.querySelector('canvas');
    const context = canvas.getContext('2d');
    const panel = find('.names-panel');
    const list = find('#names-list');
    const resultList = find('#results-list');
    const input = find('#names-input');
    const options = find('#names-options');
    const auto = find('#names-auto');
    const note = find('.names-note');
    const dialog = find('.names-winner');
    const sound = find('#sound');
    const texts = JSON.parse(layout.dataset.texts);
    const recent = JSON.parse(layout.dataset.recent);
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const { PI, sin, cos, min, max, floor } = Math;
    const TURN = PI * 2;
    const COLORS = ['#ff5669', '#ffb52e', '#23c9a1', '#3a9df0', '#9b5de5', '#f0569a', '#8fd14f', '#ff8a3d'];
    const INK = '#281732';
    const LIMIT = 100;
    const LENGTH = 30;
    const TIME = 6800;
    const STORAGE = 'names-wheel';

    // Everything stays in this browser, nothing is sent to the server
    let names = [];
    let results = [];
    let angle = 0;
    let spinning = null;
    let landed = null;
    let bend = 0;
    let last = null;
    let size = 0;
    let disc = document.createElement('canvas');
    let previous = performance.now();

    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE)) ?? {};
        const words = value => Array.isArray(value) ? value.filter(name => typeof name === 'string') : [];
        names = words(saved.names).slice(0, LIMIT);
        results = Array.isArray(saved.results) ? saved.results.filter(result => typeof result?.name === 'string').slice(0, 50) : [];
        auto.checked = saved.auto === true;
    } catch { /* Start with an empty wheel. */ }
    function save() {
        try {
            localStorage.setItem(STORAGE, JSON.stringify({ names, results, auto: auto.checked }));
        } catch { /* The wheel still works for this page. */ }
    }

    // Two neighbours never have the same color
    const colorOf = index => COLORS[index === names.length - 1 && index && index % COLORS.length === 0 ? 4 : index % COLORS.length];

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

    function element(tag, text, className) {
        const node = document.createElement(tag);
        if (text !== undefined) node.textContent = text;
        if (className) node.className = className;
        return node;
    }

    function show(fresh = 0) {
        list.replaceChildren(...names.map((name, index) => {
            const row = element('li', undefined, index >= names.length - fresh ? 'is-new' : '');
            const label = element('span', name);
            const remove = element('button', '×');
            row.style.setProperty('--color', colorOf(index));
            label.title = name;
            remove.type = 'button';
            remove.ariaLabel = texts.remove.replace(':name', name);
            remove.onclick = () => change(names.filter((other, place) => place !== index));
            row.append(element('i'), label, remove);
            return row;
        }));
        if (!names.length) list.append(element('li', texts.empty, 'is-empty'));
        resultList.replaceChildren(...results.map(result => {
            const row = element('li');
            row.style.setProperty('--color', result.color);
            row.append(element('i'), element('span', result.name), element('small', result.time ? new Date(result.time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : ''));
            return row;
        }));
        if (!results.length) resultList.append(element('li', texts.no_results, 'is-empty'));
        find('#names-tab b').textContent = names.length;
        find('#results-tab b').textContent = results.length;
        find('#names-spin').disabled = wheel.disabled = names.length < 2;
        for (const id of ['shuffle', 'sort']) find('#names-' + id).disabled = !names.length;
        find('#names-clear').disabled = !(list.hidden ? results : names).length;
        paint();
    }

    function change(next, fresh = 0) {
        names = next;
        landed = null;
        note.hidden = true;
        save();
        show(fresh);
    }

    function add(text) {
        const found = text.split(/[\n,;]+/).map(name => [...name.trim()].slice(0, LENGTH).join('')).filter(Boolean);
        const fresh = found.slice(0, LIMIT - names.length);
        if (fresh.length) {
            change([...names, ...fresh], fresh.length);
            list.scrollTop = list.scrollHeight;
            unlockAudio();
            tone(520, 780, .09, .08);
        }
        if (fresh.length < found.length) say(texts.full);
    }

    function say(text) {
        note.textContent = text;
        note.hidden = false;
    }

    function openTab(isNames) {
        find('#names-tab').ariaSelected = String(isNames);
        find('#results-tab').ariaSelected = String(!isNames);
        list.hidden = find('#names-form').hidden = !isNames;
        find('#names-form').style.display = isNames ? '' : 'none';
        resultList.hidden = isNames;
        calm();
        show();
    }

    // Every name has the same chance
    function draw(count) {
        const limit = floor(2 ** 32 / count) * count;
        const value = new Uint32Array(1);
        do crypto.getRandomValues(value); while (value[0] >= limit);
        return value[0] % count;
    }

    const modulo = value => (value % TURN + TURN) % TURN;
    const atPointer = () => names.length ? floor(modulo(-angle) / TURN * names.length) % names.length : 0;

    function spin() {
        if (spinning || names.length < 2 || !dialog.hidden) return;
        unlockAudio();
        const winner = draw(names.length);
        // Stop anywhere in the segment, sometimes that is almost the next name
        const place = -(winner + .08 + Math.random() * .84) / names.length * TURN;
        spinning = { winner, from: angle, travel: TURN * (6 + floor(Math.random() * 3)) + modulo(place - angle), start: performance.now() };
        landed = null;
        note.hidden = true;
        panel.inert = true;
        layout.dataset.state = 'spinning';
        delete layout.dataset.winner;
    }

    function land() {
        const { winner, from, travel } = spinning;
        angle = modulo(from + travel);
        spinning = null;
        landed = { winner, time: performance.now() };
        layout.dataset.state = 'landed';
        layout.dataset.winner = names[winner];
        results = [{ name: names[winner], time: Date.now(), color: colorOf(winner) }, ...results].slice(0, 50);
        save();
        show();
        [523, 659, 784, 1047].forEach((height, index) => tone(height, height, .35, .15, 'square', index * .13));
        if (!reduced.matches) {
            const box = wheel.getBoundingClientRect();
            window.strepenConfetti(layout, { icon: '/images/games/prizes/beer.svg', big: true, x: box.left + box.width / 2, y: box.top + box.height * .4 });
        }
        setTimeout(celebrate, reduced.matches ? 0 : 900);
    }

    function celebrate() {
        if (!layout.isConnected || !landed) return;
        const name = names[landed.winner];
        dialog.style.setProperty('--color', colorOf(landed.winner));
        find('#winner-name').textContent = name;
        find('#winner-name').style.setProperty('--size', `clamp(30px, ${min(15, 100 / max(5, [...name].length)).toFixed(1)}vw, ${max(46, min(120, 1050 / [...name].length)).toFixed()}px)`);
        find('#winner-remove').hidden = auto.checked;
        find('#winner-again').hidden = names.length - auto.checked < 2;
        dialog.hidden = false;
        dialog.querySelector('button:not([hidden])').focus({ preventScroll: true });
    }

    function closeWinner(remove = false) {
        if (dialog.hidden) return;
        dialog.hidden = true;
        panel.inert = false;
        layout.dataset.state = 'idle';
        const { winner } = landed;
        change(remove || auto.checked ? names.filter((name, index) => index !== winner) : names);
        wheel.focus({ preventScroll: true });
        wheel.blur();
    }

    // The names only have to be drawn again when they change
    function paint() {
        if (!size) return;
        const count = names.length || 8;
        const segment = TURN / count;
        const radius = size * .425;
        disc.width = disc.height = size;
        const ink = disc.getContext('2d');
        ink.translate(size / 2, size / 2);
        ink.lineJoin = 'round';
        for (let i = 0; i < count; i++) {
            ink.save();
            ink.rotate(i * segment);
            ink.beginPath();
            if (count > 1) ink.moveTo(0, 0);
            ink.arc(0, 0, radius, 0, segment);
            ink.closePath();
            ink.fillStyle = names.length ? colorOf(i) : i % 2 ? '#744298' : '#45275f';
            ink.fill();
            ink.strokeStyle = INK;
            ink.lineWidth = max(1, min(size * .006, radius * segment * .06));
            ink.stroke();
            ink.rotate(segment / 2);
            write(ink, names[i] ?? '?', radius, segment);
            ink.restore();
        }
        // Light in the middle, a shadow and a shine at the edge
        const light = ink.createRadialGradient(0, 0, radius * .1, 0, 0, radius);
        light.addColorStop(0, '#ffffff40');
        light.addColorStop(.55, '#ffffff00');
        light.addColorStop(.9, '#00000008');
        light.addColorStop(1, '#0000004d');
        ink.beginPath();
        ink.arc(0, 0, radius, 0, TURN);
        ink.fillStyle = light;
        ink.fill();
    }

    function write(ink, name, radius, segment) {
        const room = radius * .68;
        let height = min(radius * .15, 2 * radius * .74 * sin(min(segment, PI) / 2) * .62);
        const font = () => { ink.font = `900 ${height}px system-ui, sans-serif`; };
        font();
        const wide = ink.measureText(name).width;
        if (wide > room) {
            height = max(height * room / wide, min(height, radius * .055));
            font();
        }
        let text = name;
        while (ink.measureText(text).width > room && text.length > 2) text = text.slice(0, -2).trimEnd() + '…';
        ink.textAlign = 'right';
        ink.textBaseline = 'middle';
        ink.lineWidth = height * .22;
        ink.strokeStyle = INK;
        ink.strokeText(text, radius * .945, height * .05);
        ink.fillStyle = '#fff';
        ink.fillText(text, radius * .945, height * .05);
    }

    function circle(radius, color) {
        context.beginPath();
        context.arc(0, 0, radius, 0, TURN);
        context.fillStyle = color;
        context.fill();
    }

    function render(now) {
        const radius = size * .425;
        context.setTransform(1, 0, 0, 1, 0, 0);
        context.clearRect(0, 0, size, size);
        context.translate(size / 2, size / 2);

        // Brass rim
        const brass = context.createLinearGradient(0, -size / 2, 0, size / 2);
        brass.addColorStop(0, '#fff5a2');
        brass.addColorStop(.48, '#ffb331');
        brass.addColorStop(1, '#c85826');
        circle(size * .488, '#180f27');
        circle(size * .48, brass);
        circle(size * .464, '#8d2f4a');
        circle(size * .436, brass);
        circle(radius + size * .003, INK);

        context.save();
        context.rotate(angle);
        context.drawImage(disc, -size / 2, -size / 2);
        if (landed) {
            // Only the winner stays in the light
            const segment = TURN / names.length;
            const age = min(1, (now - landed.time) / 300);
            context.beginPath();
            context.moveTo(0, 0);
            context.arc(0, 0, radius, (landed.winner + 1) * segment, landed.winner * segment + TURN);
            context.closePath();
            context.fillStyle = `rgb(20 10 36 / ${age * .62})`;
            context.fill();
            context.beginPath();
            context.moveTo(0, 0);
            context.arc(0, 0, radius, landed.winner * segment, (landed.winner + 1) * segment);
            context.closePath();
            context.lineWidth = size * (.008 + .004 * sin(now / 90));
            context.lineJoin = 'round';
            context.strokeStyle = '#fff';
            context.stroke();
        }
        context.restore();

        // The lamps run around, faster during a spin
        const lamps = 28;
        const step = floor(now / (landed ? 160 : spinning ? 70 : 320));
        for (let i = 0; i < lamps; i++) {
            const on = landed ? (step + i) % 2 : (i - step % 4 + 4) % 4 < 2;
            const x = cos(i / lamps * TURN) * size * .45;
            const y = sin(i / lamps * TURN) * size * .45;
            if (on) {
                context.beginPath();
                context.arc(x, y, size * .016, 0, TURN);
                context.fillStyle = '#ffe38a44';
                context.fill();
            }
            context.beginPath();
            context.arc(x, y, size * .0088, 0, TURN);
            context.fillStyle = on ? '#fffbd0' : '#c0603c';
            context.fill();
        }

        // The button in the middle
        const press = names.length > 1 && !spinning && !landed && !reduced.matches ? 1 + sin(now / 260) * .025 : 1;
        circle(size * .089, INK);
        circle(size * .082, brass);
        context.save();
        context.scale(press, press);
        circle(size * .068, INK);
        circle(size * .063, spinning ? '#e0662b' : '#ffdc47');
        context.fillStyle = INK;
        context.font = `italic 1000 ${size * (texts.hub.length > 4 ? .031 : .036)}px 'Arial Black', system-ui, sans-serif`;
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(texts.hub, -size * .001, size * .003);
        context.restore();

        // The pointer is next to the names, so the winner can be read
        context.save();
        context.translate(size * .478, 0);
        context.rotate(bend);
        context.beginPath();
        context.moveTo(-size * .082, 0);
        context.lineTo(size * .008, -size * .034);
        context.lineTo(size * .008, size * .034);
        context.closePath();
        context.lineJoin = 'round';
        context.lineWidth = size * .016;
        context.strokeStyle = INK;
        context.stroke();
        context.fillStyle = '#ff5669';
        context.fill();
        context.beginPath();
        context.arc(-size * .012, 0, size * .0095, 0, TURN);
        context.fillStyle = '#ffe38a';
        context.fill();
        context.restore();
    }

    function resize() {
        const next = Math.round(wheel.clientWidth * min(window.devicePixelRatio || 1, 2));
        if (!next || next === size) return;
        size = canvas.width = canvas.height = next;
        paint();
    }
    const observer = new ResizeObserver(resize);
    observer.observe(wheel);

    function frame(now) {
        if (!layout.isConnected) {
            observer.disconnect();
            document.removeEventListener('keydown', escape);
            audio?.close();
            return;
        }
        const step = min((now - previous) / 1000, .05);
        previous = now;
        if (spinning) {
            const part = reduced.matches ? 1 : min(1, max(0, (now - spinning.start) / TIME));
            const back = .24;
            // Pull back a little, and then slow down for a long time
            angle = spinning.from + (part < .07
                ? -back * sin(part / .07 * PI / 2)
                : -back + (spinning.travel + back) * (1 - (1 - (part - .07) / .93) ** 3.8));
            const segment = atPointer();
            if (last !== null && segment !== last && part > .07) {
                bend = -.34;
                tone(1500, 500, .03, .07, 'square');
            }
            last = segment;
            if (part >= 1) land();
        } else {
            last = null;
            if (!landed && !reduced.matches) angle = modulo(angle + step * .1);
        }
        bend *= .001 ** step;
        if (size) render(now);
        requestAnimationFrame(frame);
    }

    function escape(event) {
        if (event.key === 'Escape') closeWinner();
        if (event.key !== 'Tab' || dialog.hidden) return;
        // Keep the focus inside the dialog
        const buttons = [...dialog.querySelectorAll('button:not([hidden])')];
        const place = buttons.indexOf(document.activeElement) + (event.shiftKey ? -1 : 1);
        buttons[(place + buttons.length) % buttons.length].focus();
        event.preventDefault();
    }

    wheel.onclick = find('#names-spin').onclick = spin;
    find('#names-form').onsubmit = event => {
        event.preventDefault();
        const option = options.querySelector('[aria-selected=true]');
        if (option) return choose(option);
        add(input.value);
        input.value = '';
        closeOptions();
        input.focus();
    };

    // Complete the last name with the users of the app, every other name is fine too
    const component = () => window.Livewire.find(layout.closest('[wire\\:id]').getAttribute('wire:id'));
    let typing;
    let request = 0;
    function closeOptions() {
        clearTimeout(typing);
        request++;
        options.hidden = true;
        options.replaceChildren();
        input.ariaExpanded = 'false';
        input.removeAttribute('aria-activedescendant');
    }
    function choose(option) {
        const before = input.value.split(/[,;]/).slice(0, -1);
        add([...before, option.dataset.name].join(','));
        input.value = '';
        closeOptions();
        input.focus();
    }
    async function complete() {
        const text = input.value.split(/[,;]/).pop().trim();
        const current = ++request;
        const users = text ? await component().search(text) : [];
        // Somebody can type faster than the answers come back
        if (current !== request || !layout.isConnected) return;
        const found = users.filter(user => !names.includes([...user.name].slice(0, LENGTH).join(''))).slice(0, 6);
        options.replaceChildren(...found.map((user, index) => {
            const option = element('li');
            const avatar = element('img');
            const label = element('span');
            const place = user.name.toLowerCase().indexOf(text.toLowerCase());
            if (place < 0) label.textContent = user.name;
            else label.append(user.name.slice(0, place), element('b', user.name.slice(place, place + text.length)), user.name.slice(place + text.length));
            option.id = 'names-option-' + index;
            option.role = 'option';
            option.ariaSelected = 'false';
            option.dataset.name = user.name;
            avatar.src = user.avatar;
            avatar.alt = '';
            // Keep the focus in the field
            option.onpointerdown = event => event.preventDefault();
            option.onclick = () => choose(option);
            option.append(avatar, label);
            return option;
        }));
        options.hidden = !found.length;
        input.ariaExpanded = String(!options.hidden);
        input.removeAttribute('aria-activedescendant');
    }
    input.oninput = () => {
        clearTimeout(typing);
        if (input.value.split(/[,;]/).pop().trim()) typing = setTimeout(complete, 150);
        else closeOptions();
    };
    input.onblur = closeOptions;
    input.onkeydown = event => {
        const all = [...options.children];
        if (event.key === 'Escape') closeOptions();
        if (!all.length || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        const now = all.findIndex(option => option.ariaSelected === 'true');
        const next = event.key === 'ArrowDown' ? (now + 1) % all.length : (now < 1 ? all.length : now) - 1;
        all.forEach((option, index) => { option.ariaSelected = String(index === next); });
        all[next].scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', all[next].id);
    };
    input.onpaste = event => {
        const text = event.clipboardData.getData('text');
        if (!/\n/.test(text.trim())) return;
        event.preventDefault();
        add(text);
    };
    auto.onchange = save;
    find('#names-tab').onclick = () => openTab(true);
    find('#results-tab').onclick = () => openTab(false);
    find('#names-shuffle').onclick = () => {
        const mixed = [...names];
        for (let i = mixed.length - 1; i > 0; i--) {
            const other = floor(Math.random() * (i + 1));
            [mixed[i], mixed[other]] = [mixed[other], mixed[i]];
        }
        change(mixed);
    };
    find('#names-sort').onclick = () => change([...names].sort((a, b) => a.localeCompare(b)));
    find('#names-recent').onclick = () => {
        const missing = recent.map(name => [...name].slice(0, LENGTH).join('')).filter(name => !names.includes(name)).slice(0, LIMIT - names.length);
        openTab(true);
        if (missing.length) change([...names, ...missing], missing.length);
        else say(texts.recent_none);
    };
    // Ask again before all names are gone
    const clear = find('#names-clear');
    let sure;
    const calm = () => {
        clearTimeout(sure);
        clear.classList.remove('is-sure');
        clear.textContent = texts.clear;
    };
    clear.onclick = () => {
        if (clear.classList.contains('is-sure')) {
            calm();
            // Only clear the list that is open
            if (list.hidden) results = [];
            change(list.hidden ? names : []);
            return;
        }
        clear.classList.add('is-sure');
        clear.textContent = texts.sure;
        sure = setTimeout(calm, 3000);
    };
    find('#winner-again').onclick = () => {
        closeWinner();
        spin();
    };
    find('#winner-remove').onclick = () => closeWinner(true);
    find('#winner-close').onclick = () => closeWinner();
    dialog.onclick = event => {
        if (!event.target.closest('.names-winner-card')) closeWinner();
    };
    document.addEventListener('keydown', escape);

    layout.dataset.state = 'idle';
    show();
    resize();
    requestAnimationFrame(frame);
})();

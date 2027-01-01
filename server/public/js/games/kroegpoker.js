(function () {
    const stage = document.querySelector('.poker-stage');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = 'true';

    const texts = JSON.parse(stage.dataset.texts);
    const ranks = JSON.parse(stage.dataset.ranks);
    const dealer = stage.querySelector('.poker-scene');
    const award = stage.querySelector('#poker-award');
    const bubble = stage.querySelector('.dealer-bubble');
    const call = stage.querySelector('.poker-call');
    const drawButton = stage.querySelector('#poker-draw');
    const sound = stage.querySelector('#sound');
    const rows = {
        player: stage.querySelector('.poker-row.is-player'),
        dealer: stage.querySelector('.poker-row.is-dealer'),
    };
    const cards = { player: [...rows.player.children], dealer: [...rows.dealer.children] };
    const labels = {
        player: stage.querySelector('.poker-label.is-player'),
        dealer: stage.querySelector('.poker-label.is-dealer'),
    };
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const { random, floor } = Math;
    const choose = list => list[floor(random() * list.length)];
    const wait = duration => new Promise(resolve => setTimeout(resolve, reduced.matches ? Math.min(duration, 50) : duration));
    const mode = value => {
        stage.dataset.poker = value;
        drawButton.disabled = value !== 'holding';
    };
    const panel = stage.querySelector('.poker-panel');
    const panelSize = new ResizeObserver(() => stage.style.setProperty('--panel-height', panel.offsetHeight + 'px'));
    panelSize.observe(panel);
    const table = window.pokerTable(stage, cards, ranks, reduced);
    const component = () => window.Livewire.find(stage.closest('[wire\\:id]').getAttribute('wire:id'));

    let swaps = [];
    let shown = false;
    let busy = false;

    // Sound uses the same switch as the other games, it is off until somebody turns it on
    let audio;
    let music = null;
    try {
        sound.ariaPressed = localStorage.getItem('arcade-sound') === 'on' ? 'true' : 'false';
    } catch { /* Storage can be disabled. */ }
    const playing = () => audio && sound.ariaPressed === 'true';
    function unlockAudio() {
        if (sound.ariaPressed !== 'true' || !window.AudioContext) return;
        audio ??= new AudioContext();
        if (audio.state === 'suspended') audio.resume();
        startMusic();
    }
    function tone(from, to, duration, volume = .1, type = 'triangle', delay = 0, output = audio?.destination) {
        if (!playing()) return;
        const start = audio.currentTime + delay;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        oscillator.type = type;
        oscillator.frequency.setValueAtTime(from, start);
        if (to !== from) oscillator.frequency.exponentialRampToValueAtTime(to, start + duration);
        gain.gain.setValueAtTime(.0001, start);
        gain.gain.exponentialRampToValueAtTime(volume, start + .012);
        gain.gain.exponentialRampToValueAtTime(.0001, start + duration);
        oscillator.connect(gain).connect(output);
        oscillator.start(start);
        oscillator.stop(start + duration + .02);
    }
    function noise(duration, volume, frequency, delay = 0, output = audio?.destination) {
        if (!playing()) return;
        const start = audio.currentTime + delay;
        const buffer = audio.createBuffer(1, Math.ceil(audio.sampleRate * duration), audio.sampleRate);
        const samples = buffer.getChannelData(0);
        for (let i = 0; i < samples.length; i++) samples[i] = (random() * 2 - 1) * (1 - i / samples.length);
        const source = audio.createBufferSource();
        const filter = audio.createBiquadFilter();
        const gain = audio.createGain();
        source.buffer = buffer;
        filter.type = 'bandpass';
        filter.frequency.value = frequency;
        gain.gain.value = volume;
        source.connect(filter).connect(gain).connect(output);
        source.start(start);
    }
    const swish = () => noise(.09, .35, 2400);
    const flick = () => { noise(.04, .5, 4200); tone(900, 1500, .05, .05); };
    const pick = on => tone(on ? 660 : 520, on ? 990 : 390, .08, .08, 'square');
    const fanfare = () => [523, 659, 784, 1047, 784, 1047].forEach((note, i) => tone(note, note, i > 3 ? .45 : .14, .09, 'square', i * .12));
    const wah = () => [392, 370, 349, 294].forEach((note, i) => tone(note, note * .97, i == 3 ? .6 : .22, .09, 'sawtooth', i * .24));
    const chime = () => [659, 784].forEach((note, i) => tone(note, note, .3, .08, 'triangle', i * .15));

    // An own swing tune in C: walking bass, chord stabs, a little melody, hi-hats and a soft kick
    const NAMES = { C: 0, 'C#': 1, D: 2, 'D#': 3, E: 4, F: 5, 'F#': 6, G: 7, 'G#': 8, A: 9, 'A#': 10, B: 11 };
    const hertz = name => {
        const [, note, octave] = name.match(/^([A-G]#?)(\d)$/);
        return 440 * 2 ** ((12 * (Number(octave) + 1) + NAMES[note] - 69) / 12);
    };
    const CHORDS = [
        ['C3', 'E3', 'G3', 'A3'], ['A2', 'C3', 'E3', 'G3'], ['D3', 'F3', 'A3', 'C4'], ['G2', 'B2', 'D3', 'F3'],
        ['C3', 'E3', 'G3', 'A3'], ['A2', 'C#3', 'E3', 'G3'], ['D3', 'F3', 'A3', 'C4'], ['G2', 'B2', 'D3', 'F3'],
    ];
    const MELODY = [
        'E5 - G5 A5 - G5 E5 -', 'C5 - - . A4 C5 E5 -', 'F5 - E5 D5 - C5 A4 -', 'B4 - D5 G5 - - . .',
        'E5 G5 C6 - B5 A5 G5 -', 'A5 - G5 E5 - C#5 E5 -', 'F5 - A5 - G5 F5 D5 -', 'G5 - F5 D5 B4 - G4 .',
    ].map(bar => bar.split(' '));
    const BEAT = 60 / 138;
    const swing = (start, slot) => start + floor(slot / 2) * BEAT + (slot % 2 ? BEAT * 2 / 3 : 0);
    function playBar(bar, start) {
        const at = time => Math.max(0, time - audio.currentTime);
        const chord = CHORDS[bar];
        const next = hertz(CHORDS[(bar + 1) % CHORDS.length][0]);
        const bass = [hertz(chord[0]), hertz(chord[1]), hertz(chord[2]), next * 2 ** (-1 / 12)];
        bass.forEach((note, beat) => tone(note / 2, note / 2, BEAT * .9, .16, 'triangle', at(start + beat * BEAT), music));
        for (const beat of [1, 3]) chord.forEach(note => tone(hertz(note) * 2, hertz(note) * 2, .16, .022, 'square', at(swing(start, beat * 2 + 1)), music));
        for (let slot = 0; slot < 8; slot++) noise(.03, slot % 2 ? .08 : .14, 8000, at(swing(start, slot)), music);
        for (const beat of [0, 2]) tone(130, 45, .18, .22, 'sine', at(start + beat * BEAT), music);
        MELODY[bar].forEach((note, slot) => {
            if (note === '-' || note === '.') return;
            let length = 1;
            while (MELODY[bar][slot + length] === '-') length++;
            const from = swing(start, slot);
            tone(hertz(note), hertz(note), Math.max(.12, swing(start, slot + length) - from) * .95, .04, 'square', at(from), music);
        });
    }
    let schedule = null;
    function startMusic() {
        if (music || !playing()) return;
        music = audio.createGain();
        music.gain.value = .55;
        music.connect(audio.destination);
        let bar = 0;
        let time = audio.currentTime + .15;
        const plan = () => {
            if (!stage.isConnected) return stop();
            while (time < audio.currentTime + .8) {
                playBar(bar++ % CHORDS.length, time);
                time += BEAT * 4;
            }
        };
        plan();
        schedule = setInterval(plan, 200);
    }
    function stopMusic() {
        clearInterval(schedule);
        if (music) music.gain.setTargetAtTime(0, audio.currentTime, .05);
        music = null;
    }
    sound.onclick = () => {
        sound.ariaPressed = String(sound.ariaPressed !== 'true');
        try {
            localStorage.setItem('arcade-sound', sound.ariaPressed === 'true' ? 'on' : 'off');
        } catch { /* The switch still works for this page. */ }
        if (sound.ariaPressed === 'true') unlockAudio();
        else stopMusic();
        tone(440, 880, .12);
        sound.blur();
    };
    // Browsers only start sound after a tap
    stage.addEventListener('pointerdown', unlockAudio);

    let talking;
    function say(text, duration = 2600) {
        clearTimeout(talking);
        bubble.textContent = text;
        table?.speak(text, duration);
        if (text) talking = setTimeout(() => { bubble.textContent = ''; }, duration);
    }

    function shout(text, style = '') {
        call.textContent = text;
        call.className = 'poker-call ' + style;
        call.getAnimations().forEach(animation => animation.cancel());
        if (reduced.matches) {
            call.animate([{ opacity: 1 }, { opacity: 1 }], 400);
            return;
        }
        call.animate([
            { opacity: 0, transform: 'scale(2.4) rotate(-8deg)' },
            { opacity: 1, transform: 'scale(1) rotate(-3deg)', offset: .15 },
            { opacity: 1, transform: 'scale(1.06) rotate(-2deg)', offset: .82 },
            { opacity: 0, transform: 'scale(.8) rotate(-2deg)' },
        ], { duration: 1900, fill: 'forwards', easing: 'ease-out' });
    }

    function paint(card, rank) {
        card.dataset.rank = ranks[rank];
        card.setAttribute('aria-label', ranks[rank]);
    }

    function flip(card) {
        card.classList.remove('is-down');
        flick();
    }

    function flyIn(card) {
        card.classList.remove('is-gone');
        table?.deal(card);
        swish();
    }

    async function flyOut(card, delay) {
        await wait(delay);
        swish();
        table?.discard(card);
        await wait(340);
        card.className = 'poker-card is-gone is-down';
        if (card.matches('button')) card.ariaPressed = 'false';
    }

    function highlight(row, hand) {
        row.forEach((card, index) => {
            const rank = hand[index];
            card.classList.toggle('is-match', hand.indexOf(rank) !== hand.lastIndexOf(rank));
        });
    }

    function message(text = '', won = false) {
        const result = stage.querySelector('#poker-message');
        result.textContent = text;
        result.classList.toggle('won', won);
        result.classList.remove('pop');
        if (text) {
            void result.offsetWidth;
            result.classList.add('pop');
        }
    }

    function clearTable() {
        for (const card of [...cards.player, ...cards.dealer]) {
            card.className = 'poker-card is-down is-gone';
            if (card.matches('button')) card.ariaPressed = 'false';
        }
        for (const row of Object.values(rows)) row.classList.remove('is-beaten');
        for (const label of Object.values(labels)) {
            label.classList.remove('is-winner');
            label.querySelector('span').textContent = '';
        }
        stage.querySelectorAll('.poker-paytable .is-hit').forEach(row => row.classList.remove('is-hit'));
    }

    function updateDraw() {
        const count = swaps.filter(Boolean).length;
        drawButton.textContent = count ? `${texts.swap} (${count})` : texts.stand;
        stage.dataset.holds = JSON.stringify(swaps.map(swap => !swap));
    }

    async function deal({ cards: hand, name }) {
        if (busy) return;
        busy = true;
        stage.classList.remove('is-preview');
        mode('dealing');
        clearTable();
        message();
        award.hidden = true;
        stage.querySelector('#poker-redeem').hidden = true;
        say('');
        dealer.dataset.mood = 'dealing';
        hand.forEach((rank, index) => paint(cards.player[index], rank));
        for (let i = 0; i < 5; i++) {
            flyIn(cards.player[i]);
            await wait(110);
            flyIn(cards.dealer[i]);
            await wait(110);
        }
        await wait(380);
        dealer.dataset.mood = 'neutral';
        for (const card of cards.player) {
            flip(card);
            await wait(120);
        }
        await wait(250);
        highlight(cards.player, hand);
        labels.player.querySelector('span').textContent = name;
        swaps = hand.map(() => false);
        updateDraw();
        cards.player.forEach(card => { card.disabled = false; });
        mode('holding');
        say(choose(texts.lines.dealt));
        busy = false;
    }

    rows.player.addEventListener('click', event => {
        const card = event.target.closest('.poker-card');
        if (!card || stage.dataset.poker !== 'holding') return;
        const index = Number(card.dataset.index);
        swaps[index] = !swaps[index];
        card.classList.toggle('is-swap', swaps[index]);
        card.ariaPressed = String(swaps[index]);
        pick(swaps[index]);
        updateDraw();
    });

    drawButton.addEventListener('click', async () => {
        if (stage.dataset.poker !== 'holding') return;
        mode('drawing');
        cards.player.forEach(card => {
            card.disabled = true;
            card.classList.remove('is-match');
        });
        shown = false;
        try {
            await component().draw(swaps.map(swap => !swap));
        } catch { /* Handled below. */ }
        await wait(500);
        // The hand was finished somewhere else, show the page as it is now
        if (!shown && stage.dataset.poker === 'drawing') window.location.reload();
    });

    async function show(result) {
        shown = true;
        busy = true;
        mode('showing');
        say('');
        labels.player.querySelector('span').textContent = '';

        // Your new cards
        const swapped = result.holds.flatMap((hold, index) => hold ? [] : [index]);
        await Promise.all(swapped.map((index, n) => flyOut(cards.player[index], n * 70)));
        for (const index of swapped) {
            paint(cards.player[index], result.cards[index]);
            flyIn(cards.player[index]);
            await wait(120);
        }
        await wait(swapped.length ? 420 : 0);
        for (const index of swapped) {
            flip(cards.player[index]);
            await wait(140);
        }
        labels.player.querySelector('span').textContent = result.name;
        await wait(450);

        // Roos swaps her cards
        dealer.dataset.mood = 'think';
        say(choose(texts.lines.thinking));
        await wait(1100);
        const dealerSwapped = result.dealerHolds.flatMap((hold, index) => hold ? [] : [index]);
        await Promise.all(dealerSwapped.map((index, n) => flyOut(cards.dealer[index], n * 70)));
        dealer.dataset.mood = 'dealing';
        for (const index of dealerSwapped) {
            flyIn(cards.dealer[index]);
            await wait(120);
        }
        await wait(500);
        dealer.dataset.mood = 'neutral';
        say('');

        // Showdown
        for (let i = 0; i < 5; i++) {
            paint(cards.dealer[i], result.dealer[i]);
            flip(cards.dealer[i]);
            tone(330 + i * 70, 330 + i * 70, .12, .05, 'square');
            await wait(260);
        }
        labels.dealer.querySelector('span').textContent = result.dealerName;
        await wait(500);
        highlight(cards.player, result.cards);
        highlight(cards.dealer, result.dealer);

        if (result.outcome > 0) {
            shout(texts.win);
            fanfare();
            dealer.dataset.mood = 'shock';
            say(choose(texts.lines.lost));
            rows.dealer.classList.add('is-beaten');
            labels.player.classList.add('is-winner');
            const box = rows.player.getBoundingClientRect();
            if (!reduced.matches) window.strepenConfetti?.(stage, {
                icon: result.image,
                big: result.prize !== null && !result.practice,
                x: box.left + box.width / 2,
                y: box.top,
            });
        } else if (result.outcome < 0) {
            shout(texts.lose, 'is-lose');
            wah();
            dealer.dataset.mood = 'happy';
            say(choose(texts.lines.won));
            rows.player.classList.add('is-beaten');
            labels.dealer.classList.add('is-winner');
        } else {
            dealer.dataset.mood = 'tie';
            shout(texts.tie);
            chime();
            say(choose(texts.lines.tie));
        }

        await wait(2000);
        const won = result.prize !== null && !result.practice;
        if (won) stage.querySelector(`.poker-paytable [data-hand="${result.prize}"]`)?.classList.add('is-hit');
        if (won && result.image) {
            award.src = result.image;
            award.hidden = false;
        }
        message(result.message, won);
        stage.querySelector('#poker-redeem').hidden = !won;
        mode('idle');
        panel.scrollTop = panel.scrollHeight;
        busy = false;
        setTimeout(() => { if (!busy) dealer.dataset.mood = 'neutral'; }, 2500);
    }

    // Paid hands are already on the server, the page only shows them
    function dealt(event) {
        requestAnimationFrame(() => {
            if (!event.detail.practice) {
                const balance = stage.querySelector('#poker-balance span');
                const navbar = document.querySelector('[data-navbar-balance] span:last-child');
                if (balance && navbar) navbar.replaceWith(balance.cloneNode(true));
            }
            deal(event.detail);
        });
    }
    const shownEvent = event => show(event.detail);
    window.addEventListener('poker-dealt', dealt);
    window.addEventListener('poker-shown', shownEvent);
    function stop() {
        stopMusic();
        panelSize.disconnect();
        table?.dispose();
        audio?.close();
        window.removeEventListener('poker-dealt', dealt);
        window.removeEventListener('poker-shown', shownEvent);
    }
    const watcher = setInterval(() => {
        if (!stage.isConnected) {
            clearInterval(watcher);
            stop();
        }
    }, 1000);

    // Continue a hand that was paid before
    const open = JSON.parse(panel.dataset.hand);
    if (open) {
        deal(open);
    } else {
        stage.classList.add('is-preview');
        [1, 2, 3, 4, 5].forEach((rank, index) => {
            const card = cards.player[index];
            paint(card, rank);
            card.classList.remove('is-down', 'is-gone');
        });
        say(choose(texts.lines.hello), 3200);
    }
})();

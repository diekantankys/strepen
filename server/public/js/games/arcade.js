// One loop and input lifecycle for the full-page games, some can also be played by two players side by side.
window.strepenGame = function (setup) {
    const stage = document.getElementById('game-container');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = 'true';

    const sound = stage.querySelector('#sound');
    const play = stage.querySelector('#play');
    const bar = stage.closest('.arcade').querySelector('.versus-bar');
    const texts = stage.dataset.versus ? JSON.parse(stage.dataset.versus) : null;
    const events = new AbortController();
    const { signal } = events;
    // Player 1 plays with WASD and player 2 with the arrow keys
    const versusKeys = {
        KeyW: [0, 'ArrowUp'], KeyA: [0, 'ArrowLeft'], KeyS: [0, 'ArrowDown'], KeyD: [0, 'ArrowRight'],
        ArrowUp: [1, 'ArrowUp'], ArrowLeft: [1, 'ArrowLeft'], ArrowDown: [1, 'ArrowDown'], ArrowRight: [1, 'ArrowRight'],
    };
    let lastFrame, deathTimer, audio;
    let pointer = null;
    const state = () => stage.dataset.state;
    const showsResult = () => 'result' in stage.dataset;
    // The height of the display cutout that the buttons stay under in the apps
    const safeTop = () => parseFloat(getComputedStyle(stage).getPropertyValue('--safe-top')) || 0;

    // Sound is opt-in on shared kiosks. Short frequency sweeps give actions distinct cues.
    try {
        sound.ariaPressed = localStorage.getItem('arcade-sound') === 'on' ? 'true' : 'false';
    } catch { /* Storage can be disabled. */ }

    function unlockAudio() {
        if (sound.ariaPressed !== 'true' || !window.AudioContext) return;
        audio ??= new AudioContext();
        if (audio.state === 'suspended') audio.resume();
    }

    function effect(from, to, duration = .12) {
        if (!audio || sound.ariaPressed !== 'true') return;
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        const start = audio.currentTime;
        tone.type = 'triangle';
        tone.frequency.setValueAtTime(from, start);
        tone.frequency.exponentialRampToValueAtTime(to, start + duration);
        volume.gain.setValueAtTime(.14, start);
        volume.gain.exponentialRampToValueAtTime(.001, start + duration);
        tone.connect(volume).connect(audio.destination);
        tone.start();
        tone.stop(start + duration);
    }

    sound.onclick = () => {
        sound.ariaPressed = String(sound.ariaPressed !== 'true');
        try {
            localStorage.setItem('arcade-sound', sound.ariaPressed === 'true' ? 'on' : 'off');
        } catch { /* The toggle still works for this page. */ }
        unlockAudio();
        effect(440, 880);
        sound.blur();
    };

    // Every player has an own canvas, score and game, its game sees the round as ended when this player is out
    function createPlayer(root, canvas) {
        const player = {
            root, canvas, score: 0, out: false,
            scoreEl: root.querySelector('.score'),
            status: root.querySelector('.status'),
            feedback: root.querySelector('.feedback'),
        };
        player.points = value => {
            player.score = value;
            player.scoreEl.textContent = value;
        };
        player.game = setup({
            canvas, stage, status: player.status, effect, safeTop,
            points: player.points,
            flash: message => {
                player.feedback.textContent = message;
                player.feedback.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(-28px)' }],
                    { duration: 720, fill: 'forwards' });
            },
            finish: () => finish(player),
            state: () => player.out && state() === 'playing' ? 'ended' : state(),
        });
        return player;
    }

    const solo = createPlayer(stage, stage.querySelector(':scope > canvas'));
    let duo = null;
    let players = [solo];
    const versus = () => players.length === 2;

    // The players are known by their number, they choose their user after the round
    const names = () => players.map((_, index) => texts.player.replace(':number', index + 1));

    function finish(player) {
        if (state() !== 'playing' || player.out) return;
        player.out = true;
        effect(300, 55, .4);
        if (versus()) player.root.dataset.out = '';
        if (players.some(other => !other.out)) return;
        stage.dataset.state = 'ended';
        deathTimer = setTimeout(() => {
            if (!stage.isConnected) return;
            if (versus()) {
                Livewire.dispatch('versusOver', { scores: players.map(other => other.score) });
                showResult();
            } else {
                Livewire.dispatch('gameOver', { score: player.score });
            }
        }, 560);
    }

    function showResult() {
        const [one, two] = players;
        const [first, second] = names();
        stage.querySelector('.result h2').textContent = one.score === two.score ? texts.draw
            : texts.wins.replace(':name', one.score > two.score ? first : second);
        stage.querySelector('.result p').textContent = `${first} ${one.score} - ${two.score} ${second}`;
        stage.dataset.result = '';
        [523, 659, 784].forEach((note, index) => setTimeout(() => effect(note, note * 1.5, .2), index * 110));
    }

    const resize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        for (const { canvas, game } of players) {
            const { clientWidth: w, clientHeight: h } = canvas;
            if (!w || !h) continue;
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
            game.resize(w, h, dpr);
            game.draw();
        }
    };

    function reset() {
        clearTimeout(deathTimer);
        stage.dataset.state = 'idle';
        delete stage.dataset.result;
        pointer = null;
        for (const player of players) {
            player.out = false;
            delete player.root.dataset.out;
            player.points(0);
            player.feedback.textContent = player.status.textContent = '';
            player.status.className = 'status';
            player.game.reset();
        }
    }

    function start(code) {
        if (play.disabled || state() !== 'idle') return;
        unlockAudio();
        stage.dataset.state = 'playing';
        if (versus()) {
            names().forEach((name, index) => players[index].root.querySelector('.versus-name').textContent = name);
            for (const { game } of players) game.start();
        } else {
            solo.game.start(code);
        }
    }

    function again() {
        reset();
        start();
    }

    function pause() {
        if (state() !== 'playing') return;
        pointer = null;
        stage.dataset.state = 'paused';
    }

    function resume() {
        lastFrame = performance.now();
        stage.dataset.state = 'playing';
    }

    // On a computer two players can play side by side, their games are only made when they are chosen
    function choosePlayers(count) {
        if (state() !== 'idle' && !showsResult()) return;
        if (count === 2) duo ??= [...stage.querySelectorAll('.versus-side')].map(side => createPlayer(side, side.querySelector('canvas')));
        players = count === 2 ? duo : [solo];
        stage.dataset.players = count;
        for (const button of bar.querySelectorAll('[data-players]')) button.ariaChecked = String(+button.dataset.players === count);
        reset();
        resize();
    }
    bar?.querySelectorAll('[data-players]').forEach(button => button.onclick = () => {
        choosePlayers(+button.dataset.players);
        // The keys of the players go to the game again
        button.blur();
    });

    stage.querySelector('#pause').onclick = pause;
    stage.querySelector('.curtain').onclick = () => {
        if (showsResult()) again();
        else if (state() === 'paused') resume();
        else start();
    };
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) pause();
    }, { signal });
    window.addEventListener('blur', pause, { signal });
    window.addEventListener('game-restart', reset, { signal });

    document.addEventListener('keydown', event => {
        const code = event.code;
        if (event.altKey || event.ctrlKey || event.metaKey ||
            event.target.closest('input, textarea, select, button, a, [contenteditable]')) return;

        if (showsResult() && ['Space', 'Enter'].includes(code)) {
            if (!event.repeat) again();
        } else if (state() === 'ended') {
            return;
        } else if (code === 'Escape' || code === 'KeyP') {
            if (!event.repeat) state() === 'paused' ? resume() : pause();
        } else if (state() === 'paused' && ['Space', 'Enter'].includes(code)) {
            if (!event.repeat) resume();
        } else if (versus()) {
            const [index, move] = versusKeys[code] ?? [];
            const player = players[index];
            if (state() === 'idle' && (move || ['Space', 'Enter'].includes(code))) start();
            else if (player && !player.out && player.game.keys.includes(move) && (!event.repeat || player.game.repeat)) player.game.key(move);
            else return;
        } else if (solo.game.keys.includes(code) || (state() === 'idle' && code === 'Enter')) {
            if (state() === 'idle') start(code);
            else if (state() === 'playing' && (!event.repeat || solo.game.repeat)) solo.game.key(code);
        } else return;
        event.preventDefault();
    }, { signal });

    const { canvas, game } = solo;
    canvas.onpointerdown = event => {
        if (!event.isPrimary || event.button !== 0 || state() !== 'playing') return;
        if (game.swipe) {
            pointer = event;
            canvas.setPointerCapture(event.pointerId);
        } else {
            const rect = canvas.getBoundingClientRect();
            game.tap(event.clientX - rect.left, event.clientY - rect.top);
        }
    };
    canvas.onpointercancel = () => { pointer = null; };
    canvas.onpointerup = event => {
        if (pointer?.pointerId !== event.pointerId || state() !== 'playing') return;
        game.swipe(event.clientX - pointer.clientX, event.clientY - pointer.clientY);
        pointer = null;
    };

    function loop(now) {
        if (!stage.isConnected) {
            clearTimeout(deathTimer);
            events.abort();
            observer.disconnect();
            for (const player of [solo, ...duo ?? []]) player.game.dispose?.();
            audio?.close();
            return;
        }
        const dt = Math.max(0, Math.min(.08, (now - lastFrame) / 1000 || 0));
        lastFrame = now;
        if (state() !== 'paused') {
            for (const player of players) player.game.update(dt);
            // In a versus round every player sees a ghost of the other player
            const ghosts = versus() && state() !== 'idle' ? players.map(player => player.game.pose?.()).reverse() : [];
            players.forEach((player, index) => player.game.draw(ghosts[index]));
        }
        requestAnimationFrame(loop);
    }

    const observer = new ResizeObserver(resize);
    reset();
    resize();
    observer.observe(stage);
    requestAnimationFrame(loop);
};

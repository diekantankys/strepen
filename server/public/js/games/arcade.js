// One loop and input lifecycle for the full-page games.
window.strepenGame = function (setup) {
    const stage = document.getElementById('game-container');
    if (!stage || stage.dataset.ready) return;
    stage.dataset.ready = 'true';

    const canvas = stage.querySelector('canvas');
    const scoreEl = stage.querySelector('#score');
    const status = stage.querySelector('#status');
    const feedback = stage.querySelector('#feedback');
    const sound = stage.querySelector('#sound');
    const play = stage.querySelector('#play');
    const events = new AbortController();
    const { signal } = events;
    let lastFrame, deathTimer, audio;
    let score = 0;
    let pointer = null;
    const state = () => stage.dataset.state;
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

    function points(value) {
        score = value;
        scoreEl.textContent = value;
    }

    function flash(message) {
        feedback.textContent = message;
        feedback.animate([{ opacity: 1 }, { opacity: 0, transform: 'translateY(-28px)' }],
            { duration: 720, fill: 'forwards' });
    }

    function finish() {
        if (state() !== 'playing') return;
        stage.dataset.state = 'ended';
        effect(300, 55, .4);
        deathTimer = setTimeout(() => {
            if (stage.isConnected) Livewire.dispatch('gameOver', { score });
        }, 560);
    }

    const game = setup({ canvas, stage, status, points, effect, flash, finish, state, safeTop });
    const resize = () => {
        const { clientWidth: w, clientHeight: h } = stage;
        if (!w || !h) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
        game.resize(w, h, dpr);
        game.draw();
    };

    function reset() {
        clearTimeout(deathTimer);
        stage.dataset.state = 'idle';
        pointer = null;
        points(0);
        feedback.textContent = status.textContent = '';
        status.className = '';
        game.reset();
    }

    function start(code) {
        if (play.disabled || state() !== 'idle') return;
        unlockAudio();
        stage.dataset.state = 'playing';
        game.start(code);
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

    stage.querySelector('#pause').onclick = pause;
    stage.querySelector('.curtain').onclick = () => state() === 'paused' ? resume() : start();
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) pause();
    }, { signal });
    window.addEventListener('blur', pause, { signal });
    window.addEventListener('game-restart', reset, { signal });

    document.addEventListener('keydown', event => {
        const code = event.code;
        if (state() === 'ended' || event.altKey || event.ctrlKey || event.metaKey ||
            event.target.closest('input, textarea, select, button, a, [contenteditable]')) return;

        if (code === 'Escape' || code === 'KeyP') {
            if (!event.repeat) state() === 'paused' ? resume() : pause();
        } else if (state() === 'paused' && ['Space', 'Enter'].includes(code)) {
            if (!event.repeat) resume();
        } else if (game.keys.includes(code) || (state() === 'idle' && code === 'Enter')) {
            if (state() === 'idle') start(code);
            else if (state() === 'playing' && (!event.repeat || game.repeat)) game.key(code);
        } else return;
        event.preventDefault();
    }, { signal });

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
            game.dispose?.();
            audio?.close();
            return;
        }
        const dt = Math.max(0, Math.min(.08, (now - lastFrame) / 1000 || 0));
        lastFrame = now;
        if (state() !== 'paused') {
            game.update(dt);
            game.draw();
        }
        requestAnimationFrame(loop);
    }

    const observer = new ResizeObserver(resize);
    reset();
    resize();
    observer.observe(stage);
    requestAnimationFrame(loop);
};

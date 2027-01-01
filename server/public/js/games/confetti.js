// Throw confetti and some of the won prizes through the air
window.strepenConfetti = function (owner, { icon, big, x, y }) {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    const width = window.innerWidth;
    const height = window.innerHeight;
    const colors = ['#ffdc65', '#ff5669', '#23c9a1', '#3a9df0', '#f0569a', '#c7a6ff', '#fff4d6'];
    const between = (min, max) => min + Math.random() * (max - min);
    // The middle of the image, photos do not have to be square
    const image = new Image();
    if (icon) image.src = icon;
    canvas.className = 'wheel-confetti';
    canvas.width = width * ratio;
    canvas.height = height * ratio;
    context.scale(ratio, ratio);
    document.body.append(canvas);

    const pieces = [];
    const shoot = (left, top, direction, spread, power, count, delay) => {
        for (let i = 0; i < count; i++) {
            const angle = (direction + between(-spread, spread)) * Math.PI / 180;
            const speed = power * between(.45, 1);
            const prize = icon && i % 9 === 0;
            pieces.push({
                x: left, y: top, delay, prize,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed,
                size: prize ? between(28, 44) : between(7, 13),
                color: colors[i % colors.length],
                turn: between(0, 6),
                spin: between(-5, 5),
                wobble: between(4, 10),
            });
        }
    };
    const power = Math.max(650, height * 1.25);
    shoot(x, y, -90, 85, power * .6, big ? 60 : 45, 0);
    if (big) {
        for (const delay of [.1, .7, 1.3]) {
            shoot(0, height, -62, 18, power * 1.15, 40, delay);
            shoot(width, height, -118, 18, power * 1.15, 40, delay);
        }
    }

    let previous = performance.now();
    const start = previous;
    const frame = now => {
        const step = Math.min((now - previous) / 1000, .04);
        const time = (now - start) / 1000;
        previous = now;
        context.clearRect(0, 0, width, height);
        let busy = false;
        for (const piece of pieces) {
            if (piece.y > height + 60) continue;
            busy = true;
            if (time < piece.delay) continue;
            piece.vx *= 1 - 1.1 * step;
            piece.vy = Math.min(piece.vy + 900 * step, piece.prize ? 420 : 240);
            piece.x += piece.vx * step;
            piece.y += piece.vy * step;
            piece.turn += piece.spin * step;
            context.save();
            context.translate(piece.x, piece.y);
            context.rotate(piece.turn);
            if (piece.prize) {
                if (image.complete && image.naturalWidth) {
                    const side = Math.min(image.naturalWidth, image.naturalHeight);
                    context.drawImage(image, (image.naturalWidth - side) / 2, (image.naturalHeight - side) / 2, side, side, -piece.size / 2, -piece.size / 2, piece.size, piece.size);
                }
            } else {
                context.scale(1, Math.cos(time * piece.wobble));
                context.fillStyle = piece.color;
                context.fillRect(-piece.size / 2, -piece.size / 3, piece.size, piece.size / 1.5);
            }
            context.restore();
        }
        if (busy && time < 9 && owner.isConnected) requestAnimationFrame(frame);
        else canvas.remove();
    };
    requestAnimationFrame(frame);
};

// Long names get smaller letters
window.strepenWinnerSize = function (name, largest) {
    const length = Math.max(5, [...name].length);
    return `clamp(30px, ${Math.min(15, 100 / length).toFixed(1)}vw, ${Math.max(46, Math.min(largest, 1050 / length)).toFixed()}px)`;
};

// Show what has won in large over the whole game, until it is closed or nobody does something.
// With a result it also says if the player has won or lost
window.strepenWinner = function (game, { image, color, title, text, result = '', lost = false }) {
    const dialog = game.querySelector('.winner');
    const button = dialog.querySelector('button');
    const name = dialog.querySelector('.winner-name');
    const photo = dialog.querySelector('.winner-photo');
    photo.hidden = !image;
    if (image) photo.src = image;
    dialog.style.setProperty('--color', color);
    dialog.classList.toggle('is-lost', lost);
    dialog.querySelector('.winner-result').textContent = result;
    name.style.setProperty('--size', window.strepenWinnerSize(title, 88));
    name.textContent = title;
    dialog.querySelector('.winner-text').textContent = text;
    dialog.hidden = false;
    button.focus({ preventScroll: true });

    return new Promise(resolve => {
        const close = () => {
            clearTimeout(timer);
            document.removeEventListener('keydown', key);
            dialog.onclick = null;
            dialog.hidden = true;
            resolve();
        };
        const key = event => {
            if (event.key === 'Escape') close();
            // The button is the only thing to focus
            if (event.key === 'Tab') event.preventDefault();
        };
        const timer = setTimeout(close, lost ? 5000 : 8000);
        document.addEventListener('keydown', key);
        dialog.onclick = event => {
            if (event.target === button || !event.target.closest('.winner-card')) close();
        };
    });
};

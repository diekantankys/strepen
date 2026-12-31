// Throw confetti and some of the won prizes through the air
window.strepenConfetti = function (owner, { icon, big, x, y }) {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    const width = window.innerWidth;
    const height = window.innerHeight;
    const colors = ['#ffdc65', '#ff5669', '#23c9a1', '#3a9df0', '#f0569a', '#c7a6ff', '#fff4d6'];
    const between = (min, max) => min + Math.random() * (max - min);
    const image = new Image();
    image.src = icon;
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
            const prize = i % 9 === 0;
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
                if (image.complete && image.naturalWidth) context.drawImage(image, -piece.size / 2, -piece.size / 2, piece.size, piece.size);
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

(function () {
    const layout = document.querySelector('.wheel-layout');
    if (!layout || layout.dataset.ready) return;
    layout.dataset.ready = 'true';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    // Let the pointer tick against every segment that passes
    function tick(disc, pointer) {
        let last = null;
        let bend = 0;
        const frame = () => {
            const active = layout.isConnected && layout.classList.contains('spinning');
            const matrix = new DOMMatrix(getComputedStyle(disc).transform);
            const angle = (Math.atan2(matrix.b, matrix.a) * 180 / Math.PI + 382.5) % 360;
            const segment = Math.floor(angle / 45);
            bend = active && last !== null && segment !== last ? -20 : bend * .82;
            last = segment;
            pointer.style.transform = 'rotate(' + bend.toFixed(2) + 'deg)';
            if (active || bend < -.1) requestAnimationFrame(frame);
            else pointer.style.transform = '';
        };
        requestAnimationFrame(frame);
    }

    async function spin(segment, won, message, practice) {
        if (layout.classList.contains('spinning')) return;
        const disc = layout.querySelector('#wheel-disc');
        const result = layout.querySelector('#wheel-message');
        const hint = layout.querySelector('#wheel-hint');
        const actions = layout.querySelector('.wheel-actions');
        const reduced = reducedMotion.matches;
        const slice = disc.children[segment];
        const from = Number(disc.dataset.angle || 0);
        const to = (360 - segment * 45) % 360;
        const travel = 5 * 360 + (to - from + 360) % 360;

        layout.classList.remove('landed', 'won');
        layout.querySelectorAll('.hit').forEach(element => element.classList.remove('hit'));
        layout.classList.add('spinning');
        actions.inert = true;
        hint.hidden = true;
        result.classList.remove('won', 'lost', 'pop');
        result.textContent = practice ? layout.dataset.practice : layout.dataset.spinning;
        if (!reduced) tick(disc, layout.querySelector('#wheel-pointer'));
        await disc.animate([
            { transform: 'rotate(' + from + 'deg)', easing: 'ease-in-out' },
            { transform: 'rotate(' + (from - 14) + 'deg)', offset: .1, easing: 'cubic-bezier(.15,.55,.13,1)' },
            { transform: 'rotate(' + (from + travel) + 'deg)' },
        ], { duration: reduced ? 0 : 4300 }).finished;

        disc.dataset.angle = to;
        disc.style.transform = 'rotate(' + to + 'deg)';
        result.textContent = message;
        result.classList.toggle('won', won && !practice);
        result.classList.toggle('lost', !won);
        hint.hidden = !won || practice;
        layout.classList.remove('spinning');
        layout.classList.add('landed');
        layout.classList.toggle('won', won);
        slice.classList.add('hit');
        result.classList.add('pop');
        if (won) {
            layout.querySelectorAll('.wheel-prizes li')[slice.dataset.prize]?.classList.add('hit');
            const wheel = layout.querySelector('.wheel-machine').getBoundingClientRect();
            if (!reduced) window.strepenConfetti(layout, {
                icon: slice.querySelector('image').getAttribute('href'),
                big: !practice,
                x: wheel.left + wheel.width / 2,
                y: Math.max(20, wheel.top + wheel.height * .1),
            });
        }
        // First show the result on the wheel itself
        await new Promise(resolve => setTimeout(resolve, reduced ? 0 : won ? 1100 : 700));
        if (!layout.isConnected) return;
        await window.strepenWinner(layout.parentElement, {
            image: won ? slice.querySelector('image').getAttribute('href') : null,
            color: won ? slice.dataset.color : '#744298',
            result: won ? layout.dataset.youWin : layout.dataset.youLose,
            lost: !won,
            title: won ? slice.dataset.title : layout.dataset.noPrize,
            text: practice ? layout.dataset.practice : won ? message : '',
        });
        actions.inert = false;
    }

    layout.addEventListener('click', event => {
        if (!event.target.closest('#practice')) return;
        const segment = Math.floor(Math.random() * 8);
        const winners = layout.querySelector('.wheel-machine').dataset.winners;
        const prize = JSON.parse(winners)[segment];
        spin(segment, !!prize, prize ? layout.dataset.win + ' · ' + prize : layout.dataset.loss, true);
    });

    // Paid outcomes are already recorded before the animation starts.
    window.addEventListener('wheel-spun', event => {
        if (!layout.isConnected) return;
        requestAnimationFrame(() => {
            const balance = layout.querySelector('#wheel-balance span');
            const navbar = document.querySelector('[data-navbar-balance] span:last-child');
            if (balance && navbar) navbar.replaceWith(balance.cloneNode(true));
            const { segment, won, message } = event.detail;
            spin(segment, won, message, false);
        });
    });
})();

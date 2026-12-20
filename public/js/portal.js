(() => {
    const reveal = document.querySelector('.password button');
    if (reveal) reveal.hidden = false;
    reveal?.addEventListener('click', () => {
        const input = document.getElementById(reveal.getAttribute('aria-controls'));
        input.type = input.type === 'password' ? 'text' : 'password';
        reveal.setAttribute('aria-pressed', String(input.type === 'text'));
    });

    // Respect local form handlers and keep the submitter in the POST payload.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method !== 'post' || form.target) return;
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        form.setAttribute('aria-busy', 'true');
        document.body.classList.add('submitting');
        // A stopped navigation can leave this document on screen.
        setTimeout(clearProgress, 10000);
    });

    function clearProgress() {
        document.body.classList.remove('submitting');
        document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
    }
    window.addEventListener('pageshow', clearProgress);

    const motion = matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
    document.querySelectorAll('[data-magnet], .study').forEach(element => {
        const photo = element.classList.contains('study');
        element.addEventListener('pointermove', event => {
            if (!motion.matches || event.pointerType === 'touch') return;
            const rect = element.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - .5;
            const y = (event.clientY - rect.top) / rect.height - .5;
            if (photo) {
                element.style.transform = `perspective(900px) rotateX(${-y * 7}deg) rotateY(${x * 7}deg)`;
            } else {
                element.style.setProperty('--pull-x', x * 8 + 'px');
                element.style.setProperty('--pull-y', y * 6 + 'px');
            }
        });
        const reset = () => {
            element.style.removeProperty('transform');
            element.style.removeProperty('--pull-x');
            element.style.removeProperty('--pull-y');
        };
        element.addEventListener('pointerleave', reset);
        motion.addEventListener('change', reset);
    });
})();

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

/* Keep every destination usable as a plain link or form without JavaScript. */
(() => {
    const workspace = document.querySelector('.workspace');
    if (!workspace) return;

    const inbox = workspace.querySelector('.ce-inbox');
    const bell = workspace.querySelector('#notification-btn');
    if (inbox && bell) {
        inbox.hidden = false;
        inbox.addEventListener('click', () => {
            window.toggleMenu?.(false);
            bell.click();
        });
    }

    const search = workspace.querySelector('input[type="search"]');
    if (search) {
        document.addEventListener('keydown', event => {
            if (event.key !== '/' || event.altKey || event.ctrlKey || event.metaKey ||
                event.target.closest('input, textarea, select, [contenteditable]') ||
                document.querySelector('.overlay, .menu.open, .notification-panel.open, dialog[open]')) return;
            event.preventDefault();
            search.focus();
        });
    }

    function select(group, button) {
        group.querySelectorAll('button').forEach(item => {
            item.setAttribute('aria-pressed', String(item === button));
        });
    }

    workspace.querySelectorAll('.agenda-filter').forEach(group => {
        group.hidden = false;
        const agenda = group.closest('.agenda');
        const days = [...agenda.querySelectorAll('.agenda-day')];
        group.querySelectorAll('button').forEach(button => {
            button.addEventListener('click', () => {
                select(group, button);
                const date = button.dataset.on;
                for (const day of days) day.hidden = !!date && day.dataset.day !== date;
                agenda.querySelector('.agenda-none').hidden = days.some(day => !day.hidden);
            });
        });
    });

    const layout = workspace.querySelector('.view-options');
    const results = workspace.querySelector('.record-card-grid, .ce-directory');
    if (layout && results?.querySelector('.record-card, .ce-person')) {
        const heading = results.parentElement.querySelector(':scope > .page-card__header');
        if (heading) heading.append(layout);
        else results.before(layout);
        layout.hidden = false;
        const [grid, list] = layout.querySelectorAll('button');
        const setLayout = (compact) => {
            results.classList.toggle('as-list', compact);
            select(layout, compact ? list : grid);
        };
        try {
            setLayout(localStorage.getItem('ce.results') === 'list');
        } catch { /* Local storage is optional. */ }
        for (const button of [grid, list]) {
            button.addEventListener('click', () => {
                setLayout(button === list);
                try {
                    localStorage.setItem('ce.results', button === list ? 'list' : 'grid');
                } catch { /* Use this layout for the current page only. */ }
            });
        }
    }

    const date = workspace.querySelector('main input[name="sheduledate"]');
    if (date) {
        const shortcuts = document.createElement('div');
        shortcuts.className = 'date-choices';
        const refresh = () => {
            for (const item of shortcuts.children) {
                item.setAttribute('aria-pressed', String(date.value === item.dataset.value));
            }
        };
        for (const day of ['today', 'tomorrow']) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.value = workspace.dataset[day];
            button.textContent = day === 'today' ? 'Today' : 'Tomorrow';
            button.addEventListener('click', () => {
                date.value = button.dataset.value;
                refresh();
                date.form.requestSubmit();
            });
            shortcuts.append(button);
        }
        date.form.after(shortcuts);
        date.addEventListener('change', refresh);
        refresh();
    }

    const calendar = workspace.querySelector('.calendar');
    if (calendar) {
        const today = calendar.querySelector('[data-date="' + workspace.dataset.today + '"]');
        if (!today) return;
        today.setAttribute('aria-current', 'date');
        const jump = document.createElement('button');
        jump.type = 'button';
        jump.textContent = 'Today';
        jump.className = 'go-today';
        jump.addEventListener('click', () => {
            today.click();
            today.focus();
        });
        calendar.caption.append(jump);
        const days = [...calendar.querySelectorAll('[data-date]')];
        calendar.addEventListener('keydown', event => {
            const index = days.indexOf(event.target);
            const step = {ArrowUp: -7, ArrowDown: 7, ArrowLeft: -1, ArrowRight: 1}[event.key];
            if (step && index >= 0) {
                event.preventDefault();
                days[index + step]?.focus();
            }
        });
    }
})();

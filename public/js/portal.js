(() => {
    const reveal = document.querySelector('.password button');
    if (reveal) reveal.hidden = false;
    reveal?.addEventListener('click', () => {
        const input = document.getElementById(reveal.getAttribute('aria-controls'));
        input.type = input.type === 'password' ? 'text' : 'password';
        reveal.setAttribute('aria-pressed', String(input.type === 'text'));
    });

    // Give feedback while the form is still on screen. Nothing is copied into browser storage.
    for (const confirm of document.querySelectorAll('input[name="cpassword"]')) {
        const password = confirm.form.querySelector('input[name="password"],input[name="newpassword"]');
        if (!password) continue;
        const compare = () => {
            const mismatch = confirm.value && password.value !== confirm.value;
            confirm.setCustomValidity(mismatch ? 'Enter the same password in both fields.' : '');
        };
        confirm.addEventListener('input', compare);
        password.addEventListener('input', compare);
        confirm.form.addEventListener('reset', () => confirm.setCustomValidity(''));
    }

    // Respect local form handlers and keep the submitter in the POST payload.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }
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

    const rail = workspace.querySelector('.rail-toggle');
    if (rail) {
        rail.hidden = false;
        const setRail = folded => {
            document.body.classList.toggle('folded', folded);
            rail.setAttribute('aria-expanded', String(!folded));
        };
        try { setRail(localStorage.getItem('ce.folded') === '1'); } catch {}
        rail.addEventListener('click', () => {
            const folded = !document.body.classList.contains('folded');
            setRail(folded);
            try { localStorage.setItem('ce.folded', folded ? '1' : '0'); } catch {}
        });
    }

    for (const notice of workspace.querySelectorAll('main > .status-banner--success')) {
        const message = document.createElement('span');
        message.textContent = notice.textContent;
        notice.replaceChildren(message);
        const close = document.createElement('button');
        close.setAttribute('aria-label', 'Dismiss notification');
        close.type = 'button';
        close.textContent = 'Dismiss';
        close.addEventListener('click', () => notice.remove());
        notice.append(close);
    }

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
    if (layout && results?.querySelector('.record-card, .ce-person, .faculty-entry')) {
        const heading = results.parentElement.querySelector(':scope > .page-card__header, :scope > .ce-filters .page-action-row');
        if (heading) heading.append(layout);
        else results.before(layout);
        layout.hidden = false;
        const [grid, list] = layout.querySelectorAll('button');
        const setLayout = (compact) => {
            results.classList.toggle('as-list', compact);
            select(layout, compact ? list : grid);
        };
        let preference;
        try {
            preference = localStorage.getItem('ce.results');
        } catch { /* Storage is optional. */ }
        setLayout(preference ? preference === 'list' : matchMedia('(min-width: 1001px)').matches);
        for (const button of [grid, list]) {
            button.addEventListener('click', () => {
                setLayout(button === list);
                try {
                    localStorage.setItem('ce.results', button === list ? 'list' : 'grid');
                } catch { /* Use this layout for the current page only. */ }
            });
        }
    }

    const weekdays = workspace.querySelector('.faculty-filter');
    if (weekdays) {
        const members = [...results.querySelectorAll('.faculty-entry')].map(card => ({
            card,
            days: card.dataset.days.split(','),
            text: card.querySelector('.faculty-person > div').textContent.toLowerCase(),
        }));
        const count = workspace.querySelector('[data-count]');
        const empty = results.querySelector('.ce-empty');
        let day = '';
        // A search submitted without scripts may contain only a subset of the directory.
        const fullList = !search.defaultValue;
        function filterFaculty() {
            const term = fullList ? search.value.trim().toLowerCase() : '';
            let total = 0;
            for (const member of members) {
                member.card.hidden = (day && !member.days.includes(day)) || !member.text.includes(term);
                if (!member.card.hidden) total++;
            }
            count.textContent = total;
            empty.hidden = total > 0;
        }
        weekdays.hidden = false;
        weekdays.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            select(weekdays, button);
            day = button.dataset.day;
            filterFaculty();
        });
        if (fullList) {
            search.removeAttribute('list');
            search.addEventListener('input', filterFaculty);
            search.form.addEventListener('submit', event => {
                event.preventDefault();
                filterFaculty();
            });
            empty.querySelector('a').addEventListener('click', event => {
                event.preventDefault();
                search.value = '';
                weekdays.querySelector('button').click();
                search.focus();
            });
        }
    }

    // Keep the directory search, day and scroll position while viewing a record.
    // Direct links and browsers without a native dialog use the full Blade page.
    const facultyDialog = workspace.querySelector('.faculty-dialog');
    if (facultyDialog?.showModal) {
        let pending;
        results.addEventListener('click', async event => {
            const link = event.target.closest('a[aria-haspopup="dialog"]');
            if (!link || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            pending?.abort();
            pending = new AbortController();
            const { signal } = pending;
            link.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(link.href, { signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok || response.redirected) throw new Error();
                const html = new DOMParser().parseFromString(await response.text(), 'text/html');
                const sheet = html.querySelector('.faculty-sheet');
                if (!sheet) throw new Error();
                facultyDialog.replaceChildren(sheet);
                facultyDialog.showModal();
            } catch {
                if (!signal.aborted) location.assign(link.href);
            } finally {
                link.removeAttribute('aria-busy');
            }
        });
        facultyDialog.addEventListener('click', event => {
            if (event.target === facultyDialog || event.target.closest('.close, [data-close]')) {
                event.preventDefault();
                facultyDialog.close();
            }
        });
        facultyDialog.addEventListener('close', () => facultyDialog.replaceChildren());
    }

    // Add a second interval only once the current pair has been filled.
    for (const day of workspace.querySelectorAll('.day-card')) {
        const add = day.querySelector('.add-slot');
        const first = day.querySelector('.time-row');
        const refresh = () => {
            add.hidden = [...day.querySelectorAll('input')].some(input => !input.value);
        };
        refresh();
        day.addEventListener('input', refresh);
        add.addEventListener('click', () => {
            const row = first.cloneNode(true);
            const index = day.querySelectorAll('.time-row').length;
            row.dataset.extra = '';
            for (const field of row.querySelectorAll('.time-field')) {
                const input = field.querySelector('input');
                input.id = input.id.replace(/-\d+$/, '-' + index);
                input.defaultValue = input.value = '';
                field.querySelector('label').htmlFor = input.id;
            }
            day.append(row);
            refresh();
            row.querySelector('input').focus();
        });
        add.form.addEventListener('reset', () => {
            day.querySelectorAll('[data-extra]').forEach(row => row.remove());
            queueMicrotask(refresh);
        });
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

    // A Blade dialog closes by navigating to its list. Return to the same link
    // when it still exists, without storing the query string or a record ID.
    if (!workspace.querySelector('.overlay') && document.referrer) {
        const previous = new URL(document.referrer);
        if (previous.origin === location.origin && previous.pathname === location.pathname &&
            previous.searchParams.has('action') && !location.search) {
            const opener = [...workspace.querySelectorAll('main a[href]')].find(link => link.href === previous.href);
            opener?.focus();
        }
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
        // Treat the month as one tab stop. Move within it with the arrow keys.
        function setTabStop(day) {
            days.forEach(cell => cell.tabIndex = cell === day ? 0 : -1);
        }
        setTabStop(today);
        calendar.addEventListener('focusin', event => {
            if (days.includes(event.target)) setTabStop(event.target);
        });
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

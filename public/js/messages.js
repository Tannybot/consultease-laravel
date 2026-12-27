(() => {
    const root = document.querySelector('[data-chat-root]');
    if (!root) return;
    const popup = root.matches('dialog');
    const launcher = document.querySelector('.chat-launch');
    const { base, login, token } = root.dataset;
    let opener, loading, timer, minimized, polling;

    async function request(url, options) {
        const response = await fetch(url, {
            mode: 'same-origin', redirect: 'manual', cache: 'no-store',
            ...options,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, ...options.headers },
        });
        if (response.type === 'opaqueredirect') throw 401;
        if (!response.ok) throw response.status;
        return response;
    }

    function showNotice(text, href, label) {
        const notice = document.createElement('div');
        notice.className = 'chat-welcome';
        notice.setAttribute('role', 'status');
        notice.textContent = text;
        if (href) {
            const link = document.createElement('a');
            link.className = 'ce-button';
            link.href = href;
            link.textContent = label;
            notice.append(link);
        }
        if (popup) {
            const close = document.createElement('button');
            close.textContent = 'Close';
            close.dataset.closeChat = '';
            notice.append(close);
        }
        root.replaceChildren(notice);
    }

    function accessLost(status) {
        if (status === 401 || status === 419) {
            showNotice('Your session has changed.', login, 'Sign in again');
        } else if (status === 403 || status === 404) {
            showNotice('This conversation is unavailable.', base, 'Back to messages');
        } else return false;
        clearTimeout(timer);
        return true;
    }

    function setup() {
        const search = root.querySelector('.chat-search');
        if (search) search.hidden = false;
        const history = root.querySelector('.chat-history');
        if (history) history.scrollTop = history.scrollHeight;
        resizeComposer();
        schedule();
    }

    function schedule() {
        clearTimeout(timer);
        if (document.hidden || (popup && !root.open)) return;
        if (root.querySelector('[data-latest]')) timer = setTimeout(() => refresh(), 5000);
        else if (root.querySelector('.chat-list')) timer = setTimeout(() => refresh(), 10000);
    }

    function status(thread, message) {
        const line = thread.querySelector('[data-chat-status]');
        line.textContent = message;
        line.hidden = !message;
    }

    async function refreshContacts(signal) {
        const list = root.querySelector('.chat-list');
        if (!list?.offsetWidth || list.matches(':focus-within')) return;
        const url = new URL(base);
        url.searchParams.set('after', list.dataset.last);
        const response = await request(url, { signal, headers: { 'X-Chat': 'popup' } });
        if (response.status === 204) return;
        const template = document.createElement('template');
        template.innerHTML = await response.text();
        const updated = template.content.querySelector('.chat-list');
        if (signal.aborted || !updated || list.matches(':focus-within')) return;
        list.replaceWith(updated);
        root.querySelector('.chat-search input').dispatchEvent(new Event('input', { bubbles: true }));
    }

    // Pause reads when leaving the conversation and never append a stale response.
    async function refresh(sent = false) {
        if (document.hidden || (popup && !root.open)) return;
        if (!root.offsetWidth) return schedule();
        polling?.abort();
        polling = new AbortController();
        const { signal } = polling;
        const thread = root.querySelector('[data-latest]');
        try {
            if (!thread) return await refreshContacts(signal);
            const log = thread.querySelector('.chat-log');
            const history = thread.querySelector('.chat-history');
            const url = new URL(base);
            url.searchParams.set('with', thread.dataset.peer);
            url.searchParams.set('after', log.lastElementChild?.dataset.id || '0');
            const response = await request(url, { signal, headers: { 'X-Chat': 'updates' } });
            const result = await response.json();
            if (signal.aborted || !root.contains(thread)) return;
            const form = thread.querySelector('form');
            if (form && !result.enabled) {
                form.hidden = true;
                status(thread, 'Sending messages is currently disabled.');
            } else if (thread.dataset.offline || form?.hidden) {
                delete thread.dataset.offline;
                if (form) form.hidden = false;
                status(thread, '');
            }
            const nearEnd = history.scrollHeight - history.clientHeight - history.scrollTop < 70;
            // Blade escapes names and message text. Never interpolate typed input into HTML.
            if (result.html) log.insertAdjacentHTML('beforeend', result.html);
            if (sent || nearEnd) history.scrollTop = history.scrollHeight;
        } catch (error) {
            if (signal.aborted || accessLost(error) || !thread) return;
            thread.dataset.offline = 'true';
            status(thread, 'Could not refresh. Reconnecting…');
        } finally {
            if (!signal.aborted) schedule();
        }
    }

    function resizeComposer() {
        const input = root.querySelector('textarea');
        if (!input) return;
        input.style.height = 'auto';
        input.style.height = input.scrollHeight + 'px';
        input.form.querySelector('button').disabled = !input.value.trim() || input.readOnly;
    }

    root.addEventListener('input', ({ target }) => {
        if (target.matches('textarea')) resizeComposer();
        if (!target.matches('input[type=search]')) return;
        const term = target.value.trim().toLowerCase();
        for (const item of root.querySelectorAll('.chat-person')) {
            item.hidden = !item.querySelector('.chat-identity').textContent.toLowerCase().includes(term);
        }
        for (const group of root.querySelectorAll('.chat-group')) {
            group.hidden = !group.querySelector('.chat-person:not([hidden])');
        }
        root.querySelector('[data-no-results]').hidden = !root.querySelector('.chat-person') ||
            !!root.querySelector('.chat-person:not([hidden])');
    });

    root.addEventListener('keydown', event => {
        if (event.target.matches('textarea') && event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            event.target.form.requestSubmit();
        }
    });
    root.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('.chat-compose')) return;
        event.preventDefault();
        const thread = form.closest('.chat-thread');
        const input = form.querySelector('textarea');
        if (!input.value.trim() || input.readOnly) return;
        input.readOnly = true;
        resizeComposer();
        status(thread, 'Sending…');
        try {
            const response = await request(form.action, { method: 'POST', body: new FormData(form) });
            if (!(await response.json()).sent) throw new Error();
            if (!root.contains(thread)) return;
            input.value = '';
            status(thread, 'Message sent.');
            setTimeout(() => {
                if (thread.querySelector('[data-chat-status]').textContent === 'Message sent.') status(thread, '');
            }, 2500);
            await refresh(true);
        } catch (error) {
            if (!root.contains(thread) || accessLost(error)) return;
            status(thread, error === 429 ? 'Please wait a minute before sending again.' :
                'Could not confirm delivery. Check the chat before sending again.');
        } finally {
            input.readOnly = false;
            if (root.contains(thread)) {
                resizeComposer();
                if (form.contains(document.activeElement) || document.activeElement === document.body) {
                    input.focus({ preventScroll: true });
                }
            }
        }
    });
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);
        polling?.abort();
        if (!document.hidden) refresh();
    });
    if (!popup) {
        setup();
        return;
    }
    if (!root.showModal || document.querySelector('.overlay')) return;

    const mobile = matchMedia('(max-width: 600px)');
    const icon = launcher.firstElementChild;
    // Mobile keyboards can shrink the visible viewport without changing 100dvh.
    const viewport = window.visualViewport;
    function fitKeyboard() {
        if (!viewport || !root.open || !mobile.matches || viewport.scale !== 1) return;
        root.style.setProperty('--visible-height', viewport.height + 'px');
        root.style.setProperty('--keyboard', Math.max(0, innerHeight - viewport.height - viewport.offsetTop) + 'px');
    }
    viewport?.addEventListener('resize', fitKeyboard);
    viewport?.addEventListener('scroll', fitKeyboard);
    launcher.hidden = false;
    async function open(url, draft = '') {
        clearTimeout(timer);
        polling?.abort();
        loading?.abort();
        loading = new AbortController();
        const { signal } = loading;
        minimized = null;
        launcher.replaceChildren(icon);
        launcher.setAttribute('aria-label', 'Minimize chat');
        launcher.title = 'Minimize chat';
        launcher.setAttribute('aria-expanded', 'true');
        showNotice('Loading messages…');
        if (!root.open) mobile.matches ? root.showModal() : root.show();
        fitKeyboard();
        try {
            const response = await request(url, { signal, headers: { 'X-Chat': 'popup' } });
            const html = await response.text();
            if (signal.aborted) return;
            root.innerHTML = html;
            const input = root.querySelector('textarea, input[type=search]');
            if (input) input.value = draft;
            setup();
            const focus = !mobile.matches && input ? input : root.querySelector('a,button');
            focus?.focus({ preventScroll: true });
        } catch (error) {
            if (!signal.aborted && !accessLost(error)) showNotice('Could not load chat.', url, 'Open full page');
        }
    }

    function close(minimize) {
        loading?.abort();
        polling?.abort();
        clearTimeout(timer);
        const thread = root.querySelector('.chat-thread');
        if (minimize && thread) {
            minimized = {
                url: thread.querySelector('.chat-actions a').href,
                draft: thread.querySelector('textarea:not([readonly])')?.value || '',
            };
            launcher.replaceChildren(thread.querySelector('.chat-bar .chat-avatar'));
            launcher.title = 'Resume chat with ' + thread.querySelector('h2').textContent;
        } else {
            minimized = null;
            launcher.replaceChildren(icon);
            launcher.title = 'Open messages';
        }
        launcher.setAttribute('aria-label', launcher.title);
        launcher.setAttribute('aria-expanded', 'false');
        launcher.hidden = false;
        root.close();
        root.replaceChildren();
        (minimize || !opener?.offsetWidth || opener.closest('.menu') ? launcher : opener).focus();
    }

    launcher.addEventListener('click', () => {
        if (root.open) return close(true);
        opener = launcher;
        open(minimized?.url || base, minimized?.draft);
    });
    document.addEventListener('click', event => {
        const link = event.target.closest('[data-start-chat], #chat-window .chat-person, #chat-window .chat-back');
        if (!link || event.button || event.ctrlKey || event.shiftKey || event.metaKey || event.altKey) return;
        event.preventDefault();
        if (!root.contains(link)) {
            opener = link;
            window.toggleMenu?.(false);
        }
        open(link.href);
    });
    root.addEventListener('click', event => {
        if (event.target.closest('[data-close-chat]')) close(false);
        if (event.target.closest('[data-minimize]')) close(true);
    });
    root.addEventListener('cancel', event => {
        event.preventDefault();
        close(true);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && root.open && !root.matches(':modal') && root.offsetWidth) close(true);
    });
    mobile.addEventListener('change', () => {
        if (!root.open) return;
        root.close();
        mobile.matches ? root.showModal() : root.show();
        fitKeyboard();
    });
})();

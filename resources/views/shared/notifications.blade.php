@if(config('app.notifications_bundle') && is_file(public_path('build/notifications.js')))
    <dialog id="notificationPanel" class="notification-panel" aria-labelledby="notificationPanelTitle"
            data-list="{{ route('notifications.fetch') }}" data-read="{{ route('notifications.read') }}"
            data-login="{{ route('login') }}" data-csrf="{{ csrf_token() }}">
        <div class="notification-header">
            <h3 id="notificationPanelTitle"><x-icon name="bell" /> Notifications</h3>
            <form method="dialog">
                <button class="close-panel" id="closeNotificationPanel" aria-label="Close notifications" autofocus><x-icon name="close" /></button>
            </form>
        </div>
        <div id="notificationContent"></div>
    </dialog>
    <script type="module" src="{{ asset('build/notifications.js') }}?v={{ filemtime(public_path('build/notifications.js')) }}"></script>
@else
{{-- Keep the original Blade drawer available for deployments without the Vite asset. --}}
<div class="notification-backdrop" id="notificationBackdrop" aria-hidden="true"></div>

<div class="notification-panel" id="notificationPanel" role="dialog" aria-modal="true" inert aria-hidden="true" aria-labelledby="notificationPanelTitle">
    <div class="notification-header">
        <h3 id="notificationPanelTitle"><x-icon name="bell" /> Notifications</h3>
        <button type="button" class="close-panel" id="closeNotificationPanel" aria-label="Close notifications"><x-icon name="close" /></button>
    </div>
    <div class="notification-list" id="notificationList" aria-live="polite">
        <div class="notification-state">
            <p>Notifications will appear here.</p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const notifBtn = document.getElementById('notification-btn');
        const notifPanel = document.getElementById('notificationPanel');
        const notifBackdrop = document.getElementById('notificationBackdrop');
        const closeBtn = document.getElementById('closeNotificationPanel');
        const notifList = document.getElementById('notificationList');

        let controller;
        notifBtn.setAttribute('aria-controls', notifPanel.id);
        notifBtn.setAttribute('aria-expanded', 'false');

        function setPanelState(open) {
            if (notifPanel.classList.contains('open') === open) return;
            controller?.abort();
            notifPanel.inert = !open;
            notifPanel.classList.toggle('open', open);
            window.toggleMenu?.(false);
            document.querySelector('.ce-stage').inert = open;
            if (!open) notifBtn.focus({ preventScroll: true });
            notifPanel.setAttribute('aria-hidden', String(!open));
            notifBackdrop.classList.toggle('open', open);
            notifBtn.setAttribute('aria-expanded', String(open));
            document.body.classList.toggle('notification-open', open);
            if (open) {
                closeBtn.focus({ preventScroll: true });
                controller = new AbortController();
                refresh(controller.signal);
            }
        }

        function element(tag, className, text) {
            const node = document.createElement(tag);
            node.className = className;
            node.textContent = text;
            return node;
        }

        function notification(item) {
            const button = element('button', 'notification-item', '');
            button.type = 'button';
            button.classList.toggle('unread', !item.is_read);
            button.setAttribute('aria-expanded', 'false');
            if (!item.is_read) button.append(element('span', 'notice-label', 'New'));
            const date = item.created_at ? new Date(item.created_at) : null;
            const time = date && !Number.isNaN(date.getTime()) ? date.toLocaleString() : 'Unknown time';
            button.append(
                element('span', 'summary', item.title || 'Notification'),
                element('span', 'time', time),
                element('span', 'details', item.message || 'No additional details provided.')
            );
            button.addEventListener('click', () => {
                button.setAttribute('aria-expanded', String(button.classList.toggle('expanded')));
            });
            return button;
        }

        function expired(response, signal) {
            if (signal.aborted) return true;
            if (response.type !== 'opaqueredirect' && ![401, 419].includes(response.status)) return false;
            const error = element('div', 'notification-state notification-state--error', '');
            error.setAttribute('role', 'alert');
            const login = element('a', 'btn btn-primary-soft', 'Sign in again');
            login.href = @json(route('login'));
            error.append(element('p', '', 'Your session has expired.'), login);
            notifList.replaceChildren(error);
            return true;
        }

        async function refresh(signal) {
            const options = { signal, mode: 'same-origin', redirect: 'manual', cache: 'no-store' };
            const loading = element('div', 'notification-state', 'Loading notifications...');
            loading.setAttribute('role', 'status');
            notifList.replaceChildren(loading);
            let reading = false;
            try {
                const response = await fetch('{{ route("notifications.fetch") }}', {
                    ...options, headers: { Accept: 'application/json' }
                });
                if (expired(response, signal)) return;
                if (!response.ok) throw new Error();
                const { notifications } = await response.json();
                if (signal.aborted) return;
                if (!Array.isArray(notifications) || !notifications.every(item =>
                    Number.isSafeInteger(item.id) && item.id > 0 && typeof item.is_read === 'boolean' &&
                    typeof item.title === 'string' && typeof item.message === 'string'
                )) throw new Error();
                if (!notifications.length) {
                    notifList.replaceChildren(element('div', 'notification-state', 'No new notifications.'));
                    return;
                }
                const fragment = document.createDocumentFragment();
                for (const item of notifications) fragment.appendChild(notification(item));
                notifList.replaceChildren(fragment);
                if (!notifications.some(item => !item.is_read)) return;
                reading = true;
                const receipt = await fetch('{{ route("notifications.read") }}', {
                    ...options,
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ through_id: notifications.reduce((id, item) => Math.max(id, item.id), 0) })
                });
                if (expired(receipt, signal)) return;
                if (!receipt.ok || (await receipt.json()).success !== true) throw new Error();
            } catch {
                if (signal.aborted) return;
                const error = element('div', 'notification-state notification-state--error',
                    reading ? 'Could not mark notifications as read.' : 'Could not load notifications.');
                error.setAttribute('role', 'alert');
                const retry = element('button', 'btn btn-primary-soft', 'Try again');
                retry.addEventListener('click', () => refresh(signal));
                error.appendChild(retry);
                if (!reading) notifList.replaceChildren();
                notifList.prepend(error);
            }
        }

        window.setNotificationPanelState = setPanelState;
        notifBtn.addEventListener('click', () => setPanelState(!notifPanel.classList.contains('open')));
        closeBtn.addEventListener('click', () => setPanelState(false));
        notifBackdrop.addEventListener('click', () => setPanelState(false));
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') setPanelState(false);
        });
    });
</script>
@endif

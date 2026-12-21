<button
    type="button"
    class="hamburger-btn"
    id="menuToggleButton"
    aria-label="Toggle navigation menu"
    aria-controls="sidebar"
    aria-expanded="false"
    onclick="toggleMenu()"
>
    <x-icon name="menu" />
</button>

<script>
    (function () {
        const mobileQuery = window.matchMedia('(max-width: 768px)');

        window.toggleMenu = function (forceState) {
            const menu = document.querySelector('.menu');
            const overlay = document.getElementById('menuOverlay');
            const toggleButton = document.getElementById('menuToggleButton');

            if (!menu || !overlay || !toggleButton) {
                return;
            }

            const nextState = typeof forceState === 'boolean'
                ? forceState
                : !menu.classList.contains('open');

            if (nextState && typeof window.setNotificationPanelState === 'function') {
                window.setNotificationPanelState(false);
            }

            const wasOpen = menu.classList.contains('open');
            const blocked = !!document.querySelector('.overlay, .notification-panel.open');
            menu.inert = blocked || (mobileQuery.matches && !nextState);
            document.querySelector('.ce-skip').inert = blocked || nextState;
            document.querySelector('.ce-frame').inert = nextState;
            menu.classList.toggle('open', nextState);
            overlay.classList.toggle('open', nextState);
            document.body.classList.toggle('menu-open', nextState);
            toggleButton.setAttribute('aria-expanded', nextState ? 'true' : 'false');
            if (nextState) {
                menu.querySelector('nav a')?.focus({ preventScroll: true });
            } else if (wasOpen && mobileQuery.matches) {
                toggleButton.focus({ preventScroll: true });
            }
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                window.toggleMenu(false);
            }
        });

        function syncMenuToViewport() {
            window.toggleMenu(false);
        }

        syncMenuToViewport();
        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', syncMenuToViewport);
        } else if (typeof mobileQuery.addListener === 'function') {
            mobileQuery.addListener(syncMenuToViewport);
        }
    })();
</script>

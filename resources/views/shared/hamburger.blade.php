<button
    type="button"
    class="hamburger-btn"
    id="menuToggleButton"
    aria-label="Toggle navigation menu"
    aria-controls="sidebar"
    aria-expanded="false"
    onclick="toggleMenu()"
>
    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="3" y1="12" x2="21" y2="12"></line>
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <line x1="3" y1="18" x2="21" y2="18"></line>
    </svg>
</button>

<div class="menu-overlay" id="menuOverlay" onclick="toggleMenu(false)"></div>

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
            menu.inert = mobileQuery.matches && !nextState;
            const frame = document.querySelector('.ce-frame');
            if (frame) frame.inert = nextState;
            document.querySelectorAll('.ce-phone > a').forEach(link => link.inert = nextState);
            toggleButton.inert = nextState;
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

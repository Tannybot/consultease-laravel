// Apply the preference before the first paint, including on plain error pages.
(() => {
    const key = 'ce.theme';
    const system = matchMedia('(prefers-color-scheme: dark)');
    const root = document.documentElement;
    const color = document.querySelector('meta[name="theme-color"]');
    let choice;
    let toggle;

    function apply() {
        const dark = choice === 'dark' || (choice !== 'light' && system.matches);
        const theme = dark ? 'dark' : 'light';
        const changed = root.dataset.theme !== theme;
        root.dataset.theme = theme;
        color.content = dark ? '#1e1c28' : '#fbf8ed';
        if (toggle) {
            toggle.setAttribute('aria-checked', String(dark));
            toggle.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
            toggle.hidden = false;
        }
        if (!changed) return;
        window.dispatchEvent(new Event('themechange'));
        if (toggle) {
            // Switch text and surfaces together without interrupting motion.
            for (const animation of document.getAnimations()) {
                if (animation.transitionProperty?.endsWith('color')) animation.finish();
            }
        }
    }

    function restore() {
        try {
            choice = localStorage.getItem(key);
        } catch {
            // A blocked storage policy still permits switching on this page.
        }
        apply();
    }

    restore();
    system.addEventListener('change', apply);
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) restore();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) restore();
    });
    document.addEventListener('DOMContentLoaded', () => {
        toggle = document.querySelector('.theme-toggle');
        apply();
        toggle?.addEventListener('click', () => {
            choice = root.dataset.theme === 'dark' ? 'light' : 'dark';
            apply();
            try {
                localStorage.setItem(key, choice);
            } catch {
                // Keep the in-memory preference.
            }
        });
    });
})();

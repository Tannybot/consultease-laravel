(() => {
    const mast = document.querySelector('.mast');
    const nav = mast.querySelector('nav');
    const menu = mast.querySelector('.menu-toggle');
    const valley = document.querySelector('.valley');
    const sound = document.querySelector('.sound');
    const status = document.querySelector('.scene-status');
    const light = document.querySelector('.light-switch');
    const motion = matchMedia('(pointer: fine) and (prefers-reduced-motion: no-preference)');

    function setMenu(visible) {
        mast.classList.toggle('menu-visible', visible);
        if (visible) nav.querySelector('[aria-current]')?.focus();
        menu.setAttribute('aria-expanded', String(visible));
        if (!visible) nav.querySelectorAll('details').forEach(item => item.open = false);
    }
    menu.hidden = false;
    menu.addEventListener('click', () => setMenu(!mast.classList.contains('menu-visible')));
    matchMedia('(max-width: 1023px)').addEventListener('change', () => setMenu(false));
    document.addEventListener('click', event => {
        if (menu.contains(event.target) || event.target.closest('nav summary')) return;
        setMenu(false);
    });
    nav.addEventListener('focusout', event => {
        if (event.relatedTarget && event.relatedTarget !== menu && !nav.contains(event.relatedTarget)) setMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const open = nav.querySelector('details[open]');
        if (open) {
            open.open = false;
            open.querySelector('summary').focus();
        } else if (mast.classList.contains('menu-visible')) {
            setMenu(false);
            menu.focus();
        }
    });
    if (!valley) return;

    const night = valley.querySelector('.night');
    const finder = mast.querySelector('.guide-search');
    const query = finder.querySelector('input');
    const results = finder.querySelector('#guide-results');
    const topics = [...document.querySelectorAll('.tour details, .questions details')].map(item => ({
        href: '#' + item.id,
        text: item.textContent.toLowerCase(),
        label: item.closest('.guide')?.querySelector('.ce-kicker')?.textContent || 'FAQs',
        title: item.querySelector('summary').textContent.trim(),
    }));
    finder.hidden = false;
    function suggest() {
        const phrase = query.value.trim().toLowerCase();
        const matches = topics.filter(item => item.text.includes(phrase));
        results.replaceChildren();
        for (const item of matches.slice(0, 6)) {
            const link = document.createElement('a');
            link.textContent = item.title + ' · ' + item.label;
            link.href = item.href;
            results.append(link);
        }
        if (!matches.length) results.textContent = 'No matching guides. Try “booking” or “hours”.';
        results.hidden = false;
    }
    query.addEventListener('input', suggest);
    query.addEventListener('focus', suggest);
    finder.addEventListener('focusout', event => {
        if (!finder.contains(event.relatedTarget)) results.hidden = true;
    });
    finder.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            query.focus();
            results.hidden = true;
            event.preventDefault();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const next = event.key === 'ArrowDown' ? event.target.nextElementSibling : event.target.previousElementSibling;
            if (results.hidden) suggest();
            if (event.target === query) results.firstElementChild?.focus();
            else (next || query).focus();
        } else if (event.key === 'Enter' && event.target === query && !results.hidden) {
            results.firstElementChild?.click();
        }
    });
    results.addEventListener('click', () => results.hidden = true);

    const deck = document.querySelector('.slides');
    const slides = [...deck.querySelectorAll('[data-slide]')];
    const controls = document.querySelector('.slide-bar');
    const links = [...controls.querySelectorAll('a')];
    const announcement = controls.querySelector('.slide-status');
    let current = 0;
    let audio;

    function showSlide(hash, focusStep = false) {
        const target = hash ? document.getElementById(hash.slice(1)) : null;
        const slide = hash === '#about' ? document.getElementById('student') : target?.closest('[data-slide]');
        current = slide ? slides.indexOf(slide) : 0;
        if (current !== 0 && audio) stopSound();
        slides.forEach((item, i) => {
            item.inert = i !== current;
            item.classList.toggle('before', i < current);
            if (i === current) links[i].setAttribute('aria-current', 'step');
            else links[i].removeAttribute('aria-current');
        });
        const section = current === 0 ? '#main' : slide.id === 'faq' ? '#faq' : '#about';
        nav.querySelector('[aria-current]')?.removeAttribute('aria-current');
        nav.querySelector('a[href="' + section + '"]').setAttribute('aria-current', 'location');
        announcement.textContent = slides[current].dataset.slide + ', ' + (current + 1) + ' of ' + slides.length;
        if (target?.matches('.guide details, .questions details')) {
            target.open = true;
            if (focusStep) target.querySelector('summary').focus({ preventScroll: true });
        }
    }

    function navigate(hash) {
        if (location.hash !== hash) history.pushState(null, '', hash);
        showSlide(hash, true);
        if (deck.getBoundingClientRect().top < 0) window.scrollTo(0, 0);
        const step = slides[current].querySelector('details:focus-within');
        if (step && step.getBoundingClientRect().bottom > innerHeight) {
            step.scrollIntoView({ block: 'nearest' });
        }
    }

    function shift(direction) {
        const next = (current + direction + slides.length) % slides.length;
        navigate(links[next].hash);
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const button = event.target.closest('[data-shift]');
        if (button) return shift(Number(button.dataset.shift));
        const link = event.target.closest('a[href^="#"]');
        if (!link) return;
        if (link.matches('.ce-skip')) {
            event.preventDefault();
            document.getElementById('main').focus();
            return;
        }
        if (link.hash !== '#main' && !deck.contains(document.getElementById(link.hash.slice(1)))) return;
        event.preventDefault();
        navigate(link.hash);
    });
    document.addEventListener('keydown', event => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ||
            event.target.closest('input, textarea, select, [contenteditable], dialog, .mast')) return;
        if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
        event.preventDefault();
        shift(event.key === 'ArrowRight' ? 1 : -1);
        if (event.target.closest('.slide-links, [inert]')) links[current].focus({ preventScroll: true });
    });

    let startTouch;
    deck.addEventListener('touchstart', event => {
        startTouch = event.touches.length === 1 && !event.target.closest('input') ? event.touches[0] : null;
    }, { passive: true });
    deck.addEventListener('touchend', event => {
        if (!startTouch) return;
        const dx = event.changedTouches[0].clientX - startTouch.clientX;
        const dy = event.changedTouches[0].clientY - startTouch.clientY;
        startTouch = null;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) shift(dx < 0 ? 1 : -1);
    }, { passive: true });

    window.addEventListener('hashchange', () => showSlide(location.hash));
    showSlide(location.hash);
    deck.classList.add('ready');
    controls.hidden = false;

    function centerScene() {
        valley.style.removeProperty('--pan-x');
        valley.style.removeProperty('--pan-y');
    }
    valley.addEventListener('pointermove', event => {
        if (!motion.matches || event.pointerType === 'touch') return;
        valley.style.setProperty('--pan-x', (innerWidth / 2 - event.clientX) * .015 + 'px');
        valley.style.setProperty('--pan-y', (innerHeight / 2 - event.clientY) * .012 + 'px');
    });
    motion.addEventListener('change', centerScene);
    valley.addEventListener('pointerleave', centerScene);

    light.hidden = false;
    async function setScene(active) {
        valley.classList.toggle('after-dark', active);
        light.setAttribute('aria-checked', String(active));
        status.textContent = '';
        if (!active || night.naturalWidth || light.hasAttribute('aria-busy')) return;
        light.setAttribute('aria-busy', 'true');
        const loading = setTimeout(() => {
            if (valley.classList.contains('after-dark')) status.textContent = 'Loading night scene…';
        }, 300);
        try {
            night.src = night.dataset.src;
            await night.decode();
            status.textContent = '';
        } catch {
            if (valley.classList.contains('after-dark')) {
                setScene(false);
                status.textContent = 'Night scene unavailable. Try again.';
            }
        } finally {
            clearTimeout(loading);
            light.removeAttribute('aria-busy');
        }
    }
    const matchScene = () => setScene(document.documentElement.dataset.theme === 'dark');
    matchScene();
    window.addEventListener('themechange', matchScene);
    light.addEventListener('click', () => setScene(!valley.classList.contains('after-dark')));

    // Generate a quiet moving breeze locally, only after a deliberate click.
    if (window.AudioContext) sound.hidden = false;
    function setSound(on) {
        sound.setAttribute('aria-pressed', String(on));
        sound.lastElementChild.textContent = on ? 'Sound on' : 'Sound off';
    }
    function stopSound() {
        audio?.close();
        audio = null;
        setSound(false);
    }
    sound.addEventListener('click', async () => {
        if (audio) return stopSound();
        try {
            audio = new AudioContext();
            const air = audio.createBuffer(2, audio.sampleRate * 5, audio.sampleRate);
            for (let channel = 0; channel < 2; channel++) {
                const samples = air.getChannelData(channel);
                for (let i = 0; i < samples.length; i++) samples[i] = Math.random() * 2 - 1;
            }
            const breeze = audio.createBufferSource();
            breeze.buffer = air;
            breeze.loop = true;
            const filter = audio.createBiquadFilter();
            filter.frequency.value = 460;
            const gust = audio.createOscillator();
            gust.frequency.value = .115;
            const depth = audio.createGain();
            depth.gain.value = 195;
            gust.connect(depth).connect(filter.frequency);
            const volume = audio.createGain();
            volume.gain.value = 0;
            volume.gain.linearRampToValueAtTime(.18, audio.currentTime + 1);
            breeze.connect(filter).connect(volume).connect(audio.destination);
            gust.start();
            breeze.start();
            await audio.resume();
            setSound(!!audio);
        } catch {
            stopSound();
            status.textContent = 'Sound unavailable in this browser.';
        }
    });
    window.addEventListener('pagehide', stopSound);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && audio) stopSound();
    });

    if (!window.HTMLDialogElement?.prototype.showModal) return;
    document.querySelectorAll('dialog').forEach(dialog => {
        dialog.querySelector('.dismiss').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const box = dialog.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right ||
                event.clientY < box.top || event.clientY > box.bottom) dialog.close();
        });
    });

    const start = document.querySelector('.get-started');
    const email = start.querySelector('input');
    const register = document.getElementById('register');
    const newEmail = register.querySelector('#newemail');
    const login = document.getElementById('login');
    const username = login.querySelector('#useremail');
    start.hidden = false;
    document.querySelector('.start-link').hidden = true;
    start.addEventListener('submit', event => {
        event.preventDefault();
        newEmail.value = email.value;
        register.showModal();
        register.querySelector('[name="role"]').focus();
    });
    register.addEventListener('close', () => email.value = newEmail.value);
    login.addEventListener('close', () => {
        const password = login.querySelector('#userpassword');
        password.value = '';
        if (password.type === 'text') login.querySelector('.password button').click();
    });
    document.querySelectorAll('[data-login], #register .auth-footer a').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (register.open) {
                username.value = newEmail.value;
                register.close();
            } else if (email.value) {
                username.value = email.value;
            }
            login.showModal();
            (username.value ? login.querySelector('#userpassword') : username).focus();
        });
    });
    if (document.querySelector('.entry-error')) {
        const error = document.querySelector('.entry-error');
        const dialog = error.dataset.form === 'register' ? register : login;
        dialog.querySelector('form').before(error);
        dialog.showModal();
    }

    const gallery = document.querySelector('.gallery');
    const photos = [...document.querySelectorAll('.study')];
    let currentPhoto = 0;
    function showPhoto(index) {
        currentPhoto = (index + photos.length) % photos.length;
        const picture = new Image();
        picture.src = photos[currentPhoto].querySelector('img').src;
        picture.alt = photos[currentPhoto].dataset.description;
        gallery.querySelector('img').replaceWith(picture);
    }
    photos.forEach((photo, index) => {
        photo.disabled = false;
        photo.addEventListener('click', () => {
            showPhoto(index);
            gallery.showModal();
        });
    });
    gallery.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => showPhoto(currentPhoto + Number(button.dataset.step)));
    });
    gallery.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') showPhoto(currentPhoto - 1);
        if (event.key === 'ArrowRight') showPhoto(currentPhoto + 1);
    });
})();

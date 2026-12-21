<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf8ed">
    <script src="{{ asset('js/theme.js') }}"></script>
    <meta name="description" content="Meet Nathaniel Paul C. Creencia, the Computer Science student behind ConsultEase at Surigao del Norte State University.">
    <title>About Us (Developer) · ConsultEase</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/about.css') }}">
    <script defer src="{{ asset('js/portal.js') }}"></script>
    <script defer src="{{ asset('js/landing.js') }}"></script>
</head>
<body class="landing about">
    <a href="#main" class="ce-skip">Skip to content</a>
    @include('shared.public-header', ['about' => true])
    <main id="main">
        <header class="developer">
            <div class="intro">
                <p class="hello"><x-icon name="faculty" /> Meet the developer</p>
                <h1>Nathaniel Paul<br>C. <span>Creencia</span></h1>
                <div class="college">
                    <img src="{{ asset('img/ccis-seal.webp') }}" width="84" height="84" alt="SNSU College of Computing and Information Sciences seal">
                    <div>
                        <strong>College of Computing and Information Sciences</strong>
                        <p>Surigao del Norte State University</p>
                    </div>
                </div>
            </div>
            <div class="developer-art">
                <img src="{{ asset('img/developer.webp') }}" width="960" height="960" fetchpriority="high" alt="Nathaniel Paul C. Creencia">
                <svg class="code-window" aria-hidden="true" viewBox="0 0 114 98" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none">
                    <rect x="7" y="8" width="94" height="72" rx="6" fill="currentColor"/>
                    <rect x="3" y="3" width="94" height="72" rx="6" fill="#fbf8ed"/>
                    <path d="M3 21V9a6 6 0 0 1 6-6h82a6 6 0 0 1 6 6v12Z" fill="#b294de"/>
                    <path d="M13 12h1m8 0h1m8 0h1" stroke-width="4"/>
                    <path d="m34 38-11 10 11 10m29-20 11 10-11 10M54 33 43 63" stroke-width="4"/>
                    <path d="m76 58 34 12-14 5 9 13-9 6-9-14-8 11Z" fill="#ffbe21"/>
                </svg>
                <x-icon name="spark" />
            </div>
        </header>

        <section class="story" aria-labelledby="biography">
            <div>
                <h2 id="biography">Biographical Profile</h2>
                <img src="{{ asset('img/arts/tower.svg') }}" alt="" width="156" height="166">
            </div>
            <div class="story-copy">
                <p><strong>Nathaniel Paul C. Creencia</strong> is a graduating Bachelor of Science in Computer Science student at Surigao del Norte State University. With a passion for technology, innovation, and leadership, he aspires to develop digital solutions that address real-world challenges and create meaningful experiences for individuals and communities.</p>
                <p>As an aspiring software developer and student leader, he believes that technology goes beyond programming and system development—it is a powerful instrument for creating opportunities, improving accessibility, and transforming conventional processes into efficient digital experiences. His interests include software development, artificial intelligence, system innovation, and user-centered design.</p>
                <p>Among his initiatives is <strong>ConsultEase</strong>, a system that reflects his commitment to developing practical and accessible technological solutions.</p>
            </div>
        </section>

        <section class="story" aria-labelledby="project">
            <div>
                <h2 id="project">About ConsultEase</h2>
                <img src="{{ asset('img/arts/booking.svg') }}" alt="" width="156" height="166" loading="lazy">
            </div>
            <div class="story-copy">
                <p><strong>ConsultEase</strong> is envisioned as an innovative digital consultation management system designed to simplify the consultation process by providing a centralized, accessible, and user-friendly platform. It aims to bridge communication gaps, streamline consultation scheduling, and reduce the inefficiencies associated with traditional consultation methods.</p>
                <p>Through ConsultEase, Nathaniel seeks to demonstrate how modern technology can transform everyday processes into more organized, convenient, and efficient digital experiences. The system embodies his vision of creating technology that is not only functional but also responsive to the needs of its users.</p>
                <a class="ce-link" href="{{ url('/') }}#about">How it works <x-icon name="arrow" /></a>
            </div>
        </section>

        <figure class="principle">
            <figcaption>His journey as a Computer Science student reflects a guiding principle</figcaption>
            <blockquote>“Innovation is not merely about creating technology, but about creating solutions that make a difference.”</blockquote>
            <x-icon name="spark" />
        </figure>
    </main>
    <footer class="landing-footer">
        <x-brand />
        <a href="{{ url('/') }}#faq">FAQs</a>
        <a href="#main">Back to top <x-icon name="up" /></a>
    </footer>
</body>
</html>

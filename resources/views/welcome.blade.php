<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf8ed">
    <meta name="description" content="Find faculty, book a consultation and manage your campus appointments with ConsultEase.">
    <title>ConsultEase · Campus consultations made simple</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/access.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <script defer src="{{ asset('js/portal.js') }}"></script>
    <script defer src="{{ asset('js/landing.js') }}"></script>
</head>
<body class="landing home">
    <a href="#main" class="ce-skip">Skip to content</a>
    @include('shared.public-header', ['about' => false])
    <main id="main" tabindex="-1">
        <div class="slides" role="region" aria-label="Explore ConsultEase">
            <section class="valley" data-slide="Welcome" aria-labelledby="headline">
                <div class="scenery" aria-hidden="true">
                    <img class="night" data-src="{{ asset('img/valley-night.webp') }}" alt="">
                </div>
                <div class="intro">
                    <div class="hello"><x-icon name="cap" /> Campus consultations made simple</div>
                    <h1 id="headline">Consult<span>Ease</span></h1>
                    <p>Find your professor, choose a time and book a consultation in one place.</p>
                    <form class="get-started" hidden>
                        <x-icon name="mail" />
                        <input aria-label="Email address" type="email" autocomplete="email" maxlength="255" placeholder="Enter your email" required>
                        <button class="ce-button" type="submit" data-magnet>Get started <x-icon name="arrow" /></button>
                    </form>
                    <a class="ce-button start-link" href="{{ route('signup') }}">Get started <x-icon name="arrow" /></a>
                    @if(session('error') || $errors->any())
                        <p class="auth-error entry-error" role="alert" data-form="{{ $errors->hasAny(['role', 'newemail']) ? 'register' : 'login' }}">{{ session('error') ?: $errors->first() }}</p>
                    @endif
                    <div class="scene-controls">
                        <button type="button" class="sound" aria-label="Ambient sound" aria-pressed="false" hidden>
                            <span class="wave" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
                            <span>Sound off</span>
                        </button>
                        <button type="button" class="light-switch" aria-label="Night scene" role="switch" aria-checked="false" hidden>
                            <x-icon name="sun" /><x-icon name="moon" />
                        </button>
                        <span class="scene-status" role="status"></span>
                    </div>
                </div>
            </section>
            <section class="tour" id="about" aria-labelledby="guide-heading">
                <h2 id="guide-heading">How it works</h2>
                @foreach(__('guides') as $role => $guide)
                    <article class="guide" id="{{ $role }}" data-slide="{{ ucfirst($role) }} guide" aria-labelledby="{{ $role }}-heading">
                        <button class="study" type="button" data-description="{{ $guide['description'] }}" aria-label="Enlarge {{ $role }} study photograph" aria-haspopup="dialog" disabled>
                            <img src="{{ asset('img/study-'.$guide['photo'].'.webp') }}" alt="" loading="lazy" decoding="async" fetchpriority="low">
                            <x-icon name="expand" />
                        </button>
                        <div>
                            <p class="ce-kicker">For {{ $role === 'student' ? 'students' : 'faculty' }}</p>
                            <h3 id="{{ $role }}-heading">{{ $guide['title'] }}</h3>
                            @foreach($guide['steps'] as $title => $text)
                                <details id="{{ $role }}-{{ $loop->iteration }}" name="{{ $role }}" @if($loop->first) open @endif>
                                    <summary><span><x-icon :name="($role === 'student' ? ['faculty', 'calendar', 'check'] : ['clock', 'book', 'calendar'])[$loop->index]" /></span>{{ $title }} <x-icon name="plus" /></summary>
                                    <p>{{ $text }}</p>
                                </details>
                            @endforeach
                            <a href="{{ route('signup.'.$role) }}" class="ce-button" data-magnet>{{ ucfirst($role) }} sign up <x-icon name="arrow" /></a>
                        </div>
                    </article>
                @endforeach
            </section>
            <section id="faq" class="questions" data-slide="FAQs" aria-labelledby="faq-heading">
                <div class="faq-intro">
                    <h2 id="faq-heading">FAQs</h2>
                    <img src="{{ asset('img/arts/orbit.svg') }}" width="210" height="224" loading="lazy" alt="">
                </div>
                <div>
                    @foreach([
                        'Who can create an account?' => 'Students and faculty can register with an email address and a password. If you have an administrator account, use Sign in.',
                        'Does scheduling a session reserve a seat?' => 'Scheduling creates a session. To reserve your seat, find it in Sessions, choose Book Now and check My bookings for confirmation.',
                        'What if a session is full?' => 'Check for another open session or schedule a new one within your professor’s available hours.',
                        'How do I cancel my booking?' => 'Go to My bookings, select the appointment you want to cancel and confirm the cancellation.',
                        'Which time zone does ConsultEase use?' => 'All consultation dates and times use Philippine time (Asia/Manila).',
                    ] as $question => $answer)
                        <details id="faq-{{ $loop->iteration }}" name="faq">
                            <summary>{{ $question }} <x-icon name="plus" /></summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>
        <div class="slide-bar" role="group" aria-label="Slide controls" hidden>
            <button type="button" data-shift="-1" aria-label="Previous slide"><x-icon name="arrow" /></button>
            <div class="slide-links">
                <a href="#main" aria-current="step">Welcome</a>
                <a href="#student">Students</a>
                <a href="#faculty">Faculty</a>
                <a href="#faq">FAQs</a>
            </div>
            <button type="button" data-shift="1" aria-label="Next slide"><x-icon name="arrow" /></button>
            <span class="slide-status" role="status"></span>
        </div>
        @include('shared.posters', ['cards' => [
            ['Find faculty', '#student-1', 'walk'],
            ['Book a session', '#student-2', 'booking'],
            ['Set your hours', '#faculty-1', 'hours'],
        ]])
    </main>
    <footer class="landing-footer">
        <x-brand />
        <a href="{{ route('about') }}">About Us</a>
        <a href="{{ route('login') }}" data-login>Sign in</a>
        <a href="{{ route('signup') }}">Create account <x-icon name="arrow" /></a>
    </footer>
    @foreach(['login' => 'Welcome back', 'register' => 'Create an account'] as $id => $heading)
        <dialog id="{{ $id }}" class="access access-card" aria-labelledby="{{ $id }}-heading">
            <button class="dismiss" type="button" aria-label="Close"><x-icon name="close" /></button>
            <h2 id="{{ $id }}-heading">{{ $heading }}</h2>
            @if($id === 'login')
                <p>Sign in to manage your consultations.</p>
                @include('auth.sign-in')
            @else
                <p>Choose your role to set up your profile.</p>
                @include('auth.choose-role', ['withEmail' => true])
            @endif
        </dialog>
    @endforeach
    <dialog class="gallery" aria-label="Study photographs">
        <img alt="">
        <button class="dismiss" type="button" aria-label="Close"><x-icon name="close" /></button>
        <button type="button" data-step="-1" aria-label="Previous photograph"><x-icon name="arrow" /></button>
        <button type="button" data-step="1" aria-label="Next photograph"><x-icon name="arrow" /></button>
    </dialog>
</body>
</html>

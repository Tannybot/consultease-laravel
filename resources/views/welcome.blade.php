@php
    $guides = [
        'student' => [
            'title' => 'Meet with your professor',
            'photo' => 'notebook',
            'description' => 'An open notebook and coffee in the morning light.',
            'steps' => [
                'Find a faculty member' => 'Search the faculty directory by name or email. Open a profile to see when your professor is available.',
                'Choose a session' => 'Browse open sessions or schedule a new one during faculty hours. Choose Book Now to reserve your seat.',
                'Check your bookings' => 'Open My bookings to review your consultation topic, date and time, or to cancel a booking.',
            ],
        ],
        'faculty' => [
            'title' => 'Make time for students',
            'photo' => 'books',
            'description' => 'Reading glasses on a stack of books overlooking the valley.',
            'steps' => [
                'Set your hours' => 'In Settings, open Availability and add the times you can meet each day. You can set multiple intervals on the same day.',
                'Review your sessions' => 'Open Sessions to check consultation topics, times and the list of students who booked each session.',
                'Track appointments' => 'Select a date in Appointments to see your bookings. Mark finished appointments as done and review past bookings in Settings.',
            ],
        ],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf8ed">
    <meta name="description" content="Find faculty, book a consultation and manage your campus appointments with ConsultEase.">
    <title>ConsultEase · Campus consultations</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/access.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <script defer src="{{ asset('js/portal.js') }}"></script>
    <script defer src="{{ asset('js/landing.js') }}"></script>
</head>
<body class="landing">
    <a href="#main" class="ce-skip">Skip to content</a>
    <header class="mast">
        <div class="mast-panel">
            <x-brand />
            <button class="menu-toggle" type="button" aria-label="Navigation menu" aria-expanded="false" aria-controls="navigation" hidden>
                <x-icon name="menu" /><x-icon name="close" />
            </button>
            <nav id="navigation" aria-label="Main">
                <a href="#main" aria-current="page"><x-icon name="dashboard" /> Home</a>
                <a href="#about"><x-icon name="book" /> How it works</a>
                @foreach($guides as $role => $guide)
                    <details name="navigation">
                        <summary><x-icon :name="$role === 'student' ? 'cap' : 'faculty'" /> For {{ $role === 'student' ? 'students' : 'faculty' }} <x-icon name="right" /></summary>
                        <div class="nav-list">
                            @foreach($guide['steps'] as $title => $text)
                                <a href="#{{ $role }}-{{ $loop->iteration }}">{{ $title }}</a>
                            @endforeach
                            <a href="{{ route('signup.'.$role) }}">{{ ucfirst($role) }} sign up <x-icon name="diagonal" /></a>
                        </div>
                    </details>
                @endforeach
                <a href="#faq"><x-icon name="chat" /> FAQs</a>
                <a class="mobile-create" href="{{ route('signup') }}"><x-icon name="plus" /> Create account</a>
            </nav>
            @include('shared.promo', ['title' => 'Ready to meet?', 'label' => 'Join ConsultEase', 'href' => route('signup')])
        </div>
        <div class="guide-search" role="search" hidden>
            <x-icon name="search" />
            <input aria-label="Find a guide" type="search" placeholder="Search guides and FAQs" autocomplete="off" aria-controls="guide-results">
            <div id="guide-results" hidden></div>
        </div>
        <div class="account-links">
            <a href="{{ route('login') }}" data-login>Sign in</a>
            <a href="{{ route('signup') }}" class="ce-button" data-magnet>Create account</a>
        </div>
    </header>
    <main id="main">
        <section class="valley" aria-labelledby="headline">
            <div class="scenery" aria-hidden="true">
                <img class="night" data-src="{{ asset('img/valley-night.webp') }}" alt="">
            </div>
            <div class="intro">
                <div class="hello"><x-icon name="cap" /> Welcome to ConsultEase</div>
                <h1 id="headline">Consultations <br>made <span>simple.</span></h1>
                <p>Find your professor, choose a time and book a campus consultation.</p>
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
            @include('shared.posters', ['cards' => [
                ['Find faculty', '#student-1', 'walk'],
                ['Book a session', '#student-2', 'booking'],
                ['Set your hours', '#faculty-1', 'hours'],
            ]])
        </section>
        <section class="tour" id="about" aria-labelledby="guide-heading">
            <h2 id="guide-heading">How it works</h2>
            @foreach($guides as $role => $guide)
                <article class="guide" id="{{ $role }}">
                    <button class="study" type="button" data-description="{{ $guide['description'] }}" aria-label="Enlarge {{ $role }} study photograph" aria-haspopup="dialog" disabled>
                        <img src="{{ asset('img/study-'.$guide['photo'].'.webp') }}" alt="" loading="lazy" decoding="async" fetchpriority="low">
                        <x-icon name="expand" />
                    </button>
                    <div>
                        <p class="ce-kicker">For {{ $role === 'student' ? 'students' : 'faculty' }}</p>
                        <h3>{{ $guide['title'] }}</h3>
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
        <section id="faq" class="questions" aria-labelledby="faq-heading">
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
                    <details id="faq-{{ $loop->iteration }}">
                        <summary>{{ $question }} <x-icon name="plus" /></summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>
    <footer class="landing-footer">
        <x-brand />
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

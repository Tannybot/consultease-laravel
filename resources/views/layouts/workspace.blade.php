@php
    $roleLabel = $role === 'admin' ? 'Administrator' : ucfirst($role);
    $displayName = match ($role) {
        'admin' => 'Admin',
        'faculty' => $faculty->facname,
        'student' => $student->sname,
    };
    $picture = match ($role) {
        'admin' => null,
        'faculty' => $faculty->profile_pic ?? null,
        'student' => $student->profile_pic ?? null,
    };
    $links = [
        'dashboard' => ['dashboard', 'Dashboard'],
        'schedule' => ['calendar', 'Sessions'],
        'appointment' => ['check', $role === 'student' ? 'My bookings' : 'Appointments'],
    ];
    if ($role !== 'faculty') $links['faculty'] = ['book', 'Faculty'];
    if ($role !== 'student') $links['student'] = ['users', 'Students'];
    $links['settings'] = ['settings', $role === 'admin' ? 'Profile' : 'Settings'];
    $title = $links[$page][1];
    $searchLabel = match ($role) {
        'admin' => 'Search faculty by name or email',
        'student' => 'Search faculty, sessions, or dates',
        'faculty' => 'Search sessions by title',
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#003e32">
    <title>{{ $title }} · ConsultEase</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace.css') }}">
    <script defer src="{{ asset('js/portal.js') }}"></script>
</head>
<body class="workspace">
    <a class="ce-skip" href="#main">Skip to content</a>
    <aside class="menu" id="sidebar">
        <div class="ce-side-top">
            <x-brand :href="route($role.'.dashboard')" />
            <button class="ce-icon-btn" type="button" aria-label="Close navigation" onclick="toggleMenu(false)"><x-icon name="close" /></button>
        </div>
        <nav aria-label="{{ $roleLabel }} navigation">
            <p class="ce-kicker">Workspace</p>
            @foreach($links as $key => [$icon, $label])
                @if($loop->index === 3)
                    <p class="ce-kicker">{{ $role === 'admin' ? 'Administration' : 'Directory' }}</p>
                @elseif($key === 'settings')
                    <p class="ce-kicker">Account</p>
                @endif
                <a href="{{ route($role.'.'.$key) }}" @if($key === $page) aria-current="page" @endif>
                    <x-icon :name="$icon" />{{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="ce-account">
            <a href="{{ route($role.'.settings') }}">
                @include('shared.avatar')
                <span><strong>{{ $displayName }}</strong><small>{{ $roleLabel }}</small></span>
                <x-icon name="right" />
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"><x-icon name="logout" /> Log out</button>
            </form>
        </div>
    </aside>
    <div class="ce-stage">
        <div class="ce-phone">
            @include('shared.hamburger')
            <x-brand :href="route($role.'.dashboard')" />
            <a href="{{ route($role.'.settings') }}" aria-label="My account">@include('shared.avatar')</a>
        </div>
        <div class="ce-frame">
            <header class="ce-top">
                <div class="ce-heading">
                    <p class="ce-kicker">{{ $roleLabel }} workspace</p>
                    <h1>{{ $title }}</h1>
                </div>
                @if($page === 'dashboard')
                    <form role="search" class="ce-search" method="post" action="{{ route($role.($role === 'admin' ? '.faculty.search' : '.schedule.filter')) }}">
                        @csrf
                        <button type="submit" aria-label="Search"><x-icon name="search" /></button>
                        <input type="search" name="search" placeholder="{{ $searchLabel }}" aria-label="{{ $searchLabel }}" maxlength="255" required>
                    </form>
                @endif
                <div class="ce-tools">
                    <button type="button" id="notification-btn" aria-label="Notifications" aria-haspopup="dialog" class="ce-icon-btn"><x-icon name="bell" /></button>
                    <time datetime="{{ date('Y-m-d') }}"><x-icon name="calendar" /> {{ date('l, F j') }}</time>
                    <a href="{{ route($role.'.settings') }}" aria-label="My account">@include('shared.avatar')</a>
                </div>
            </header>
            <main id="main">
                @yield('content')
            </main>
            <footer class="ce-foot">
                <span><x-icon name="cap" /> ConsultEase</span>
                <span>Campus consultations</span>
            </footer>
        </div>
    </div>
    @yield('dialogs')
    @include('shared.notifications')
    <script>
        const overlay = document.querySelector('.overlay');
        if (overlay) {
            const heading = overlay.querySelector('h2, h3, .avail-title, .history-title, .profile-id-card__title');
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', heading?.textContent.trim() || document.title);
            for (const element of document.querySelectorAll('.ce-skip, .menu, .ce-stage')) {
                element.inert = true;
            }
            const close = overlay.querySelector('a.close');
            close?.focus({ preventScroll: true });
            overlay.addEventListener('keydown', event => {
                if (event.key === 'Escape' && close) {
                    event.stopPropagation();
                    close.click();
                }
            });
        }
    </script>
</body>
</html>

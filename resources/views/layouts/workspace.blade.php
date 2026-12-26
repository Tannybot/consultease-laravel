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
    if ($role !== 'faculty') $links['faculty'] = ['faculty', 'Faculty'];
    if ($role !== 'student') $links['student'] = ['users', 'Students'];
    if ($role !== 'admin') $links['consultations'] = ['clock', 'Consultations'];
    if ($role === 'faculty') $links['availability'] = ['calendar', 'Availability'];
    if (config('college.support')) $links['concerns'] = ['shield', $role === 'student' ? 'My concerns' : 'Concerns'];
    if ($role !== 'admin' && config('college.support')) $links['messages'] = ['messages', 'Messages'];
    if ($role !== 'student') $links['academics'] = ['book', $role === 'admin' ? 'Academics' : 'My subjects'];
    if ($role === 'admin') {
        $links['accounts'] = ['users', 'Accounts'];
        $links['audit'] = ['clock', 'Audit log'];
    }
    if ($role !== 'student') $links['reports'] = ['grid', 'Reports'];
    $links['announcements'] = ['bell', 'Announcements'];
    $links['settings'] = $role === 'admin' ? ['shield', 'System settings'] : ['settings', 'Settings'];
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
    <meta name="theme-color" content="#fbf8ed">
    <script src="{{ asset('js/theme.js') }}"></script>
    <title>{{ $title }} · ConsultEase</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace.css') }}">
    <link rel="stylesheet" href="{{ asset('css/college.css') }}">
    <script defer src="{{ asset('js/portal.js') }}"></script>
    @if(isset($links['messages']))
        <link rel="stylesheet" href="{{ asset('css/messages.css') }}">
        <script defer src="{{ asset('js/messages.js') }}"></script>
    @endif
</head>
<body class="workspace page-{{ $page }}" data-today="{{ date('Y-m-d') }}" data-tomorrow="{{ date('Y-m-d', strtotime('+1 day')) }}">
    <a class="ce-skip" href="#main">Skip to content</a>
    <aside class="menu" id="sidebar">
        <div class="ce-side-top">
            <x-brand :href="route($role.'.dashboard')" />
            <button class="ce-icon-btn" type="button" aria-label="Close navigation" onclick="toggleMenu(false)"><x-icon name="close" /></button>
        </div>
        <nav aria-label="{{ $roleLabel }} navigation">
            @foreach($links as $key => [$icon, $label])
                @if($key === 'settings')
                    <button type="button" class="ce-inbox" hidden><x-icon name="bell" />Notifications</button>
                @endif
                <a href="{{ route($role.'.'.$key) }}" @if($key === $page) aria-current="page" @endif
                   @if($key === 'messages' && $page !== 'messages') data-start-chat @endif>
                    <x-icon :name="$icon" />{{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="ce-account">
            @php
                $promo = match ($role) {
                    'student' => ['Need guidance?', 'Find faculty', route('student.faculty')],
                    'faculty' => ['Your office hours', 'Set availability', route('faculty.settings', ['action' => 'availability'])],
                    'admin' => ['New faculty member?', 'Add faculty', route('admin.faculty', ['action' => 'add', 'id' => 'none'])],
                };
            @endphp
            @include('shared.promo', ['title' => $promo[0], 'label' => $promo[1], 'href' => $promo[2]])
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"><x-icon name="logout" /> Log out</button>
            </form>
        </div>
    </aside>
    <div class="menu-overlay" id="menuOverlay" onclick="toggleMenu(false)"></div>
    <div class="ce-stage">
        <div class="ce-frame">
            <header class="ce-top">
                <button type="button" class="ce-icon-btn rail-toggle" aria-expanded="true" aria-label="Toggle sidebar" aria-controls="sidebar" hidden><x-icon name="menu" /></button>
                <div class="ce-phone">
                    @include('shared.hamburger')
                    <x-brand :href="route($role.'.dashboard')" />
                </div>
                <div class="ce-heading">
                    <p class="ce-kicker">{{ $roleLabel }} workspace</p>
                    <h1>{{ $title }}</h1>
                </div>
                @if($page === 'dashboard')
                    <form role="search" class="ce-search" method="post" action="{{ route($role.($role === 'admin' ? '.faculty.search' : '.schedule.filter')) }}">
                        @csrf
                        <button type="submit" aria-label="Search"><x-icon name="search" /></button>
                        <input type="search" name="search" placeholder="{{ $searchLabel }}" aria-label="{{ $searchLabel }}" maxlength="255" required>
                        <kbd title="Press slash to search">/</kbd>
                    </form>
                @endif
                <div class="ce-tools">
                    <x-theme-toggle />
                    <button type="button" id="notification-btn" aria-label="Notifications" aria-haspopup="dialog" class="ce-icon-btn"><x-icon name="bell" /></button>
                    <time datetime="{{ date('Y-m-d') }}"><x-icon name="clock" /> {{ date('D, M j') }}</time>
                    <a href="{{ route($role.'.settings') }}" aria-label="My account" title="{{ $displayName }}">@include('shared.avatar')</a>
                </div>
            </header>
            <main id="main">
                @if(in_array($page, ['faculty', 'student', 'schedule', 'appointment']))
                    <div class="view-options" role="group" aria-label="Results layout" hidden>
                        <button type="button" aria-label="Grid view" aria-pressed="true"><x-icon name="grid" /> Grid</button>
                        <button type="button" aria-label="List view" aria-pressed="false"><x-icon name="list" /> List</button>
                    </div>
                @endif
                @if(!in_array($page, ['faculty','student','schedule','appointment','settings']) && $errors->any())
                    <div class="status-banner status-banner--error" role="alert">{{ $errors->first() }}</div>
                @endif
                @if(!in_array($page, ['schedule','settings']) && !request()->routeIs('student.appointment*') && session('success'))
                    <div class="status-banner status-banner--success" role="status">{{ session('success') }}</div>
                @endif
                @yield('content')
            </main>
            <footer class="ce-foot">
                <span><x-icon name="cap" /> ConsultEase</span>
                <a class="ce-link" href="{{ route('about') }}">About Us <x-icon name="diagonal" /></a>
            </footer>
        </div>
    </div>
    @yield('dialogs')
    @if(isset($links['messages']) && $page !== 'messages')
        <button type="button" class="chat-launch" aria-label="Open messages" aria-haspopup="dialog"
                aria-controls="chat-window" aria-expanded="false" title="Messages" hidden>
            <x-icon name="messages" />
        </button>
        <dialog id="chat-window" class="chat-window" aria-label="Messages" data-chat-root
                data-base="{{ route($role.'.messages') }}" data-login="{{ route('login') }}" data-token="{{ csrf_token() }}"></dialog>
    @endif
    @include('shared.notifications')
    <script>
        const overlay = document.querySelector('.overlay');
        if (overlay) {
            const heading = overlay.querySelector('h2, h3, .avail-title, .history-title');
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

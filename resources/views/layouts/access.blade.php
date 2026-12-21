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
    <link rel="stylesheet" href="{{ asset('css/access.css') }}">
    <script defer src="{{ asset('js/portal.js') }}"></script>
</head>
<body class="access {{ ($wide ?? false) ? 'wide' : '' }}">
    <main class="access-shell">
        <section class="campus">
            <x-brand />
            <div class="pitch">
                <h2>Every question<br>deserves time.</h2>
                <a href="{{ url('/') }}#about" class="ce-link">How it works <x-icon name="arrow" /></a>
            </div>
        </section>
        <div class="access-form">
            <section class="access-card">
                <div class="theme-row">
                    <span class="access-tag"><x-icon :name="$icon ?? 'cap'" /> {{ $tag }}</span>
                    <x-theme-toggle />
                </div>
                <h1>{{ $title }}</h1>
                <p>{{ $intro }}</p>
                @if(session('error'))
                    <div class="auth-error" role="alert">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-error" role="alert">
                        @foreach($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif
                @yield('content')
            </section>
        </div>
        <nav class="access-guides" aria-label="Consultation guides">
            @include('shared.posters', ['cards' => [
                ['Find faculty', url('/').'#student-1', 'directory'],
                ['Book a session', url('/').'#student-2', 'booking'],
                ['Set your hours', url('/').'#faculty-1', 'tower'],
            ]])
        </nav>
    </main>
</body>
</html>

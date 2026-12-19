<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#003e32">
    <title>{{ $title }} · ConsultEase</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/access.css') }}">
</head>
<body class="access {{ ($wide ?? false) ? 'wide' : '' }}">
    <main class="access-shell">
        <section class="campus">
            <x-brand />
            <div class="pitch">
                <p class="ce-kicker">Campus consultations</p>
                <h2>Every question<br>deserves <em>time.</em></h2>
                <p>Find your professor, book a consultation, and keep track of your appointments in one place.</p>
                @hasSection('more')
                    <a href="#about" class="ce-link">How it works <x-icon name="arrow" /></a>
                @endif
            </div>
        </section>
        <div class="access-form">
            <section class="access-card">
                <span class="access-tag"><x-icon :name="$icon ?? 'cap'" /> {{ $tag }}</span>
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
    </main>
    @yield('more')
</body>
</html>

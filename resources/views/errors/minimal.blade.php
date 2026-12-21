<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf8ed">
    <script src="{{ asset('js/theme.js') }}"></script>
    <title>@yield('title') · ConsultEase</title>
    <link rel="icon" href="{{ asset('img/mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/access.css') }}">
</head>
<body class="access">
    <main class="error-sheet">
        <div class="theme-row">
            <x-brand />
            <x-theme-toggle />
        </div>
        <section>
            <div>
                <span class="access-tag"><x-icon name="alert" /> @yield('code')</span>
                <h1>@yield('message')</h1>
                @switch($exception->getStatusCode())
                    @case(404)
                        <p>Check the address or return to the home page.</p>
                        @break
                    @case(419)
                        <p>Open the form again before resubmitting your changes.</p>
                        @break
                    @case(429)
                    @case(500)
                    @case(503)
                        <p>Please try again later.</p>
                        @break
                @endswitch
                <a class="ce-button" href="{{ url('/') }}">Return home <x-icon name="arrow" /></a>
                @if(in_array($exception->getStatusCode(), [401, 403, 419]))
                    <a class="ce-link" href="{{ url('/login') }}">Sign in</a>
                @endif
            </div>
            <img src="{{ asset('img/arts/orbit.svg') }}" width="210" height="224" alt="">
        </section>
    </main>
</body>
</html>

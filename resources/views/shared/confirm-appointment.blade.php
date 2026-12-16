<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $label }} | ConsultEase</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="auth-shell">
        <div class="auth-card auth-card__body">
            <h1 class="auth-header__title">{{ $label }}</h1>
            <p>{{ $session->title }}</p>
            <p>{{ $session->scheduledate }} at {{ substr($session->scheduletime, 0, 5) }}</p>
            <form class="dialog-actions" action="{{ $action }}" method="POST">
                @csrf
                <button class="btn btn-primary" type="submit">{{ $label }}</button>
                <a class="btn btn-primary-soft non-style-link" href="{{ $back }}">Cancel</a>
            </form>
        </div>
    </main>
</body>
</html>

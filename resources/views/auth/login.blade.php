@extends('layouts.access', [
    'title' => 'Welcome back',
    'intro' => 'Sign in to manage your consultations.',
    'tag' => 'Academic portal',
])

@section('content')
    <form action="{{ route('login') }}" method="POST" class="auth-form">
        @csrf
        <div>
            <label for="useremail"><x-icon name="mail" /> Email address</label>
            <input id="useremail" type="email" name="useremail" class="input-text" placeholder="you@university.edu" value="{{ old('useremail') }}" autocomplete="username" required>
        </div>
        <div>
            <label for="userpassword"><x-icon name="lock" /> Password</label>
            <div class="password">
                <input id="userpassword" type="password" name="userpassword" class="input-text" placeholder="Enter your password" autocomplete="current-password" required>
                <button type="button" aria-label="Show password" aria-pressed="false" aria-controls="userpassword"><x-icon name="eye" /></button>
            </div>
        </div>
        <button class="ce-button" type="submit">Sign in <x-icon name="arrow" /></button>
    </form>
    <p class="auth-footer">New to ConsultEase? <a class="ce-link" href="{{ route('signup') }}">Create an account <x-icon name="arrow" /></a></p>
    <script>
        document.querySelector('.password button').addEventListener('click', function () {
            const input = document.getElementById('userpassword');
            input.type = input.type === 'password' ? 'text' : 'password';
            this.setAttribute('aria-pressed', String(input.type === 'text'));
        });
    </script>
@endsection

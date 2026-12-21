@extends('layouts.access', [
    'title' => 'Verify your identity',
    'tag' => 'Two-factor authentication',
    'icon' => 'shield',
    'intro' => 'Continue with your linked Google account to finish signing in.',
])

@section('content')
    <form action="{{ route('logout') }}" method="POST" class="auth-form">
        @csrf
        <a href="{{ route('google.redirect') }}" class="ce-button" id="google-verify-btn">Verify with Google <x-icon name="arrow" /></a>
        <button type="submit" class="ce-button soft"><x-icon name="logout" /> Cancel and log out</button>
    </form>
@endsection

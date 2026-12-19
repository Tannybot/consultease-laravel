@extends('auth.login')

@section('more')
    <section class="how" id="about">
        <p class="ce-kicker">How it works</p>
        <h2>Your next consultation</h2>
        <div class="how-grid">
            <article>
                <x-icon name="users" /><h3>Find a faculty member</h3>
                <p>Search by name and check when your professor is available.</p>
            </article>
            <article>
                <x-icon name="calendar" /><h3>Choose a time</h3>
                <p>Join an open session or schedule one during faculty hours.</p>
            </article>
            <article>
                <x-icon name="check" /><h3>Review your bookings</h3>
                <p>Check the time and topic of your consultation before you head out.</p>
            </article>
        </div>
        <a href="{{ route('signup') }}" class="ce-button">Create an account <x-icon name="arrow" /></a>
        <a href="{{ route('login') }}" class="ce-link">Sign in</a>
    </section>
@endsection

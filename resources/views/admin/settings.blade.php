@extends('layouts.workspace', ['role' => 'admin', 'page' => 'settings'])

@section('content')
<section class="ce-panel ce-profile">
    <div class="ce-tile"><x-icon name="shield" /></div>
    <div>
        <p class="ce-kicker">Administrator</p>
        <h2>{{ $admin->aemail }}</h2>
        <p>Manage student and faculty records, consultation sessions, and bookings.</p>
    </div>
    <img class="admin-art" src="{{ asset('img/arts/tower.svg') }}" width="160" height="171" alt="">
</section>
@endsection

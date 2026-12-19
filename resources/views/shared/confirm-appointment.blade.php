@extends('layouts.access', [
    'title' => $label,
    'tag' => 'Confirm appointment',
    'icon' => 'check',
    'intro' => $session->title,
])

@section('content')
    <form class="auth-form" action="{{ $action }}" method="POST">
        @csrf
        <strong><x-icon name="calendar" /> {{ $session->scheduledate }} at {{ substr($session->scheduletime, 0, 5) }}</strong>
        <button class="ce-button" type="submit">{{ $label }}</button>
        <a class="ce-button soft" href="{{ $back }}">Cancel</a>
    </form>
@endsection

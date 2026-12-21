@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'dashboard'])

@section('content')
    @include('shared.dashboard', [
        'name' => $faculty->facname,
        'headline' => $upcomingSessions->isEmpty() ? 'Plan your office hours.' : 'You have '.$upcomingSessions->count().' '.\Illuminate\Support\Str::plural('session', $upcomingSessions->count()).' this week.',
        'primary' => ['View appointments', route('faculty.appointment')],
        'cards' => [
            ['My sessions', route('faculty.schedule'), 'tower'],
            ['Set hours', route('faculty.settings', ['action' => 'availability']), 'hours'],
            ['Past bookings', route('faculty.settings', ['action' => 'history']), 'archive'],
        ],
        'metrics' => [
            ['calendar', 'Sessions today', $upcomingSessions->where('scheduledate', $today)->count(), 'On my calendar', 'faculty.schedule'],
            ['clock', 'Sessions', $upcomingSessions->count(), 'Through next '.date('D'), 'faculty.schedule'],
            ['check', 'Bookings', $weekBookings->bookings, 'Through next '.date('D'), 'faculty.appointment'],
            ['users', 'Students', $weekBookings->students, 'With a booking', 'faculty.appointment'],
        ],
        'agenda' => $upcomingSessions,
        'heading' => 'Sessions this week',
        'destination' => route('faculty.schedule'),
        'empty' => 'Set your consultation hours so students can schedule a session.',
        'tip' => 'Look back at past sessions',
        'detail' => 'Review earlier bookings and download your consultation history.',
        'guideUrl' => route('faculty.settings', ['action' => 'history']),
        'guideLabel' => 'View history',
    ])
@endsection

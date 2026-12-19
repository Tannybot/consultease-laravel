@extends('layouts.workspace', ['role' => 'student', 'page' => 'dashboard'])

@section('content')
    @include('shared.dashboard', [
        'name' => $student->sname,
        'summary' => 'Plan your next consultation or check what’s coming up on your calendar.',
        'actions' => [
            ['calendar', 'Browse sessions', route('student.schedule')],
            ['plus', 'Schedule a session', route('student.schedule', ['action' => 'add-session'])],
        ],
        'metrics' => [
            ['check', 'My bookings', $upcomingBookings->count(), 'From today', 'student.appointment'],
            ['clock', 'Today’s bookings', $upcomingBookings->where('scheduledate', $today)->count(), 'On my calendar', 'student.appointment'],
            ['calendar', 'Sessions today', $scheduleCount, 'Across campus', 'student.schedule'],
            ['book', 'Faculty', $facultyCount, 'In the directory', 'student.faculty'],
        ],
        'agenda' => $upcomingBookings,
        'heading' => 'Upcoming bookings',
        'destination' => route('student.appointment'),
        'empty' => 'Browse sessions to book time with a faculty member.',
        'tip' => 'Find the right time',
        'detail' => 'Check your professor’s availability before you schedule a consultation.',
        'guideUrl' => route('student.faculty'),
        'guideLabel' => 'Explore faculty',
    ])
@endsection

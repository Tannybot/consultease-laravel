@extends('layouts.workspace', ['role' => 'student', 'page' => 'dashboard'])

@section('content')
    @include('shared.dashboard', [
        'name' => $student->sname,
        'headline' => $upcomingBookings->isEmpty() ? 'Plan your next consultation.' : 'You have '.$upcomingBookings->count().' upcoming '.\Illuminate\Support\Str::plural('booking', $upcomingBookings->count()).'.',
        'primary' => ['Browse sessions', route('student.schedule')],
        'cards' => [
            ['Find faculty', route('student.faculty'), 'directory'],
            ['New session', route('student.schedule', ['action' => 'add-session']), 'hours'],
            ['My bookings', route('student.appointment'), 'booking'],
        ],
        'metrics' => [
            ['check', 'My bookings', $upcomingBookings->count(), 'From today', 'student.appointment'],
            ['clock', 'Today’s bookings', $upcomingBookings->where('scheduledate', $today)->count(), 'On my calendar', 'student.appointment'],
            ['calendar', 'Sessions today', $scheduleCount, 'Across campus', 'student.schedule'],
            ['faculty', 'Faculty', $facultyCount, 'In the directory', 'student.faculty'],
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

@extends('layouts.workspace', ['role' => 'admin', 'page' => 'dashboard'])

@section('content')
    @include('shared.dashboard', [
        'name' => 'Admin',
        'summary' => 'Manage faculty accounts, review bookings, and see what’s scheduled across campus.',
        'actions' => [
            ['users', 'Manage faculty', route('admin.faculty')],
            ['calendar', 'View sessions', route('admin.schedule')],
        ],
        'metrics' => [
            ['book', 'Faculty', $facultyCount, 'Registered faculty', 'admin.faculty'],
            ['users', 'Students', $studentCount, 'Registered students', 'admin.student'],
            ['calendar', 'Sessions today', $scheduleCount, 'Across campus', 'admin.schedule'],
            ['check', 'New bookings', $appointmentCount, 'Booked today', 'admin.appointment'],
        ],
        'agenda' => $upcomingAppointments,
        'heading' => 'Upcoming appointments',
        'destination' => route('admin.appointment'),
        'empty' => 'New appointments for the coming week will appear here.',
        'tip' => 'Welcoming new faculty?',
        'detail' => 'Add a faculty profile so students can find their professor and book time.',
        'guideUrl' => route('admin.faculty', ['action' => 'add', 'id' => 'none', 'error' => 0]),
        'guideLabel' => 'Add faculty',
    ])
    @include('shared.agenda', [
        'agenda' => $upcomingSessions,
        'heading' => 'Upcoming sessions',
        'destination' => route('admin.schedule'),
        'empty' => 'There are no sessions scheduled for the coming week.',
    ])
@endsection

@extends('layouts.workspace', ['role' => 'admin', 'page' => 'dashboard'])

@section('content')
    @include('shared.dashboard', [
        'name' => 'Admin',
        'headline' => $scheduleCount ? $scheduleCount.' '.\Illuminate\Support\Str::plural('session', $scheduleCount).' on campus today.' : 'Plan the week on campus.',
        'primary' => ['View sessions', route('admin.schedule')],
        'cards' => [
            ['Faculty team', route('admin.faculty'), 'directory'],
            ['Students', route('admin.student'), 'walk'],
            ['Bookings', route('admin.appointment'), 'booking'],
        ],
        'metrics' => [
            ['faculty', 'Faculty', $facultyCount, 'Registered faculty', 'admin.faculty'],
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
@endsection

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
            ['check', 'New bookings', $counts->booked_today, 'Booked today', 'admin.appointment'],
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
<section class="panel">
    <header class="split"><h2>College activity</h2><a class="ce-link" href="{{ route('admin.reports') }}">Reports and analytics</a></header>
    @if(\App\Services\College::supportEnabled())
        <label class="chart">{{ $trend->resolved }} of {{ $trend->total }} concerns received this month resolved or closed
            <progress max="{{ max(1,$trend->total) }}" value="{{ $trend->resolved }}"></progress>
        </label>
    @endif
    <p>{{ $counts->pending }} pending appointment requests</p>
</section>
@endsection

@extends('layouts.workspace', ['role' => 'student', 'page' => 'schedule'])

@section('content')
<div class="page-card">
    <div class="page-action-row">
        <div>
            <h2 class="page-card__title">Find available sessions</h2>
        </div>
        <a href="?action=add-session&id=none&error=0" class="login-btn btn-primary btn"><x-icon name="plus" /> Schedule Session</a>
    </div>

    <form action="{{ url('/student/schedule') }}" method="post" class="toolbar-search" style="margin-top: 18px;">
        @csrf
        <input type="search" name="search" aria-label="Search" class="input-text header-searchbar" placeholder="Faculty, title, or date" list="faculty" value="{{ $searchQuery }}">
        <datalist id="faculty">
            @foreach($allFaculties as $fac)
                <option value="{{ $fac->facname }}"></option>
            @endforeach
            @foreach($allTitles as $t)
                <option value="{{ $t->title }}"></option>
            @endforeach
        </datalist>
        <input type="submit" value="Search" class="login-btn btn-primary btn">
    </form>
</div>

@if($errors->any())
    <div class="status-banner status-banner--error" role="alert">{{ $errors->first() }}</div>
@elseif(session('success'))
    <div class="status-banner status-banner--success" role="status">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="status-banner status-banner--error">{{ session('error') }}</div>
@endif

<div class="page-card">
    <div class="page-card__header">
        <div>
            <h2 class="page-card__title">{{ $searchQuery ? 'Matching sessions' : 'All sessions' }} ({{ $schedules->count() }})</h2>
            <p class="page-card__description">
                @if($searchQuery != '')
                    Showing results for "{{ $searchQuery }}".
                @else
                    Browse all currently available sessions.
                @endif
            </p>
        </div>
    </div>

    @if($schedules->count() == 0)
        <div class="empty-state">
            <img class="planner-art" src="{{ asset('img/arts/planner.svg') }}" width="158" height="107" alt="">
            <p>{{ $searchQuery ? 'No sessions matched your search.' : 'There are no sessions to join yet.' }}</p>
            <a href="{{ $searchQuery ? route('student.schedule') : route('student.faculty') }}" class="ce-button soft">{{ $searchQuery ? 'Show all sessions' : 'Find faculty' }}</a>
        </div>
    @else
        <div class="record-card-grid">
            @foreach($schedules as $sched)
                @php
                    $currentBookings = $sched->total;
                    $isBooked = $sched->bookingId !== null;
                    $isFull = $currentBookings >= $sched->nop;
                @endphp

                <div class="record-card">
                    <div>
                        <h3 class="record-card__title">{{ $sched->title }}</h3>
                        <p class="record-card__copy">{{ $sched->facname }}</p>
                    </div>

                    <div>
                        <p class="record-card__meta"><x-icon name="calendar" /> <strong>Date</strong> {{ $sched->scheduledate }}</p>
                        <p class="record-card__meta"><x-icon name="clock" /> <strong>Starts</strong> {{ substr($sched->scheduletime,0,5) }} (24h)</p>
                        <p class="record-card__meta"><x-icon name="users" /> <strong>Capacity</strong> {{ $currentBookings }} / {{ $sched->nop }}</p>
                        <progress class="capacity" aria-label="Places booked" value="{{ $currentBookings }}" max="{{ max(1, $sched->nop) }}"></progress>
                    </div>

                    <div class="record-card__actions">
                        @if($isBooked)
                            @php $bookedAppoId = $sched->bookingId; @endphp
                            <a href="?action=drop&id={{ $bookedAppoId }}&title={{ urlencode($sched->title) }}&doc={{ urlencode($sched->facname) }}" class="login-btn btn-primary-soft btn">Cancel Booking</a>
                        @elseif($isFull)
                            <button class="login-btn btn" style="background-color:#ffe0e0;color:#cc0000;cursor:not-allowed;" disabled>Session Full</button>
                        @else
                            <form action="{{ route('student.appointment.filter', ['action' => 'add', 'id' => $sched->scheduleid]) }}" method="POST">
                                @csrf
                                <button type="submit" class="login-btn btn-primary btn">Book Now</button>
                            </form>
                        @endif

                        @if($sched->canDelete)
                            <a href="?action=delete-session&id={{ $sched->scheduleid }}&title={{ urlencode($sched->title) }}&doc={{ urlencode($sched->facname) }}" class="login-btn btn danger">Delete Session</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@section('dialogs')
@if($action == 'add-session')
    <div id="popup1" class="overlay">
        <div class="popup">
            <center>
                <a class="close" aria-label="Close" href="{{ url('/student/schedule') }}">&times;</a>
                <div class="app-form-card" style="text-align:left;">
                    <div class="page-card__header">
                        <div>
                            <span class="page-card__eyebrow">New Session</span>
                            <h2 class="page-card__title">Schedule a session</h2>
                            <p class="page-card__description">Choose a time during your professor’s consultation hours.</p>
                        </div>
                    </div>

                    @if($error == 'availability')
                        <div class="status-banner status-banner--error" style="margin-bottom: 16px;">The faculty is not available at the requested time. No available slots on this day.</div>
                    @endif

                    <form action="{{ url('/student/schedule/add') }}" method="POST" class="auth-form">
                        @csrf
                        <div class="app-form-grid">
                            <div class="full auth-field">
                                <label for="title" class="form-label">Session title</label>
                                <input id="title" type="text" name="title" class="input-text" placeholder="e.g. Calculus review" required>
                            </div>
                            <div class="full auth-field">
                                <label for="purpose" class="form-label">Purpose</label>
                                <input id="purpose" type="text" name="purpose" class="input-text" placeholder="Purpose of this session" required>
                            </div>
                            <div class="full auth-field">
                                <label for="docid" class="form-label">Select faculty</label>
                                <select name="docid" id="docid" class="box" required>
                                    <option value="" disabled selected hidden>Choose faculty</option>
                                    @foreach($allFaculties as $fac)
                                        <option value="{{ $fac->facid }}">{{ $fac->facname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="auth-field">
                                <label for="nop" class="form-label">Maximum students</label>
                                <input id="nop" type="number" name="nop" class="input-text" min="1" placeholder="Number of places" required>
                            </div>
                            <div class="auth-field">
                                <label for="date" class="form-label">Session date</label>
                                <input id="date" type="date" name="date" class="input-text" min="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="auth-field">
                                <label for="time" class="form-label">Start time</label>
                                <input id="time" type="time" name="time" class="input-text" required>
                            </div>
                        </div>

                        <div class="app-form-actions">
                            <input type="reset" value="Reset" class="login-btn btn-primary-soft btn">
                            <input type="submit" value="Schedule Session" class="login-btn btn-primary btn" name="shedulesubmit">
                        </div>
                    </form>
                </div>
            </center>
        </div>
    </div>
@elseif($action == 'session-added')
    <div id="popup1" class="overlay">
        <div class="popup">
            <center>
                <h2>Session scheduled</h2>
                <a class="close" aria-label="Close" href="{{ url('/student/schedule') }}">&times;</a>
                <div class="content">{{ mb_substr((string) $titleParam,0,40) }} was scheduled successfully.</div>
                <div class="dialog-actions">
                    <a href="{{ url('/student/schedule') }}" class="btn-primary btn">OK</a>
                </div>
            </center>
        </div>
    </div>
@endif

@if($action=='drop')
    <div id="popup1" class="overlay">
        <div class="popup">
            <center>
                <h2>Cancel this appointment?</h2>
                <a class="close" aria-label="Close" href="{{ url('/student/schedule') }}">&times;</a>
                <div class="content">
                    If you created this session and yours is the last booking, the session will also be removed.<br><br>
                    Faculty name: <b>{{ $docParam }}</b><br>
                    Session title: <b>{{ $titleParam }}</b>
                </div>
                <div class="dialog-actions">
                    <form action="{{ route('student.appointment.delete') }}" method="POST">
                        @csrf
                        <input type="hidden" name="appoid" value="{{ $id }}">
                        <button type="submit" class="btn-primary btn">Yes, cancel</button>
                    </form>
                    <a href="{{ url('/student/schedule') }}" class="btn-primary-soft btn">Keep booking</a>
                </div>
            </center>
        </div>
    </div>
@elseif($action == 'delete-session' && optional($schedules->firstWhere('scheduleid', $id))->canDelete)
    <div id="popup1" class="overlay">
        <div class="popup">
            <center>
                <h2>Delete this session?</h2>
                <a class="close" aria-label="Close" href="{{ url('/student/schedule') }}">&times;</a>
                <div class="content">
                    This removes the session and any booking you made for it.<br><br>
                    Faculty name: <b>{{ $docParam }}</b><br>
                    Session title: <b>{{ $titleParam }}</b>
                </div>
                <div class="dialog-actions">
                    <form action="{{ route('student.schedule.delete') }}" method="POST">
                        @csrf
                        <input type="hidden" name="scheduleid" value="{{ $id }}">
                        <button type="submit" class="btn btn-primary" style="background-color:#9b1c1c;border-color:#9b1c1c;">Yes, delete session</button>
                    </form>
                    <a href="{{ url('/student/schedule') }}" class="btn-primary-soft btn">Cancel</a>
                </div>
            </center>
        </div>
    </div>
@endif
@endsection

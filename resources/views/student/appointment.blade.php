@extends('layouts.workspace', ['role' => 'student', 'page' => 'appointment'])

@section('content')
@if(session('success'))
        <div class="status-banner status-banner--success" role="status">{{ session('success') }}</div>
    @endif

    <div class="page-card">
        <div class="page-card__header">
            <div>
                <h2 class="page-card__title">Filter by date</h2>
            </div>
        </div>

        <form action="{{ url('/student/appointment') }}" method="post" class="toolbar-search">
            @csrf
            <input type="date" name="sheduledate" value="{{ request('sheduledate') }}" id="date" class="input-text" aria-label="Filter appointments by date">
            <input type="submit" name="filter" value="Filter" class="btn-primary-soft btn button-icon btn-filter">
        </form>
    </div>

    <div class="page-card">
        <div class="page-card__header">
            <div>
                <h2 class="page-card__title">My bookings ({{ $appointments->count() }})</h2>
            </div>
        </div>

        @if($appointments->count() == 0)
            <div class="empty-state">
                <img class="planner-art" src="{{ asset('img/arts/planner.svg') }}" width="158" height="107" alt="">
                <p>{{ request('sheduledate') ? 'No bookings on this date.' : 'You have no bookings yet.' }}</p>
                <a href="{{ request('sheduledate') ? route('student.appointment') : route('student.schedule') }}" class="ce-button soft">{{ request('sheduledate') ? 'Show all appointments' : 'Browse sessions' }}</a>
            </div>
        @else
            <div class="record-card-grid">
                @foreach($appointments as $appo)
                    <div class="record-card">
                        <div>
                            <p class="record-card__meta"><strong>Booking date:</strong> {{ substr($appo->appodate,0,30) }}</p>
                            <p class="record-card__meta"><strong>Reference:</strong> OC-000-{{ $appo->appoid }}</p>
                        </div>

                        <div>
                            <h3 class="record-card__title">{{ $appo->title }}</h3>
                            <p class="record-card__copy">{{ $appo->facname }}</p>
                        </div>

                        <div>
                            <p class="record-card__meta"><x-icon name="check" /> <strong>Booking</strong> 0{{ $appo->apponum }}</p>
                            <p class="record-card__meta"><x-icon name="calendar" /> <strong>Date</strong> {{ $appo->scheduledate }}</p>
                            <p class="record-card__meta"><x-icon name="clock" /> <strong>Starts</strong> {{ substr($appo->scheduletime,0,5) }} (24h)</p>
                        </div>

                        <div class="record-card__actions">
                            <a href="?action=drop&id={{ $appo->appoid }}&title={{ urlencode($appo->title) }}&doc={{ urlencode($appo->facname) }}" class="login-btn btn-primary-soft btn">Cancel Booking</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection

@section('dialogs')
@if($action=='drop')
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Cancel this booking?</h2>
                    <a class="close" aria-label="Close" href="{{ url('/student/appointment') }}">&times;</a>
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
                        <a href="{{ url('/student/appointment') }}" class="btn-primary-soft btn">Keep booking</a>
                    </div>
                </center>
            </div>
        </div>
    @endif

    @if($booked)
        @include('student.booking-email')
    @endif
@endsection

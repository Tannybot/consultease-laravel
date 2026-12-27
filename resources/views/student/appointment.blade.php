@extends('layouts.workspace', ['role' => 'student', 'page' => 'appointment'])

@section('content')
@if(session('success'))
        <div class="status-banner status-banner--success" role="status">{{ session('success') }}</div>
    @endif

    <div class="page-card">
        <div class="page-card__header">
            <h2 class="page-card__title">Filter by date</h2>
            <div class="line">
                <a class="ce-link" href="{{ route('student.consultations') }}">History and rescheduling <x-icon name="arrow" /></a>
                <a class="ce-link" href="{{ route('student.consultations', ['status' => 'completed']) }}">Outcomes and feedback <x-icon name="arrow" /></a>
            </div>
        </div>

        <form action="{{ url('/student/appointment') }}" method="post" class="toolbar-search">
            @csrf
            <input type="date" name="sheduledate" value="{{ request('sheduledate') }}" id="date" class="input-text" aria-label="Filter appointments by date">
            <button type="submit" name="filter" value="Filter" class="btn-primary btn"><x-icon name="filter" /> Filter</button>
            @if(request('sheduledate'))
                <a class="ce-link" href="{{ route('student.appointment') }}">Clear</a>
            @endif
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
                            <span class="state" data-state="{{ $appo->status }}">{{ str_replace('_', ' ', $appo->status) }}</span>
                            <h3 class="record-card__title">{{ $appo->title }}</h3>
                            <p class="record-card__copy">{{ $appo->facname }}</p>
                        </div>

                        <div>
                            <p class="record-card__meta"><x-icon name="calendar" /> <strong>Session date</strong> {{ $appo->scheduledate }}</p>
                            <p class="record-card__meta"><x-icon name="clock" /> <strong>Starts</strong> {{ substr($appo->scheduletime,0,5) }} (24h)</p>
                            <p class="record-card__meta"><x-icon name="check" /> <strong>Booking</strong> 0{{ $appo->apponum }}</p>
                        </div>

                        <div>
                            <p class="record-card__meta"><strong>Booked on</strong> {{ substr($appo->appodate,0,30) }}</p>
                            <p class="record-card__meta"><strong>Reference</strong> OC-000-{{ $appo->appoid }}</p>
                        </div>

                        <div class="record-card__actions">
                            <a class="ce-button" href="{{ route('student.consultations', ['id' => $appo->appoid]) }}">Manage</a>
                            <a href="?action=drop&id={{ $appo->appoid }}" class="login-btn btn-primary-soft btn"><x-icon name="cancel" /> Cancel Booking</a>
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
                <h2>Cancel this booking?</h2>
                <a class="close" aria-label="Close" href="{{ url('/student/appointment') }}"><x-icon name="close" /></a>
                <div class="content">
                    This releases your seat.<br><br>
                    Faculty name: <b>{{ $docParam }}</b><br>
                    Session title: <b>{{ $titleParam }}</b>
                </div>
                <div class="dialog-actions">
                    <form action="{{ route('student.appointment.delete') }}" method="POST">
                        @csrf
                        <input type="hidden" name="appoid" value="{{ $id }}">
                        <button type="submit" class="ce-button destructive">Yes, cancel</button>
                    </form>
                    <a href="{{ url('/student/appointment') }}" class="btn-primary-soft btn">Keep booking</a>
                </div>
            </div>
        </div>
    @endif


@endsection

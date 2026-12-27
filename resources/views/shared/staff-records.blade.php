@extends('layouts.workspace', ['page' => $bookings ? 'appointment' : 'schedule'])

@section('content')
@php
    $target = $role.($bookings ? '.appointment' : '.schedule');
    $records = $bookings ? $appointments : $schedules;
@endphp
<section class="ce-panel ce-filters">
    <h2><x-icon :name="$bookings ? 'check' : 'calendar'" /> {{ $bookings ? 'Appointments' : 'Sessions' }} ({{ count($records) }})</h2>
    <form method="POST" action="{{ route($target.'.filter') }}">
        @csrf
        <label>Date
            <input class="input-text" type="date" name="sheduledate" value="{{ request('sheduledate') }}">
        </label>
        @if($role === 'admin')
            <label>Faculty
                <select class="input-text" name="docid">
                    <option value="">All faculty</option>
                    @foreach($facultyList as $member)
                        <option value="{{ $member->facid }}" {{ request('docid') == $member->facid ? 'selected' : '' }}>{{ $member->facname }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <label>Session title
                <input class="input-text" name="search" type="search" maxlength="255" placeholder="Search sessions" value="{{ request('search') }}">
            </label>
        @endif
        <button type="submit" name="filter" class="ce-button"><x-icon name="filter" /> Filter</button>
        @if(request()->isMethod('post'))
            <a class="ce-link" href="{{ route($target) }}">Clear</a>
        @endif
    </form>
</section>
<section class="ce-panel">
    @forelse($records as $record)
        <article class="ce-event ce-row">
            <div class="ce-day">{{ date('M', strtotime($record->scheduledate)) }}<strong>{{ date('d', strtotime($record->scheduledate)) }}</strong></div>
            <div>
                <h3>{{ $record->title }}</h3>
                <p>{{ $record->facname }} · {{ $record->scheduledate }} at {{ date('g:i A', strtotime($record->scheduletime)) }}</p>
                @if($bookings)
                    <p>{{ $record->sname }} · Booking #{{ $record->apponum }} · Booked {{ $record->appodate }}</p>
                    <span class="state" data-state="{{ $record->status }}">{{ str_replace('_', ' ', $record->status) }}</span>
                @else
                    <p>Capacity {{ $record->nop }}</p>
                @endif
            </div>
            <div class="ce-actions">
                @if($bookings)
                    @if(in_array($record->status, \App\Services\Appointments::OPEN))
                        <a class="ce-button danger" href="{{ route($target, ['action' => 'drop', 'id' => $record->appoid]) }}">Cancel booking</a>
                    @endif
                @else
                    <a class="ce-button soft" href="{{ route($target, ['action' => 'view', 'id' => $record->scheduleid]) }}"><x-icon name="eye" /> View session</a>
                    <a class="ce-button danger" href="{{ route($target, ['action' => 'drop', 'id' => $record->scheduleid, 'name' => $record->title]) }}"><x-icon name="trash" /> Delete session</a>
                @endif
            </div>
        </article>
    @empty
        <div class="ce-empty">
            <img class="planner-art" src="{{ asset(request()->isMethod('post') ? 'img/arts/search-files.svg' : 'img/arts/planner.svg') }}" width="158" height="107" alt="">
            <h3>No {{ $bookings ? 'appointments' : 'sessions' }} found</h3>
            @if(request()->isMethod('post'))
                <a href="{{ route($target) }}" class="ce-link">Clear filters <x-icon name="arrow" /></a>
            @else
                <p>New {{ $bookings ? 'bookings' : 'sessions' }} will appear here.</p>
            @endif
        </div>
    @endforelse
</section>
@endsection

@section('dialogs')
    @include('shared.staff-record-dialogs')
@endsection

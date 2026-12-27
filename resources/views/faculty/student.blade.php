@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'student'])

@section('content')
<section class="panel">
    <h2>My students</h2>
    <p>Students with open or completed consultations in your sessions appear here.</p>
    <form class="flow line" role="search" method="get" action="{{ route('faculty.student') }}">
        <label>Student name<input type="search" name="search" maxlength="120" value="{{ request('search') }}"></label>
        <button class="ce-button">Search</button>
        @if(request()->filled('search'))<a class="ce-link" href="{{ route('faculty.student') }}">Clear</a>@endif
    </form>
    @forelse($items as $person)
        <article class="queue-row split">
            <div>
                <strong>{{ $person->sname }}</strong>
                <p>Student #{{ $person->sid }} · {{ $person->bookings }} {{ \Illuminate\Support\Str::plural('consultation', $person->bookings) }}</p>
            </div>
            <div class="line">
                <a class="ce-button" href="{{ route('faculty.consultations', ['sid' => $person->sid]) }}">View consultations</a>
                @if($canMessage && $person->contactable)
                    <a class="ce-button soft" data-start-chat href="{{ route('faculty.messages', ['with' => $person->sid]) }}"><x-icon name="messages" /> Message</a>
                @endif
            </div>
        </article>
    @empty
        <p>{{ request()->filled('search') ? 'No matching students.' : 'No students have booked your sessions yet.' }}</p>
        <a href="{{ route('faculty.schedule') }}" class="ce-link">View sessions <x-icon name="arrow" /></a>
    @endforelse
</section>
@include('shared.pages')
@endsection

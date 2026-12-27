@extends('layouts.workspace', ['page' => 'concerns'])
@section('content')
<section class="panel">
    <a class="ce-link" href="{{ route('student.concerns') }}">All concerns</a>
    <h2>{{ $private ? 'Confidential report to the Dean' : 'Ask a faculty member' }}</h2>
    @if($private)
        <p>Only you and the assigned Dean can open this report. Faculty will receive no notification.</p>
    @else
        <p>Your selected faculty member will see this concern. For sensitive complaints, <a class="ce-link" href="?new=dean">report directly to the Dean</a>.</p>
    @endif
    <form class="flow" action="{{ route('student.concerns.create') }}" method="post" enctype="multipart/form-data">@csrf
        <input name="channel" type="hidden" value="{{ $private ? 'dean' : 'faculty' }}">
        @unless($private)
            <label>Faculty member<select required name="facid">
                <option value="">Select faculty</option>
                @foreach($members as $person)
                    <option value="{{ $person->facid }}" {{ $selectedBooking?->facid == $person->facid ? 'selected' : '' }}>{{ $person->facname }} · F-{{ $person->facid }}</option>
                @endforeach
            </select></label>
            <label>Related appointment with this faculty member (optional)<select name="appoid">
                <option value="">No appointment</option>
                @foreach($bookings as $booking)
                    <option value="{{ $booking->appoid }}" {{ $selectedBooking?->appoid == $booking->appoid ? 'selected' : '' }}>#{{ $booking->appoid }} · {{ $booking->facname }} · {{ $booking->scheduledate }}</option>
                @endforeach
            </select></label>
        @endunless
        <label>Category<select name="category" required>
            @foreach(\App\Services\Appointments::CATEGORIES as $category)<option>{{ $category }}</option>@endforeach
        </select></label>
        <label>Describe your concern<textarea required name="body" rows="6" maxlength="6000"></textarea></label>
        <label>Supporting image (optional, PNG or JPEG up to 1 MB)<input type="file" name="attachment" accept="image/png,image/jpeg"></label>
        <button class="ce-button" type="submit">{{ $private ? 'Send to Dean' : 'Submit concern' }}</button>
    </form>
</section>
@endsection

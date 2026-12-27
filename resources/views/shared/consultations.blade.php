@extends('layouts.workspace', ['page' => 'consultations'])

@section('content')
<section class="panel">
    @if($role === 'faculty' && request()->filled('sid'))
        <div class="split">
            <h2>Student #{{ request('sid') }}</h2>
            <a class="ce-link" href="{{ route('faculty.student') }}">Back to students</a>
        </div>
    @endif
    <form class="flow line" method="get">
        @if($role === 'faculty' && request()->filled('sid'))
            <input type="hidden" name="sid" value="{{ request('sid') }}">
        @endif
        <label>Appointment status
            <select name="status">
                <option value="">All appointments</option>
                @foreach(\App\Services\Appointments::FILTERS as $value)
                    <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $value)) }}</option>
                @endforeach
            </select>
        </label>
        <button class="ce-button">Apply</button>
        @if(request()->anyFilled(['status', 'id', 'sid']))<a class="ce-link" href="{{ route($role.'.consultations') }}">Clear</a>@endif
        <a class="ce-link" href="{{ route($role.'.appointment') }}">View {{ $role === 'student' ? 'bookings' : 'calendar' }}</a>
    </form>
</section>
@forelse($records as $item)
    @php
        $state = match ($item->status) {
            'active', 'booked' => 'confirmed', 'done' => 'completed', 'canceled' => 'cancelled', default => $item->status,
        };
        $canMove = in_array($item->status, \App\Services\Appointments::MOVABLE, true);
    @endphp
    <article class="panel">
        <header class="split">
            <div>
                <p class="ce-kicker">#{{ $item->appoid }} / {{ $role === 'faculty' ? $item->sname : $item->facname }}</p>
                <h2>{{ $item->title }}</h2>
            </div>
            <span class="state" data-state="{{ $state }}">{{ str_replace('_',' ', $state) }}</span>
        </header>
        <p>{{ $item->scheduledate }} at {{ substr($item->scheduletime, 0, 5) }} Manila · {{ $item->mode }} {{ $item->category }}</p>
        @foreach(['purpose' => 'Purpose', 'accommodation' => 'Accommodation', 'outcome' => 'Outcome', 'follow_up' => 'Follow-up'] as $key => $label)
            @if($item->$key)<p class="prose"><strong>{{ $label }}</strong> · {{ $item->$key }}</p>@endif
        @endforeach
        @if($state === 'reschedule_requested')
            <p>Proposed by {{ $item->proposed_by }} for {{ $item->new_date }} at {{ $item->new_time }}. Your original seat is held until agreement.</p>
        @endif
        <div class="line">
            @if($role === 'student' && !empty($item->available_contact))
                <a class="ce-link" href="{{ route('student.concerns', ['new' => 'faculty', 'appoid' => $item->appoid]) }}">Ask about this consultation</a>
            @endif
            @if($role === 'faculty' && $state === 'pending')
                <form method="post" action="{{ route($role.'.consultations.update') }}">@csrf
                    <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                    <button class="ce-button" name="decision" value="confirm">Confirm</button>
                </form>
            @endif
            @if($state === 'reschedule_requested' && $item->proposed_by !== $role)
                <form method="post" action="{{ route($role.'.consultations.update') }}">@csrf
                    <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                    <input type="hidden" name="scheduleid" value="{{ $item->proposed_schedule }}">
                    <button class="ce-button" name="decision" value="accept">Accept new time</button>
                </form>
            @endif
            @if($canMove || $state === 'reschedule_requested')
                <form method="post" action="{{ route($role.'.consultations.update') }}" data-confirm="Cancel this appointment and release the seat?">@csrf
                    <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                    <button class="ce-button soft" name="decision" value="cancel">Cancel appointment</button>
                </form>
            @endif
        </div>
        @if($role === 'faculty' && ($state === 'pending' || ($state === 'reschedule_requested' && $item->proposed_by === 'student')))
            <details><summary>Decline request</summary>
                <form class="flow" method="post" action="{{ route($role.'.consultations.update') }}">@csrf
                    <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                    <label>Reason<textarea required maxlength="1000" name="reason"></textarea></label>
                    <button class="ce-button" name="decision" value="decline">Decline appointment</button>
                </form>
            </details>
        @endif
        @if($canMove)
            @php($choices = $slots->get($item->facid, collect())->where('scheduleid', '!=', $item->scheduleid))
            <details><summary>Propose a new time</summary>
                @if($choices->isEmpty())
                    <a class="ce-link" href="{{ route($role === 'faculty' ? 'faculty.availability' : 'student.schedule', $role === 'student' ? ['action'=>'add-session'] : []) }}">Create another session first</a>
                @else
                    <form class="flow" method="post" action="{{ route($role.'.consultations.update') }}">@csrf
                        <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                        <label>Alternative session<select name="scheduleid" required>
                            @foreach($choices as $choice)
                                <option value="{{ $choice->scheduleid }}">{{ $choice->scheduledate }} · {{ $choice->scheduletime }} · {{ $choice->title }}</option>
                            @endforeach
                        </select></label>
                        <label>Reason<textarea required maxlength="1000" name="reason"></textarea></label>
                        <button class="ce-button" name="decision" value="propose">Send proposal</button>
                    </form>
                @endif
            </details>
        @endif
        @if($role === 'faculty' && $state === 'confirmed')
            <details><summary>Record outcome</summary>
                <form class="flow" method="post" action="{{ route($role.'.consultations.update') }}">@csrf
                    <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                    <label>Outcome shared with student<textarea required maxlength="2000" name="outcome"></textarea></label>
                    <label>Follow-up (optional)<textarea maxlength="1000" name="follow_up"></textarea></label>
                    <button class="ce-button" name="decision" value="complete">Complete consultation</button>
                </form>
                @if(strtotime($item->scheduledate.' '.$item->scheduletime) <= time())
                    <form method="post" action="{{ route($role.'.consultations.update') }}" data-confirm="Record this student as absent?">@csrf
                        <input type="hidden" name="appoid" value="{{ $item->appoid }}">
                        <button class="ce-button soft" name="decision" value="no_show">Mark no-show</button>
                    </form>
                @endif
            </details>
        @endif
        @if($state === 'completed')
            @include('shared.feedback', ['reviews' => $feedback->get($item->appoid, collect())])
        @endif
        @if(isset($events[$item->appoid]))
            <details><summary>Decision history</summary>
                @foreach($events[$item->appoid] as $entry)
                    <p>{{ $entry->created_at }} · {{ ucfirst($entry->actor) }} · {{ str_replace('_', ' ', $entry->state) }} {{ $entry->note }}</p>
                @endforeach
            </details>
        @endif
    </article>
@empty
    <section class="panel"><h2>No matching appointments</h2><a class="ce-link" href="{{ route($role.'.schedule') }}">View sessions</a></section>
@endforelse
@include('shared.pages', ['items' => $records])
@endsection

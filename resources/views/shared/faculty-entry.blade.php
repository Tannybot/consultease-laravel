@php
    $days = $hours->get($person->facid, collect())->keys();
    $emailParts = explode('@', $person->facemail, 2);
    $profileUrl = route($role.'.faculty', ['action' => 'view', 'id' => $person->facid]);
@endphp
<article class="faculty-entry" data-days="{{ $days->implode(',') }}">
    <a class="faculty-person" href="{{ $profileUrl }}"
       aria-haspopup="dialog" aria-label="View profile for {{ $person->facname }}">
        <span class="faculty-portrait" aria-hidden="true">
            @include('shared.portrait', ['portraitName' => $person->facname])
            <x-icon name="spark" />
        </span>
        <div>
            <h2>{{ $person->facname }} <x-icon name="diagonal" /></h2>
            <p class="faculty-subject"><x-icon name="book" /> {{ $person->offerings ?: 'No subject listed' }}</p>
            @if($person->programs)<p>{{ $person->programs }}</p>@endif
            <p><x-icon name="mail" /> <span>{{ $emailParts[0] }}<wbr>{{ isset($emailParts[1]) ? '@'.$emailParts[1] : '' }}</span></p>
        </div>
    </a>
    <div class="faculty-days">
        <span><x-icon name="calendar" /> Consultation days</span>
        <div>
            @forelse($days as $day)
                <span title="{{ $weekdays[$day] }}">{{ substr($weekdays[$day], 0, 3) }}</span>
            @empty
                No hours posted
            @endforelse
        </div>
    </div>
    <div class="faculty-actions">
        @if($role === 'admin')
            <a class="ce-button soft" href="{{ route('admin.faculty', ['action' => 'edit', 'id' => $person->facid, 'error' => 0]) }}"><x-icon name="edit" /> Edit</a>
            <a class="ce-button" href="{{ $profileUrl }}" aria-haspopup="dialog"><x-icon name="eye" /> View</a>
            <a class="ce-button danger" href="{{ route('admin.faculty', ['action' => 'drop', 'id' => $person->facid]) }}"><x-icon name="trash" /> Remove</a>
        @else
            <a class="ce-button soft" href="{{ route('student.faculty', ['action' => 'availability', 'id' => $person->facid]) }}"
               aria-haspopup="dialog"><x-icon name="clock" /> Availability</a>
            @include('student.faculty-sessions', ['label' => 'Book Now'])
            @if(config('college.support'))
                <a class="ce-button soft chat-direct" data-start-chat title="Message {{ $person->facname }}"
                   aria-label="Message {{ $person->facname }}" href="{{ route('student.messages', ['with' => $person->facid]) }}"><x-icon name="messages" /></a>
            @endif
        @endif
    </div>
</article>

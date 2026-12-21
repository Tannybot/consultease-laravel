@php
    $days = $hours->get($person->facid, collect())->keys();
    $emailParts = explode('@', $person->facemail, 2);
@endphp
<article class="faculty-entry" data-days="{{ $days->implode(',') }}">
    <a class="faculty-person" href="{{ route('student.faculty', ['action' => 'view', 'id' => $person->facid]) }}"
       aria-haspopup="dialog" aria-label="View profile for {{ $person->facname }}">
        <span class="faculty-portrait" aria-hidden="true">
            @include('shared.portrait', ['portraitName' => $person->facname])
            <x-icon name="spark" />
        </span>
        <div>
            <h2>{{ $person->facname }} <x-icon name="diagonal" /></h2>
            <p class="faculty-subject"><x-icon name="book" /> {{ $person->subject_name ?: 'No subject listed' }}</p>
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
        <a class="ce-button" href="{{ route('student.faculty', ['action' => 'availability', 'id' => $person->facid]) }}"
           aria-haspopup="dialog"><x-icon name="clock" /> Availability</a>
        @include('student.faculty-sessions', ['label' => 'Book Now'])
    </div>
</article>

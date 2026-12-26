@php
    $weeklyHours = $hours->get($selectedFaculty->facid, collect());
    $today = (int) date('N');
    $formatTime = static fn ($time) => strlen($time) === 8 && substr($time, -3) === ':00' ? substr($time, 0, 5) : $time;
@endphp
<section class="popup faculty-sheet">
    <a class="close" aria-label="Close" href="{{ route($role.'.faculty') }}"><x-icon name="close" /></a>
    @include('shared.campus-card', ['person' => $selectedFaculty, 'cardRole' => 'Faculty'])
    <div class="faculty-hours">
        @if($selectedFaculty->offerings)<p>{{ $selectedFaculty->offerings }} {{ $selectedFaculty->programs }}</p>@endif
        <header>
            <h3 id="hours-title">Consultation hours</h3>
            <p><x-icon name="clock" /> Weekly schedule · Manila time</p>
        </header>
        @if($weeklyHours->isNotEmpty())
            <dl>
                @foreach($weekdays as $day => $dayName)
                    <div @if($day === $today) aria-current="date" @endif>
                        <dt>{{ $dayName }} @if($day === $today)<small>Today</small>@endif</dt>
                        <dd>
                            @forelse($weeklyHours->get($day, []) as $slot)
                                <span>{{ $formatTime($slot->start_time) }} – {{ $formatTime($slot->end_time) }}</span>
                            @empty
                                <small>No hours</small>
                            @endforelse
                        </dd>
                    </div>
                @endforeach
            </dl>
        @else
            <div class="ce-empty">
                <img class="empty-art" src="{{ asset('img/arts/hours.svg') }}" width="124" height="106" alt="">
                <h3>No availability set.</h3>
                <p>Check back later or contact this faculty member by email.</p>
            </div>
        @endif
        <div class="faculty-actions">
            <a class="ce-button soft" href="{{ route($role.'.faculty') }}" data-close>Close</a>
            @if($role === 'admin')
                <a class="ce-button" href="{{ route('admin.faculty', ['action' => 'edit', 'id' => $selectedFaculty->facid, 'error' => 0]) }}"><x-icon name="edit" /> Edit faculty</a>
            @else
                @include('student.faculty-sessions', ['person' => $selectedFaculty])
            @endif
        </div>
    </div>
</section>

<section class="agenda">
    <div class="ce-panel-head">
        <h2>{{ $heading }}</h2>
        <a class="ce-link" href="{{ $destination }}" aria-label="See all {{ strtolower($heading) }}">See all</a>
    </div>
    @if($agenda->isNotEmpty())
        <div class="agenda-filter" role="group" aria-label="Filter {{ strtolower($heading) }}" hidden>
            <button type="button" aria-pressed="true" data-on="">Upcoming</button>
            <button type="button" aria-pressed="false" data-on="{{ date('Y-m-d') }}">Today</button>
            <button type="button" aria-pressed="false" data-on="{{ date('Y-m-d', strtotime('+1 day')) }}">Tomorrow</button>
        </div>
        <p class="agenda-none" role="status" hidden>No entries for this date.</p>
        @foreach($agenda->groupBy('scheduledate')->take(3) as $day => $entries)
            <div class="agenda-day" data-day="{{ $day }}">
                <div class="agenda-label">
                    {{ match ($day) {
                        date('Y-m-d') => 'Today',
                        date('Y-m-d', strtotime('+1 day')) => 'Tomorrow',
                        default => date('D, M j', strtotime($day)),
                    } }}
                </div>
                @foreach($entries->take(3) as $item)
                    <details class="agenda-event">
                        <summary>
                            <strong>{{ $item->title }}</strong>
                            <time datetime="{{ $day }}T{{ $item->scheduletime }}">{{ date('g:i A', strtotime($item->scheduletime)) }}</time>
                            <x-icon name="plus" />
                        </summary>
                        <p>
                            @isset($item->apponum)
                                @isset($admin) {{ $item->sname }} · @endisset
                                {{ $item->facname }} · Booking #{{ $item->apponum }}
                            @else
                                @isset($admin) {{ $item->facname }} · @endisset
                                Capacity {{ $item->nop }}
                            @endisset
                        </p>
                        <a href="{{ $destination }}" class="ce-link">View details <x-icon name="arrow" /></a>
                    </details>
                @endforeach
                @if($entries->count() > 3)
                    <a href="{{ $destination }}" class="ce-link">See {{ $entries->count() - 3 }} more <x-icon name="arrow" /></a>
                @endif
            </div>
        @endforeach
    @else
        <div class="agenda-clear">
            <img class="planner-art" src="{{ asset('img/arts/planner.svg') }}" width="158" height="107" alt="">
            <h3>{{ isset($admin) ? 'No '.strtolower($heading) : 'Your calendar is clear' }}</h3>
            <p>{{ $empty }}</p>
        </div>
    @endif
</section>

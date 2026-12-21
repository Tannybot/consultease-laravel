<section class="ce-hero">
    <div class="welcome-copy">
        <p><x-icon name="spark" /> Hello, {{ explode(' ', trim($name))[0] }}!</p>
        <h2>{{ $headline }}</h2>
        @php
            $now = date('Y-m-d H:i:s');
            $next = $agenda->first(fn ($item) => $item->scheduledate.' '.$item->scheduletime >= $now);
        @endphp
        @if($next)
            <a href="#agenda" class="next-entry">
                <x-icon name="clock" />
                <span>Next {{ isset($next->apponum) ? 'booking' : 'session' }} · {{ date('D, M j · g:i A', strtotime($next->scheduledate.' '.$next->scheduletime)) }}</span>
                <x-icon name="right" />
            </a>
        @endif
        <a href="{{ $primary[1] }}" class="ce-button">
            {{ $primary[0] }} <x-icon name="diagonal" />
        </a>
    </div>
    @include('shared.posters')
</section>

<div class="ce-overview">
    <section class="ce-metrics">
        <div class="metric-intro">
            <div>
                <p>{{ date('F Y') }}</p>
                <h2>At a glance</h2>
            </div>
            <span class="ce-period"><x-icon name="calendar" /> {{ date('l, M j') }}</span>
        </div>
        @foreach($metrics as [$symbol, $text, $value, $note, $target])
            <a class="ce-metric" href="{{ route($target) }}">
                <span class="ce-tile"><x-icon :name="$symbol" /></span>
                <span>{{ $text }}</span>
                <small>{{ $note }}</small>
                <strong>{{ $value }}</strong>
                <x-icon name="diagonal" />
            </a>
        @endforeach
        <details class="ce-tip">
            <summary><x-icon name="tip" />{{ $tip }}<x-icon name="plus" /></summary>
            <p>{{ $detail }}</p>
            <a class="ce-link" href="{{ $guideUrl }}">{{ $guideLabel }} <x-icon name="arrow" /></a>
        </details>
    </section>
    <div class="ce-diary" id="agenda" tabindex="-1">
        @include('shared.agenda')
        @isset($admin)
            @include('shared.agenda', [
                'agenda' => $upcomingSessions,
                'heading' => 'Upcoming sessions',
                'destination' => route('admin.schedule'),
                'empty' => 'There are no sessions scheduled for the coming week.',
            ])
        @endisset
    </div>
</div>

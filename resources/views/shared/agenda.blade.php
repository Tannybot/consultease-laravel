<section class="ce-panel">
    <div class="ce-panel-head">
        <h2><x-icon name="calendar" /> {{ $heading }}</h2>
        <a class="ce-link" href="{{ $destination }}">View all <x-icon name="arrow" /></a>
    </div>
    @forelse($agenda->take(5) as $item)
        <div class="ce-event">
            <div class="ce-day">{{ date('M', strtotime($item->scheduledate)) }}<strong>{{ date('d', strtotime($item->scheduledate)) }}</strong></div>
            <div>
                <h3>{{ $item->title }}</h3>
                <p>
                    @isset($item->apponum)
                        @isset($admin) {{ $item->sname }} · @endisset
                        {{ $item->facname }} · Booking #{{ $item->apponum }}
                    @else
                        @isset($admin) {{ $item->facname }} · @endisset
                        Capacity {{ $item->nop }}
                    @endisset
                </p>
            </div>
            <time>{{ date('g:i A', strtotime($item->scheduletime)) }}</time>
        </div>
    @empty
        <div class="ce-empty">
            <x-icon name="calendar" />
            <h3>Your calendar is clear</h3>
            <p>{{ $empty }}</p>
        </div>
    @endforelse
</section>

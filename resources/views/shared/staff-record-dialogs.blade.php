@if($action === 'drop')
    <div class="overlay">
        <div class="popup">
            <a class="close" aria-label="Close" href="{{ route($target) }}"><x-icon name="close" /></a>
            <h2>{{ $bookings ? 'Cancel booking?' : 'Delete session?' }}</h2>
            @if($bookings)
                <p>This will cancel booking #{{ $selected->apponum }} for {{ $selected->sname }} in {{ $selected->title }}.</p>
            @else
                <p>This will remove “{{ $selected->title }}” and its bookings for everyone.</p>
            @endif
            <form class="ce-actions" method="POST" action="{{ route($target.'.delete') }}">
                @csrf
                <input type="hidden" name="id" value="{{ $id }}">
                <button class="ce-button destructive" type="submit">{{ $bookings ? 'Yes, cancel booking' : 'Yes, delete session' }}</button>
                <a class="ce-button soft" href="{{ route($target) }}">Go back</a>
            </form>
        </div>
    </div>
@elseif(!$bookings && $action === 'view' && $selected)
    <div class="overlay">
        <section class="popup">
            <a class="close" aria-label="Close" href="{{ route($target) }}"><x-icon name="close" /></a>
            <div class="ce-kicker">Session details</div>
            <h2>{{ $selected->title }}</h2>
            <p>{{ $selected->facname }} · {{ $selected->scheduledate }} at {{ substr($selected->scheduletime, 0, 5) }}</p>
            <div class="ce-roster">
                <h3>Registered students ({{ count($attendees) }} / {{ $selected->nop }})</h3>
                @forelse($attendees as $person)
                    <div class="ce-event">
                        <div class="ce-day">No.<strong>{{ $person->apponum }}</strong></div>
                        <div>
                            <strong>{{ $person->sname }}</strong>
                            <p>ID {{ $person->sid }} · {{ $person->stel }}</p>
                        </div>
                    </div>
                @empty
                    <p>No bookings yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endif

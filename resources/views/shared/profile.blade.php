<div class="overlay">
    <section class="popup ce-id">
        <a class="close" aria-label="Close" href="{{ route($back) }}"><x-icon name="close" /></a>
        <div class="ce-profile">
            <span class="ce-avatar">
                @if($person->profile_pic)
                    <img src="{{ asset('storage/'.$person->profile_pic) }}" alt="">
                @else
                    {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
                @endif
            </span>
            <div>
                <p class="ce-kicker">{{ $type }} profile</p>
                <h2>{{ $name }}</h2>
            </div>
        </div>
        <dl>
            @foreach($fields as $field => $value)
                <div>
                    <dt>{{ $field }}</dt>
                    <dd>{{ $value ?: 'Not provided' }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="ce-actions">
            @if($back === 'student.faculty')
                <a href="{{ route($back, ['action' => 'availability', 'id' => $person->facid, 'name' => $name]) }}" class="ce-button">Check availability</a>
            @endif
            <a href="{{ route($back) }}" class="ce-button soft">Close</a>
        </div>
    </section>
</div>

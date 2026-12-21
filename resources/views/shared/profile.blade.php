<div class="overlay">
    <section class="popup campus-profile">
        <a class="close" aria-label="Close" href="{{ route($back) }}"><x-icon name="close" /></a>
        @include('shared.campus-card')
        @if(!empty($fields))
            <dl class="campus-profile__details">
                @foreach($fields as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Not provided' }}</dd></div>
                @endforeach
            </dl>
        @endif
        <a href="{{ route($back) }}" class="ce-button soft">Close</a>
    </section>
</div>

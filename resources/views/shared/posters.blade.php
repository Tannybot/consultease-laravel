<div class="posters">
    @foreach($cards as [$text, $url, $art])
        <a href="{{ $url }}" class="poster">
            <span class="poster-index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
            <x-icon name="diagonal" />
            <span class="poster-label">{{ $text }}</span>
            <img src="{{ asset('img/arts/'.$art.'.svg') }}" width="210" height="224" alt="">
        </a>
    @endforeach
</div>

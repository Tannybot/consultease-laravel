<div class="posters">
    @foreach($cards as [$text, $url])
        <a href="{{ $url }}" class="poster" title="{{ $text }}">
            <span class="poster-index" aria-hidden="true">0{{ $loop->iteration }} <x-icon name="diagonal" /></span>
            <span class="poster-label">{{ $text }}</span>
            <img src="{{ asset('img/arts/'.['walk', 'orbit', 'tower'][$loop->index].'.svg') }}" width="210" height="224" alt="">
        </a>
    @endforeach
</div>

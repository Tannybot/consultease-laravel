<span class="ce-avatar">
    @if($picture)
        <img src="{{ asset('storage/'.$picture) }}" alt="">
    @else
        {{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}
    @endif
</span>

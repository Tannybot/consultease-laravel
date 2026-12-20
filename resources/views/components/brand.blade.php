<a class="ce-brand" href="{{ $href ?? url('/') }}">
    @if($outline ?? false)
        <svg width="36" height="36" viewBox="0 0 44 44" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" aria-hidden="true">
            <path d="M3 12a7 7 0 0 1 7-7h24a7 7 0 0 1 7 7v17a7 7 0 0 1-7 7H20l-10 6v-6a7 7 0 0 1-7-7z"/>
            <path d="M4 15h36M14 2v7m16-7v7m-14 15 4 4 9-9"/>
        </svg>
    @else
        <img src="{{ asset('img/mark.svg') }}" width="42" height="42" alt="">
    @endif
    <span>Consult<span>Ease</span></span>
</a>

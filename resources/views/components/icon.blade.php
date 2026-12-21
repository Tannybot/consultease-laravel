<svg class="ce-icon icon-{{ $name }}" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <use href="{{ asset('img/ui.svg') }}#{{ $name }}"></use>
    @if($name === 'bell')
        <path class="bell-clapper" d="M9 17.5a3 4 0 0 0 6 0Z" fill="#ffbe21" />
    @elseif($name === 'check')
        <path class="check-mark" d="m8.25 14 2.5 2.5 5-6" pathLength="1" stroke-width="2" />
    @elseif($name === 'eye')
        <path class="eye-slash" d="M3 3l18 18" pathLength="1" />
    @endif
</svg>

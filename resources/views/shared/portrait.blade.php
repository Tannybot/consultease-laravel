@if($person->profile_pic)
    <img src="{{ asset('storage/'.$person->profile_pic) }}" alt="">
@else
    @php
        $names = preg_split('/\s+/u', trim($portraitName), -1, PREG_SPLIT_NO_EMPTY);
        $initials = mb_substr($names[0] ?? '?', 0, 1);
        if (count($names) > 1) $initials .= mb_substr(end($names), 0, 1);
    @endphp
    {{ mb_strtoupper($initials) }}
@endif

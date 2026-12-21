@php
    $isFacultyCard = $cardRole === 'Faculty';
    $cardName = $isFacultyCard ? $person->facname : $person->sname;
    $cardId = $isFacultyCard ? 'F-'.$person->facid : 'S-'.$person->sid;
    $email = $isFacultyCard ? $person->facemail : $person->semail;
    $phone = $isFacultyCard ? $person->factel : $person->stel;
    $barcode = $isFacultyCard
        ? \App\Services\CampusBarcode::forFaculty($person->facid)
        : \App\Services\CampusBarcode::forStudent($person->sid);
    $emailParts = explode('@', $email, 2);
@endphp
<article class="campus-card" aria-label="{{ $cardRole }} ID card">
    <div class="campus-card__header">
        <div class="campus-card__brand">
            <img src="{{ asset('img/mark.svg') }}" width="26" height="26" alt="">
            ConsultEase
        </div>
        <div class="campus-card__portrait" aria-hidden="true">
            @include('shared.portrait', ['portraitName' => $cardName])
        </div>
    </div>
    <div class="campus-card__body">
        <h2>{{ $cardName }}</h2>
        <span class="campus-card__role">{{ $cardRole }}</span>
        <dl>
            <div><dt>{{ $cardRole }} ID</dt><dd>{{ $cardId }}</dd></div>
            @if($isFacultyCard)
                <div><dt>Subject</dt><dd>{{ $person->subject_name ?: 'Not provided' }}</dd></div>
            @endif
            <div>
                <dt>Email</dt>
                <dd title="{{ $email }}">{{ $emailParts[0] }}<wbr>{{ isset($emailParts[1]) ? '@'.$emailParts[1] : '' }}</dd>
            </div>
            <div><dt>Phone</dt><dd>{{ $phone ?: 'Not provided' }}</dd></div>
        </dl>
        <div class="campus-card__barcode">
            <svg viewBox="0 0 {{ $barcode['width'] }} 22" width="{{ $barcode['width'] * 2 }}" height="44"
                 aria-hidden="true" focusable="false" shape-rendering="crispEdges">
                <path d="{{ $barcode['path'] }}" fill="currentColor" />
            </svg>
            <span>Serial <strong>{{ $barcode['serial'] }}</strong></span>
        </div>
    </div>
</article>

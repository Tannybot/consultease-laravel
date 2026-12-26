@foreach($entries as $entry)
    @php
        $mine = $entry->sender === $role;
        $sent = \Illuminate\Support\Carbon::parse($entry->created_at);
    @endphp
    <article class="chat-entry {{ $mine ? 'is-mine' : '' }}" data-id="{{ $entry->id }}" aria-label="{{ $mine ? 'You' : $contact->name }}">
        <p dir="auto">{{ \Illuminate\Support\Facades\Crypt::decryptString($entry->body) }}</p>
        <time datetime="{{ $sent->toIso8601String() }}" title="{{ $sent->format('M j, Y · g:i A') }} Manila">{{ $sent->format($sent->isToday() ? 'g:i A' : 'M j · g:i A') }}</time>
    </article>
@endforeach

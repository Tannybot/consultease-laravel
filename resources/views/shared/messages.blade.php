@extends('layouts.workspace', ['page' => 'messages'])
@section('content')
<section class="panel">
    <form class="flow line" method="get">
        <label>{{ $role === 'student' ? 'Faculty' : 'Student' }}
            <select name="with" required>
                <option value="">Choose a conversation</option>
                @foreach($contacts as $person)
                    <option value="{{ $person->id }}" {{ $contact && $contact->id === $person->id ? 'selected' : '' }}>{{ $person->name }} · #{{ $person->id }} {{ $person->last_id ? '(Recent)' : '' }}</option>
                @endforeach
            </select>
        </label>
        <button class="ce-button">Open</button>
    </form>
    @if(!$enabled)<p>Sending messages is currently disabled.</p>@endif
    @if(!$contact)
        @forelse($contacts->whereNotNull('last_id') as $person)
            <a class="queue-row split" href="?with={{ $person->id }}">{{ $person->name }} · #{{ $person->id }} <x-icon name="right" /></a>
        @empty
            <p>No conversations yet.</p>
        @endforelse
    @endif
</section>
@if($contact)
    <section class="panel">
        <h2>{{ $contact->name }}</h2>
        @if($enabled)
            <form class="flow" action="{{ route($role.'.messages.send') }}" method="post">@csrf
                <input type="hidden" name="with" value="{{ $contact->id }}">
                <label>Private message<textarea name="body" required maxlength="3000"></textarea></label>
                <button class="ce-button">Send message</button>
            </form>
        @endif
        @forelse($items as $entry)
            <article class="queue-row">
                <p>{{ $entry->sender === $role ? 'You' : $contact->name }} · {{ $entry->created_at }}</p>
                <p class="prose">{{ \Illuminate\Support\Facades\Crypt::decryptString($entry->body) }}</p>
            </article>
        @empty
            <p>Messages are visible only to you and {{ $contact->name }}.</p>
        @endforelse
        @include('shared.pages')
    </section>
@endif
@endsection

<section class="chat-thread" aria-label="Conversation with {{ $contact->name }}" data-peer="{{ $contact->id }}"
         @if($items->onFirstPage()) data-latest @endif>
    <header class="chat-bar">
        <a class="chat-control chat-back" href="{{ route($role.'.messages') }}" aria-label="Back to chats" title="Back to chats"><x-icon name="arrow" /></a>
        <span class="chat-avatar" aria-hidden="true">@include('shared.portrait', ['person' => $contact, 'portraitName' => $contact->name])</span>
        <div class="chat-identity">
            <h2 title="{{ $contact->name }}">{{ $contact->name }}</h2>
            <small>{{ $role === 'student' ? 'Faculty' : 'Student' }} · #{{ $contact->id }}</small>
        </div>
        @include('shared.chat.actions')
    </header>
    <div class="chat-history" tabindex="0" aria-label="Message history">
        @if($items->nextPageUrl())
            <a class="chat-history-link" href="{{ $items->nextPageUrl() }}">Earlier messages</a>
        @else
            <div class="chat-intro">
                <span class="chat-avatar" aria-hidden="true">@include('shared.portrait', ['person' => $contact, 'portraitName' => $contact->name])</span>
                <strong>{{ $contact->name }}</strong>
                <small><x-icon name="lock" /> Only you and {{ $contact->name }} can see this chat.</small>
            </div>
        @endif
        <div class="chat-log" role="log" aria-label="Chat messages" aria-relevant="additions">
            @include('shared.chat.entries', ['entries' => $items->getCollection()->reverse()])
        </div>
        @if($items->previousPageUrl())
            <a class="chat-history-link" href="{{ $items->previousPageUrl() }}">Newer messages</a>
        @endif
    </div>
    <p class="chat-info" role="status" data-chat-status hidden></p>
    @if(!$items->onFirstPage())
        <a class="chat-history-link" href="{{ route($role.'.messages', ['with' => $contact->id]) }}">Return to latest messages</a>
    @elseif($enabled)
        <form class="chat-compose" action="{{ route($role.'.messages.send') }}" method="post">
            @csrf
            <input type="hidden" name="with" value="{{ $contact->id }}">
            <textarea name="body" rows="1" required maxlength="3000" aria-label="Private message" placeholder="Write a message…" autocomplete="off"></textarea>
            <button type="submit" title="Send message" aria-label="Send message"><x-icon name="send" /></button>
        </form>
    @else
        <p class="chat-info">Sending messages is currently disabled.</p>
    @endif
</section>

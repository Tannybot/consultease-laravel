<section class="chat-contacts" aria-label="Contacts">
    <header class="chat-bar">
        <h2>Chats</h2>
        @include('shared.chat.actions')
    </header>
    <label class="chat-search" hidden>
        <x-icon name="search" />
        <input type="search" aria-label="Find a contact" placeholder="Search by name or ID" autocomplete="off">
    </label>
    @if(!$enabled)<p class="chat-info">Sending messages is currently disabled.</p>@endif
    <div class="chat-list" data-last="{{ $contacts->first()->last_id ?? 0 }}">
        @foreach(['Recent', $role === 'student' ? 'Faculty' : 'Students'] as $group => $heading)
            @php $people = $group ? $contacts->whereNull('last_id') : $contacts->whereNotNull('last_id'); @endphp
            @if($people->isNotEmpty())
                <div class="chat-group">
                    <h3>{{ $heading }}</h3>
                    @foreach($people as $person)
                        <a class="chat-person" href="{{ route($role.'.messages', ['with' => $person->id]) }}"
                           @if($contact && $person->id === $contact->id) aria-current="true" @endif>
                            <span class="chat-avatar" aria-hidden="true">@include('shared.portrait', ['portraitName' => $person->name])</span>
                            <span class="chat-identity">
                                <strong>{{ $person->name }}</strong>
                                <small>{{ $role === 'student' ? 'Faculty' : 'Student' }} · #{{ $person->id }}</small>
                            </span>
                            @if($person->last_time)
                                @php $last = \Illuminate\Support\Carbon::parse($person->last_time); @endphp
                                <time datetime="{{ $last->toIso8601String() }}">{{ $last->format($last->isToday() ? 'g:i A' : 'M j') }}</time>
                            @else
                                <x-icon name="right" />
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        @endforeach
        @if($contacts->isEmpty())
            <div class="chat-welcome">
                <div class="chat-art"><x-icon name="messages" /></div>
                <h3>No contacts yet</h3>
                <p>{{ $role === 'student' ? 'Available faculty will appear here.' : 'Assigned students and students who message you will appear here.' }}</p>
            </div>
        @endif
        <p class="chat-info" data-no-results hidden>No matching contacts.</p>
    </div>
</section>

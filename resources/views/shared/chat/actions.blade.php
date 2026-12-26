@if($popup)
    <div class="chat-actions">
        <a class="chat-control" href="{{ route($role.'.messages', $contact ? ['with' => $contact->id] : []) }}"
           title="Open full page" aria-label="Open full page"><x-icon name="expand" /></a>
        <button type="button" class="chat-control" data-minimize title="Minimize" aria-label="Minimize chat"><x-icon name="minimize" /></button>
        <button type="button" class="chat-control" data-close-chat title="Close" aria-label="Close chat"><x-icon name="close" /></button>
    </div>
@endif

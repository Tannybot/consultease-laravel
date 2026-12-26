<form class="flow" method="post" action="{{ route('admin.announcements.edit') }}">@csrf
    @if($entry)<input type="hidden" name="id" value="{{ $entry->id }}">@endif
    <label>Audience<select name="audience">
        @foreach(['all'=>'Everyone','student'=>'Students','faculty'=>'Faculty'] as $key => $label)
            <option value="{{ $key }}" {{ optional($entry)->audience === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Title<input name="title" required maxlength="150" value="{{ $entry->title ?? '' }}"></label>
    <label>Notice<textarea name="body" required maxlength="4000">{{ $entry->body ?? '' }}</textarea></label>
    <button class="ce-button" name="action" value="{{ $entry ? 'edit' : 'publish' }}">{{ $entry ? 'Save notice' : 'Publish' }}</button>
</form>

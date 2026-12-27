<form method="post" action="{{ route('admin.catalog') }}" class="flow line">@csrf
    <input type="hidden" name="entity" value="{{ $entity }}">
    @if($entry)<input type="hidden" name="id" value="{{ $entry->id }}">@endif
    <label>{{ ucfirst($entity) }} name<input name="name" required maxlength="150" value="{{ $entry->name ?? $entry->sname ?? '' }}"></label>
    @if($entity === 'subject')
        <label>Course<select name="course_id">
            <option value="">Unassigned</option>
            @foreach($courses as $course)
                <option value="{{ $course->id }}" {{ optional($entry)->course_id == $course->id ? 'selected' : '' }}>{{ $course->name }}</option>
            @endforeach
        </select></label>
    @endif
    <button class="ce-button" name="action" value="{{ $entry ? 'edit' : 'create' }}">Save {{ $entity }}</button>
</form>
@if($entry)
    <form method="post" action="{{ route('admin.catalog') }}" data-confirm="Remove this unused {{ $entity }}?">@csrf
        <input type="hidden" name="entity" value="{{ $entity }}">
        <input type="hidden" name="id" value="{{ $entry->id }}">
        <button class="ce-button danger" name="action" value="remove">Remove {{ $entity }}</button>
    </form>
@endif

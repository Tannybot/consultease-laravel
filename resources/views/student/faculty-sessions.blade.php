<form method="POST" action="{{ route('student.schedule.filter') }}">
    @csrf
    <input type="hidden" name="search" value="{{ $person->facname }}">
    <input type="hidden" name="docid" value="{{ $person->facid }}">
    <button type="submit" class="ce-button">{{ $label ?? 'View sessions' }} <x-icon name="arrow" /></button>
</form>

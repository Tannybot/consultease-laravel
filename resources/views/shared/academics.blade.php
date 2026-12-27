@extends('layouts.workspace', ['page' => 'academics'])
@section('content')
<section class="panel">
    <h2>Subject assignments</h2>
    @if($role === 'admin')
        <form class="flow line" method="get">
            <label>Faculty<select name="facid" required>
                <option value="">Select faculty</option>
                @foreach($members as $person)
                    <option value="{{ $person->facid }}" {{ optional($member)->facid == $person->facid ? 'selected' : '' }}>{{ $person->facname }} · #{{ $person->facid }}</option>
                @endforeach
            </select></label>
            <button class="ce-button soft">View assignments</button>
        </form>
    @endif
    @if($member)
        <h3>{{ $member->facname }}</h3>
        @forelse($subjects->filter(fn ($s) => $s->id == $member->subject || $assigned->contains($s->id)) as $current)
            <p>{{ $current->sname }} {{ $current->id == $member->subject ? '(Primary)' : '' }} {{ optional($courses->firstWhere('id', $current->course_id))->name }}</p>
        @empty
            <p>No subjects assigned.</p>
        @endforelse
        @if($canAssign && $subjects->isNotEmpty())
            <details><summary>Edit assignments</summary>
                <form class="flow" method="post" action="{{ route($role.'.assign') }}">@csrf
                    @if($role === 'admin')<input type="hidden" name="facid" value="{{ $member->facid }}">@endif
                    <label>Primary subject<select name="primary" required>
                        @foreach($subjects as $option)
                            <option value="{{ $option->id }}" {{ $member->subject == $option->id ? 'selected' : '' }}>{{ $option->sname }}</option>
                        @endforeach
                    </select></label>
                    <fieldset class="checks"><legend>Additional subjects</legend>
                        @foreach($subjects as $option)
                            <label><input name="subjects[]" type="checkbox" value="{{ $option->id }}" {{ $assigned->contains($option->id) ? 'checked' : '' }}>{{ $option->sname }}</label>
                        @endforeach
                    </fieldset>
                    <button class="ce-button">Save assignments</button>
                </form>
            </details>
        @endif
    @endif
</section>
@if($role === 'admin')
    @foreach(['course' => $courses, 'subject' => $catalog] as $entity => $entries)
        <section class="panel">
            <h2>{{ ucfirst($entity) }}s</h2>
            @if($entity === 'subject')
                <form class="flow line" method="get">
                    <label>Subject search<input type="search" name="search" maxlength="150" value="{{ request('search') }}"></label>
                    <button class="ce-button soft">Search</button>
                    @if(request()->filled('search'))<a class="ce-link" href="{{ route($role.'.academics') }}">Clear</a>@endif
                </form>
            @endif
            <details><summary>Add {{ $entity }}</summary>
                @include('admin.catalog-form', ['entry' => null])
            </details>
            @forelse($entries as $entry)
                <details>
                    <summary>{{ $entry->name ?? $entry->sname }} {{ optional($courses->firstWhere('id', $entry->course_id ?? null))->name }}</summary>
                    @include('admin.catalog-form')
                </details>
            @empty
                <p>No matching {{ $entity }}s.</p>
            @endforelse
        </section>
    @endforeach
@endif
@endsection

<section class="ce-panel ce-filters">
    <div class="page-action-row">
        <h2 aria-live="polite"><x-icon :name="$isFaculty ? 'faculty' : 'users'" /> <span>{{ $isFaculty ? 'Faculty' : 'Student' }} directory (<span data-count>{{ $people->count() }}</span>)</span></h2>
        @if($isFaculty && $role === 'admin')
            <a href="{{ route('admin.faculty', ['action' => 'add', 'id' => 'none', 'error' => 0]) }}" class="btn"><x-icon name="plus" /> Add New Faculty</a>
        @elseif($role === 'admin')
            <a href="{{ route('admin.accounts', ['action' => 'add']) }}" class="btn"><x-icon name="plus" /> Add student</a>
        @endif
    </div>
    <form class="toolbar-search" role="search" action="{{ $path }}" method="POST">
        @csrf
        @php $searchLabel = $isFaculty ? 'Name, subject or email' : 'Search by name or email'; @endphp
        <input type="search" name="search" class="input-text" placeholder="{{ $searchLabel }}" aria-label="{{ $searchLabel }}" value="{{ request('search') }}" list="people" maxlength="255">
        <datalist id="people">
            @foreach($suggestions as $entry)
                <option value="{{ $isFaculty ? $entry->facname : $entry->sname }}"></option>
                <option value="{{ $isFaculty ? $entry->facemail : $entry->semail }}"></option>
            @endforeach
            @if($isFaculty)
                @foreach($people->pluck('subject_name')->filter()->unique() as $subjectName)
                    <option value="{{ $subjectName }}"></option>
                @endforeach
            @endif
        </datalist>
        <button class="ce-button" type="submit"><x-icon name="search" /> Search</button>
        @if(request()->filled('search'))
            <a class="ce-link" href="{{ $path }}">Clear</a>
        @endif
    </form>
    @if($isFaculty && $people->isNotEmpty())
        <div class="faculty-filter" role="group" aria-label="Filter by consultation day" hidden>
            <button type="button" aria-pressed="true" data-day="">Any day</button>
            @foreach($weekdays as $day => $dayName)
                <button type="button" aria-pressed="false" data-day="{{ $day }}" aria-label="{{ $dayName }}">{{ substr($dayName, 0, 3) }}</button>
            @endforeach
        </div>
    @endif
</section>
<div class="ce-directory{{ $isFaculty ? ' faculty-list' : '' }}">
    @forelse($people as $person)
        @if($isFaculty)
            @include('shared.faculty-entry')
            @continue
        @endif
        <article class="ce-person">
            @include('shared.avatar', ['picture' => $person->profile_pic, 'displayName' => $person->sname])
            <h2><a href="{{ $path }}?action=view&amp;id={{ $person->sid }}">{{ $person->sname }}</a></h2>
            <p>{{ $person->stel }}</p>
            <p>{{ $person->semail }}</p>
            <div class="ce-actions">
                <a class="ce-button soft" href="{{ route('admin.accounts', ['edit' => $person->sid]) }}"><x-icon name="edit" /> Edit student</a>
                <a class="ce-button soft" href="{{ route('admin.student', ['action' => 'view', 'id' => $person->sid]) }}">View profile <x-icon name="arrow" /></a>
            </div>
        </article>
    @empty
        <div class="ce-panel ce-empty">
            @if(request()->filled('search'))
                <img class="empty-art" src="{{ asset('img/arts/search-files.svg') }}" width="162" height="119" alt="">
                <h3>No matches</h3><p>Try another {{ $isFaculty ? 'name, subject or email' : 'name or email' }}.</p>
                <a href="{{ $path }}" class="ce-link">Clear search <x-icon name="arrow" /></a>
            @else
                <img class="empty-art" src="{{ asset('img/arts/directory.svg') }}" width="112" height="120" alt="">
                <h3>No {{ $isFaculty ? 'faculty members' : 'students' }} yet</h3>
                <p>Registered profiles will appear here.</p>
            @endif
        </div>
    @endforelse
    @if($isFaculty && $people->isNotEmpty())
        <div class="ce-panel ce-empty" hidden>
            <img class="empty-art" src="{{ asset('img/arts/search-files.svg') }}" width="162" height="119" alt="">
            <h3>No matching faculty</h3>
            <p>Try another search or consultation day.</p>
            <a href="{{ $path }}" class="ce-link">Clear filters <x-icon name="reset" /></a>
        </div>
    @endif
</div>

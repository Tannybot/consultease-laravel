<section class="ce-panel ce-filters">
    <div class="page-action-row">
        <h2><x-icon :name="$isFaculty ? 'faculty' : 'users'" /> {{ $isFaculty ? 'Faculty' : 'Student' }} directory ({{ $people->count() }})</h2>
    </div>
    <form class="toolbar-search" role="search" action="{{ $path }}" method="POST">
        @csrf
        <input type="search" name="search" class="input-text" placeholder="Search by name or email" aria-label="Search by name or email" value="{{ request('search') }}" list="people">
        <datalist id="people">
            @foreach($suggestions as $entry)
                <option value="{{ $isFaculty ? $entry->facname : $entry->sname }}"></option>
                <option value="{{ $isFaculty ? $entry->facemail : $entry->semail }}"></option>
            @endforeach
        </datalist>
        <button class="ce-button" type="submit"><x-icon name="search" /> Search</button>
        @if(request()->filled('search'))
            <a class="ce-link" href="{{ $path }}">Clear</a>
        @endif
    </form>
</section>
<div class="ce-directory">
    @forelse($people as $person)
        @php
            $personName = $isFaculty ? $person->facname : $person->sname;
            $personId = $isFaculty ? $person->facid : $person->sid;
        @endphp
        <article class="ce-person">
            <span class="ce-avatar">
                @if($person->profile_pic)
                    <img src="{{ asset('storage/'.$person->profile_pic) }}" alt="">
                @else
                    {{ mb_strtoupper(mb_substr($personName, 0, 1)) }}
                @endif
            </span>
            <h2><a href="{{ $path }}?action=view&amp;id={{ $personId }}">{{ $personName }}</a></h2>
            <p>{{ $isFaculty ? ($subjects->get($person->subject)->sname ?? $person->subject) : $person->stel }}</p>
            <p>{{ $isFaculty ? $person->facemail : $person->semail }}</p>
            <div class="ce-actions">
                @if($isFaculty)
                    <a href="{{ route('student.faculty', ['action' => 'availability', 'id' => $personId, 'name' => $personName]) }}" class="ce-button soft">Availability</a>
                    <form method="POST" action="{{ route('student.schedule.filter') }}">
                        @csrf
                        <input type="hidden" name="search" value="{{ $personName }}">
                        <button type="submit" class="ce-button">Book Now</button>
                    </form>
                @else
                    <a class="ce-button soft" href="{{ route('admin.student', ['action' => 'view', 'id' => $personId]) }}">View profile <x-icon name="arrow" /></a>
                @endif
            </div>
        </article>
    @empty
        <div class="ce-panel ce-empty">
            @if(request()->filled('search'))
                <img class="empty-art" src="{{ asset('img/arts/search-files.svg') }}" width="162" height="119" alt="">
                <h3>No matches</h3><p>Try searching with another name or email.</p>
                <a href="{{ $path }}" class="ce-link">Clear search <x-icon name="arrow" /></a>
            @else
                <img class="empty-art" src="{{ asset('img/arts/directory.svg') }}" width="112" height="120" alt="">
                <h3>No {{ $isFaculty ? 'faculty members' : 'students' }} yet</h3>
                <p>Registered profiles will appear here.</p>
            @endif
        </div>
    @endforelse
</div>

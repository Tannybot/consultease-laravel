@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'settings'])

@section('content')
@include('shared.settings', [
    'role' => 'faculty',
    'account' => $faculty,
    'accountName' => $faculty->facname,
    'accountId' => $faculty->facid,
    'email' => $faculty->facemail,
    'options' => [
        ['eye', 'view', 'View profile', 'Review your contact details and campus ID.'],
        ['edit', 'edit', 'Edit profile', 'Update your information, photo, or password.'],
        ['clock', 'availability', 'Availability', 'Set your weekly consultation hours.'],
        ['history', 'history', 'Booking history', 'Review past consultations and export a CSV file.'],
    ],
])
@endsection

@section('dialogs')
@if($action=='drop')
    @include('shared.delete-account', ['role' => 'faculty', 'name' => $faculty->facname, 'accountId' => $faculty->facid])
@elseif($action=='view')
    @include('shared.profile', [
        'type' => 'Faculty',
        'person' => $faculty,
        'name' => $faculty->facname,
        'back' => 'faculty.settings',
        'fields' => [
            'Faculty ID' => 'F-'.$faculty->facid,
            'Subject' => optional($subjects->firstWhere('id', (int) $faculty->subject))->sname ?? $faculty->subject,
            'Telephone' => $faculty->factel,
            'Email' => $faculty->facemail,
        ],
    ])
@elseif($action=='availability')
        @php
            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        @endphp
        <div id="popup1" class="overlay avail-popup">
                <div class="popup">
                    <a class="close" aria-label="Close" href="{{ url('/faculty/settings') }}"><x-icon name="close" /></a>
                    <h2 class="avail-title"><x-icon name="clock" /> Set Your Availability</h2>
                    <p class="avail-subtitle">Use Manila time. Clear both times to remove a slot.</p>
                    @if($errors->any())
                        <div role="alert" class="status-banner status-banner--error">{{ $errors->first() }}</div>
                    @endif
                    <form action="{{ route('faculty.settings.edit') }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="update_availability">
                        <input type="hidden" value="{{ $faculty->facid }}" name="facid">
                        <div class="avail-grid">
                            @for($d=1; $d<=7; $d++)
                                @php
                                    $day_name = $days[$d-1];
                                    $slots = $availabilities[$d] ?? [['start_time' => '', 'end_time' => '']];
                                    $starts = old("start_time.$d");
                                    $ends = old("end_time.$d");
                                    if (is_array($starts) && is_array($ends) && count($starts) === count($ends) && $starts) {
                                        $slots = array_map(static fn ($start, $end) => [
                                            'start_time' => is_string($start) ? $start : '',
                                            'end_time' => is_string($end) ? $end : '',
                                        ], array_values($starts), array_values($ends));
                                    }
                                @endphp
                                <div class="day-card" role="group" aria-label="{{ $day_name }}">
                                    <div class="day-name">
                                        {{ $day_name }}
                                        <button class="add-slot" type="button" aria-label="Add time for {{ $day_name }}" hidden><x-icon name="plus" /> Add time</button>
                                    </div>
                                    @foreach($slots as $index => $slot)
                                        <div class="time-row">
                                            <div class="time-field">
                                                <label for="start-{{ $d }}-{{ $index }}">Start</label>
                                                <input id="start-{{ $d }}-{{ $index }}" type="time" step="1" name="start_time[{{ $d }}][]" value="{{ $slot['start_time'] }}">
                                            </div>
                                            <div class="time-field">
                                                <label for="end-{{ $d }}-{{ $index }}">End</label>
                                                <input id="end-{{ $d }}-{{ $index }}" type="time" step="1" name="end_time[{{ $d }}][]" value="{{ $slot['end_time'] }}">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endfor
                        </div>
                        <div class="avail-actions">
                            <input type="reset" value="Reset" class="btn-avail-reset">
                            <input type="submit" value="Save Availability" class="btn-avail-save">
                        </div>
                    </form>
            </div>
        </div>
    @elseif($action=='history')
        <div id="popup1" class="overlay history-popup">
                <div class="popup">
                    <a class="close" aria-label="Close" href="{{ url('/faculty/settings') }}"><x-icon name="close" /></a>
                    <h2 class="history-title"><x-icon name="history" /> Booking History</h2>
                    @if($errors->any())
                        <div role="alert" class="status-banner status-banner--error">{{ $errors->first() }}</div>
                    @endif
                    <div class="history-filters">
                        <form method="POST" action="{{ url('/faculty/settings') }}">
                            @csrf
                            <input type="hidden" name="action" value="history">
                            <input type="hidden" name="id" value="{{ $faculty->facid }}">
                            <div class="filter-group">
                                <label for="filter-From">From Date</label>
                                <input id="filter-From" type="date" name="from_date" value="{{ $request->input('from_date', '') }}">
                            </div>
                            <div class="filter-group">
                                <label for="filter-To">To Date</label>
                                <input id="filter-To" type="date" name="to_date" value="{{ $request->input('to_date', '') }}">
                            </div>
                            <div class="filter-group">
                                <label for="filter-Booking">Booking Type</label>
                                <select id="filter-Booking" name="subject">
                                    <option value="">All Types</option>
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}" {{ $request->input('subject') == $sub->id ? 'selected' : '' }}>{{ $sub->sname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="filter-actions">
                                <button type="submit" class="btn-filter-history"><x-icon name="filter" /> Apply Filter</button>
                                <button type="button" class="btn-download" onclick="downloadCSV()"><x-icon name="download" /> Export CSV</button>
                            </div>
                        </form>
                    </div>
                    <div class="ce-table-scroll" tabindex="0" role="region" aria-label="Booking history">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col"><button type="button" onclick="sortTable(0)">Booking ID <x-icon name="sort" /><x-icon name="up" /></button></th>
                                <th scope="col"><button type="button" onclick="sortTable(1)">Date <x-icon name="sort" /><x-icon name="up" /></button></th>
                                <th scope="col"><button type="button" onclick="sortTable(2)">Time <x-icon name="sort" /><x-icon name="up" /></button></th>
                                <th scope="col"><button type="button" onclick="sortTable(3)">Session <x-icon name="sort" /><x-icon name="up" /></button></th>
                                <th scope="col"><button type="button" onclick="sortTable(4)">Subject <x-icon name="sort" /><x-icon name="up" /></button></th>
                                <th scope="col"><button type="button" onclick="sortTable(5)">Status <x-icon name="sort" /><x-icon name="up" /></button></th>
                            </tr>
                        </thead>
                        <tbody id="booking-table">
                            @if(count($bookings) === 0)
                                <tr><td colspan="6"><div class="history-empty">
                                    <img class="empty-art" src="{{ asset('img/arts/archive.svg') }}" width="104" height="111" alt="">
                                    <p>No booking records found</p>
                                </div></td></tr>
                            @else
                                @foreach($bookings as $booking)
                                    @php $sc = strtolower($booking->status); @endphp
                                    <tr>
                                        <td data-label="Booking ID"><strong>#{{ $booking->appoid }}</strong></td>
                                        <td data-label="Date">{{ $booking->appodate }}</td>
                                        <td data-label="Time">{{ $booking->scheduletime }}</td>
                                        <td data-label="Session">{{ $booking->title }}</td>
                                        <td data-label="Subject">{{ $booking->subject_name }}</td>
                                        <td data-label="Status"><span class="status-badge {{ $sc }}">{{ $booking->status }}</span></td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                    </div>
            </div>
        </div>
    @elseif($action=='edit')
        @php
            $errorlist = [
                '1' => 'This email address is already in use.',
                '2' => 'Enter the same password in both fields.',
                '3' => 'Please provide a valid subject.',
                '4' => '',
                '0' => '',
            ];
        @endphp
        @if($error_1 != '4')
        <div id="popup1" class="overlay">
                <div class="popup">
                <a class="close" aria-label="Close" href="{{ route('faculty.settings') }}"><x-icon name="close" /></a>
                <h2>Edit profile</h2>
                @if($errors->any())
                    <div class="status-banner status-banner--error" role="alert">{{ $errors->first() }}</div>
                @elseif(!empty($errorlist[$error_1]))
                    <div class="status-banner status-banner--error" role="alert">{{ $errorlist[$error_1] }}</div>
                @endif
                <form class="auth-form" method="POST" action="{{ route('faculty.settings.edit') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" value="{{ $faculty->facid }}" name="id00">
                    <input type="hidden" name="oldemail" value="{{ $faculty->facemail }}">
                    <div class="app-form-grid">
                        <label class="auth-field">Name
                            <input type="text" name="name" class="input-text" value="{{ is_scalar(old('name')) ? old('name') : $faculty->facname }}" required>
                        </label>
                        <label class="auth-field">Email address
                            <input type="email" name="email" class="input-text" value="{{ is_scalar(old('email')) ? old('email') : $faculty->facemail }}" required>
                        </label>
                        <label class="auth-field">Telephone
                            <input type="tel" name="Tele" class="input-text" value="{{ is_scalar(old('Tele')) ? old('Tele') : $faculty->factel }}" required>
                        </label>
                        <label class="auth-field">Subject
                            <input type="text" name="spec" class="input-text" list="faculty-subject-options" value="{{ is_scalar(old('spec')) ? old('spec') : optional($subjects->firstWhere('id', (int) $faculty->subject))->sname ?? $faculty->subject }}" required>
                        </label>
                        <datalist id="faculty-subject-options">
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->sname }}"></option>
                            @endforeach
                        </datalist>
                        <label class="auth-field full">Profile photo
                            <input type="file" name="profile_pic" class="input-text" accept="image/*">
                        </label>
                        <label class="auth-field">Password
                            <input type="password" name="password" class="input-text" autocomplete="new-password" required>
                        </label>
                        <label class="auth-field">Confirm password
                            <input type="password" name="cpassword" class="input-text" autocomplete="new-password" required>
                        </label>
                    </div>
                    <div class="app-form-actions">
                        <input type="reset" class="btn btn-primary-soft" value="Reset">
                        <input type="submit" class="btn btn-primary" value="Save changes">
                    </div>
                </form>
                </div>
        </div>
        @else
            @include('shared.profile-updated', ['back' => 'faculty.settings'])
        @endif
    @endif

<script>

function sortTable(column) {
    const table = document.querySelector('.history-table');
    const heading = table.tHead.rows[0].cells[column];
    const descending = heading.getAttribute('aria-sort') === 'ascending';
    table.querySelector('[aria-sort]')?.removeAttribute('aria-sort');
    heading.setAttribute('aria-sort', descending ? 'descending' : 'ascending');
    const body = table.tBodies[0];
    const rows = Array.from(body.rows);
    const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });
    rows.sort((a, b) => {
        const order = collator.compare(a.cells[column].textContent, b.cells[column].textContent);
        return descending ? -order : order;
    });
    body.append(...rows);
}

function downloadCSV() {
    const rows = Array.from(document.querySelector('.history-table').rows);
    function csvCell(cell) {
        const text = cell.textContent.trim();
        // Spreadsheet applications can interpret quoted user text as a formula.
        const literal = /^[=+@\-]/.test(text) ? "'" + text : text;
        return '"' + literal.replaceAll('"', '""') + '"';
    }
    const csv = rows.filter(row => row.cells.length === 6)
        .map(row => Array.from(row.cells, csvCell).join(',')).join('\r\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    link.download = 'booking_history.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}

</script>
@endsection

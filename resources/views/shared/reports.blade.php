@extends('layouts.workspace', ['page'=>'reports'])
@section('content')
<section class="panel">
    <header class="split"><h2>{{ $role === 'admin' ? 'College activity' : 'My activity' }}</h2>
        <a class="ce-button soft" href="{{ route($role.'.reports', ['month'=>$from->format('Y-m'), 'period'=>request('period') ?: 'month', 'export'=>'csv']) }}"><x-icon name="download" /> Export CSV</a>
    </header>
    <form class="flow line" method="get">
        <label>Start month<input type="month" required name="month" value="{{ $from->format('Y-m') }}"></label>
        <label>Period<select name="period">
            <option value="month">Month</option>
            <option value="semester" {{ request('period') === 'semester' ? 'selected' : '' }}>Semester (6 months)</option>
        </select></label>
        <button class="ce-button">Generate report</button>
    </form>
    <p>{{ $from->format('M j, Y') }} through {{ $until->subDay()->format('M j, Y') }} · Manila</p>
    @php
        $concernTotals = array_intersect_key($summary, array_flip(['Concerns received', 'Resolved or closed', 'Escalated', 'Confidential']));
        $appointmentTotals = array_diff_key($summary, $concernTotals);
    @endphp
    <div class="report-summary">
        <div>
            <h3>Appointments by session date</h3>
            <dl class="figures">
                @foreach($appointmentTotals as $key => $value)
                    <div><dt>{{ $key }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div>
            @if($concernTotals)
                <h3>Concerns by submission date</h3>
                <dl class="figures">
                    @foreach($concernTotals as $key => $value)
                        <div><dt>{{ $key }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p>Counts reflect the current status of each concern.</p>
            @endif
            <h3>Student ratings ({{ $ratings->total }})</h3>
            <p>{{ $ratings->total ? number_format($ratings->score, 1).' out of 5' : 'No ratings for this period.' }}</p>
        </div>
    </div>
</section>
@if($trends)
    <section class="panel">
        <h2>Resolution by intake month</h2>
        @foreach($trends as $label => $row)
            <label class="chart">{{ $label }} · {{ $row->resolved }} of {{ $row->total }} resolved or closed
                <progress value="{{ $row->resolved }}" max="{{ max(1,$row->total) }}"></progress>
            </label>
        @endforeach
    </section>
    <section class="panel">
        <h2>Faculty response rate</h2>
        <p>Share of assigned concerns with a faculty update, including referrals.</p>
        @forelse($responses as $row)
            <label class="chart">{{ $row->facname }} · {{ $row->answered }}/{{ $row->total }} ({{ round(100*$row->answered/$row->total) }}%)
                <progress value="{{ $row->answered }}" max="{{ $row->total }}"></progress>
            </label>
        @empty
            <p>No assigned concerns for this period.</p>
        @endforelse
    </section>
@endif
@endsection

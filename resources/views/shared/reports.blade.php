@extends('layouts.workspace', ['page'=>'reports'])
@section('content')
<section class="panel">
    <header class="split"><h2>{{ $role === 'admin' ? 'College activity' : 'My activity' }}</h2>
        <a class="ce-link" href="{{ route($role.'.reports', ['month'=>$from->format('Y-m'), 'period'=>request('period') ?: 'month', 'export'=>'csv']) }}">Export CSV</a>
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
    <p>Appointments by session date. Concerns by submission date and current status.</p>
    <div class="figures">
        @foreach($summary as $key => $value)
            <div><p>{{ $key }}</p><strong>{{ $value }}</strong></div>
        @endforeach
        <div><p>Student ratings ({{ $ratings->total }})</p><strong>{{ $ratings->total ? number_format($ratings->score, 1).'/5' : '—' }}</strong></div>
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
        <p>Assigned concerns with at least one faculty update, including referrals, divided by assigned concerns in this view.</p>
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

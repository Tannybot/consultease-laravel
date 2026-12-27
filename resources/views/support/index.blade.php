@extends('layouts.workspace', ['page' => 'concerns'])
@section('content')
<section class="panel">
    <div class="split">
        <h2>{{ $role === 'admin' ? 'Dean queue' : 'Concern history' }}</h2>
        <div class="line">
            @if($role === 'student')
                <a class="ce-button" href="?new=faculty">New concern</a>
                <a class="ce-button soft" href="?new=dean"><x-icon name="shield" /> Confidential report to Dean</a>
            @endif
        </div>
    </div>
    <form class="flow line" method="get">
        @if($role === 'admin')
            <label>Queue<select name="queue">
                <option value="">All assigned</option>
                @foreach(['confidential','escalated'] as $queue)
                    <option value="{{ $queue }}" {{ request('queue') === $queue ? 'selected' : '' }}>{{ ucfirst($queue) }}</option>
                @endforeach
            </select></label>
        @endif
        <label>Status<select name="status">
            <option value="">All statuses</option>
            @foreach(\App\Services\Concerns::STATUS as $state)
                <option value="{{ $state }}" {{ request('status') === $state ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$state)) }}</option>
            @endforeach
        </select></label>
        <button class="ce-button soft">Filter</button>
        @if(request()->filled('status') || request()->filled('queue'))
            <a class="ce-link" href="{{ route($role.'.concerns') }}">Clear</a>
        @endif
    </form>
    @forelse($items as $item)
        <a class="split queue-row" href="{{ route($role.'.concerns', ['id' => $item->id]) }}">
            <div><strong>#{{ $item->id }} · {{ $item->confidential ? 'Confidential report' : $item->category }}</strong>
                <p>{{ $item->dean_ref ? 'Dean' : 'Faculty' }} · Updated {{ $item->updated_at }}</p>
            </div>
            <span class="state" data-state="{{ $item->status }}">{{ str_replace('_',' ',$item->status) }} <x-icon name="right" /></span>
        </a>
    @empty
        <p>No concerns in this view.</p>
    @endforelse
</section>
@include('shared.pages')
@endsection

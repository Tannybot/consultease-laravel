@extends('layouts.workspace', ['role' => 'admin', 'page' => 'audit'])
@section('content')
<section class="panel">
    <h2>Activity history</h2>
    <form class="flow line" method="get">
        <label>Event<input name="event" type="search" maxlength="64" value="{{ request('event') }}"></label>
        <label>Date<input name="day" type="date" value="{{ request('day') }}"></label>
        <button class="ce-button">Filter</button>
        <a class="ce-link" href="{{ route('admin.audit') }}">Clear</a>
    </form>
    @forelse($items as $entry)
        <article class="queue-row split">
            <div>
                <strong>{{ $entry->event }}</strong>
                <p>{{ ucfirst($entry->actor) }} #{{ substr($entry->actor_ref,0,10) }} @if($entry->record_id) · Record #{{ $entry->record_id }}@endif</p>
            </div>
            <time>{{ $entry->created_at }}</time>
        </article>
    @empty
        <p>No matching activity.</p>
    @endforelse
</section>
@include('shared.pages')
@endsection

@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'availability'])
@section('content')
<section class="panel">
    <header class="split"><h2>Publish a session</h2><a class="ce-link" href="{{ route('faculty.settings', ['action' => 'availability']) }}">Edit weekly hours</a></header>
    <form class="flow" method="post">@csrf
        <label>Public session title<input name="title" required maxlength="255"></label>
        <div class="line">
            <label>Date<input type="date" name="date" required min="{{ date('Y-m-d') }}"></label>
            <label>Start in Manila<input type="time" name="time" required></label>
            <label>Seats<input type="number" name="nop" required min="1" value="1"></label>
        </div>
        <button class="ce-button" name="action" value="publish">Publish session</button>
    </form>
</section>
<section class="panel">
    <header class="split"><h2>Blocked dates</h2></header>
    <form class="flow line" method="post">@csrf
        <label>Day off<input type="date" name="date" required min="{{ date('Y-m-d') }}"></label>
        <button class="ce-button soft" name="action" value="block">Block date</button>
    </form>
    @forelse($blocks as $block)
        <form class="line" method="post">@csrf
            <input type="hidden" name="date" value="{{ $block->day }}">
            <span>{{ $block->day }}</span>
            <button class="ce-link" name="action" value="unblock">Restore availability</button>
        </form>
    @empty
        <p>No upcoming dates blocked.</p>
    @endforelse
</section>
@endsection

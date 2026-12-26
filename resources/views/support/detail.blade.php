@extends('layouts.workspace', ['page' => 'concerns'])
@section('content')
<section class="panel">
    <a class="ce-link" href="{{ route($role.'.concerns') }}">All concerns</a>
    <header class="split">
        <h2>#{{ $case->id }} · {{ $case->category }}</h2>
        <span class="state" data-state="{{ $case->status }}">{{ str_replace('_',' ',$case->status) }}</span>
    </header>
    <p>{{ $studentName }} · {{ $case->confidential ? 'Confidential · ' : '' }}Assigned to {{ $case->dean_ref ? 'Dean' : $facultyName }}</p>
    @if($case->appoid && $role !== 'admin')
        <a class="ce-link" href="{{ route($role.'.consultations', ['id' => $case->appoid]) }}">Related appointment #{{ $case->appoid }}</a>
    @endif
    @if($attached)<a class="ce-link" href="{{ route($role.'.concerns.file', ['id' => $case->id]) }}">Download supporting image</a>@endif
    @foreach($entries as $entry)
        <article class="queue-row">
            <p>{{ $entry->actor === 'admin' ? 'Dean' : ucfirst($entry->actor) }} · {{ $entry->created_at }} · {{ str_replace('_',' ',$entry->status) }}</p>
            @if($entry->action === 'resolve')<h3>Resolution</h3>@endif
            <p class="prose">{{ \Illuminate\Support\Facades\Crypt::decryptString($entry->body) }}</p>
        </article>
    @endforeach
</section>
@if($actions)
    @php
        $labels = ['reply'=>'Reply','start'=>'Start review','resume'=>'Resume review','ask'=>'Request information',
            'refer'=>'Refer to Dean','escalate'=>'Escalate to Dean','resolve'=>'Record resolution','close'=>'Close concern','reopen'=>'Reopen concern'];
    @endphp
    <section class="panel">
        <h2>Post an update</h2>
        @if(isset($actions['refer']) || isset($actions['escalate']))
            <p>Referral moves this history to the Dean and ends faculty access.</p>
        @endif
        <form class="flow" action="{{ route($role.'.concerns.update') }}" method="post">@csrf
            <input name="id" type="hidden" value="{{ $case->id }}">
            <input name="status" type="hidden" value="{{ $case->status }}">
            <label>Action<select name="action" required>
                @foreach($actions as $key => $state)<option value="{{ $key }}">{{ $labels[$key] }}</option>@endforeach
            </select></label>
            <label>Response, reason or resolution<textarea name="body" maxlength="6000" required></textarea></label>
            <button class="ce-button" type="submit">Save update</button>
        </form>
    </section>
@endif
@endsection

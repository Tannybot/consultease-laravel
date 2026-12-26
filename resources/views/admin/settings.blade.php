@extends('layouts.workspace', ['role' => 'admin', 'page' => 'settings'])

@section('content')
<section class="ce-panel ce-profile">
    <div class="ce-tile"><x-icon name="shield" /></div>
    <div>
        <p class="ce-kicker">Administrator</p>
        <h2>{{ $admin->aemail }}</h2>
        <p>Manage student and faculty records, consultation sessions, and bookings.</p>
    </div>
    <img class="admin-art" src="{{ asset('img/arts/tower.svg') }}" width="160" height="171" alt="">
</section>
<section class="panel">
    <h2>College permissions</h2>
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    @php($permissions = DB::table('college_settings')->pluck('enabled','setting'))
    @foreach(\App\Services\College::OPTIONS as $key => $label)
        @continue($key === 'messaging' && !config('college.support'))
        @php($enabled = $permissions->get($key, true))
        <form class="queue-row split" method="post" action="{{ route('admin.permissions') }}" data-confirm="Change this permission for the whole college?">@csrf
            <input type="hidden" name="setting" value="{{ $key }}">
            <strong>{{ $label }}</strong>
            <button class="ce-button soft" name="enabled" value="{{ $enabled ? 0 : 1 }}">{{ $enabled ? 'Disable' : 'Enable' }}</button>
        </form>
    @endforeach
</section>
@endsection

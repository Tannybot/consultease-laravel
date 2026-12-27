@extends('layouts.workspace', ['role' => 'admin', 'page' => 'settings'])

@section('content')
<section class="ce-panel ce-profile">
    <div class="ce-tile"><x-icon name="shield" /></div>
    <div>
        <p class="ce-kicker">Administrator</p>
        <h2>{{ $admin->aemail }}</h2>
    </div>
    <img class="admin-art" src="{{ asset('img/arts/tower.svg') }}" width="160" height="171" alt="">
</section>
<section class="panel">
    <h2>College permissions</h2>
    @php($permissions = DB::table('college_settings')->pluck('enabled','setting'))
    @foreach(\App\Services\College::OPTIONS as $key => $label)
        @continue($key === 'messaging' && !config('college.support'))
        @php($enabled = $permissions->get($key, true))
        <form class="queue-row split" method="post" action="{{ route('admin.permissions') }}" data-confirm="Change this permission for the whole college?">@csrf
            <input type="hidden" name="setting" value="{{ $key }}">
            <div class="line"><strong>{{ $label }}</strong>
                <span class="state" data-state="{{ $enabled ? 'enabled' : 'disabled' }}">{{ $enabled ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <button class="ce-button soft" aria-label="{{ $enabled ? 'Disable' : 'Enable' }} {{ $label }}" name="enabled" value="{{ $enabled ? 0 : 1 }}">{{ $enabled ? 'Disable' : 'Enable' }}</button>
        </form>
    @endforeach
</section>
@endsection

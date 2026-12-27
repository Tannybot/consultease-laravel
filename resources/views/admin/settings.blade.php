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
<section class="panel" aria-labelledby="support-title">
    <div class="split">
        <h2 id="support-title">Concerns and private messages</h2>
        <span class="state" data-state="{{ $supportEnabled ? 'enabled' : 'disabled' }}">{{ $supportEnabled ? 'Enabled' : 'Disabled' }}</span>
    </div>
    @if($canManageSupport)
        <p>Students can contact faculty or send a confidential report directly to you. You can control new messages separately under College permissions.</p>
        <form class="flow" method="post" action="{{ route('admin.permissions') }}"
              data-confirm="Change access to concerns and messages for the whole college?">
            @csrf
            <input type="hidden" name="setting" value="support">
            @if($supportEnabled)
                <p>Disabling access hides existing conversations and concerns for everyone. Records are retained.</p>
            @else
                <div class="checks">
                    <label><input type="checkbox" name="approval" value="1" required>
                        I confirm the college has approved private messaging, confidential reports and file retention.</label>
                </div>
            @endif
            <button class="ce-button" name="enabled" value="{{ $supportEnabled ? 0 : 1 }}">{{ $supportEnabled ? 'Disable support' : 'Enable support' }}</button>
        </form>
    @elseif($managed)
        <p>Only the designated Dean can change access. Ask the site operator to verify the Dean account if needed.</p>
    @else
        <p>The site operator controls access. To let the Dean change it here, the operator can set <code>COLLEGE_SUPPORT_ENABLED=managed</code> and verify the Dean account.</p>
    @endif
</section>
<section class="panel">
    <h2>College permissions</h2>
    @foreach(\App\Services\College::OPTIONS as $key => $label)
        @continue($key === 'messaging' && !$supportEnabled)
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

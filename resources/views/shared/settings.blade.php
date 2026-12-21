@if(session('success'))
    <div class="status-banner status-banner--success" role="status">{{ session('success') }}</div>
@endif
@if(session('error') || $errors->any())
    <div class="status-banner status-banner--error" role="alert">{{ session('error') ?? $errors->first() }}</div>
@endif
<section class="settings-layout">
    <div class="ce-profile">
        <div class="ce-avatar">
            @if($account->profile_pic)
                <img src="{{ asset('storage/'.$account->profile_pic) }}" alt="">
            @else
                {{ mb_strtoupper(mb_substr($accountName, 0, 1)) }}
            @endif
        </div>
        <div>
            <p class="ce-kicker">{{ $role }} profile</p>
            <h2>{{ $accountName }}</h2>
            <p>{{ $email }}</p>
        </div>
        <img class="profile-art" src="{{ asset('img/arts/directory.svg') }}" width="210" height="224" alt="">
    </div>
    <div class="settings-options">
        @foreach($options as [$symbol, $key, $label, $explanation])
            <a class="ce-setting" href="{{ route($role.'.settings', ['action' => $key, 'id' => $accountId, 'error' => 0]) }}">
                <span class="ce-tile"><x-icon :name="$symbol" /></span>
                <span><strong>{{ $label }}</strong><small>{{ $explanation }}</small></span>
                <x-icon name="right" />
            </a>
        @endforeach
    </div>
    <div class="settings-security">
        @php $enabled = $webuser && $webuser->google_2fa_enabled; @endphp
        <form class="ce-setting" method="POST" action="{{ route($enabled ? 'google.2fa.disable' : 'google.2fa.enable') }}">
            @csrf
            <span class="ce-tile"><x-icon name="shield" /></span>
            <span>
                <strong>Google two-factor authentication</strong>
                <small>{{ $enabled ? 'Enabled. Sign-in requires your linked Google account.' : 'Add a Google verification step when you sign in.' }}</small>
            </span>
            <button type="submit" class="ce-button soft">{{ $enabled ? 'Disable' : 'Enable' }}</button>
        </form>
        <a class="ce-setting ce-danger" href="{{ route($role.'.settings', ['action' => 'drop', 'id' => $accountId, 'name' => $accountName]) }}">
            <span class="ce-tile"><x-icon name="trash" /></span>
            <span><strong>Delete account</strong><small>Review the details before permanently deleting your account.</small></span>
            <x-icon name="right" />
        </a>
    </div>
</section>

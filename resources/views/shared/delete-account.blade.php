<div class="overlay">
    <div class="popup">
        <a class="close" aria-label="Close" href="{{ route($role.'.settings') }}"><x-icon name="close" /></a>
        <h2>Delete your account?</h2>
        <p>This will permanently delete the account for <strong>{{ $name }}</strong>.</p>
        <form class="ce-actions" method="POST" action="{{ route($role.'.settings.delete') }}">
            @csrf
            <input type="hidden" name="id" value="{{ $accountId }}">
            <button type="submit" class="ce-button destructive">Yes, delete</button>
            <a href="{{ route($role.'.settings') }}" class="ce-button soft">Keep account</a>
        </form>
    </div>
</div>

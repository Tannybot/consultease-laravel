<div class="overlay">
    <div class="popup">
        <a class="close" aria-label="Close" href="{{ route($back) }}"><x-icon name="close" /></a>
        <h2>Profile updated</h2>
        <p>If you changed your email, please log out and sign back in using your new address.</p>
        <form class="ce-actions" action="{{ route('logout') }}" method="POST">
            @csrf
            <a href="{{ route($back) }}" class="ce-button">OK</a>
            <button type="submit" class="ce-button soft">Log out</button>
        </form>
    </div>
</div>

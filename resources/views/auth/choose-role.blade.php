<form action="{{ url('/signup/role') }}" method="POST" class="auth-form">
    @csrf
    @if($withEmail ?? false)
        <div>
            <label for="newemail">Email address</label>
            <input id="newemail" class="input-text" type="email" name="newemail" autocomplete="email" maxlength="255" value="{{ is_string(old('newemail')) ? old('newemail') : '' }}" required>
        </div>
    @endif
    <label class="role-card">
        <x-icon name="cap" />
        <span>Student<small>Find faculty and book consultations.</small></span>
        <input type="radio" name="role" value="student" required>
    </label>
    <label class="role-card">
        <x-icon name="faculty" />
        <span>Faculty<small>Set your hours and manage sessions.</small></span>
        <input type="radio" name="role" value="faculty" required>
    </label>
    <button type="submit" class="ce-button">Continue <x-icon name="arrow" /></button>
</form>
<p class="auth-footer">Already registered? <a class="ce-link" href="{{ route('login') }}">Sign in</a></p>

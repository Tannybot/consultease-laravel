@extends('layouts.access', [
    'wide' => true,
    'title' => 'Student sign up',
    'tag' => 'Create an account',
    'intro' => 'Use at least 8 characters for your password.',
])

@section('content')
    <form action="{{ route('signup.student') }}" method="POST" class="auth-form">
        @csrf

        <div class="auth-grid">
            <div class="auth-field">
                <label for="fname" class="form-label">First name</label>
                <input id="fname" type="text" name="fname" autocomplete="given-name" class="input-text" value="{{ old('fname') }}" required>
            </div>
            <div class="auth-field">
                <label for="lname" class="form-label">Last name</label>
                <input id="lname" type="text" name="lname" autocomplete="family-name" class="input-text" value="{{ old('lname') }}" required>
            </div>
            <div class="auth-field auth-field--full">
                <label for="address" class="form-label">Address</label>
                <input id="address" type="text" name="address" autocomplete="street-address" class="input-text" value="{{ old('address') }}" required>
            </div>
            <div class="auth-field">
                <label for="dob" class="form-label">Date of birth</label>
                <input id="dob" type="date" name="dob" autocomplete="bday" class="input-text" value="{{ old('dob') }}" required>
            </div>
            <div class="auth-field">
                <label for="tele" class="form-label">Mobile number</label>
                <input id="tele" type="tel" name="tele" autocomplete="tel" class="input-text" pattern="^\d{11}$" placeholder="11 digits" inputmode="numeric" value="{{ old('tele') }}" required>
            </div>
            <div class="auth-field auth-field--full">
                <label for="newemail" class="form-label">Email</label>
                <input id="newemail" type="email" name="newemail" autocomplete="email" class="input-text" value="{{ old('newemail') }}" required>
            </div>
            <div class="auth-field">
                <label for="newpassword" class="form-label">Create password</label>
                <input id="newpassword" type="password" minlength="8" autocomplete="new-password" name="newpassword" class="input-text" required>
            </div>
            <div class="auth-field">
                <label for="cpassword" class="form-label">Confirm password</label>
                <input id="cpassword" type="password" minlength="8" autocomplete="new-password" name="cpassword" class="input-text" required>
            </div>
        </div>

        <div class="auth-actions">
            <a class="ce-button soft" href="{{ route('signup') }}">Back</a>
            <button class="ce-button" type="submit">Sign Up <x-icon name="arrow" /></button>
        </div>
    </form>
    <p class="auth-footer">Already registered? <a class="ce-link" href="{{ route('login') }}">Sign in</a></p>
@endsection

@extends('layouts.access', [
    'wide' => true,
    'title' => 'Student sign up',
    'tag' => 'Create an account',
    'intro' => 'Use your email and a password of at least 8 characters.',
])

@section('content')
    <form action="{{ route('signup.student') }}" method="POST" class="auth-form">
        @csrf

        <div class="auth-grid">
            <div class="auth-field">
                <label for="fname" class="form-label">First name</label>
                <input id="fname" type="text" name="fname" class="input-text" placeholder="First name" value="{{ old('fname') }}" required>
            </div>
            <div class="auth-field">
                <label for="lname" class="form-label">Last name</label>
                <input id="lname" type="text" name="lname" class="input-text" placeholder="Last name" value="{{ old('lname') }}" required>
            </div>
            <div class="auth-field auth-field--full">
                <label for="address" class="form-label">Address</label>
                <input id="address" type="text" name="address" class="input-text" placeholder="Address" value="{{ old('address') }}" required>
            </div>
            <div class="auth-field">
                <label for="dob" class="form-label">Date of birth</label>
                <input id="dob" type="date" name="dob" class="input-text" value="{{ old('dob') }}" required>
            </div>
            <div class="auth-field">
                <label for="tele" class="form-label">Mobile number</label>
                <input id="tele" type="tel" name="tele" class="input-text" pattern="^\d{11}$" placeholder="ex. 07123456789" value="{{ old('tele') }}" required>
            </div>
            <div class="auth-field auth-field--full">
                <label for="newemail" class="form-label">Email</label>
                <input id="newemail" type="email" name="newemail" class="input-text" placeholder="Email address" value="{{ old('newemail') }}" required>
            </div>
            <div class="auth-field">
                <label for="newpassword" class="form-label">Create password</label>
                <input id="newpassword" type="password" minlength="8" autocomplete="new-password" name="newpassword" class="input-text" placeholder="New password" required>
            </div>
            <div class="auth-field">
                <label for="cpassword" class="form-label">Confirm password</label>
                <input id="cpassword" type="password" minlength="8" autocomplete="new-password" name="cpassword" class="input-text" placeholder="Confirm password" required>
            </div>
        </div>


        <div class="auth-actions">
            <a class="ce-button soft" href="{{ route('signup') }}">Back</a>
            <button class="ce-button" type="submit">Sign Up <x-icon name="arrow" /></button>
        </div>
    </form>
    <p class="auth-footer">Already registered? <a class="ce-link" href="{{ route('login') }}">Sign in</a></p>
@endsection

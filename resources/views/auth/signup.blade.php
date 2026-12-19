@extends('layouts.access', [
    'title' => 'Create an account',
    'tag' => 'Get started',
    'intro' => 'Choose your role to set up your profile.',
])

@section('content')
    <form action="{{ url('/signup/role') }}" method="POST" class="auth-form">
        @csrf
        <label class="role-card">
            <x-icon name="cap" />
            <span>Student<small>Find faculty and book consultations.</small></span>
            <input type="radio" name="role" value="student" required>
        </label>
        <label class="role-card">
            <x-icon name="book" />
            <span>Faculty<small>Set your hours and manage sessions.</small></span>
            <input type="radio" name="role" value="faculty" required>
        </label>
        <button type="submit" class="ce-button">Continue <x-icon name="arrow" /></button>
    </form>
    <p class="auth-footer">Already registered? <a class="ce-link" href="{{ route('login') }}">Sign in</a></p>
@endsection

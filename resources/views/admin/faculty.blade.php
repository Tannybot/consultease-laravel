@extends('layouts.workspace', ['role' => 'admin', 'page' => 'faculty'])

@section('content')
@include('shared.directory', [
    'path' => route('admin.faculty'),
    'isFaculty' => true,
    'people' => $faculties,
    'suggestions' => $facultyList,
])

@if($subjects)
    <datalist id="subject-options">
        @foreach($subjects as $subject)
            <option value="{{ $subject->sname }}"></option>
        @endforeach
    </datalist>
@endif
@endsection

@section('dialogs')
@php
    $facultyError = $errors->first() ?: ([
        '1' => 'Already have an account for this email address.',
        '2' => $action === 'add' ? 'Enter the same password in both fields.' : '',
        '3' => 'Please provide a valid subject.',
    ][$error_1] ?? '');
@endphp
@if($action=='drop')
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Delete faculty record?</h2>
                    <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                    <div class="content">You are about to delete <b>{{ mb_substr($selectedFaculty->facname,0,40) }}</b>.</div>
                    <div class="dialog-actions">
                        <form action="{{ route('admin.faculty.delete') }}" method="POST">
                            @csrf
                            <input type="hidden" name="id" value="{{ $id }}">
                            <button type="submit" class="ce-button destructive">Yes, delete</button>
                        </form>
                        <a href="{{ url('/admin/faculty') }}" class="btn-primary-soft btn">Cancel</a>
                    </div>
                </center>
            </div>
        </div>
    @elseif($action=='add')
        @if($error_1 != '4')
            <div id="popup1" class="overlay">
                <div class="popup">
                    <center>
                        <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                        <div class="app-form-card" style="text-align:left;">
                            <div class="page-card__header">
                                <div>
                                    <span class="page-card__eyebrow">New Faculty</span>
                                    <h2 class="page-card__title">Add faculty record</h2>
                                </div>
                            </div>

                            @if($facultyError)
                                <div class="status-banner status-banner--error" role="alert" style="margin-bottom: 16px;">{{ $facultyError }}</div>
                            @endif

                            <form action="{{ route('admin.faculty.add') }}" method="POST" class="auth-form">
                                @csrf
                                <div class="app-form-grid">
                                    <div class="full auth-field">
                                        <label for="add_name" class="form-label">Name</label>
                                        <input id="add_name" type="text" name="name" class="input-text" placeholder="Faculty name" value="{{ is_scalar(old('name')) ? old('name') : '' }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="add_email" class="form-label">Email</label>
                                        <input id="add_email" type="email" name="email" class="input-text" placeholder="Email address" value="{{ is_scalar(old('email')) ? old('email') : '' }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="add_tele" class="form-label">Telephone</label>
                                        <input id="add_tele" type="tel" name="Tele" class="input-text" placeholder="Telephone number" value="{{ is_scalar(old('Tele')) ? old('Tele') : '' }}" required>
                                    </div>
                                    <div class="full auth-field">
                                        <label for="add_spec" class="form-label">Subject</label>
                                        <input id="add_spec" type="text" name="spec" class="input-text" placeholder="Subject" list="subject-options" value="{{ is_scalar(old('spec')) ? old('spec') : '' }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="add_password" class="form-label">Password</label>
                                        <input id="add_password" type="password" name="password" class="input-text" placeholder="Define a password" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="add_cpassword" class="form-label">Confirm password</label>
                                        <input id="add_cpassword" type="password" name="cpassword" class="input-text" placeholder="Confirm password" required>
                                    </div>
                                </div>
                                <div class="app-form-actions">
                                    <input type="reset" value="Reset" class="login-btn btn-primary-soft btn">
                                    <input type="submit" value="Add" class="login-btn btn-primary btn">
                                </div>
                            </form>
                        </div>
                    </center>
                </div>
            </div>
        @else
            <div id="popup1" class="overlay">
                <div class="popup">
                    <center>
                        <h2>Faculty added successfully</h2>
                        <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                        <div class="dialog-actions">
                            <a href="{{ url('/admin/faculty') }}" class="btn-primary btn">OK</a>
                        </div>
                    </center>
                </div>
            </div>
        @endif
    @elseif($action=='edit' && ($selectedFaculty || $error_1 == '4'))
        @if($error_1 != '4')
            <div id="popup1" class="overlay">
                <div class="popup">
                    <center>
                        <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                        <div class="app-form-card" style="text-align:left;">
                            <div class="page-card__header">
                                <div>
                                    <span class="page-card__eyebrow">Edit Faculty</span>
                                    <h2 class="page-card__title">Update faculty details</h2>
                                    <p class="page-card__description">Faculty ID: {{ $id }} (auto generated)</p>
                                </div>
                            </div>

                            @if($facultyError)
                                <div class="status-banner status-banner--error" role="alert" style="margin-bottom: 16px;">{{ $facultyError }}</div>
                            @endif

                            <form action="{{ route('admin.faculty.edit') }}" method="POST" class="auth-form">
                                @csrf
                                <input type="hidden" value="{{ $id }}" name="id00">
                                <input type="hidden" name="oldemail" value="{{ $selectedFaculty->facemail }}">

                                <div class="app-form-grid">
                                    <div class="auth-field">
                                        <label for="edit_email" class="form-label">Email</label>
                                        <input id="edit_email" type="email" name="email" class="input-text" placeholder="Email address" value="{{ is_scalar(old('email')) ? old('email') : $selectedFaculty->facemail }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_name" class="form-label">Name</label>
                                        <input id="edit_name" type="text" name="name" class="input-text" placeholder="Faculty name" value="{{ is_scalar(old('name')) ? old('name') : $selectedFaculty->facname }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_tele" class="form-label">Telephone</label>
                                        <input id="edit_tele" type="tel" name="Tele" class="input-text" placeholder="Telephone number" value="{{ is_scalar(old('Tele')) ? old('Tele') : $selectedFaculty->factel }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_spec" class="form-label">Subject</label>
                                        <input id="edit_spec" type="text" name="spec" class="input-text" placeholder="Subject" list="subject-options" value="{{ is_scalar(old('spec')) ? old('spec') : $selectedFaculty->subject_name ?? $selectedFaculty->subject }}" required>
                                    </div>
                                </div>

                                <div class="app-form-actions">
                                    <input type="reset" value="Reset" class="login-btn btn-primary-soft btn">
                                    <input type="submit" value="Save" class="login-btn btn-primary btn">
                                </div>
                            </form>
                        </div>
                    </center>
                </div>
            </div>
        @else
            <div id="popup1" class="overlay">
                <div class="popup">
                    <center>
                        <h2>Faculty updated successfully</h2>
                        <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                        <div class="dialog-actions">
                            <a href="{{ url('/admin/faculty') }}" class="btn-primary btn">OK</a>
                        </div>
                    </center>
                </div>
            </div>
        @endif
    @else
        @include('shared.faculty-dialog')
    @endif
@endsection

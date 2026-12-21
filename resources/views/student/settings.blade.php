@extends('layouts.workspace', ['role' => 'student', 'page' => 'settings'])

@section('content')
@include('shared.settings', [
    'role' => 'student',
    'account' => $student,
    'accountName' => $student->sname,
    'accountId' => $student->sid,
    'email' => $student->semail,
    'options' => [
        ['eye', 'view', 'View profile', 'Review your contact details and campus ID.'],
        ['edit', 'edit', 'Edit profile', 'Update your information, photo, or password.'],
    ],
])
@endsection

@section('dialogs')
@if($action=='drop')
    @include('shared.delete-account', ['role' => 'student', 'name' => $student->sname, 'accountId' => $student->sid])
@elseif($action=='view' && $viewStudent)
    @include('shared.profile', [
        'type' => 'Student',
        'person' => $viewStudent,
        'name' => $viewStudent->sname,
        'back' => 'student.settings',
        'fields' => [
            'Student ID' => 'S-'.$viewStudent->sid,
            'Date of birth' => $viewStudent->sdob,
            'Telephone' => $viewStudent->stel,
            'Email' => $viewStudent->semail,
            'Address' => $viewStudent->saddress,
        ],
    ])
@elseif($action=='edit' && $viewStudent && $error != '4')
    <div id="popup1" class="overlay">
        <div class="popup">
            <center>
                <a class="close" aria-label="Close" href="{{ url('/student/settings') }}"><x-icon name="close" /></a>
                <div class="app-form-card" style="text-align:left;">
                    <div class="page-card__header">
                        <div>
                            <span class="page-card__eyebrow">Edit Profile</span>
                            <h2 class="page-card__title">Update student account</h2>
                            <p class="page-card__description">Student ID S-{{ $viewStudent->sid }}</p>
                        </div>
                    </div>

                    @if($errors->any())
                        <div class="status-banner status-banner--error" role="alert">{{ $errors->first() }}</div>
                    @elseif($error == '1')
                        <div class="status-banner status-banner--error" style="margin-bottom: 16px;">Already have an account for this email address.</div>
                    @elseif($error == '2')
                        <div class="status-banner status-banner--error" style="margin-bottom: 16px;">Password confirmation error. Please confirm your password again.</div>
                    @endif

                    <form action="{{ url('/student/settings/edit') }}" method="POST" class="auth-form" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" value="{{ $viewStudent->sid }}" name="id00">
                        <input type="hidden" name="oldemail" value="{{ $viewStudent->semail }}">

                        <div class="app-form-grid">
                            <div class="full auth-field">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" type="email" name="email" class="input-text" placeholder="Email address" value="{{ is_scalar(old('email')) ? old('email') : $viewStudent->semail }}" required>
                            </div>
                            <div class="full auth-field">
                                <label for="profile_pic" class="form-label">Profile picture</label>
                                <input id="profile_pic" type="file" name="profile_pic" class="input-text" accept="image/*">
                            </div>
                            <div class="full auth-field">
                                <label for="name" class="form-label">Name</label>
                                <input id="name" type="text" name="name" class="input-text" placeholder="Student name" value="{{ is_scalar(old('name')) ? old('name') : $viewStudent->sname }}" required>
                            </div>
                            <div class="auth-field">
                                <label for="tele" class="form-label">Telephone</label>
                                <input id="tele" type="tel" name="Tele" class="input-text" placeholder="Telephone number" value="{{ is_scalar(old('Tele')) ? old('Tele') : $viewStudent->stel }}" required>
                            </div>
                            <div class="auth-field">
                                <label for="address" class="form-label">Address</label>
                                <input id="address" type="text" name="address" class="input-text" placeholder="Address" value="{{ is_scalar(old('address')) ? old('address') : $viewStudent->saddress }}" required>
                            </div>
                            <div class="auth-field">
                                <label for="password" class="form-label">Password</label>
                                <input id="password" type="password" name="password" class="input-text" placeholder="Define a password" required>
                            </div>
                            <div class="auth-field">
                                <label for="cpassword" class="form-label">Confirm password</label>
                                <input id="cpassword" type="password" name="cpassword" class="input-text" placeholder="Confirm password" required>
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
@elseif($error == '4')
    @include('shared.profile-updated', ['back' => 'student.settings'])
@endif
@endsection

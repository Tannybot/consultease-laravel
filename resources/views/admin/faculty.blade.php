@extends('layouts.workspace', ['role' => 'admin', 'page' => 'faculty'])

@section('content')
<div class="page-card">
        <div class="page-action-row">
            <div>
                <h2 class="page-card__title"><x-icon name="faculty" /> Faculty directory</h2>
            </div>
            <a href="?action=add&id=none&error=0" class="login-btn btn-primary btn"><x-icon name="plus" /> Add New Faculty</a>
        </div>

        <form action="{{ url('/admin/faculty') }}" method="post" class="toolbar-search" role="search">
            @csrf
            <input type="search" name="search" aria-label="Search" value="{{ request('search') }}" class="input-text header-searchbar" placeholder="Search faculty name or email" list="faculty">
            <datalist id="faculty">
                @foreach($facultyList as $fac)
                    <option value="{{ $fac->facname }}"></option>
                    <option value="{{ $fac->facemail }}"></option>
                @endforeach
            </datalist>
            <button type="submit" class="btn btn-primary"><x-icon name="search" /> Search</button>
            @if(request()->filled('search'))
                <a class="ce-link" href="{{ route('admin.faculty') }}">Clear</a>
            @endif
        </form>

        <datalist id="subject-options">
            @foreach($subjects as $subject)
                <option value="{{ $subject->sname }}"></option>
            @endforeach
        </datalist>
    </div>

    <div class="page-card">
        <div class="page-card__header">
            <div>
                <h2 class="page-card__title">Faculty ({{ $faculties->count() }})</h2>
            </div>
        </div>

        @if($faculties->count() == 0)
            <div class="empty-state">
                @if(request()->filled('search'))
                    <img class="empty-art" src="{{ asset('img/arts/search-files.svg') }}" width="162" height="119" alt="">
                    <p>No faculty members match your search.</p>
                    <a href="{{ url('/admin/faculty') }}" class="btn-primary-soft btn">Show all faculty</a>
                @else
                    <img class="empty-art" src="{{ asset('img/arts/directory.svg') }}" width="112" height="120" alt="">
                    <p>Add the first faculty profile to start your directory.</p>
                @endif
            </div>
        @else
            <div class="record-card-grid">
                @foreach($faculties as $fac)
                    <div class="record-card">
                        <div>
                            <span class="admin-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($fac->facname,0,1)) }}</span>
                            <h3 class="record-card__title">{{ $fac->facname }}</h3>
                            <p class="record-card__copy">{{ $fac->facemail }}</p>
                        </div>

                        <div>
                            @php $facultySubjectName = optional($subjects->get((int) $fac->subject))->sname ?? $fac->subject; @endphp
                            <p class="record-card__meta"><strong>Subject:</strong> {{ mb_substr((string) $facultySubjectName,0,40) }}</p>
                        </div>

                        <div class="record-card__actions">
                            <a href="?action=edit&id={{ $fac->facid }}&error=0" class="btn-primary-soft btn btn-edit"><x-icon name="edit" /> Edit</a>
                            <a href="?action=view&id={{ $fac->facid }}" class="btn-primary-soft btn btn-view"><x-icon name="eye" /> View</a>
                            <a href="?action=drop&id={{ $fac->facid }}&name={{ urlencode($fac->facname) }}" class="btn-primary-soft btn btn-delete"><x-icon name="trash" /> Remove</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection

@section('dialogs')
@php
    $facultyError = $errors->first() ?: ([
        '1' => 'Already have an account for this email address.',
        '2' => 'Password confirmation error. Please confirm your password again.',
        '3' => 'Please provide a valid subject.',
    ][$error_1] ?? '');
@endphp
@if($action=='drop')
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <h2>Delete faculty record?</h2>
                    <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                    <div class="content">You are about to delete <b>{{ mb_substr($nameget,0,40) }}</b>.</div>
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
    @elseif($action=='view' && $facultyDetails)
        <div id="popup1" class="overlay">
            <div class="popup">
                <center>
                    <a class="close" aria-label="Close" href="{{ url('/admin/faculty') }}"><x-icon name="close" /></a>
                    <div class="app-form-card" style="text-align:left;">
                        <div class="page-card__header">
                            <div>
                                <span class="page-card__eyebrow">Faculty Profile</span>
                                <h2 class="page-card__title">View details</h2>
                            </div>
                        </div>
                        <div class="detail-list">
                            <div class="detail-list__item">
                                <span class="detail-list__label">Name</span>
                                <div class="detail-list__value">{{ $facultyDetails->facname }}</div>
                            </div>
                            <div class="detail-list__item">
                                <span class="detail-list__label">Email</span>
                                <div class="detail-list__value">{{ $facultyDetails->facemail }}</div>
                            </div>
                            <div class="detail-list__item">
                                <span class="detail-list__label">Telephone</span>
                                <div class="detail-list__value">{{ $facultyDetails->factel }}</div>
                            </div>
                            <div class="detail-list__item">
                                <span class="detail-list__label">Subject</span>
                                <div class="detail-list__value">{{ optional($subjects->get((int) $facultyDetails->subject))->sname ?? $facultyDetails->subject }}</div>
                            </div>
                        </div>
                        <div class="dialog-actions">
                            <a href="{{ url('/admin/faculty') }}" class="btn-primary-soft btn">Close</a>
                        </div>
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
    @elseif($action=='edit' && ($facultyDetails || $error_1 == '4'))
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
                                <input type="hidden" name="oldemail" value="{{ $facultyDetails->facemail }}">

                                <div class="app-form-grid">
                                    <div class="auth-field">
                                        <label for="edit_email" class="form-label">Email</label>
                                        <input id="edit_email" type="email" name="email" class="input-text" placeholder="Email address" value="{{ is_scalar(old('email')) ? old('email') : $facultyDetails->facemail }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_name" class="form-label">Name</label>
                                        <input id="edit_name" type="text" name="name" class="input-text" placeholder="Faculty name" value="{{ is_scalar(old('name')) ? old('name') : $facultyDetails->facname }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_tele" class="form-label">Telephone</label>
                                        <input id="edit_tele" type="tel" name="Tele" class="input-text" placeholder="Telephone number" value="{{ is_scalar(old('Tele')) ? old('Tele') : $facultyDetails->factel }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_spec" class="form-label">Subject</label>
                                        <input id="edit_spec" type="text" name="spec" class="input-text" placeholder="Subject" list="subject-options" value="{{ is_scalar(old('spec')) ? old('spec') : optional($subjects->get((int) $facultyDetails->subject))->sname ?? $facultyDetails->subject }}" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_password" class="form-label">Password</label>
                                        <input id="edit_password" type="password" name="password" class="input-text" placeholder="Define a password" required>
                                    </div>
                                    <div class="auth-field">
                                        <label for="edit_cpassword" class="form-label">Confirm password</label>
                                        <input id="edit_cpassword" type="password" name="cpassword" class="input-text" placeholder="Confirm password" required>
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
    @endif
@endsection

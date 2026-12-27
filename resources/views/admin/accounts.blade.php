@extends('layouts.workspace', ['role' => 'admin', 'page' => 'accounts'])
@section('content')
<section class="panel">
    <div class="split">
        <h2>Student and faculty access</h2>
        <a class="ce-link" href="{{ route('admin.faculty', ['action'=>'add','id'=>'none']) }}">Add faculty</a>
    </div>
    <details {{ $entry || request()->query('action') === 'add' || $errors->any() ? 'open' : '' }}>
        <summary>{{ $entry ? 'Edit student' : 'Add student' }}</summary>
        <form class="flow" action="{{ route('admin.accounts.student') }}" method="post">@csrf
            @if($entry)<input type="hidden" name="id" value="{{ $entry->sid }}">@endif
            <div class="line">
                <label>Full name<input name="name" required maxlength="200" value="{{ $entry->sname ?? '' }}"></label>
                <label>Sign-in email<input name="email" type="email" required {{ $entry ? 'readonly' : '' }} value="{{ $entry->semail ?? '' }}"></label>
                <label>Course<select name="course_id">
                    <option value="">Unassigned</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" {{ optional($entry)->course_id == $course->id ? 'selected' : '' }}>{{ $course->name }}</option>
                    @endforeach
                </select></label>
            </div>
            <div class="line">
                <label>Phone<input name="Tele" type="tel" pattern="[0-9]{11}" value="{{ $entry->stel ?? '' }}"></label>
                <label>Date of birth<input name="dob" type="date" max="{{ date('Y-m-d') }}" value="{{ $entry->sdob ?? '' }}"></label>
                <label>Address<input name="address" value="{{ $entry->saddress ?? '' }}"></label>
            </div>
            @unless($entry)
                <div class="line">
                    <label>Password<input name="password" required minlength="8" type="password" autocomplete="new-password"></label>
                    <label>Confirm password<input name="cpassword" required type="password" autocomplete="new-password"></label>
                </div>
            @endunless
            <div class="line">
                <button class="ce-button">Save student</button>
                @if($entry)<a class="ce-link" href="{{ route('admin.accounts') }}">Cancel</a>@endif
            </div>
        </form>
    </details>
    <form class="flow line" method="get">
        <label>Find an account<input name="search" type="search" value="{{ request('search') }}" placeholder="Name or email"></label>
        <button class="ce-button">Search</button>
        @if(request()->filled('search'))<a class="ce-link" href="{{ route('admin.accounts') }}">Clear</a>@endif
    </form>
    @forelse($items as $account)
        <article class="queue-row split">
            <div>
                <div class="line">
                    <strong>{{ $account->sname ?? $account->facname }}</strong>
                    <span class="state" data-state="{{ $account->suspended ? 'suspended' : 'active' }}">{{ $account->suspended ? 'Suspended' : 'Active' }}</span>
                </div>
                <p>{{ $account->sid ? 'Student' : 'Faculty' }} · {{ $account->email }}</p>
            </div>
            <form class="line" method="post" action="{{ route('admin.accounts.access') }}" data-confirm="Change access for this account?">@csrf
                <a class="ce-link" href="{{ $account->sid ? route('admin.accounts', ['edit'=>$account->sid]) : route('admin.faculty', ['action'=>'edit','id'=>$account->facid]) }}">Edit</a>
                <input type="hidden" name="type" value="{{ $account->usertype }}">
                <input type="hidden" name="id" value="{{ $account->sid ?? $account->facid }}">
                <button class="ce-button soft" name="suspend" value="{{ $account->suspended ? 0 : 1 }}">{{ $account->suspended ? 'Restore' : 'Suspend' }}</button>
            </form>
        </article>
    @empty
        <p>No accounts found.</p>
    @endforelse
</section>
@include('shared.pages')
@endsection

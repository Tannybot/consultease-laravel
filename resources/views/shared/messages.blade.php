@extends('layouts.workspace', ['page' => 'messages'])
@section('content')
<section class="chat-page {{ $contact ? 'has-thread' : '' }}" data-chat-root aria-label="Messages"
         data-base="{{ route($role.'.messages') }}" data-login="{{ route('login') }}" data-token="{{ csrf_token() }}">
    @include('shared.chat.contacts')
    @if($contact)
        @include('shared.chat.thread')
    @else
        <div class="chat-welcome">
            <div class="chat-art"><x-icon name="messages" /></div>
            <h2>Your conversations</h2>
            <p>Choose a {{ $role === 'student' ? 'faculty member' : 'student' }} to open a private chat.</p>
        </div>
    @endif
</section>
@endsection

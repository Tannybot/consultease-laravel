@extends('layouts.workspace', ['page'=>'announcements'])
@section('content')
<section class="panel">
    <form class="flow line" method="get">
        <label>Find announcements<input type="search" name="search" maxlength="120" value="{{ request('search') }}"></label>
        <button class="ce-button soft">Search</button>
        @if(request('search'))<a class="ce-link" href="{{ route($role.'.announcements') }}">Clear</a>@endif
    </form>
    @if($role === 'admin')
        <details><summary>New announcement</summary>@include('admin.announcement-form', ['entry'=>null])</details>
    @endif
</section>
@forelse($items as $entry)
    <article class="panel">
        <header class="split"><h2>{{ $entry->title }}</h2><time>{{ $entry->updated_at }}</time></header>
        <p class="prose">{{ $entry->body }}</p>
        @if($role === 'admin')
            <details><summary>Edit · {{ ucfirst($entry->audience) }}</summary>
                @include('admin.announcement-form')
                <form method="post" data-confirm="Remove this announcement?">@csrf
                    <input type="hidden" name="id" value="{{ $entry->id }}">
                    <button class="ce-button soft" name="action" value="remove">Remove announcement</button>
                </form>
            </details>
        @endif
    </article>
@empty
    <div class="panel"><p>No announcements to show.</p></div>
@endforelse
@include('shared.pages')
@endsection

@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'student'])

@section('content')
<section class="ce-panel ce-empty">
    <img class="empty-art" src="{{ asset('img/arts/directory.svg') }}" width="140" height="149" alt="">
    <h2>Student records</h2>
    <p>{{ $message }}</p>
    <a href="{{ route('faculty.schedule') }}" class="ce-button">View sessions <x-icon name="arrow" /></a>
</section>
@endsection

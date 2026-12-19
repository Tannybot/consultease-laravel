@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'student'])

@section('content')
<section class="ce-panel ce-empty">
    <x-icon name="users" />
    <h2>Student records</h2>
    <p>{{ $message }}</p>
    <a href="{{ route('faculty.schedule') }}" class="ce-button">View sessions <x-icon name="arrow" /></a>
</section>
@endsection

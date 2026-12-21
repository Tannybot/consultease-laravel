@extends('layouts.workspace', ['role' => 'student', 'page' => 'faculty'])

@section('content')
@include('shared.directory', [
    'path' => route('student.faculty'),
    'isFaculty' => true,
    'people' => $faculties,
    'suggestions' => $faculties,
])
@endsection

@section('dialogs')
@if($showHours)
    <div id="popup1" class="overlay">
        @include('student.faculty-hours')
    </div>
@elseif($action === 'book')
    <div id="popup1" class="overlay">
        <section class="popup">
            <a class="close" aria-label="Close" href="{{ route('student.faculty') }}"><x-icon name="close" /></a>
            <h2>Find a session</h2>
            <p>Choose an available session with {{ $selectedFaculty->facname }}.</p>
            <div class="dialog-actions">
                @include('student.faculty-sessions', ['person' => $selectedFaculty])
            </div>
        </section>
    </div>
@else
    <dialog class="faculty-dialog" aria-labelledby="hours-title"></dialog>
@endif
@endsection

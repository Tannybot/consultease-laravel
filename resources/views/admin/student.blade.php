@extends('layouts.workspace', ['role' => 'admin', 'page' => 'student'])

@section('content')
@include('shared.directory', [
    'role' => 'admin',
    'path' => route('admin.student'),
    'isFaculty' => false,
    'people' => $students,
    'suggestions' => $studentDataList,
])
@endsection

@section('dialogs')
@if($action=='view' && $studentDetails)
    @include('shared.student-profile', ['person' => $studentDetails, 'back' => 'admin.student'])
@endif
@endsection

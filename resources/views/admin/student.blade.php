@extends('layouts.workspace', ['role' => 'admin', 'page' => 'student'])

@section('content')
@include('shared.directory', [
    'path' => route('admin.student'),
    'isFaculty' => false,
    'people' => $students,
    'suggestions' => $studentDataList,
])
@endsection

@section('dialogs')
@if($action=='view' && $studentDetails)
    @include('shared.profile', [
        'type' => 'Student',
        'person' => $studentDetails,
        'name' => $studentDetails->sname,
        'back' => 'admin.student',
        'fields' => [
            'Student ID' => 'S-'.$studentDetails->sid,
            'Date of birth' => $studentDetails->sdob,
            'Telephone' => $studentDetails->stel,
            'Email' => $studentDetails->semail,
            'Address' => $studentDetails->saddress,
        ],
    ])
@endif
@endsection

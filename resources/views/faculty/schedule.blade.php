@extends('layouts.workspace', ['role' => 'faculty', 'page' => 'schedule'])

@section('content')
@include('shared.staff-records', ['role' => 'faculty', 'bookings' => false])
@endsection

@section('dialogs')
@include('shared.staff-record-dialogs', ['role' => 'faculty', 'bookings' => false])
@endsection

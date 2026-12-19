@extends('layouts.workspace', ['role' => 'admin', 'page' => 'schedule'])

@section('content')
@include('shared.staff-records', ['role' => 'admin', 'bookings' => false])
@endsection

@section('dialogs')
@include('shared.staff-record-dialogs', ['role' => 'admin', 'bookings' => false])
@endsection

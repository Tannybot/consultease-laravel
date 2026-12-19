@extends('layouts.workspace', ['role' => 'admin', 'page' => 'appointment'])

@section('content')
@include('shared.staff-records', ['role' => 'admin', 'bookings' => true])
@endsection

@section('dialogs')
@include('shared.staff-record-dialogs', ['role' => 'admin', 'bookings' => true])
@endsection

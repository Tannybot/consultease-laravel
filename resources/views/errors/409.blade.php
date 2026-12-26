@extends('errors::minimal')

@section('title', __('Conflict'))
@section('code', '409')
@section('message', __('This change is unavailable. Check the current status or existing reservations and try again.'))

@extends('errors::minimal')

@section('title', __('Conflict'))
@section('code', '409')
@section('message', __('This account has changed. Reopen the form to try again.'))

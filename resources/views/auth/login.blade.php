@extends('layouts.access', [
    'title' => 'Welcome back',
    'intro' => 'Sign in to manage your consultations.',
    'tag' => 'Academic portal',
])

@section('content')
    @include('auth.sign-in')
@endsection

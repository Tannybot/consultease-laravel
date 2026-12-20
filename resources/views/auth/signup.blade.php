@extends('layouts.access', [
    'title' => 'Create an account',
    'tag' => 'Get started',
    'intro' => 'Choose your role to set up your profile.',
])

@section('content')
    @include('auth.choose-role')
@endsection

@extends('layouts.master')

@section('contents')
    @include('pages.users._form', ['user' => $user])
@endsection

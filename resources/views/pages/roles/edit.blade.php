@extends('layouts.master')

@section('contents')
    @include('pages.roles._form', ['role' => $role])
@endsection

@extends('layouts.master')

@section('contents')
    @include('pages.permissions._form', ['permission' => null])
@endsection

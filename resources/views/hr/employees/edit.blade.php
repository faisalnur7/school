@extends('layouts.master')

@section('contents')
    @include('hr.employees._form', ['employee' => $employee])
@endsection

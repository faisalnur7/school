@extends('layouts.master')

@section('contents')
    @include('pages.shareholders._form', ['shareholder' => $shareholder])
@endsection

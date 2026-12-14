@extends('layouts.master')

@section('contents')
    @include('pages.assets.assets._form', ['asset' => $asset])
@endsection

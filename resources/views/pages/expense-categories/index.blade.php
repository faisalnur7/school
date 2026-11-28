@extends('layouts.master')

@section('contents')
    <div class="container-fluid py-3">
        @include('pages.expense-categories.table')
    </div>
@endsection

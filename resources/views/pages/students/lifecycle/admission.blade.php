@extends('layouts.master')

@section('contents')
    <div class="container-fluid py-3">
        @include('pages.students.form', ['formAction' => route('students.admission.store')])
    </div>
@endsection

@section('scripts')
    @include('scripts.common.load_location')
    @include('scripts.common.load_academic_information')
    @include('scripts.student.main_script')
@endsection

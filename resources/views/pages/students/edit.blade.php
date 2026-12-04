@extends('layouts.master')

@section('contents')
    <div class="container-fluid py-3">
        @include('pages.students.form', ['formAction' => route('students.update', $student->id)])
    </div>
@endsection

@section('scripts')
    @include('scripts.common.load_location')
    @include('scripts.common.load_academic_information')
    @include('scripts.student.main_script')
@endsection

@extends('layouts.master')

@section('contents')
{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $isEdit = (bool) $exam;
    $title = $isEdit ? __('Edit admission exam') : __('Create admission exam');
    $trimMark = fn ($value) => number_format((float) $value, 0, '.', '');
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('admissions.exams.update', $exam) : route('admissions.exams.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / <a href="{{ route('admissions.exams') }}">{{ __('Exams') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $title }}</h1>
            </div>
            <div class="ds-page-header__actions" style="align-items:center">
                <div class="custom-control custom-switch mr-2">
                    <input type="checkbox" class="custom-control-input" id="status" name="status" value="1" @checked(old('status', $exam?->status ?? true))>
                    <label class="custom-control-label" for="status" title="{{ __('Only one exam can be active. Making this one active deactivates the others.') }}">{{ __('Active exam') }}</label>
                </div>
                <a class="ds-btn ds-btn--secondary" href="{{ route('admissions.exams') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Create exam') }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-split">
            <div class="ds-card ds-split__main">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Exam') }}</h2>
                    <div class="ds-form-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="examName">{{ __('Exam name') }} <b>*</b></label>
                            <input id="examName" class="ds-input" name="name" required value="{{ old('name', $exam?->name) }}" placeholder="{{ __('e.g. Admission Test 2027') }}">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="academicSession">{{ __('Academic session') }} <b>*</b></label>
                            <select id="academicSession" class="ds-input" name="academic_session_id" required>
                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}" @selected(old('academic_session_id', $exam?->academic_session_id) == $session->id)>{{ $session->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Schedule & fee') }}</h2>
                    <div class="ds-form-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="examDate">{{ __('Exam date') }} <b>*</b></label>
                            <input id="examDate" type="date" class="ds-input" name="exam_date" required value="{{ old('exam_date', $exam?->exam_date?->format('Y-m-d')) }}">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="reportingTime">{{ __('Reporting time') }}</label>
                            <input id="reportingTime" class="ds-input" name="reporting_time" value="{{ old('reporting_time', $exam?->reporting_time) }}" placeholder="08:30 AM">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="venue">{{ __('Venue') }}</label>
                            <input id="venue" class="ds-input" name="venue" value="{{ old('venue', $exam?->venue) }}" placeholder="{{ __('e.g. Main campus') }}">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="formFee">{{ __('Form fee (৳)') }} <b>*</b></label>
                            <input id="formFee" type="number" min="0.01" step="0.01" class="ds-input" name="form_fee" required value="{{ old('form_fee', $exam?->form_fee) }}" style="text-align:right">
                        </div>
                    </div>
                </div>
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Instructions') }}</h2>
                    <label class="ds-field__label" for="admissionInstructions">{{ __('Shown on the application and the admit card') }}</label>
                    <textarea id="admissionInstructions" class="ds-input" name="instructions" rows="6">{{ old('instructions', $exam?->instructions) }}</textarea>
                </div>
            </div>

            <div class="ds-card ds-split__side">
                <div class="ds-card__header"><h2 class="ds-card__title">{{ __('Classwise marks') }}</h2><span class="ds-card__hint">{{ __('whole numbers') }}</span></div>
                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact" data-no-stack>
                        <thead><tr><th>{{ __('Class') }}</th><th class="ds-num">{{ __('Total') }}</th><th class="ds-num">{{ __('Pass mark') }}</th></tr></thead>
                        <tbody>
                            @foreach($classes as $class)
                                @php $setting = $exam?->classSettings?->firstWhere('school_class_id', $class->id); @endphp
                                <tr>
                                    <td><strong>{{ $class->name_en }}</strong></td>
                                    <td class="ds-num"><input id="totalMarks{{ $class->id }}" type="number" min="1" step="1" class="ds-input" style="width:84px;text-align:right" name="total_marks[{{ $class->id }}]" required value="{{ old('total_marks.' . $class->id, $trimMark($setting?->total_mark ?? 100)) }}" aria-label="{{ __(':class total marks', ['class' => $class->name_en]) }}"></td>
                                    <td class="ds-num"><input id="passMarks{{ $class->id }}" type="number" min="0" step="1" class="ds-input" style="width:84px;text-align:right" name="pass_marks[{{ $class->id }}]" required value="{{ old('pass_marks.' . $class->id, $trimMark($setting?->pass_mark ?? 0)) }}" aria-label="{{ __(':class pass mark', ['class' => $class->name_en]) }}"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="ds-pager-row"><span>{{ __('The pass mark cannot be higher than the total.') }}</span></div>
            </div>
        </div>
    </form>
</div>
@endsection
@section('scripts')
{{-- Only this page uses summernote. --}}
<link rel="stylesheet" href="{{ asset('assets/plugins/summernote/summernote-bs4.min.css') }}">
<script src="{{ asset('assets/plugins/summernote/summernote-bs4.min.js') }}"></script>
<style>#admissionInstructions + .note-editor .note-editable ul{list-style-type:disc!important;padding-left:2rem!important}#admissionInstructions + .note-editor .note-editable ol{list-style-type:decimal!important;padding-left:2rem!important}#admissionInstructions + .note-editor .note-editable li{display:list-item!important}</style>
<script>
$(document).ready(function(){var editor=$('#admissionInstructions');if(!editor.length||typeof $.fn.summernote!=='function'||editor.next('.note-editor').length)return;editor.summernote({height:220,minHeight:180,toolbar:[['style',['style']],['font',['bold','italic','underline','clear']],['para',['ul','ol','paragraph']],['insert',['link']],['view',['fullscreen','codeview']]]});});
</script>
@endsection

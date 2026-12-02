@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $hasFilters = $search !== '' || $classId || $sessionId || $examId;
    $trimMark = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    $canViewStudents = auth()->user()?->hasAnyPermission(['view_students', 'view_card_add_student']);
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Converted') }}</div>
            <h1 class="ds-page-header__title">{{ __('Converted admissions') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Enrolled') }} <strong>{{ number_format($stats['enrolled']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('This week') }} <strong>{{ number_format($stats['this_week']) }}</strong></span>
            <a href="{{ route('admissions.approved') }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Approved list') }}</a>
        </div>
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('admissions.converted') }}" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow"
                aria-label="{{ __('Search enrolled students') }}"
                placeholder="{{ __('Name, mobile, or Student ID') }}">
            <select name="exam_id" class="ds-input" aria-label="{{ __('Exam') }}">
                <option value="">{{ __('All exams') }}</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}" @selected($examId == $exam->id)>{{ $exam->name }}</option>
                @endforeach
            </select>
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Academic session') }}">
                <option value="">{{ __('All sessions') }}</option>
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected($sessionId == $session->id)>{{ $session->name_en }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($classId == $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-search" aria-hidden="true"></i>{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('admissions.converted') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Student') }}</th>
                        <th>{{ __('Student ID') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('From application') }}</th>
                        <th>{{ __('Enrolled') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        @php
                            $data = $application->applicant_data ?? [];
                            $student = $application->convertedStudent;
                            $name = $student?->full_name_en ?? $data['full_name_en'] ?? $application->full_name_en ?? '-';
                            $image = $application->image ?? ($data['image'] ?? null);
                            $imagePath = $image && file_exists(public_path($image)) ? asset($image) : null;
                            $phone = $data['father_phone'] ?? $application->father_phone ?: ($application->mother_phone ?: $application->guardian_phone);
                            $academic = $student?->academicInformations->firstWhere('academic_session_id', $application->academic_session_id);
                            $roll = $academic?->roll ?? $application->conversion?->roll;
                        @endphp
                        <tr>
                            <td>
                                <div class="ds-person">
                                    <span class="ds-avatar">@if($imagePath)<img src="{{ $imagePath }}" alt="">@else{{ strtoupper(substr($name, 0, 1)) }}@endif</span>
                                    <span>
                                        @if($student && $canViewStudents)
                                            <a href="{{ route('students.show', $student->id) }}" class="ds-person__name">{{ $name }}</a>
                                        @else
                                            <span class="ds-person__name">{{ $name }}</span>
                                        @endif
                                        <span class="ds-sub">{{ $phone ?: __('No phone') }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="ds-code">{{ $student?->student_cid ?? '—' }}</span></td>
                            <td>
                                {{ $application->schoolClass?->name_en ?? __('Unassigned') }}@if($academic?->section) · {{ $academic->section->name_en }}@endif
                                @if($roll)<span class="ds-sub">{{ __('Roll :roll', ['roll' => $roll]) }}</span>@endif
                            </td>
                            <td>
                                <a href="{{ route('admissions.applications.show', $application) }}" class="ds-ref">{{ $application->application_number }}</a>
                                <span class="ds-sub">
                                    {{ $application->exam?->name }}@if($application->total_marks !== null) · {{ __('Marks') }} {{ $trimMark($application->total_marks) }}@if($application->pass_mark_snapshot !== null)/{{ $trimMark($application->pass_mark_snapshot) }}@endif @endif
                                </span>
                            </td>
                            <td class="ds-nowrap">{{ $application->conversion?->converted_at?->format('d M Y') ?? '—' }}</td>
                            <td class="ds-actions">
                                @if($student && $canViewStudents)
                                    <a href="{{ route('students.show', $student->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Student profile') }}</a>
                                @endif
                                <x-row-actions :label="__('More actions for :name', ['name' => $name])">
                                    <x-row-actions.item :href="route('admissions.applications.show', $application)" icon="fa-external-link-alt">{{ __('Open application') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('admissions.applications.download', $application)" icon="fa-file-pdf">{{ __('Application PDF') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                {{ $hasFilters ? __('No enrolled students match these filters.') : __('No admissions have been converted yet. Students appear here once an approved applicant is enrolled.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="ds-pager-row">{{ $applications->links() }}</div>
        @endif
    </div>
</div>
@endsection

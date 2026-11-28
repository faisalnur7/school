@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $hasFilters = $search !== '' || $classId || $sessionId || $examId;
    $trimMark = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Approved') }}</div>
            <h1 class="ds-page-header__title">{{ __('Approved students') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Approved') }} <strong>{{ number_format($stats['approved']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Waiting to enrol') }} <strong>{{ number_format($stats['waiting']) }}</strong></span>
            @if($stats['without_pass'] > 0)
                <span class="ds-stat-chip ds-stat-chip--warning" title="{{ __('Approved with a reason although they did not pass') }}">{{ __('Approved without pass') }} <strong>{{ number_format($stats['without_pass']) }}</strong></span>
            @endif
            <a href="{{ route('admissions.converted') }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Enrolled list') }} <span class="ds-tab__count">{{ number_format($stats['enrolled']) }}</span></a>
        </div>
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('admissions.approved') }}" class="ds-toolbar" role="search">
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow"
                aria-label="{{ __('Search approved applicants') }}"
                placeholder="{{ __('Name or parent mobile') }}">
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
                <a href="{{ route('admissions.approved') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Applicant') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('Marks') }}</th>
                        <th>{{ __('Approved') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        @php
                            $data = $application->applicant_data ?? [];
                            $name = $data['full_name_en'] ?? $application->full_name_en ?? '-';
                            $image = $application->image ?? ($data['image'] ?? null);
                            $imagePath = $image && file_exists(public_path($image)) ? asset($image) : null;
                            $phone = $data['father_phone'] ?? $application->father_phone ?: ($application->mother_phone ?: $application->guardian_phone);
                            $passed = $application->result_status === 'passed';
                        @endphp
                        <tr>
                            <td>
                                <div class="ds-person">
                                    <span class="ds-avatar">@if($imagePath)<img src="{{ $imagePath }}" alt="">@else{{ strtoupper(substr($name, 0, 1)) }}@endif</span>
                                    <span>
                                        <a href="{{ route('admissions.applications.show', $application) }}" class="ds-person__name">{{ $name }}</a>
                                        <span class="ds-sub">{{ $application->application_number }} · {{ $phone ?: __('No phone') }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                {{ $application->schoolClass?->name_en ?? __('Unassigned') }}
                                <span class="ds-sub">{{ $application->exam?->name }}</span>
                            </td>
                            <td class="ds-nowrap">
                                <span class="ds-tag {{ $passed ? 'ds-tag--success' : 'ds-tag--warning' }}">{{ $passed ? __('Passed') : __(ucfirst(str_replace('_', ' ', $application->result_status))) }}</span>
                                @if($application->total_marks !== null)
                                    <span class="ds-muted">{{ $trimMark($application->total_marks) }}@if($application->pass_mark_snapshot !== null)/{{ $trimMark($application->pass_mark_snapshot) }}@endif</span>
                                @endif
                                @if(! $passed && $application->admin_notes)
                                    <span class="ds-sub" title="{{ $application->admin_notes }}">{{ \Illuminate\Support\Str::limit($application->admin_notes, 40) }}</span>
                                @endif
                            </td>
                            <td class="ds-nowrap">
                                {{ $application->approved_at?->format('d M Y') ?? '—' }}
                                @if($application->approvedBy)
                                    <span class="ds-sub">{{ __('by :name', ['name' => $application->approvedBy->name]) }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('admissions.applications.show', $application) }}" class="ds-btn ds-btn--primary ds-btn--sm">{{ __('Enrol') }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $name])">
                                    <x-row-actions.item :href="route('admissions.applications.show', $application)" icon="fa-external-link-alt">{{ __('Open application') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('admissions.applications.download', $application)" icon="fa-file-pdf">{{ __('Application PDF') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ds-table__empty">
                                {{ $hasFilters ? __('No approved applicants match these filters.') : __('No one is waiting to enrol. Approved applicants appear here until they are enrolled.') }}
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

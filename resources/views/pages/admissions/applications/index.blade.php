@extends('layouts.master')

@section('contents')
<style>
    /* Quick-view modal only; the list itself uses the shared ds-* classes (docs/design/compact-admin-ui.md). */
    .adm-details-modal .modal-header { background: var(--c-surface); border-bottom: 1px solid var(--c-border); color: var(--c-text); }
    .adm-details-modal .modal-body { background: var(--c-surface-muted); }
    .adm-details-modal .modal-footer { background: var(--c-surface); border-top: 1px solid var(--c-border); }
    .adm-details-modal .detail-panel { background: var(--c-surface); border: 1px solid var(--c-border); border-radius: var(--r-md); height: 100%; padding: var(--sp-4); }
    .adm-details-modal .detail-label { color: var(--c-text-muted); display: block; font-size: 11px; font-weight: 600; letter-spacing: .05em; margin-bottom: 2px; text-transform: uppercase; }
    .adm-details-modal .detail-value { color: var(--c-text); font-size: var(--fs-sm); font-weight: 600; }
    .adm-details-modal .detail-photo { border: 1px solid var(--c-border); height: 128px; object-fit: cover; width: 100px; }
</style>

@php
    $hasFilters = $search !== '' || $classId || $examId;
    $tabs = [
        'all' => __('All'),
        'unpaid' => __('Fee unpaid'),
        'paid' => __('Fee paid'),
        'result' => __('Result in'),
    ];
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / {{ __('Applications') }}</div>
            <h1 class="ds-page-header__title">{{ __('Applications') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Paid') }} <strong>{{ number_format($tabCounts['paid']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Unpaid') }} <strong>{{ number_format($tabCounts['unpaid']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Results in') }} <strong>{{ number_format($tabCounts['result']) }}</strong></span>
        </div>
    </header>

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Payment status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                    class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admissions.applications') }}" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow"
                aria-label="{{ __('Search applications') }}"
                placeholder="{{ __('Name, parent mobile, or birth certificate no.') }}">
            <select name="exam_id" class="ds-input" aria-label="{{ __('Exam') }}">
                <option value="">{{ __('All exams') }}</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}" @selected($examId == $exam->id)>{{ $exam->name }}</option>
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
                <a href="{{ route('admissions.applications', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Application') }}</th>
                        <th>{{ __('Applicant') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('Payment') }}</th>
                        <th>{{ __('Result') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        @php
                            $applicantName = $application->applicant_data['full_name_en'] ?? $application->full_name_en ?? '-';
                            $applicantImage = $application->image ?? ($application->applicant_data['image'] ?? null);
                            $applicantPhone = $application->father_phone ?: ($application->mother_phone ?: $application->guardian_phone);
                            $isPaid = $application->payment_status === 'paid';
                            $isAbsent = $application->admitCard?->attendance_status === 'absent';
                            [$resultLabel, $resultTag] = match (true) {
                                $isAbsent => [__('Absent'), 'ds-tag--danger'],
                                $application->result_status === 'passed' => [__('Passed'), 'ds-tag--success'],
                                $application->result_status === 'failed' => [__('Failed'), 'ds-tag--danger'],
                                default => [__('Pending'), ''],
                            };
                        @endphp
                        <tr>
                            <td>
                                <span class="ds-ref">{{ $application->application_number }}</span>
                                <span class="ds-sub">{{ $application->created_at?->format('d M Y') }}</span>
                            </td>
                            <td>
                                <div class="ds-person">
                                    <span class="ds-avatar">@if($applicantImage)<img src="{{ asset($applicantImage) }}" alt="">@else{{ strtoupper(substr($applicantName, 0, 1)) }}@endif</span>
                                    <span>
                                        <a href="{{ route('admissions.applications.show', $application) }}" class="ds-person__name">{{ $applicantName }}</a>
                                        <span class="ds-sub">{{ $applicantPhone ?: __('No phone') }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ $application->schoolClass?->name_en ?? __('Unassigned') }}</td>
                            <td>
                                <span class="ds-tag {{ $isPaid ? 'ds-tag--success' : 'ds-tag--warning' }}">{{ ucfirst(str_replace('_', ' ', $application->payment_status)) }}</span>
                            </td>
                            <td class="ds-nowrap">
                                <span class="ds-tag {{ $resultTag }}">{{ $resultLabel }}</span>
                                @if($application->total_marks !== null && ! $isAbsent)
                                    <span class="ds-muted">{{ rtrim(rtrim(number_format((float) $application->total_marks, 2), '0'), '.') }}@if($application->pass_mark_snapshot !== null)/{{ rtrim(rtrim(number_format((float) $application->pass_mark_snapshot, 2), '0'), '.') }}@endif</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                @if($isPaid)
                                    <a href="{{ route('admissions.applications.admit-card', $application) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Admit card') }}</a>
                                @else
                                    <button type="button" class="ds-btn ds-btn--primary ds-btn--sm" data-toggle="modal" data-target="#paymentModal{{ $application->id }}">{{ __('Collect fee') }}</button>
                                @endif
                                <x-row-actions :label="__('More actions for :name', ['name' => $applicantName])">
                                    <x-row-actions.item icon="fa-eye" data-toggle="modal" data-target="#applicationDetailsModal{{ $application->id }}">{{ __('Quick view') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('admissions.applications.show', $application)" icon="fa-external-link-alt">{{ __('Open application') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('admissions.applications.download', $application)" icon="fa-file-pdf">{{ __('Application PDF') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                {{ $hasFilters || $status !== 'all' ? __('No applications match these filters.') : __('No applications yet.') }}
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

@foreach($applications as $application)
    @if($application->payment_status !== 'paid')
        @include('pages.admissions.applications._payment-modal', ['application' => $application])
    @endif
@endforeach

@foreach($applications as $application)
    @php
        $detailsData = $application->applicant_data ?? [];
        $detailsName = $detailsData['full_name_en'] ?? $application->full_name_en ?? '-';
        $detailsImage = $application->image ?? ($detailsData['image'] ?? null);
        $detailsGender = \App\Models\Student::GENDERS[(int) ($detailsData['gender'] ?? $application->gender)] ?? '-';
        $detailsReligion = \App\Models\Student::RELIGIONS[(int) ($detailsData['religion'] ?? $application->religion)] ?? '-';
    @endphp
    <div class="modal fade adm-details-modal" id="applicationDetailsModal{{ $application->id }}" tabindex="-1" role="dialog"
        aria-labelledby="applicationDetailsModalLabel{{ $application->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content ds-card">
                <div class="ds-card__header">
                    <div>
                        <h2 class="ds-card__title" id="applicationDetailsModalLabel{{ $application->id }}">Application details</h2>
                        <span class="ds-sub">{{ $application->application_number }} · {{ $detailsName }}</span>
                    </div>
                    <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                </div>
                <div class="modal-body ds-section">
                    <div class="row">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <div class="detail-panel text-center">
                                @if($detailsImage)
                                    <img src="{{ asset($detailsImage) }}" alt="{{ $detailsName }}" class="detail-photo rounded-lg mb-3">
                                @else
                                    <div class="ds-avatar mx-auto mb-3" style="height:128px;width:100px;font-size:32px;border-radius:var(--r-md);">{{ strtoupper(substr($detailsName, 0, 1)) }}</div>
                                @endif
                                <h5 class="mb-1">{{ $detailsName }}</h5>
                                <span class="ds-muted d-block">{{ $application->schoolClass?->name_en ?? 'Unassigned' }}</span>
                                <span class="ds-tag {{ $application->payment_status === 'paid' ? 'ds-tag--success' : 'ds-tag--warning' }} mt-3">{{ ucfirst(str_replace('_', ' ', $application->payment_status)) }}</span>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="detail-panel">
                                <div class="row">
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Admission exam</span><span class="detail-value">{{ $application->exam?->name ?? '-' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Exam date</span><span class="detail-value">{{ $application->exam?->exam_date?->format('d M Y') ?? '-' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Application status</span><span class="detail-value">{{ ucfirst(str_replace('_', ' ', $application->application_status ?: $application->status)) }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Result</span><span class="detail-value">{{ ucfirst(str_replace('_', ' ', $application->result_status)) }}{{ $application->total_marks !== null ? ' · ' . $application->total_marks . '/' . $application->pass_mark_snapshot : '' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Date of birth</span><span class="detail-value">{{ $detailsData['date_of_birth'] ?? $application->date_of_birth?->format('d/m/Y') ?? '-' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Gender / religion</span><span class="detail-value">{{ $detailsGender }} / {{ $detailsReligion }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Father</span><span class="detail-value">{{ $detailsData['father_name'] ?? $application->father_name ?? '-' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Father phone</span><span class="detail-value">{{ $detailsData['father_phone'] ?? $application->father_phone ?? '-' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Mother</span><span class="detail-value">{{ $detailsData['mother_name'] ?? $application->mother_name ?? '-' }}</span></div>
                                    <div class="col-sm-6 mb-3"><span class="detail-label">Mother phone</span><span class="detail-value">{{ $detailsData['mother_phone'] ?? $application->mother_phone ?? '-' }}</span></div>
                                    <div class="col-12 mb-0"><span class="detail-label">Present address</span><span class="detail-value">{{ $detailsData['present_address'] ?? $application->present_address ?? '-' }}</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ds-card__footer ds-modal-footer">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">Close</button>
                    <a href="{{ route('admissions.applications.show', $application) }}" class="ds-btn ds-btn--primary"><i class="fas fa-external-link-alt mr-1"></i>Open full application</a>
                </div>
            </div>
        </div>
    </div>
@endforeach


@endsection

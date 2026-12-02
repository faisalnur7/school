@extends('layouts.master')

@section('contents')
{{-- Detail page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $user = auth()->user();
    $pct = fn ($part, $whole) => $whole > 0 ? (int) round($part / $whole * 100) : 0;
    $approvedTotal = $approvedAwaitingAdmission + $admittedStudents;
    $funnel = [
        [__('Fee paid'), $paidApplications, $totalApplications],
        [__('Sat the exam'), $appearedStudents, $paidApplications],
        [__('Passed'), $passedStudents, $resultsIn],
        [__('Approved'), $approvedTotal, $passedStudents],
        [__('Enrolled'), $admittedStudents, $approvedTotal],
    ];
    $settings = $exam->classSettings->keyBy('school_class_id');
    $trimMark = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
@endphp

<div class="container-fluid py-3">
    @include('pages.admissions.partials.alerts')

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('admissions.hub') }}">{{ __('Admissions') }}</a> / <a href="{{ route('admissions.exams') }}">{{ __('Exams') }}</a> / {{ __('Details') }}</div>
            <h1 class="ds-page-header__title">{{ $exam->name }}</h1>
            <p class="ds-page-header__subtitle">
                <span class="ds-tag {{ $exam->status ? 'ds-tag--success' : '' }}" style="margin:0 6px 0 0">{{ $exam->status ? __('Active') : __('Inactive') }}</span>
                {{ collect([
                    $exam->exam_date?->format('d M Y'),
                    $exam->reporting_time,
                    $exam->venue,
                    __('Session :name', ['name' => $exam->academicSession?->name_en ?? '—']),
                    __('Form fee ৳ :fee', ['fee' => number_format((float) $exam->form_fee, 2)]),
                ])->filter()->implode(' · ') }}
            </p>
        </div>
        <div class="ds-page-header__actions">
            <a href="{{ route('admissions.applications', ['exam_id' => $exam->id]) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Applications') }}</a>
            @if($user?->hasPermission('edit_admission_exams'))
                <a href="{{ route('admissions.exams.edit', $exam) }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Edit') }}</a>
            @endif
            @if($user?->hasPermission('enter_admission_marks'))
                <a href="{{ route('admissions.marks', $exam) }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Enter marks') }}</a>
            @endif
        </div>
    </header>

    <div class="ds-card ds-pipeline">
        <div class="ds-pipeline__step"><span class="ds-pipeline__label">{{ __('Applied') }}</span><span class="ds-pipeline__value">{{ number_format($totalApplications) }}</span><span class="ds-pipeline__hint">{{ trans_choice(':count class|:count classes', $exam->classSettings->count(), ['count' => $exam->classSettings->count()]) }}</span></div>
        <div class="ds-pipeline__step"><span class="ds-pipeline__label">{{ __('Fee paid') }}</span><span class="ds-pipeline__value">{{ number_format($paidApplications) }}</span><span class="ds-pipeline__hint">{{ __('৳ :amount collected', ['amount' => number_format($collectedAmount, 2)]) }}</span></div>
        <div class="ds-pipeline__step"><span class="ds-pipeline__label">{{ __('Sat the exam') }}</span><span class="ds-pipeline__value">{{ number_format($appearedStudents) }}</span><span class="ds-pipeline__hint">{{ __(':count absent', ['count' => number_format($absentStudents)]) }}</span></div>
        <div class="ds-pipeline__step"><span class="ds-pipeline__label">{{ __('Passed') }}</span><span class="ds-pipeline__value">{{ number_format($passedStudents) }}</span><span class="ds-pipeline__hint">{{ __('of :count results in', ['count' => number_format($resultsIn)]) }}{{ $averageMarks !== null ? ' · ' . __('avg :avg', ['avg' => number_format($averageMarks, 1)]) : '' }}</span></div>
        <div class="ds-pipeline__step"><span class="ds-pipeline__label">{{ __('Enrolled') }}</span><span class="ds-pipeline__value">{{ number_format($admittedStudents) }}</span><span class="ds-pipeline__hint">{{ __(':count approved, waiting', ['count' => number_format($approvedAwaitingAdmission)]) }}</span></div>
    </div>

    <div class="ds-split">
        <div class="ds-card ds-split__main">
            <div class="ds-card__header"><h2 class="ds-card__title">{{ __('Admission funnel') }}</h2><span class="ds-card__hint">{{ __('share of the previous step') }}</span></div>
            <div class="ds-funnel">
                @foreach($funnel as [$label, $value, $base])
                    <div class="ds-funnel__row">
                        <span>{{ $label }}</span>
                        <span class="ds-funnel__bar" role="img" aria-label="{{ $label }}: {{ $pct($value, $base) }}%"><span style="width: {{ $pct($value, $base) }}%"></span></span>
                        <span class="ds-funnel__value">{{ $pct($value, $base) }}% · {{ number_format($value) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="ds-card ds-split__side">
            <div class="ds-card__header"><h2 class="ds-card__title">{{ __('Pending work') }}</h2></div>
            <div class="ds-link-list">
                <a href="{{ route('admissions.applications', ['exam_id' => $exam->id, 'status' => 'unpaid']) }}"><span>{{ __('Fee not collected') }}</span><span class="ds-tag ds-tag--warning" style="margin:0">{{ number_format($totalApplications - $paidApplications) }}</span></a>
                <a href="{{ route('admissions.marks', $exam) }}"><span>{{ __('Marks not entered') }}</span><span class="ds-tag ds-tag--warning" style="margin:0">{{ number_format($marksPending) }}</span></a>
                <a href="{{ route('admissions.results', ['exam_id' => $exam->id, 'result_status' => 'passed', 'review' => 'pending']) }}"><span>{{ __('Passed, not reviewed') }}</span><span class="ds-tag ds-tag--info" style="margin:0">{{ number_format($passedNotReviewed) }}</span></a>
                <a href="{{ route('admissions.approved', ['exam_id' => $exam->id]) }}"><span>{{ __('Approved, not enrolled') }}</span><span class="ds-tag ds-tag--success" style="margin:0">{{ number_format($approvedAwaitingAdmission) }}</span></a>
                <div><span>{{ __('Rejected') }}</span><span class="ds-tag" style="margin:0">{{ number_format($rejectedApplications) }}</span></div>
            </div>
        </div>
    </div>

    <div class="ds-card">
        <div class="ds-card__header"><h2 class="ds-card__title">{{ __('By class') }}</h2><span class="ds-card__hint">{{ __('pass mark is set per class') }}</span></div>
        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Class') }}</th>
                        <th class="ds-num">{{ __('Pass / total') }}</th>
                        <th class="ds-num">{{ __('Applied') }}</th>
                        <th class="ds-num">{{ __('Paid') }}</th>
                        <th class="ds-num">{{ __('Present') }}</th>
                        <th class="ds-num">{{ __('Passed') }}</th>
                        <th class="ds-num">{{ __('Failed') }}</th>
                        <th class="ds-num">{{ __('Enrolled') }}</th>
                        <th>{{ __('Pass rate') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classBreakdown as $row)
                        @php
                            $setting = $settings->get($row['school_class_id']);
                            $rate = $pct($row['passed'], $row['passed'] + $row['failed']);
                        @endphp
                        <tr>
                            <td><strong>{{ $row['class'] }}</strong></td>
                            <td class="ds-num">{{ $setting ? $trimMark($setting->pass_mark) . ' / ' . $trimMark($setting->total_mark ?? 100) : '—' }}</td>
                            <td class="ds-num">{{ number_format($row['total']) }}</td>
                            <td class="ds-num">{{ number_format($row['paid']) }}</td>
                            <td class="ds-num">{{ number_format($row['appeared']) }}</td>
                            <td class="ds-num" style="color:#15803d;font-weight:600">{{ number_format($row['passed']) }}</td>
                            <td class="ds-num" style="color:var(--c-danger)">{{ number_format($row['failed']) }}</td>
                            <td class="ds-num">{{ number_format($row['admitted']) }}</td>
                            <td class="ds-nowrap"><span class="ds-meter" aria-hidden="true"><span class="ds-meter__fill" style="width: {{ $rate }}%"></span></span><span class="ds-muted">{{ $row['passed'] + $row['failed'] ? $rate . '%' : '—' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="ds-table__empty">{{ __('No applications for this exam yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

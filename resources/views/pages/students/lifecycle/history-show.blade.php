@extends('layouts.master')

@section('contents')
{{-- Compact page: see docs/design/compact-admin-ui.md --}}
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / <a href="{{ route('students.history') }}">{{ __('History') }}</a></div>
            <h1 class="ds-page-header__title">{{ $student->full_name_en }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Student ID') }} <strong>{{ $student->student_cid }}</strong></span>
            <span class="ds-stat-chip">{{ __('Sessions') }} <strong>{{ $records->pluck('academic_session_id')->unique()->count() }}</strong></span>
            <a class="ds-btn ds-btn--secondary ds-btn--sm" href="{{ route('students.show', $student->id) }}">{{ __('Student profile') }}</a>
        </div>
    </header>

    <div class="ds-card" style="margin-bottom: var(--sp-3);">
        @if($records->isNotEmpty())
            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact">
                    <thead>
                        <tr>
                            <th data-stack-title>{{ __('Session') }}</th>
                            <th>{{ __('Class') }}</th>
                            <th class="ds-num">{{ __('Roll') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Promotion') }}</th>
                            <th>{{ __('Checkout Date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($records as $rec)
                            @php
                                $statusTone = ['active' => 'ds-tag--success', 'graduated' => 'ds-tag--info', 'withdrawn' => 'ds-tag--warning', 'transferred' => 'ds-tag--warning', 'expelled' => 'ds-tag--danger', 'dropout' => 'ds-tag--danger'][$rec->academic_status] ?? '';
                                $promotionTone = ['promoted' => 'ds-tag--success', 'retained' => 'ds-tag--warning', 'new_admission' => 'ds-tag--info', 'transfer_in' => 'ds-tag--info'][$rec->promotion_status] ?? '';
                            @endphp
                            <tr>
                                <td><strong>{{ $rec->academicSession->name_en ?? '—' }}</strong> @if($rec->is_current)<span class="ds-tag ds-tag--primary">{{ __('Current') }}</span>@endif</td>
                                <td>{{ $rec->schoolClass->name_en ?? '—' }}<span class="ds-sub">{{ collect([$rec->section?->name_en, $rec->group?->name_en])->filter()->implode(' · ') }}</span></td>
                                <td class="ds-num">{{ $rec->roll ?: '—' }}</td>
                                <td><span class="ds-tag {{ $statusTone }}">{{ __(ucfirst((string) $rec->academic_status)) }}</span></td>
                                <td><span class="ds-tag {{ $promotionTone }}">{{ __(\App\Models\StudentAcademicInformation::PROMOTION_STATUS_LABELS[$rec->promotion_status] ?? ucwords(str_replace('_', ' ', (string) $rec->promotion_status))) }}</span></td>
                                <td>{{ $rec->checkout_date ? $rec->checkout_date->format('d M Y') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ds-table__empty">{{ __('No academic records found for this student.') }}</div>
        @endif
    </div>

    @if($statusLogs->isNotEmpty())
        <div class="ds-card">
            <div class="ds-section">
                <h2 class="ds-section__title">{{ __('Status history') }}</h2>
                <ol class="ds-timeline">
                    @foreach($statusLogs as $log)
                        @php $isRestore = $log->action === \App\Models\StudentStatusLog::ACTION_RESTORE; @endphp
                        <li class="ds-timeline__item ds-timeline__item--{{ $isRestore ? 'success' : 'danger' }}">
                <div class="ds-sub">
                    {{ $log->effective_date->format('d M Y') }}
                    · {{ $log->academicInformation?->academicSession?->name_en }} {{ $log->academicInformation?->schoolClass?->name_en }}
                    @if($log->user) · by {{ $log->user->name }} @endif
                </div>
                <div style="font-size: var(--fs-sm);">
                    @if($isRestore)
                        <strong style="color: var(--c-success);">Restored</strong> after {{ $log->status }}.
                    @else
                        <strong>{{ ucfirst($log->status) }}</strong>
                        @if($log->dropoutReason) — {{ $log->dropoutReason->label() }}@endif
                        @if($log->reason) — {{ $log->reason }}@endif
                        @if($log->last_attended_date) (last attended {{ $log->last_attended_date->format('d M Y') }})@endif
                        @if(! empty($log->fee_ids)) · {{ count($log->fee_ids) }} fee(s) switched off @endif
                    @endif
                </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endif
</div>
@endsection

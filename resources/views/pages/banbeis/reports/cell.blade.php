@extends('layouts.master')

@section('contents')
@php
    use App\Support\Banbeis\Num;
    $bn = app()->getLocale() === 'bn';
    $label = fn (?array $item) => $item ? ($bn ? $item['label_bn'] : $item['label_en']) : '—';
    $genderLabel = ['boy' => __('Boy'), 'girl' => __('Girl'), 'total' => __('Boy and girl')][$gender];
    $canEdit = auth()->user()?->hasPermission('edit_students');
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb">
                <a href="{{ route('annual-survey.reports.index', ['academic_session_id' => $session->id]) }}">{{ __('Annual Survey Reports') }}</a> /
                <a href="{{ route('annual-survey.reports.show', ['number' => $report->number(), 'academic_session_id' => $session->id]) }}">{{ Num::digits((string) $report->number()) }}. {{ $bn ? $report->titleBn() : $report->titleEn() }}</a>
            </div>
            <h1 class="ds-page-header__title">{{ $label($rowItem) }} · {{ $label($groupItem) }} · {{ $genderLabel }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Students') }} <strong>{{ Num::format($items->count()) }}</strong></span>
        </div>
    </header>

    <div class="ds-card">
        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Student ID') }}</th>
                        <th data-stack-title>{{ __('Name') }}</th>
                        <th>{{ __('Class') }}</th>
                        <th>{{ __('Section') }}</th>
                        <th class="ds-num">{{ __('Roll') }}</th>
                        <th>{{ $data ? ($bn ? $data['field_label_bn'] : $data['field_label_en']) : '' }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td><span class="ds-code">{{ $item['student_cid'] ?? '—' }}</span></td>
                            <td style="font-weight: var(--fw-semibold);">{{ $item['name'] ?? '—' }}</td>
                            <td>{{ $item['class'] ?? '—' }}</td>
                            <td>{{ $item['section'] ?? '—' }}</td>
                            <td class="ds-num">{{ filled($item['roll']) ? Num::digits((string) $item['roll']) : '—' }}</td>
                            <td>{{ $item['field'] }}</td>
                            <td class="ds-actions">
                                @if($canEdit)
                                    <a href="{{ route('students.edit', $item['student_id']) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit student') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="ds-table__empty">{{ __('No students in this cell.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

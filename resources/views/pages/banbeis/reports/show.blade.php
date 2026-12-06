@extends('layouts.master')

@section('contents')
@php
    use App\Support\Banbeis\Num;
    $bn = app()->getLocale() === 'bn';
    $title = $bn ? $report->titleBn() : $report->titleEn();
    $strength = $data && ($data['layout'] ?? 'grid') === 'strength' ? $data['strength'] : null;
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb">
                <a href="{{ route('students.hub') }}">{{ __('Students') }}</a> /
                <a href="{{ route('annual-survey.reports.index', ['academic_session_id' => $session?->id]) }}">{{ __('Annual Survey Reports') }}</a> /
                {{ __('Report :number', ['number' => Num::digits((string) $report->number())]) }}
            </div>
            <h1 class="ds-page-header__title">{{ Num::digits((string) $report->number()) }}. {{ $title }}</h1>
        </div>
        <div class="ds-stat-chips">
            @if($strength)
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Present') }} <strong>{{ Num::format($strength['totals']['present']) }}</strong></span>
            @elseif($data)
                <span class="ds-stat-chip">{{ __('Boy') }} <strong>{{ Num::format($data['grand_total']['boy']) }}</strong></span>
                <span class="ds-stat-chip">{{ __('Girl') }} <strong>{{ Num::format($data['grand_total']['girl']) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Total') }} <strong>{{ Num::format($data['grand_total']['total']) }}</strong></span>
            @endif
            @if($report->number() > 1)
                <a class="ds-btn ds-btn--secondary ds-btn--sm" href="{{ route('annual-survey.reports.show', ['number' => $report->number() - 1] + request()->only('academic_session_id', 'show_empty')) }}" aria-label="{{ __('Previous report') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
            @endif
            @if($report->number() < max($numbers))
                <a class="ds-btn ds-btn--secondary ds-btn--sm" href="{{ route('annual-survey.reports.show', ['number' => $report->number() + 1] + request()->only('academic_session_id', 'show_empty')) }}" aria-label="{{ __('Next report') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
            @endif
        </div>
    </header>

    <div class="ds-card">
        @include('pages.banbeis.reports._survey-bar', ['action' => route('annual-survey.reports.show', $report->number())])

        @if($data)
            <div class="ds-toolbar" style="font-size: var(--fs-sm);">
                <span class="ds-muted">
                    {{ __('Session') }} {{ $session->name_en }}
                    @if($strength)
                        · {{ __('As of the reference date :date. Students are counted from their admission date; dropouts and leavers by their checkout date.', ['date' => Num::date($strength['as_of'])]) }}
                    @elseif($data['reconciles_with_master'] && $data['reconciles_scope'] === 'listed_classes')
                        · {{ __('Adds up to Report 1 for the classes shown.') }} {{ __('Students with missing details are shown under "Not recorded".') }}
                    @elseif($data['reconciles_with_master'])
                        · {{ __('Adds up to Report 1. Students with missing details are shown under "Not recorded".') }}
                    @elseif($report->number() === 9)
                        · {{ isset($data['previous_session']) ? __('Leavers of session :session', ['session' => $data['previous_session']]) : '' }}
                    @else
                        · {{ __('A part of the students in Report 1, so it does not add up to it.') }}
                    @endif
                </span>
                @if($data['ungendered'] > 0)
                    <span class="ds-toolbar__note" style="color: var(--c-danger);">{{ __(':count students have no gender recorded and are not counted.', ['count' => Num::format($data['ungendered'])]) }}</span>
                @endif
            </div>

            @if($strength)
                @include('pages.students.strength-report._table', ['report' => $strength])
            @elseif($data['notice'])
                <div class="ds-table__empty"><strong>{{ __($data['notice']) }}</strong></div>
            @else
                @include('pages.banbeis.reports._grid', [
                    'data' => $data + ['row_header' => $report->number() === 6 ? __('Age') : __('Class')],
                    'cellUrl' => fn ($row, $group, $gender) => route('annual-survey.reports.cell', ['number' => $report->number(), 'academic_session_id' => $session->id, 'row' => $row, 'group' => $group, 'gender' => $gender]),
                ])
            @endif

            @foreach($data['extra_tables'] as $index => $table)
                @if($table['rows'])
                    <div class="ds-section" style="padding: var(--sp-3) var(--sp-3) 0;">
                        <div class="ds-section__title">{{ $bn ? $table['title_bn'] : $table['title_en'] }}</div>
                    </div>
                    @include('pages.banbeis.reports._grid', [
                        'data' => $table + ['row_header' => __('Reason')],
                        'cellUrl' => fn ($row, $group, $gender) => route('annual-survey.reports.cell', ['number' => $report->number(), 'academic_session_id' => $session->id, 'table' => $index + 1, 'row' => $row, 'group' => $group, 'gender' => $gender]),
                    ])
                @endif
            @endforeach
        @endif
    </div>
</div>
@endsection

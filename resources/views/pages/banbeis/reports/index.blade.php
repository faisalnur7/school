@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Annual Survey') }}</div>
            <h1 class="ds-page-header__title">{{ __('Annual Survey Reports') }}</h1>
        </div>
        <div class="ds-stat-chips">
            @if($session && $survey)
                <a href="{{ route('annual-survey.reports.print', ['academic_session_id' => $session->id]) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary">
                    <i class="fas fa-print" aria-hidden="true"></i>{{ __('Print all') }}
                </a>
            @endif
        </div>
    </header>

    <div class="ds-card">
        @include('pages.banbeis.reports._survey-bar', ['action' => route('annual-survey.reports.index')])

        @if($session && $survey)
            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('Report') }}</th>
                            <th data-stack-title>{{ __('Title') }}</th>
                            <th class="ds-actions">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reports as $number => $report)
                            @php $url = route('annual-survey.reports.show', ['number' => $number, 'academic_session_id' => $session->id]); @endphp
                            <tr>
                                <td><span class="ds-code">{{ \App\Support\Banbeis\Num::digits((string) $number) }}</span></td>
                                <td>
                                    <a href="{{ $url }}" style="font-weight: var(--fw-semibold);">{{ app()->getLocale() === 'bn' ? $report->titleBn() : $report->titleEn() }}</a>
                                    <span class="ds-sub">{{ app()->getLocale() === 'bn' ? $report->titleEn() : $report->titleBn() }}</span>
                                </td>
                                <td class="ds-actions"><a href="{{ $url }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-table" aria-hidden="true"></i>{{ __('Open') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

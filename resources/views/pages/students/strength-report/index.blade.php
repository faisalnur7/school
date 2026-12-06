@extends('layouts.master')

@section('contents')
@php
    $isToday = $asOf->isToday();
@endphp

<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('students.hub') }}">{{ __('Students') }}</a> / {{ __('Student strength') }}</div>
            <h1 class="ds-page-header__title">{{ __('Student Strength Report') }}</h1>
        </div>
        @if($report)
            <div class="ds-stat-chips">
                @if($report['previous'])
                    <span class="ds-stat-chip">{{ __('Last year') }} <strong>{{ number_format($report['totals']['prev']) }}</strong></span>
                @endif
                <span class="ds-stat-chip">{{ __('Re-admitted') }} <strong>{{ number_format($report['totals']['seat']) }}</strong></span>
                <span class="ds-stat-chip">{{ __('New') }} <strong>{{ number_format($report['totals']['fresh']) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Dropouts') }} <strong>{{ number_format($report['totals']['dropout']) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Present') }} <strong>{{ number_format($report['totals']['present']) }}</strong></span>
            </div>
        @endif
    </header>

    <div class="ds-card">
        <form method="GET" action="{{ route('students.strength-report') }}" class="ds-toolbar">
            <select name="academic_session_id" class="ds-input" aria-label="{{ __('Session') }}">
                @foreach($sessions as $session)
                    <option value="{{ $session->id }}" @selected($report && $report['session']->id === $session->id)>{{ __('Session') }} {{ $session->name_en }}</option>
                @endforeach
            </select>
            <input type="date" name="as_of" value="{{ $asOf->toDateString() }}" class="ds-input" style="width: auto; max-width: 180px;" aria-label="{{ __('As of') }}">
            <input type="hidden" name="hide_empty" value="0">
            <label class="d-inline-flex align-items-center mb-0" style="gap: 6px; font-size: var(--fs-sm);">
                <input type="checkbox" name="hide_empty" value="1" @checked($hideEmpty)> {{ __('Hide classes with no students') }}
            </label>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Show') }}</button>
            @if($report)
                <span class="ds-toolbar__note">
                    {{ $report['previous'] ? __('Compared with session :session', ['session' => $report['previous']->name_en]) : __('No previous session in the system') }}
                </span>
                <a href="{{ route('students.strength-report.pdf', request()->only(['academic_session_id', 'as_of', 'hide_empty'])) }}" target="_blank" rel="noopener" class="ds-btn ds-btn--secondary">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('Download PDF') }}
                </a>
            @endif
        </form>

        @if(! $report)
            <div class="ds-table__empty">{{ __('Create an academic session to see this report.') }}</div>
        @else
            @include('pages.students.strength-report._table', ['report' => $report])
            <div class="ds-pager-row" style="justify-content: space-between; flex-wrap: wrap; gap: var(--sp-2); font-size: var(--fs-sm);">
                <span class="ds-muted">{{ __('As of :date. Dropouts and leavers count by their checkout date; a student who came back is not counted after their return.', ['date' => $asOf->format('d M Y')]) }}</span>
                @if($isToday)
                    @php $matches = $report['totals']['present'] === $report['active_now']; @endphp
                    <span class="{{ $matches ? 'ds-muted' : '' }}" @unless($matches) style="color: var(--c-danger);" @endunless>
                        {{ $matches
                            ? __('Check: present total matches the :count students active today.', ['count' => number_format($report['active_now'])])
                            : __('Check: :count students are active today, but the present total is :present. Check for students whose status was changed outside checkout or restore.', ['count' => number_format($report['active_now']), 'present' => number_format($report['totals']['present'])]) }}
                    </span>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

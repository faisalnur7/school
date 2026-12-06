@extends('layouts.master')

@section('contents')
@php
    $columns = [
        'prev' => [__('Students'), $report && $report['previous'] ? $report['previous']->name_en : __('last year')],
        'prev_dropout' => [__('Dropout'), $report && $report['previous'] ? $report['previous']->name_en : __('last year')],
        'available' => [__('Available'), __('= students − dropout')],
        'seat' => [__('Seat confirmation'), __('promoted or kept back')],
        'forms' => [__('Form sale'), __('counter + online')],
        'fresh' => [__('New admitted'), $report ? $report['session']->name_en : ''],
        'total' => [__('Re-admitted & new'), __('= seat + new')],
        'dropout' => [__('Dropout'), $report ? $report['session']->name_en : ''],
        'other_left' => [__('Other left'), __('transfer, withdraw, expel, graduate')],
        'present' => [__('Present total'), __('= re-admitted & new − left')],
    ];
    $calculated = ['available', 'total', 'present'];
    $cell = fn ($value) => $value === null ? '—' : number_format($value);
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
            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('No.') }}</th>
                            <th data-stack-title>{{ __('Class') }}</th>
                            @foreach($columns as $key => [$label, $hint])
                                <th class="ds-num" @if(in_array($key, $calculated, true)) style="background: var(--c-surface-muted);" @endif>
                                    {{ $label }}<span class="ds-sub" style="font-weight: 400; text-transform: none; letter-spacing: 0;">{{ $hint }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['rows'] as $row)
                            <tr>
                                <td class="ds-muted">{{ $loop->iteration }}</td>
                                <td><strong>{{ $row['name'] }}</strong></td>
                                @foreach(array_keys($columns) as $key)
                                    <td class="ds-num {{ $row[$key] === 0 || $row[$key] === null ? 'ds-muted' : '' }}"
                                        @if(in_array($key, $calculated, true)) style="background: var(--c-surface-muted);{{ $key === 'present' ? ' font-weight: 700;' : '' }}" @endif>{{ $cell($row[$key]) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) + 2 }}" class="ds-table__empty">{{ __('No students or form sales in this session yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if($report['rows']->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td></td>
                                <td>{{ __('Total') }}</td>
                                @foreach(array_keys($columns) as $key)
                                    <td class="ds-num">{{ $cell($report['totals'][$key]) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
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

@extends('layouts.master')

@section('contents')
    <div class="container-fluid py-3 ds-att-daily">
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('attendance.hub') }}">{{ __('Attendance') }}</a> / {{ __('Daily Report') }}</div>
                <h1 class="ds-page-header__title">{{ __('Daily Attendance Report') }}</h1>
                <span class="ds-sub">{{ $date->format('l, d M Y') }}{{ $session ? ' · '.$session->name_en : '' }}</span>
            </div>
            <div class="ds-stat-chips">
                <span class="ds-stat-chip">{{ __('Students') }} <strong>{{ number_format($totals['students']) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Present') }} <strong>{{ number_format($totals['present']) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Absent') }} <strong>{{ number_format($totals['absent']) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Taken') }} <strong>{{ $totals['taken'] }}/{{ $totals['sections'] }}</strong></span>
            </div>
        </header>

        <div class="ds-card">
            @php
                $dayUrl = fn ($day) => route('attendance.report.daily', ['date' => $day->toDateString(), 'session_id' => $session?->id]);
            @endphp
            <form method="GET" class="ds-toolbar ds-att-daily__filters d-print-none" role="search">
                <div class="ds-att-daily__day">
                    <a class="ds-btn ds-btn--secondary" href="{{ $dayUrl($date->copy()->subDay()) }}" aria-label="{{ __('Previous day') }}" title="{{ __('Previous day') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
                    <input type="date" name="date" class="ds-input ds-toolbar__date" value="{{ $date->toDateString() }}" aria-label="{{ __('Date') }}">
                    <a class="ds-btn ds-btn--secondary" href="{{ $dayUrl($date->copy()->addDay()) }}" aria-label="{{ __('Next day') }}" title="{{ __('Next day') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                </div>
                <select name="session_id" class="ds-input" aria-label="{{ __('Session') }}">
                    @foreach ($sessions as $option)
                        <option value="{{ $option->id }}" @selected($session?->id === $option->id)>{{ $option->name_en }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ds-btn ds-btn--primary">{{ __('Show') }}</button>
                @unless ($date->isToday())
                    <a class="ds-btn ds-btn--secondary" href="{{ $dayUrl(now()) }}">{{ __('Today') }}</a>
                @endunless
                @if ($dayOff)
                    <span class="ds-tag ds-tag--info ds-att-daily__off">{{ $dayOff }}</span>
                @endif
                <div class="ds-att-daily__export">
                    <a class="ds-btn ds-btn--secondary" href="{{ route('attendance.report.daily.pdf', ['date' => $date->toDateString(), 'session_id' => $session?->id]) }}"><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('PDF') }}</a>
                </div>
            </form>

            <div class="ds-table-wrap">
                <table class="ds-table ds-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('Class') }}</th>
                            <th class="ds-num">{{ __('Students') }}</th>
                            <th class="ds-num">{{ __('Present') }}</th>
                            <th class="ds-num">{{ __('Absent') }}</th>
                            <th class="ds-num">{{ __('Present %') }}</th>
                            <th>{{ __('Absent rolls') }}</th>
                            <th>{{ __('Taken by') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>
                                    <span style="font-weight: var(--fw-semibold)">{{ $row['section']->schoolClass?->name_en }} · {{ $row['section']->name_en }}</span>
                                    @if ($label = $row['section']->shiftVersionLabel())
                                        <span class="ds-sub">{{ $label }}</span>
                                    @endif
                                </td>
                                <td class="ds-num">{{ $row['students'] }}</td>
                                @if ($row['attendance'])
                                    <td class="ds-num ds-in">{{ $row['present'] }}</td>
                                    <td class="ds-num {{ $row['absent']->isEmpty() ? 'ds-muted' : 'ds-out' }}">{{ $row['absent']->count() }}</td>
                                    <td class="ds-num">{{ $row['percentage'] === null ? '—' : $row['percentage'].'%' }}</td>
                                    <td class="ds-att-daily__rolls">
                                        @forelse ($row['absent'] as $student)
                                            <span class="ds-code" title="{{ $student['name'] }}">{{ $student['roll'] ?: ($student['name'] ?: '—') }}</span>
                                        @empty
                                            <span class="ds-muted">—</span>
                                        @endforelse
                                    </td>
                                    <td>{{ ($row['attendance']->updatedBy ?? $row['attendance']->takenBy)?->name ?? '—' }}</td>
                                @else
                                    <td class="ds-num ds-muted">—</td>
                                    <td class="ds-num ds-muted">—</td>
                                    <td class="ds-num ds-muted">—</td>
                                    <td class="ds-muted">—</td>
                                    <td><span class="ds-tag ds-tag--warning">{{ __('Not taken') }}</span></td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="7" class="ds-table__empty">{{ __('No classes to show for this session.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

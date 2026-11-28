@extends('layouts.master')

@section('contents')
{{-- Compact list page: see docs/design/compact-admin-ui.md --}}
@php
    $rows = $shareholders->sortByDesc('capital')->values();
    $investors = $rows->filter(fn ($s) => $s['capital'] > 0)->count();
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('financials.hub') }}">{{ __('Income & Expense') }}</a> / <a href="{{ route('shareholders.index') }}">{{ __('Shareholders') }}</a> / {{ __('Contribution') }}</div>
            <h1 class="ds-page-header__title">{{ __('Shareholder contribution') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Shareholders') }} <strong>{{ number_format($rows->count()) }}</strong></span>
            <span class="ds-stat-chip">{{ __('With capital') }} <strong>{{ number_format($investors) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Net capital') }} <strong>৳ {{ number_format($totalCapital, 2) }}</strong></span>
            <a href="{{ route('shareholders.contribution.pdf') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('Download PDF') }}</a>
        </div>
    </header>

    <div class="ds-card">
        @if($rows->isNotEmpty() && $totalCapital <= 0)
            <div class="ds-toolbar" style="justify-content: space-between;">
                <span class="ds-muted" style="font-size: var(--fs-sm);">{{ __('No capital has been recorded yet, so every share is 0%.') }}</span>
                <a href="{{ route('shareholders.index') }}" class="ds-btn ds-btn--secondary ds-btn--sm">{{ __('Add capital') }}</a>
            </div>
        @endif
        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th data-stack-title>{{ __('Shareholder') }}</th>
                        <th class="ds-num">{{ __('Net investment (৳)') }}</th>
                        <th>{{ __('Share') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $i => $s)
                        @php $pct = $totalCapital > 0 ? max(0, ($s['capital'] / $totalCapital) * 100) : 0; @endphp
                        <tr>
                            <td><span class="ds-rank {{ $pct > 0 && $i < 3 ? 'ds-rank--top' : '' }}">{{ $i + 1 }}</span></td>
                            <td style="font-weight: var(--fw-semibold);">{{ $s['name'] }}</td>
                            <td class="ds-num {{ $s['capital'] < 0 ? 'ds-out' : '' }}">{{ number_format($s['capital'], 2) }}</td>
                            <td class="ds-nowrap" style="min-width: 170px;">
                                <span class="ds-meter" style="width: 120px;"><span class="ds-meter__fill" style="width: {{ min(100, round($pct, 1)) }}%"></span></span>
                                <strong>{{ number_format($pct, 1) }}%</strong>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="ds-table__empty">{{ __('No shareholders yet.') }} <a href="{{ route('shareholders.create') }}">{{ __('Add shareholder') }}</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

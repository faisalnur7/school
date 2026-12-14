@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = ['all' => __('All'), 'available' => __('Available'), 'none' => __('None left')];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / {{ __('Asset stock') }}</div>
            <h1 class="ds-page-header__title">{{ __('Asset stock') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Units owned (filtered)') : __('Units owned') }} <strong>{{ number_format($units['owned']) }}</strong></span>
            @if($units['issued'] > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Issued out') }} <strong>{{ number_format($units['issued']) }}</strong></span>
            @endif
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Available') }} <strong>{{ number_format($units['available']) }}</strong></span>
            <a href="{{ route('asset-issues.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Issue asset') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Availability') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('asset-issues.stock') }}" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search assets') }}" placeholder="{{ __('Search by asset name') }}">
            <select name="asset_category_id" class="ds-input" aria-label="{{ __('Category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach($assetCategories as $category)
                    <option value="{{ $category->id }}" @selected(request('asset_category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('asset-issues.stock', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            <span class="ds-toolbar__note">{{ __('Active assets only.') }}</span>
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Asset') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th style="min-width: 150px;">{{ __('In use') }}</th>
                        <th class="ds-num">{{ __('Owned') }}</th>
                        <th class="ds-num">{{ __('Issued') }}</th>
                        <th class="ds-num">{{ __('Available') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assets as $a)
                        @php
                            $issued = (int) $a->issued_units;
                            $available = (int) $a->quantity - $issued;
                            $pct = $a->quantity > 0 ? min(100, round($issued / $a->quantity * 100)) : 0;
                        @endphp
                        <tr>
                            <td style="min-width: 200px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $a->name }}</span>
                                @if((float) $a->bought_total > 0)
                                    <span class="ds-sub">{{ __('Bought for ৳ :amount', ['amount' => number_format((float) $a->bought_total, 2)]) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($a->category)
                                    <span class="ds-tag">{{ $a->category->name }}</span>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td class="ds-nowrap">
                                <span class="ds-meter" style="width: 100px;" role="img" aria-label="{{ __(':pct% issued', ['pct' => $pct]) }}"><span class="ds-meter__fill" style="width: {{ $pct }}%"></span></span>
                                <span class="ds-muted">{{ $pct }}%</span>
                            </td>
                            <td class="ds-num {{ $a->quantity > 0 ? '' : 'ds-muted' }}">{{ number_format($a->quantity) }}</td>
                            <td class="ds-num {{ $issued > 0 ? '' : 'ds-muted' }}">{{ number_format($issued) }}</td>
                            <td class="ds-num {{ $available > 0 ? 'ds-in' : 'ds-out' }}" style="font-weight: var(--fw-semibold);">{{ number_format($available) }}</td>
                            <td class="ds-actions">
                                @if($available > 0)
                                    <a href="{{ route('asset-issues.create', ['asset_id' => $a->id]) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-hand-holding" aria-hidden="true"></i>{{ __('Issue') }}</a>
                                @endif
                                @if($issued > 0)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $a->name])">
                                        <x-row-actions.item href="{{ route('asset-issues.index', ['asset_id' => $a->id, 'status' => 'issued']) }}" icon="fa-clipboard-list">{{ __('Who has it') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                {{ $hasFilters || $status !== 'all' ? __('No assets match these filters.') : __('No active assets yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($assets->hasPages())
            <div class="ds-pager-row">{{ $assets->links() }}</div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'low' => __('Low stock'),
        'out' => __('Out of stock'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Stock report') }}</div>
            <h1 class="ds-page-header__title">{{ __('Stock report') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Units in stock') }} <strong>{{ number_format($totalUnits) }}</strong></span>
            @if($tabCounts['low'] > 0)
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Low stock') }} <strong>{{ number_format($tabCounts['low']) }}</strong></span>
            @endif
            <span class="ds-stat-chip">{{ $hasFilters ? __('Stock value (filtered, ৳)') : __('Stock value (৳)') }} <strong>{{ number_format((float) $totalInventoryValue, 2) }}</strong></span>
            @if(auth()->user()?->hasPermission('manage_inventory_products'))
                <a href="{{ route('inventory.opening-stock.create') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-boxes" aria-hidden="true"></i>{{ __('Opening stock') }}</a>
            @endif
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Stock level') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search products') }}" placeholder="{{ __('Search by product name') }}">
            <select name="category_id" class="ds-input" aria-label="{{ __('Category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="school_class_id" class="ds-input" aria-label="{{ __('Class') }}">
                <option value="">{{ __('All classes') }}</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(request('school_class_id') == $class->id)>{{ $class->name_en }}</option>
                @endforeach
            </select>
            <select name="group_id" class="ds-input" aria-label="{{ __('Group') }}">
                <option value="">{{ __('All groups') }}</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name_en }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('inventory.reports.stock', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            <span class="ds-toolbar__note">{{ __('Value = stock × average cost. Made-to-order items are not listed.') }}</span>
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Product') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th class="ds-num">{{ __('Stock') }}</th>
                        <th class="ds-num">{{ __('Avg cost (৳)') }}</th>
                        <th class="ds-num">{{ __('Last cost (৳)') }}</th>
                        <th class="ds-num">{{ __('Value (৳)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        @php
                            $isLow = $item->is_active && $item->current_stock < $item->minimum_stock_alert;
                            $scope = collect([$item->schoolClass?->name_en, $item->group?->name_en])->filter()->implode(' · ');
                            $avgCost = (float) ($item->average_cost ?? $item->purchase_price);
                            $value = $item->stockValue();
                        @endphp
                        <tr>
                            <td style="min-width: 220px; max-width: 420px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $item->name }}</span>
                                <span class="ds-sub">{{ $scope !== '' ? $scope : __('All classes') }}@if(! $item->is_active) · {{ __('Inactive') }}@endif</span>
                            </td>
                            <td>
                                @if($item->category)
                                    <span class="ds-tag">{{ $item->category->name }}</span>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td class="ds-num">
                                <span class="{{ $isLow ? 'ds-out' : ($item->current_stock == 0 ? 'ds-muted' : '') }}" style="font-weight: var(--fw-semibold);">{{ number_format($item->current_stock) }}@if($item->unit) <span class="ds-muted" style="font-weight: normal;">{{ $item->unit }}</span>@endif</span>
                                <span class="ds-sub">{{ $item->minimum_stock_alert > 0 ? __('Alert below :n', ['n' => number_format($item->minimum_stock_alert)]) : __('No alert') }}</span>
                            </td>
                            <td class="ds-num {{ $avgCost > 0 ? '' : 'ds-muted' }}">{{ number_format($avgCost, 2) }}</td>
                            <td class="ds-num {{ (float) $item->purchase_price > 0 ? '' : 'ds-muted' }}">{{ number_format((float) $item->purchase_price, 2) }}</td>
                            <td class="ds-num {{ $value > 0 ? '' : 'ds-muted' }}" style="font-weight: var(--fw-semibold);">{{ number_format($value, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                {{ $hasFilters || $status !== 'all' ? __('No products match these filters.') : __('No stocked products yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="ds-pager-row">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection

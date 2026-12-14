@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Low stock') }}</div>
            <h1 class="ds-page-header__title">{{ __('Low stock') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip {{ $summary['total'] > 0 ? 'ds-stat-chip--danger' : 'ds-stat-chip--success' }}">{{ $hasFilters ? __('Products (filtered)') : __('Products') }} <strong>{{ number_format($summary['total']) }}</strong></span>
            @if($summary['out'] > 0)
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Out of stock') }} <strong>{{ number_format($summary['out']) }}</strong></span>
            @endif
            <span class="ds-stat-chip">{{ __('Units short') }} <strong>{{ number_format($summary['short']) }}</strong></span>
            @if($canPurchase)
                <a href="{{ route('inventory.purchases.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-cart-plus" aria-hidden="true"></i>{{ __('New purchase') }}</a>
            @endif
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <form method="GET" class="ds-toolbar" role="search">
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search products') }}" placeholder="{{ __('Search by product name') }}">
            <select name="category_id" class="ds-input" aria-label="{{ __('Category') }}">
                <option value="">{{ __('All categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('inventory.reports.lowStock') }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            <span class="ds-toolbar__note">{{ __('Active products below their alert level, emptiest first.') }}</span>
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Product') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th style="min-width: 170px;">{{ __('Level') }}</th>
                        <th class="ds-num">{{ __('Stock') }}</th>
                        <th class="ds-num">{{ __('Short by') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        @php
                            $scope = collect([$item->schoolClass?->name_en, $item->group?->name_en])->filter()->implode(' · ');
                            $alert = max(1, (int) $item->minimum_stock_alert);
                            $pct = min(100, round(((int) $item->current_stock / $alert) * 100));
                            $short = (int) $item->minimum_stock_alert - (int) $item->current_stock;
                        @endphp
                        <tr>
                            <td style="min-width: 220px; max-width: 420px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $item->name }}</span>
                                <span class="ds-sub">{{ $scope !== '' ? $scope : __('All classes') }}</span>
                            </td>
                            <td>
                                @if($item->category)
                                    <span class="ds-tag">{{ $item->category->name }}</span>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td class="ds-nowrap">
                                <span class="ds-meter" style="width: 120px;" role="img" aria-label="{{ __(':pct% of alert level', ['pct' => $pct]) }}"><span class="ds-meter__fill ds-meter__fill--low" style="width: {{ $pct }}%"></span></span>
                                @if($item->current_stock == 0)
                                    <span class="ds-tag ds-tag--danger">{{ __('Out') }}</span>
                                @endif
                            </td>
                            <td class="ds-num">
                                <span class="ds-out" style="font-weight: var(--fw-semibold);">{{ number_format($item->current_stock) }}</span>
                                <span class="ds-sub">{{ __('Alert below :n', ['n' => number_format($item->minimum_stock_alert)]) }}</span>
                            </td>
                            <td class="ds-num">{{ number_format($short) }}@if($item->unit) <span class="ds-muted">{{ $item->unit }}</span>@endif</td>
                            <td class="ds-actions">
                                @if($canPurchase)
                                    <a href="{{ route('inventory.purchases.create') }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-cart-plus" aria-hidden="true"></i>{{ __('Restock') }}</a>
                                @endif
                                @if(auth()->user()?->hasPermission('manage_inventory_products'))
                                    <x-row-actions :label="__('More actions for :name', ['name' => $item->name])">
                                        <x-row-actions.item href="{{ route('inventory.products.edit', $item->id) }}" icon="fa-pen">{{ __('Edit product') }}</x-row-actions.item>
                                        <x-row-actions.item href="{{ route('inventory.opening-stock.create', ['q' => $item->name]) }}" icon="fa-boxes">{{ __('Add opening stock') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                {{ $hasFilters ? __('No low-stock products match these filters.') : __('Nothing is low on stock.') }}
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

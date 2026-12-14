@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'low' => __('Low stock'),
        'made_to_order' => __('Made to order'),
        'inactive' => __('Inactive'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Products') }}</div>
            <h1 class="ds-page-header__title">{{ __('Products') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Total (filtered)') : __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            @if($tabCounts['low'] > 0)
                <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Low stock') }} <strong>{{ number_format($tabCounts['low']) }}</strong></span>
            @endif
            <span class="ds-stat-chip">{{ __('Stock value (৳)') }} <strong>{{ number_format($stockValue, 2) }}</strong></span>
            <a href="{{ route('inventory.products.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add product') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Product status') }}">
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
                <a href="{{ route('inventory.products.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Product') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Stock') }}</th>
                        <th class="ds-num">{{ __('Cost (৳)') }}</th>
                        <th class="ds-num">{{ __('Price (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        @php
                            $madeToOrder = $item->isMadeToOrder();
                            $isLow = ! $madeToOrder && $item->is_active && $item->current_stock < $item->minimum_stock_alert;
                            $scope = collect([$item->schoolClass?->name_en, $item->group?->name_en])->filter()->implode(' · ');
                        @endphp
                        <tr>
                            <td style="min-width: 220px; max-width: 420px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $item->name }}</span>
                                <span class="ds-sub">{{ $scope !== '' ? $scope : __('All classes') }}@if($item->unit) · {{ __('per :unit', ['unit' => $item->unit]) }}@endif</span>
                            </td>
                            <td>
                                @if($item->category)
                                    <span class="ds-tag">{{ $item->category->name }}</span>
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if(! $item->is_active)
                                    <span class="ds-tag">{{ __('Inactive') }}</span>
                                @elseif($isLow)
                                    <span class="ds-tag ds-tag--danger">{{ __('Low stock') }}</span>
                                @else
                                    <span class="ds-tag ds-tag--success">{{ __('Active') }}</span>
                                @endif
                            </td>
                            <td class="ds-num">
                                @if($madeToOrder)
                                    <span class="ds-tag ds-tag--info">{{ __('Made to order') }}</span>
                                @else
                                    <span class="{{ $isLow ? 'ds-out' : ($item->current_stock == 0 ? 'ds-muted' : '') }}" style="font-weight: var(--fw-semibold);">{{ number_format($item->current_stock) }}</span>
                                    <span class="ds-sub">{{ $item->minimum_stock_alert > 0 ? __('Alert below :n', ['n' => number_format($item->minimum_stock_alert)]) : __('No alert') }}</span>
                                @endif
                            </td>
                            <td class="ds-num {{ (float) $item->purchase_price > 0 ? '' : 'ds-muted' }}">{{ number_format((float) $item->purchase_price, 2) }}</td>
                            <td class="ds-num">
                                <span class="{{ (float) $item->selling_price > 0 ? '' : 'ds-muted' }}">{{ number_format((float) $item->selling_price, 2) }}</span>
                                @if($item->is_flexible_price)
                                    <span class="ds-sub">{{ __('Flexible') }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('inventory.products.edit', $item->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $item->name])">
                                    <x-row-actions.item action="{{ route('inventory.products.destroy', $item->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this product?') }}" confirm-action="{{ __('Delete product') }}" confirm-cancel="{{ __('Keep product') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No products match these filters.') }}
                                @else
                                    {{ __('No products yet.') }} <a href="{{ route('inventory.products.create') }}">{{ __('Add a product') }}</a>
                                @endif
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

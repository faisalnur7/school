@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'active' => __('Active'),
        'inactive' => __('Inactive'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Categories') }}</div>
            <h1 class="ds-page-header__title">{{ __('Categories') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Total (filtered)') : __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($tabCounts['active']) }}</strong></span>
            @if($tabCounts['inactive'] > 0)
                <span class="ds-stat-chip">{{ __('Inactive') }} <strong>{{ number_format($tabCounts['inactive']) }}</strong></span>
            @endif
            <a href="{{ route('inventory.categories.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add category') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Category status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search categories') }}" placeholder="{{ __('Search by category name') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($search !== '')
                <a href="{{ route('inventory.categories.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Category') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Products') }}</th>
                        <th class="ds-num">{{ __('Low stock') }}</th>
                        <th class="ds-num">{{ __('Stock value (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td style="min-width: 200px;">
                                <span style="font-weight: var(--fw-semibold);">{{ $category->name }}</span>
                            </td>
                            <td>
                                <span class="ds-tag {{ $category->is_active ? 'ds-tag--success' : '' }}">{{ $category->is_active ? __('Active') : __('Inactive') }}</span>
                            </td>
                            <td class="ds-num {{ $category->items_count > 0 ? '' : 'ds-muted' }}">{{ number_format($category->items_count) }}</td>
                            <td class="ds-num {{ $category->low_stock_count > 0 ? 'ds-out' : 'ds-muted' }}">{{ number_format($category->low_stock_count) }}</td>
                            <td class="ds-num {{ (float) $category->stock_value > 0 ? '' : 'ds-muted' }}">{{ number_format((float) $category->stock_value, 2) }}</td>
                            <td class="ds-actions">
                                <a href="{{ route('inventory.categories.edit', $category->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $category->name])">
                                    <x-row-actions.item href="{{ route('inventory.products.index', ['category_id' => $category->id]) }}" icon="fa-list">{{ __('View products') }}</x-row-actions.item>
                                    @if($category->low_stock_count > 0)
                                        <x-row-actions.item href="{{ route('inventory.products.index', ['category_id' => $category->id, 'status' => 'low']) }}" icon="fa-exclamation-triangle">{{ __('View low stock') }}</x-row-actions.item>
                                    @endif
                                    @if($category->items_count === 0)
                                        <x-row-actions.item action="{{ route('inventory.categories.destroy', $category->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this category?') }}" confirm-action="{{ __('Delete category') }}" confirm-cancel="{{ __('Keep category') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($search !== '' || $status !== 'all')
                                    {{ __('No categories match these filters.') }}
                                @else
                                    {{ __('No categories yet.') }} <a href="{{ route('inventory.categories.create') }}">{{ __('Add a category') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="ds-pager-row">{{ $categories->links() }}</div>
        @endif
    </div>
</div>
@endsection

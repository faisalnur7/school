@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'due' => __('Money due'),
        'active' => __('Active'),
        'inactive' => __('Inactive'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Suppliers') }}</div>
            <h1 class="ds-page-header__title">{{ __('Suppliers') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $search !== '' ? __('Total (filtered)') : __('Total') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Active') }} <strong>{{ number_format($tabCounts['active']) }}</strong></span>
            @if($totalDue > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Due (৳)') }} <strong>{{ number_format($totalDue, 2) }}</strong></span>
            @endif
            <a href="{{ route('inventory.suppliers.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add supplier') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Supplier status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search suppliers') }}" placeholder="{{ __('Search by name, company, phone or email') }}">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($search !== '')
                <a href="{{ route('inventory.suppliers.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Supplier') }}</th>
                        <th>{{ __('Contact') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Purchased (৳)') }}</th>
                        <th class="ds-num">{{ __('Due (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        @php
                            $initials = collect(preg_split('/\s+/', trim($supplier->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                            $due = (float) $supplier->due_total;
                            $purchasesUrl = route('inventory.purchases.index', ['supplier_id' => $supplier->id]);
                        @endphp
                        <tr>
                            <td style="min-width: 220px;">
                                <div class="ds-person">
                                    <span class="ds-avatar" aria-hidden="true">{{ $initials }}</span>
                                    <div>
                                        <a href="{{ $purchasesUrl }}" class="ds-person__name">{{ $supplier->name }}</a>
                                        @if($supplier->company_name)<span class="ds-sub">{{ $supplier->company_name }}</span>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="{{ $supplier->phone || $supplier->email ? '' : 'ds-muted' }}">
                                @if($supplier->phone || $supplier->email)
                                    {{ $supplier->phone ?: $supplier->email }}
                                    @if($supplier->phone && $supplier->email)<span class="ds-sub">{{ $supplier->email }}</span>@endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="ds-tag {{ $supplier->status ? 'ds-tag--success' : '' }}">{{ $supplier->status ? __('Active') : __('Inactive') }}</span>
                            </td>
                            <td class="ds-num">
                                <span class="{{ (float) $supplier->purchased_total > 0 ? '' : 'ds-muted' }}">{{ number_format((float) $supplier->purchased_total, 2) }}</span>
                                <span class="ds-sub">{{ trans_choice(':count purchase|:count purchases', $supplier->purchase_orders_count, ['count' => $supplier->purchase_orders_count]) }}</span>
                            </td>
                            <td class="ds-num {{ $due > 0 ? 'ds-out' : 'ds-muted' }}">{{ number_format($due, 2) }}</td>
                            <td class="ds-actions">
                                <a href="{{ route('inventory.suppliers.edit', $supplier->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $supplier->name])">
                                    <x-row-actions.item href="{{ $purchasesUrl }}" icon="fa-list">{{ __('View purchases') }}</x-row-actions.item>
                                    @if($supplier->status)
                                        <x-row-actions.item href="{{ route('inventory.purchases.create', ['supplier_id' => $supplier->id]) }}" icon="fa-cart-plus">{{ __('New purchase') }}</x-row-actions.item>
                                    @endif
                                    @if($supplier->purchase_orders_count === 0)
                                        <x-row-actions.item action="{{ route('inventory.suppliers.destroy', $supplier->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this supplier?') }}" confirm-action="{{ __('Delete supplier') }}" confirm-cancel="{{ __('Keep supplier') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($search !== '' || $status !== 'all')
                                    {{ __('No suppliers match these filters.') }}
                                @else
                                    {{ __('No suppliers yet.') }} <a href="{{ route('inventory.suppliers.create') }}">{{ __('Add a supplier') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suppliers->hasPages())
            <div class="ds-pager-row">{{ $suppliers->links() }}</div>
        @endif
    </div>
</div>
@endsection

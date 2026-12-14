@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'due' => __('Money due'),
        'paid' => __('Fully paid'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Sales') }}</div>
            <h1 class="ds-page-header__title">{{ __('Sales') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Sales (filtered)') : __('Sales') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Sold (৳)') }} <strong>{{ number_format($totals['total'], 2) }}</strong></span>
            @if($totals['due'] > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Due (৳)') }} <strong>{{ number_format($totals['due'], 2) }}</strong></span>
            @endif
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Payment status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('inventory.sales.hub') }}" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search sales') }}" placeholder="{{ __('Search by receipt, student or item') }}">
            <select name="inventory_item_id" class="ds-input" aria-label="{{ __('Item') }}">
                <option value="">{{ __('All items') }}</option>
                @foreach($allItems as $item)
                    <option value="{{ $item->id }}" @selected((string) request('inventory_item_id') === (string) $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
            <select name="purchase_id" class="ds-input" aria-label="{{ __('Purchase') }}">
                <option value="">{{ __('Any purchase') }}</option>
                @foreach($purchases as $purchase)
                    <option value="{{ $purchase->id }}" @selected((string) request('purchase_id') === (string) $purchase->id)>
                        {{ $purchase->reference_no ?: '#' . $purchase->id }} · {{ $purchase->supplier?->name ?? __('Supplier') }}
                    </option>
                @endforeach
            </select>
            <input type="text" name="from" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('from') }}" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}" autocomplete="off">
            <input type="text" name="to" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('to') }}" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}" autocomplete="off">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('inventory.sales.hub', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        @if($selectedPurchase)
            @php $purchaseItemNames = $selectedPurchase->items->map(fn ($i) => $i->inventoryItem?->name)->filter()->unique()->values(); @endphp
            <div class="ds-toolbar">
                <span class="ds-muted">
                    {{ __('Showing sales of the :n items bought in :ref (:supplier, :date):', [
                        'n' => $purchaseItemNames->count(),
                        'ref' => $selectedPurchase->reference_no ?: '#' . $selectedPurchase->id,
                        'supplier' => $selectedPurchase->supplier?->name ?? __('Supplier'),
                        'date' => $selectedPurchase->purchase_date?->format('d M Y') ?? '—',
                    ]) }}
                    <strong style="color: var(--c-text);">{{ \Illuminate\Support\Str::limit($purchaseItemNames->implode(', '), 160) }}</strong>
                </span>
                <span class="ds-toolbar__note">{{ __('Matched by item, not by batch.') }}</span>
            </div>
        @endif

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th data-stack-title>{{ __('Buyer') }}</th>
                        <th>{{ __('Items') }}</th>
                        <th class="ds-num">{{ __('Total (৳)') }}</th>
                        <th class="ds-num">{{ __('Paid (৳)') }}</th>
                        <th class="ds-num">{{ __('Due (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        @php
                            $lines = $sale->items ?? collect();
                            $names = $lines->map(fn ($line) => ($line->inventoryItem?->name ?? __('Item')) . ((int) $line->quantity > 1 ? ' × ' . (int) $line->quantity : ''))->values();
                            $buyer = $sale->student?->full_name_en;
                            $initials = $buyer ? collect(preg_split('/\s+/', trim($buyer)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') : '?';
                            $paid = (float) $sale->paid_amount;
                            $due = (float) $sale->due_amount;
                        @endphp
                        <tr>
                            <td class="ds-nowrap">
                                {{ $sale->payment?->payment_date?->format('d M Y') ?? '—' }}
                                <span class="ds-sub">{{ $sale->payment?->receipt_no ?? __('No receipt') }}</span>
                            </td>
                            <td style="min-width: 200px;">
                                <div class="ds-person">
                                    <span class="ds-avatar" aria-hidden="true">{{ $initials }}</span>
                                    <div>
                                        @if($sale->student && $canViewStudents)
                                            <a href="{{ route('students.show', $sale->student->id) }}" class="ds-person__name">{{ $buyer }}</a>
                                        @else
                                            <span class="ds-person__name">{{ $buyer ?? __('Walk-in buyer') }}</span>
                                        @endif
                                        <span class="ds-sub">{{ __('Sold by :name', ['name' => $sale->createdBy?->name ?? __('System')]) }}@if($sale->payment?->payment_method) · {{ $sale->payment->payment_method }}@endif</span>
                                    </div>
                                </div>
                            </td>
                            <td style="min-width: 200px; max-width: 360px;">
                                {{ $names->take(2)->implode(', ') ?: '—' }}
                                @if($names->count() > 2)
                                    <span class="ds-sub" title="{{ $names->implode(', ') }}">{{ __('+ :n more', ['n' => $names->count() - 2]) }}</span>
                                @endif
                            </td>
                            <td class="ds-num">{{ number_format((float) $sale->total_amount, 2) }}</td>
                            <td class="ds-num {{ $paid > 0 ? 'ds-in' : 'ds-muted' }}">{{ number_format($paid, 2) }}</td>
                            <td class="ds-num {{ $due > 0 ? 'ds-out' : 'ds-muted' }}">{{ number_format($due, 2) }}</td>
                            <td class="ds-actions">
                                @if($sale->payment)
                                    <a href="{{ route('payments.receipt', $sale->payment->id) }}" target="_blank" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-receipt" aria-hidden="true"></i>{{ __('Receipt') }}</a>
                                @else
                                    <span class="ds-muted">{{ __('No payment') }}</span>
                                @endif
                                @if($sale->student && $canViewStudents)
                                    <x-row-actions :label="__('More actions for :name', ['name' => $buyer])">
                                        <x-row-actions.item href="{{ route('students.show', $sale->student->id) }}" icon="fa-user">{{ __('Student profile') }}</x-row-actions.item>
                                    </x-row-actions>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                {{ $hasFilters || $status !== 'all' ? __('No sales match these filters.') : __('No inventory sales yet. Sales are recorded when items are added to a student payment.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sales->hasPages())
            <div class="ds-pager-row">{{ $sales->links() }}</div>
        @endif
    </div>
</div>
@endsection

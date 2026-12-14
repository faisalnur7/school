@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'unpaid' => __('Unpaid'),
        'partial' => __('Part paid'),
        'paid' => __('Paid'),
    ];
    $statusTags = [
        'paid' => ['ds-tag--success', __('Paid')],
        'partial' => ['ds-tag--warning', __('Part paid')],
        'unpaid' => ['ds-tag--danger', __('Unpaid')],
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('inventory.hub') }}">{{ __('Inventory') }}</a> / {{ __('Purchases') }}</div>
            <h1 class="ds-page-header__title">{{ __('Purchases') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Purchased (filtered, ৳)') : __('Purchased (৳)') }} <strong>{{ number_format($totals['total'], 2) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ __('Paid (৳)') }} <strong>{{ number_format($totals['paid'], 2) }}</strong></span>
            @if($totals['due'] > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Due (৳)') }} <strong>{{ number_format($totals['due'], 2) }}</strong></span>
            @endif
            <a href="{{ route('inventory.purchases.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('New purchase') }}</a>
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

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search purchases') }}" placeholder="{{ __('Search by supplier, reference or note') }}">
            <select name="supplier_id" class="ds-input" aria-label="{{ __('Supplier') }}">
                <option value="">{{ __('All suppliers') }}</option>
                @foreach($suppliers as $s)
                    <option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
            <input type="text" name="from" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('from') }}" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}" autocomplete="off">
            <input type="text" name="to" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('to') }}" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}" autocomplete="off">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('inventory.purchases.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th data-stack-title>{{ __('Supplier') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Total (৳)') }}</th>
                        <th class="ds-num">{{ __('Paid (৳)') }}</th>
                        <th class="ds-num">{{ __('Due (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        @php
                            [$tagClass, $tagLabel] = $statusTags[$purchase->status ?? 'unpaid'] ?? $statusTags['unpaid'];
                            $paid = (float) ($purchase->paid_amount ?? 0);
                            $due = (float) ($purchase->due_amount ?? 0);
                        @endphp
                        <tr>
                            <td class="ds-nowrap">
                                {{ $purchase->purchase_date?->format('d M Y') ?? '—' }}
                                @if($purchase->reference_no)<span class="ds-sub">{{ $purchase->reference_no }}</span>@endif
                            </td>
                            <td style="min-width: 200px; max-width: 420px;">
                                <a href="{{ route('inventory.purchases.show', $purchase->id) }}" style="font-weight: var(--fw-semibold);">{{ $purchase->supplier?->name ?? __('Unknown supplier') }}</a>
                                <span class="ds-sub">{{ trans_choice(':count item|:count items', $purchase->items_count, ['count' => $purchase->items_count]) }}@if($purchase->notes) · {{ \Illuminate\Support\Str::limit($purchase->notes, 80) }}@endif</span>
                            </td>
                            <td><span class="ds-tag {{ $tagClass }}">{{ $tagLabel }}</span></td>
                            <td class="ds-num">{{ number_format((float) $purchase->total_amount, 2) }}</td>
                            <td class="ds-num {{ $paid > 0 ? 'ds-in' : 'ds-muted' }}">{{ number_format($paid, 2) }}</td>
                            <td class="ds-num {{ $due > 0 ? 'ds-out' : 'ds-muted' }}">{{ number_format($due, 2) }}</td>
                            <td class="ds-actions">
                                @if($due > 0)
                                    <a href="{{ route('inventory.purchases.show', $purchase->id) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-money-bill-wave" aria-hidden="true"></i>{{ __('Pay') }}</a>
                                @else
                                    <a href="{{ route('inventory.purchases.voucher', $purchase->id) }}" target="_blank" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-print" aria-hidden="true"></i>{{ __('Voucher') }}</a>
                                @endif
                                <x-row-actions :label="__('More actions for purchase :ref', ['ref' => $purchase->reference_no ?: $purchase->id])">
                                    <x-row-actions.item href="{{ route('inventory.purchases.show', $purchase->id) }}" icon="fa-eye">{{ __('Open') }}</x-row-actions.item>
                                    @if($due > 0)
                                        <x-row-actions.item href="{{ route('inventory.purchases.voucher', $purchase->id) }}" icon="fa-print" target="_blank">{{ __('Print voucher') }}</x-row-actions.item>
                                    @endif
                                    @if($purchase->supplier)
                                        <x-row-actions.item href="{{ route('inventory.purchases.index', ['supplier_id' => $purchase->supplier_id]) }}" icon="fa-list">{{ __('Purchases from this supplier') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No purchases match these filters.') }}
                                @else
                                    {{ __('No purchases recorded yet.') }} <a href="{{ route('inventory.purchases.create') }}">{{ __('Record a purchase') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchases->hasPages())
            <div class="ds-pager-row">{{ $purchases->links() }}</div>
        @endif
    </div>
</div>
@endsection

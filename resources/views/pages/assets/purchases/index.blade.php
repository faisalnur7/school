@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'hand_cash' => __('Cash'),
        'bank' => __('Bank'),
        'mobile' => __('Mobile banking'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / {{ __('Asset purchases') }}</div>
            <h1 class="ds-page-header__title">{{ __('Asset purchases') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Purchases (filtered)') : __('Purchases') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--danger">{{ __('Spent (৳)') }} <strong>{{ number_format($totalSpent, 2) }}</strong></span>
            <a href="{{ route('asset-purchases.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('New purchase') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Paid from') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['type' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $type === $key ? 'is-active' : '' }}" @if($type === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search purchases') }}" placeholder="{{ __('Search by reference, asset or note') }}">
            <input type="text" name="from" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('from') }}" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}" autocomplete="off">
            <input type="text" name="to" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('to') }}" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}" autocomplete="off">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('asset-purchases.index', $type !== 'all' ? ['type' => $type] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th data-stack-title>{{ __('Assets bought') }}</th>
                        <th>{{ __('Paid from') }}</th>
                        <th>{{ __('Recorded by') }}</th>
                        <th class="ds-num">{{ __('Amount (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        @php
                            $lines = $purchase->items->map(fn ($i) => ($i->asset?->name ?? __('Deleted asset')) . ((int) $i->quantity > 1 ? ' × ' . (int) $i->quantity : ''))->values();
                        @endphp
                        <tr>
                            <td class="ds-nowrap">
                                {{ $purchase->purchase_date?->format('d M Y') ?? '—' }}
                                <span class="ds-sub">{{ $purchase->reference_no }}</span>
                            </td>
                            <td style="min-width: 220px; max-width: 420px;">
                                <a href="{{ route('asset-purchases.show', $purchase) }}" style="font-weight: var(--fw-semibold);">{{ $lines->take(2)->implode(', ') ?: __('No items') }}</a>
                                @if($lines->count() > 2 || $purchase->notes)
                                    <span class="ds-sub">
                                        @if($lines->count() > 2){{ __('+ :n more', ['n' => $lines->count() - 2]) }}@endif
                                        @if($lines->count() > 2 && $purchase->notes) · @endif
                                        @if($purchase->notes){{ \Illuminate\Support\Str::limit($purchase->notes, 80) }}@endif
                                    </span>
                                @endif
                            </td>
                            <td><span class="ds-tag">{{ $tabs[$purchase->payment_type] ?? ucfirst(str_replace('_', ' ', (string) $purchase->payment_type)) }}</span></td>
                            <td class="{{ $purchase->recorder ? '' : 'ds-muted' }}">{{ $purchase->recorder->name ?? '—' }}</td>
                            <td class="ds-num ds-out">{{ number_format((float) $purchase->total_amount, 2) }}</td>
                            <td class="ds-actions">
                                <a href="{{ route('asset-purchases.voucher', $purchase) }}" target="_blank" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-print" aria-hidden="true"></i>{{ __('Voucher') }}</a>
                                <x-row-actions :label="__('More actions for purchase :ref', ['ref' => $purchase->reference_no])">
                                    <x-row-actions.item href="{{ route('asset-purchases.show', $purchase) }}" icon="fa-eye">{{ __('Open') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($hasFilters || $type !== 'all')
                                    {{ __('No purchases match these filters.') }}
                                @else
                                    {{ __('No asset purchases yet.') }} <a href="{{ route('asset-purchases.create') }}">{{ __('Record a purchase') }}</a>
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
